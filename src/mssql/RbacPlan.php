<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use yii\leap\db\Statement;

use function in_array;
use function strtolower;

/**
 * Compares the RBAC schema of a SQL Server database with the schema that the Yii 22.0 RBAC migrations create, and
 * builds the statements that make the first match the second.
 *
 * Yii 22.0 declares the foreign keys `auth_item.rule_name` (`ON DELETE SET NULL ON UPDATE CASCADE`),
 * `auth_item_child.parent` and `auth_assignment.item_name` (`ON DELETE CASCADE ON UPDATE CASCADE`), and
 * `auth_item_child.child` without actions (SQL Server rejects a second cascade path, error 1785); `DbManager` handles
 * that direction in PHP and uses no trigger. The Yii 2.0.x migrations declared every foreign key without actions and
 * emulated the cascades with `INSTEAD OF` triggers, whose `NOCHECK`/`CHECK CONSTRAINT` pair leaves the `child` key not
 * trusted.
 *
 * A foreign key with other actions is dropped and recreated under its own name; a missing one is added without a name,
 * so SQL Server generates one as for a fresh install; a disabled or not trusted one is checked again with
 * `WITH CHECK CHECK CONSTRAINT`. The legacy triggers are recognized by the names the Yii 2.0.x migrations give them; any
 * other `INSTEAD OF` trigger on the item table is reported and kept.
 */
final readonly class RbacPlan
{
    /**
     * Foreign keys that Yii 22.0 declares: referencing table, column, referenced table, column, delete and update
     * actions, as `sys.foreign_keys` names them. Table keys are the properties of {@see RbacTableNames}.
     */
    private const array FOREIGN_KEYS = [
        ['item', 'rule_name', 'rule', 'name', 'SET_NULL', 'CASCADE'],
        ['itemChild', 'parent', 'item', 'name', 'CASCADE', 'CASCADE'],
        ['itemChild', 'child', 'item', 'name', 'NO_ACTION', 'NO_ACTION'],
        ['assignment', 'item_name', 'item', 'name', 'CASCADE', 'CASCADE'],
    ];

    /**
     * @param list<RbacFinding> $findings Findings: missing tables, then triggers, then foreign keys.
     */
    private function __construct(public array $findings) {}

    /**
     * Returns the plan for the RBAC tables `$names`, resolved by the catalog to `$tables` (a missing table is absent
     * from the map), with the foreign keys `$foreignKeys` of those tables and the triggers `$triggers` of the item
     * table.
     *
     * @param array<'assignment'|'item'|'itemChild'|'rule', TableName> $tables
     * @param list<ForeignKey> $foreignKeys
     * @param list<Trigger> $triggers
     */
    public static function for(RbacTableNames $names, array $tables, array $foreignKeys, array $triggers): self
    {
        $findings = [];

        foreach (['item', 'itemChild', 'assignment', 'rule'] as $key) {
            if (!isset($tables[$key])) {
                $findings[] = new RbacFinding(RbacIssue::MissingTable, $names->$key, 'table not found', '');
            }
        }

        $childTable = $tables['itemChild']->name ?? $names->itemChild;
        $legacyNames = [
            'trigger_auth_item_child',
            strtolower("trigger_$childTable"),
            strtolower("trigger_delete_$childTable"),
            strtolower("trigger_update_$childTable"),
        ];

        foreach ($triggers as $trigger) {
            if (in_array(strtolower($trigger->name), $legacyNames, true)) {
                $findings[] = new RbacFinding(
                    RbacIssue::LegacyTrigger,
                    $trigger->quoted(),
                    'present',
                    'absent',
                    [new Statement("DROP TRIGGER {$trigger->quoted()}")],
                );
            } elseif ($trigger->insteadOf) {
                $findings[] = new RbacFinding(RbacIssue::UnknownTrigger, $trigger->quoted(), 'INSTEAD OF trigger', '');
            }
        }

        foreach (self::FOREIGN_KEYS as [$tableKey, $column, $referencedKey, $referencedColumn, $onDelete, $onUpdate]) {
            if (isset($tables[$tableKey], $tables[$referencedKey])) {
                $findings = [
                    ...$findings,
                    ...self::foreignKeyFindings(
                        $tables[$tableKey],
                        $column,
                        $tables[$referencedKey],
                        $referencedColumn,
                        $onDelete,
                        $onUpdate,
                        $foreignKeys,
                    ),
                ];
            }
        }

        return new self($findings);
    }

    /**
     * Returns the statements of every finding, in order: triggers are dropped before the foreign keys change.
     *
     * @return list<Statement>
     */
    public function statements(): array
    {
        $statements = [];

        foreach ($this->findings as $finding) {
            $statements = [...$statements, ...$finding->statements];
        }

        return $statements;
    }

    /**
     * Returns the `ALTER TABLE ... ADD ... FOREIGN KEY` statement of a foreign key, named `$name` or, when `$name` is
     * `null`, left for SQL Server to name. `NO ACTION` actions are left out, as Yii 22.0 does.
     */
    private static function addStatement(
        TableName $table,
        string $column,
        TableName $referencedTable,
        string $referencedColumn,
        string $onDelete,
        string $onUpdate,
        string|null $name,
    ): Statement {
        $constraint = $name === null ? '' : 'CONSTRAINT ' . Identifier::quote($name) . ' ';
        $sql = "ALTER TABLE {$table->quoted()} ADD {$constraint}FOREIGN KEY (" . Identifier::quote($column) . ') '
            . "REFERENCES {$referencedTable->quoted()} (" . Identifier::quote($referencedColumn) . ')';

        foreach (['DELETE' => $onDelete, 'UPDATE' => $onUpdate] as $event => $action) {
            if ($action !== 'NO_ACTION') {
                $sql .= " ON $event " . ($action === 'SET_NULL' ? 'SET NULL' : $action);
            }
        }

        return new Statement($sql);
    }

    /**
     * Returns the findings of one required foreign key.
     *
     * @param list<ForeignKey> $foreignKeys
     *
     * @return list<RbacFinding>
     */
    private static function foreignKeyFindings(
        TableName $table,
        string $column,
        TableName $referencedTable,
        string $referencedColumn,
        string $onDelete,
        string $onUpdate,
        array $foreignKeys,
    ): array {
        $subject = $table->quoted() . '.' . Identifier::quote($column);
        $required = ForeignKey::actions($onDelete, $onUpdate) . ', trusted';
        $findings = [];

        foreach ($foreignKeys as $foreignKey) {
            if (!$foreignKey->links($table, $column, $referencedTable, $referencedColumn)) {
                continue;
            }

            $constraint = Identifier::quote($foreignKey->name);

            if ($foreignKey->onDelete !== $onDelete || $foreignKey->onUpdate !== $onUpdate) {
                $findings[] = new RbacFinding(
                    RbacIssue::WrongActions,
                    $subject,
                    $foreignKey->describe(),
                    $required,
                    [
                        new Statement("ALTER TABLE {$table->quoted()} DROP CONSTRAINT $constraint"),
                        self::addStatement(
                            $table,
                            $column,
                            $referencedTable,
                            $referencedColumn,
                            $onDelete,
                            $onUpdate,
                            $foreignKey->name,
                        ),
                    ],
                );
            } elseif (!$foreignKey->trusted || !$foreignKey->enabled) {
                $findings[] = new RbacFinding(
                    RbacIssue::Untrusted,
                    $subject,
                    $foreignKey->describe(),
                    $required,
                    [new Statement("ALTER TABLE {$table->quoted()} WITH CHECK CHECK CONSTRAINT $constraint")],
                );
            } else {
                $findings[] = new RbacFinding(RbacIssue::Ok, $subject, $foreignKey->describe(), $required);
            }
        }

        if ($findings === []) {
            $findings[] = new RbacFinding(
                RbacIssue::MissingForeignKey,
                $subject,
                'no foreign key',
                $required,
                [self::addStatement($table, $column, $referencedTable, $referencedColumn, $onDelete, $onUpdate, null)],
            );
        }

        return $findings;
    }
}

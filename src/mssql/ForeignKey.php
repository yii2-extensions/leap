<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use function str_replace;
use function strtolower;

/**
 * Represents a single-column foreign key as `sys.foreign_keys` describes it.
 */
final readonly class ForeignKey
{
    /**
     * @param string $name Constraint name.
     * @param TableName $table Table that holds the constraint.
     * @param string $column Referencing column.
     * @param string $onDelete Delete action as `sys.foreign_keys` names it: `NO_ACTION`, `CASCADE`, `SET_NULL` or
     * `SET_DEFAULT`.
     * @param string $onUpdate Update action, named as `$onDelete`.
     * @param bool $trusted Whether SQL Server has verified the existing rows (`is_not_trusted = 0`).
     * @param bool $enabled Whether the constraint is enforced (`is_disabled = 0`).
     */
    public function __construct(
        public string $name,
        public TableName $table,
        public string $column,
        public TableName $referencedTable,
        public string $referencedColumn,
        public string $onDelete,
        public string $onUpdate,
        public bool $trusted,
        public bool $enabled,
    ) {}

    /**
     * Returns the SQL clause of the delete and update actions `$onDelete` and `$onUpdate`, named as in
     * `sys.foreign_keys`, such as `ON DELETE SET NULL ON UPDATE CASCADE`.
     */
    public static function actions(string $onDelete, string $onUpdate): string
    {
        return 'ON DELETE ' . str_replace('_', ' ', $onDelete) . ' ON UPDATE ' . str_replace('_', ' ', $onUpdate);
    }

    /**
     * Returns the actions and state, such as `ON DELETE CASCADE ON UPDATE CASCADE, trusted`.
     */
    public function describe(): string
    {
        $state = match (true) {
            !$this->enabled => 'disabled',
            !$this->trusted => 'not trusted',
            default => 'trusted',
        };

        return self::actions($this->onDelete, $this->onUpdate) . ', ' . $state;
    }

    /**
     * Returns whether the constraint links the column `$column` of `$table` to the column `$referencedColumn` of
     * `$referencedTable`; column names compare case-insensitively, as the default SQL Server collations do.
     */
    public function links(TableName $table, string $column, TableName $referencedTable, string $referencedColumn): bool
    {
        return $this->table->equals($table)
            && $this->referencedTable->equals($referencedTable)
            && strtolower($this->column) === strtolower($column)
            && strtolower($this->referencedColumn) === strtolower($referencedColumn);
    }
}

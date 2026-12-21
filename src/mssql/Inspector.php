<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use yii\leap\db\Reader;

/**
 * Reads the SQL Server catalog for the session and RBAC tables and returns the plans that both the runtime diagnostic
 * and the migrations use, so their findings agree by construction.
 */
final readonly class Inspector
{
    public function __construct(private Reader $reader) {}

    /**
     * Returns the plan for the RBAC tables `$names`.
     */
    public function rbac(RbacTableNames $names): RbacPlan
    {
        $tables = [];

        foreach (['item', 'itemChild', 'assignment', 'rule'] as $key) {
            $table = $this->table($names->$key);

            if ($table !== null) {
                $tables[$key] = $table;
            }
        }

        $referencing = [];

        foreach (['item', 'itemChild', 'assignment'] as $key) {
            if (isset($tables[$key])) {
                $referencing[] = $tables[$key];
            }
        }
        $foreignKeys = $referencing === []
            ? []
            : Catalog::toForeignKeys($this->reader->rows(Catalog::foreignKeyQuery($referencing)));
        $triggers = isset($tables['item'])
            ? Catalog::toTriggers($this->reader->rows(Catalog::triggerQuery($tables['item'])))
            : [];

        return RbacPlan::for($names, $tables, $foreignKeys, $triggers);
    }

    /**
     * Returns the plan for the `data` column of the session table `$rawName`.
     */
    public function session(string $rawName): SessionPlan
    {
        $table = $this->table($rawName);
        $columns = $table === null ? [] : Catalog::toColumns($this->reader->rows(Catalog::columnQuery($table)));

        return SessionPlan::for($rawName, $table, $columns);
    }

    /**
     * Returns the table that `$rawName` resolves to, or `null` when it does not exist.
     */
    private function table(string $rawName): TableName|null
    {
        return Catalog::toTableName($this->reader->rows(Catalog::tableQuery($rawName)));
    }
}

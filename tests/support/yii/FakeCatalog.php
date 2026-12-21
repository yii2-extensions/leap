<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\leap\db\Reader;
use yii\leap\db\Statement;

use function str_contains;

/**
 * Answers the catalog queries of the diagnostic and the migrations from rows held in memory, and records each query.
 */
final class FakeCatalog implements Reader
{
    /**
     * @var list<Statement>
     */
    public array $queries = [];

    /**
     * @param array<string, array{string, string}> $tables Schema and name, keyed by the `OBJECT_ID()` argument.
     * @param array<string, list<array<string, mixed>>> $columns Column rows, keyed by quoted table.
     * @param list<array<string, mixed>> $foreignKeys Foreign key rows of every table.
     * @param list<array<string, mixed>> $triggers Trigger rows of the item table.
     * @param array<string, string> $collations Collations, keyed by MySQL table name.
     */
    public function __construct(
        private readonly array $tables = [],
        private readonly array $columns = [],
        private readonly array $foreignKeys = [],
        private readonly array $triggers = [],
        private readonly array $collations = [],
    ) {}

    public function rows(Statement $statement): array
    {
        $this->queries[] = $statement;
        $sql = $statement->sql;

        if (str_contains($sql, 'information_schema.TABLES')) {
            $collation = $this->collations[$statement->params[':table'] ?? ''] ?? null;

            return $collation === null ? [] : [['TABLE_COLLATION' => $collation]];
        }

        if (str_contains($sql, '[sys].[columns]')) {
            return $this->columns[$statement->params[':table'] ?? ''] ?? [];
        }

        if (str_contains($sql, '[sys].[foreign_keys]')) {
            return $this->foreignKeys;
        }

        if (str_contains($sql, '[sys].[triggers]')) {
            return $this->triggers;
        }

        $table = $this->tables[$statement->params[':name'] ?? ''] ?? null;

        return $table === null ? [] : [['schema_name' => $table[0], 'table_name' => $table[1]]];
    }
}

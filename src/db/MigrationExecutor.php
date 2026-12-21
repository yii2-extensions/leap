<?php

declare(strict_types=1);

namespace yii\leap\db;

use yii\db\Migration;

/**
 * Executes statements through `Migration::execute()`, which prints each statement and runs it on the migration
 * connection.
 */
final readonly class MigrationExecutor implements Executor
{
    public function __construct(private Migration $migration) {}

    public function execute(Statement $statement): void
    {
        $this->migration->execute($statement->sql, $statement->params);
    }
}

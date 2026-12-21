<?php

declare(strict_types=1);

namespace yii\leap\db;

/**
 * Executes the statements that change a database schema.
 */
interface Executor
{
    public function execute(Statement $statement): void;
}

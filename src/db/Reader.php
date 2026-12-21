<?php

declare(strict_types=1);

namespace yii\leap\db;

/**
 * Runs read-only queries for the runtime diagnostic and the migrations.
 */
interface Reader
{
    /**
     * Returns every row of the query `$statement`, each keyed by column name.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(Statement $statement): array;
}

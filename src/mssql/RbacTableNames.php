<?php

declare(strict_types=1);

namespace yii\leap\mssql;

/**
 * Holds the raw names of the four `DbManager` tables, as Yii resolves them (table prefix applied).
 */
final readonly class RbacTableNames
{
    public function __construct(
        public string $item,
        public string $itemChild,
        public string $assignment,
        public string $rule,
    ) {}
}

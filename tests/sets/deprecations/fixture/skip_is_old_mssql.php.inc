<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\db\mssql\QueryBuilder;

class OverridingMssqlQueryBuilder extends QueryBuilder
{
    protected function isOldMssql()
    {
        return false;
    }

    public function buildLimitClause(): string
    {
        return $this->isOldMssql() ? 'ROW_NUMBER' : 'OFFSET';
    }
}

class CallableMssqlQueryBuilder extends QueryBuilder
{
    public function checker(): \Closure
    {
        return $this->isOldMssql(...);
    }
}

final class UnrelatedMssqlChecker
{
    public function isOldMssql(): bool
    {
        return true;
    }

    public function run(): bool
    {
        return $this->isOldMssql();
    }
}

?>

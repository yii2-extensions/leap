<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\db\mssql\QueryBuilder;

class LegacyMssqlQueryBuilder extends QueryBuilder
{
    public function buildLimitClause(): string
    {
        return $this->isOldMssql() ? 'ROW_NUMBER' : 'OFFSET';
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\db\mssql\QueryBuilder;

class LegacyMssqlQueryBuilder extends QueryBuilder
{
    public function buildLimitClause(): string
    {
        return \version_compare($this->db->getSchema()->getServerVersion(), '11', '<') ? 'ROW_NUMBER' : 'OFFSET';
    }
}

?>

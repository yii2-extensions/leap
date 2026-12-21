<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Query;

final class IndexedQuery extends Query
{
    public function populate($rows)
    {
        return array_values(parent::populate($rows));
    }
}

class PostQuery extends ActiveQuery
{
    protected function createModels($rows)
    {
        $models = parent::createModels($rows);
        $sorted = static fn(): array => parent::createModels($rows);
        $nested = function () use ($rows): array {
            return parent::createModels($rows);
        };

        return $models;
    }
}

final class ArchivedPostQuery extends PostQuery
{
    public function populate($rows)
    {
        $first = parent::populate(...$rows);
        $second = parent::populate(rows: $rows);
        $third = parent::populate($rows, null);
        $fourth = parent::all();
        $fifth = parent::where($rows);
        $sixth = self::populate($rows);

        return parent::populate($rows);
    }
}

class Post extends ActiveRecord
{
    public static function populateRecord($record, $row): void
    {
        parent::populateRecord($record, $row);
    }

    public static function getTableSchema()
    {
        return parent::getTableSchema();
    }
}

final class ArchivedPost extends Post
{
    public static function getTableSchema()
    {
        $schema = parent::getTableSchema();
        $callable = parent::getTableSchema(...);

        return $schema;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Query;

final class IndexedQuery extends Query
{
    public function populate($rows, $db = null)
    {
        return array_values(parent::populate($rows, $db));
    }
}

class PostQuery extends ActiveQuery
{
    protected function createModels($rows, $db = null)
    {
        $models = parent::createModels($rows, $db);
        $sorted = static fn(): array => parent::createModels($rows, $db);
        $nested = function () use ($rows): array {
            return parent::createModels($rows);
        };

        return $models;
    }
}

final class ArchivedPostQuery extends PostQuery
{
    public function populate($rows, $db = null)
    {
        $first = parent::populate(...$rows);
        $second = parent::populate(rows: $rows);
        $third = parent::populate($rows, null);
        $fourth = parent::all();
        $fifth = parent::where($rows);
        $sixth = self::populate($rows);

        return parent::populate($rows, $db);
    }
}

class Post extends ActiveRecord
{
    public static function populateRecord($record, $row, $db = null): void
    {
        parent::populateRecord($record, $row, $db);
    }

    public static function getTableSchema($db = null)
    {
        return parent::getTableSchema($db);
    }
}

final class ArchivedPost extends Post
{
    public static function getTableSchema($db = null)
    {
        $schema = parent::getTableSchema($db);
        $callable = parent::getTableSchema(...);

        return $schema;
    }
}

?>

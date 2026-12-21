<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\Component;
use yii\db\ActiveQueryTrait;
use yii\db\ActiveRecord;
use yii\db\Query;

final class StandaloneQuery
{
    public function populate($rows)
    {
        return $rows;
    }
}

final class ComponentQuery extends Component
{
    public function populate($rows)
    {
        return $rows;
    }
}

final class TraitQuery extends Query
{
    use ActiveQueryTrait;

    protected function createModels($rows)
    {
        return $rows;
    }
}

final class UpgradedQuery extends Query
{
    public function populate($rows, $db = null)
    {
        return parent::populate($rows);
    }
}

final class FlaggedQuery extends Query
{
    public function populate($rows, $indexed = false)
    {
        return parent::populate($rows);
    }
}

final class VariadicQuery extends Query
{
    public function populate(...$rows)
    {
        return parent::populate(...$rows);
    }
}

final class ConnectionAwareQuery extends Query
{
    public function populate($rows)
    {
        $db = \Yii::$app->get('db');

        return parent::populate($rows);
    }
}

final class Comment extends ActiveRecord
{
    public static function populateRecord($record)
    {
        parent::populateRecord($record, []);
    }

    public static function getTableSchema($db = null)
    {
        return parent::getTableSchema();
    }
}

?>

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\Model;

class ArrayClassNameModel extends Model
{
    public static function className()
    {
        return [];
    }
}

final class ChildOfArrayClassNameModel extends ArrayClassNameModel
{
    public static function className()
    {
        return parent::className();
    }
}

final class CallableClassNameModel extends Model
{
    public static function className()
    {
        return parent::className(...);
    }
}

?>

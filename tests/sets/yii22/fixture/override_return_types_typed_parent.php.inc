<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\Model;

class TypedClassNameBase extends Model
{
    public static function className(): string
    {
        return 'app\\Base';
    }
}

final class ChildOfTypedClassNameBase extends TypedClassNameBase
{
    public static function className()
    {
        return parent::className();
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\Model;

class TypedClassNameBase extends Model
{
    public static function className(): string
    {
        return 'app\\Base';
    }
}

final class ChildOfTypedClassNameBase extends TypedClassNameBase
{
    public static function className(): string
    {
        return parent::className();
    }
}

?>

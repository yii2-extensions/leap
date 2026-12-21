<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\BaseObject;
use yii\base\Model;

class ClassNameObject extends BaseObject
{
    public static function names(): array
    {
        return [self::className(), static::className(), parent::className()];
    }
}

final class ClassNameToClassConstant
{
    public function run(Model $model, ?Model $nullableModel): array
    {
        return [
            ClassNameObject::className(),
            BaseObject::className(),
            \yii\base\Component::className(),
            $model::className(),
            $nullableModel::className(),
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\BaseObject;
use yii\base\Model;

class ClassNameObject extends BaseObject
{
    public static function names(): array
    {
        return [static::class, static::class, static::class];
    }
}

final class ClassNameToClassConstant
{
    public function run(Model $model, ?Model $nullableModel): array
    {
        return [
            ClassNameObject::class,
            BaseObject::class,
            \yii\base\Component::class,
            \get_class($model),
            \get_class($nullableModel),
        ];
    }
}

?>

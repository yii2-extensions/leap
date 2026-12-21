<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\BaseObject;
use yii\base\Model;

class OverridingClassNameObject extends BaseObject
{
    public static function className(): string
    {
        return 'custom';
    }

    public static function names(): array
    {
        return [self::className(), static::className()];
    }
}

final class UnrelatedClassName
{
    public static function className(): string
    {
        return 'unrelated';
    }
}

final class SkipClassNameUnprovable
{
    public string $modelClass = Model::class;

    public function run(Model|string $modelOrClass): array
    {
        return [
            OverridingClassNameObject::className(),
            UnrelatedClassName::className(),
            \yii\leap\tests\sets\deprecations\fixture\MissingClass::className(),
            $this->modelClass::className(),
            $modelOrClass::className(),
            Model::className('argument'),
            Model::instance(),
        ];
    }
}

?>

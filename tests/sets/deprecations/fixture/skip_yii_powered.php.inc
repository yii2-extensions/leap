<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;
use yii\BaseYii;

final class PoweredBy
{
    public static function powered(): string
    {
        return 'Powered by the application';
    }
}

final class ApplicationYii extends BaseYii
{
    public static function footer(string $yii): array
    {
        return [
            static::powered(),
            PoweredBy::powered(),
            Yii::powered('extra'),
            $yii::powered(),
            [Yii::class, 'powered'],
        ];
    }
}

?>

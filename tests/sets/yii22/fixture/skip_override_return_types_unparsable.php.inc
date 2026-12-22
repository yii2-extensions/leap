<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\Model;

final class LegacySyntaxModel extends Model
{
    public static function className()
    {
        return static::class . static::class{0};
    }
}

?>

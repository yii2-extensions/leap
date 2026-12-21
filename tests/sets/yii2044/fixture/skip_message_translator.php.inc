<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2044\fixture;

use yii\console\controllers\MessageController;

final class AppMessageController extends MessageController
{
}

final class SkipMessageTranslator
{
    private const TRANSLATOR = 'Yii::t';

    public function configs(): array
    {
        return [
            ['sourcePath' => __DIR__, 'translator' => '\Yii::t'],
            ['sourcePath' => __DIR__, 'translator' => 'Yii::t()'],
            ['sourcePath' => __DIR__, 'translator' => ['Yii::t']],
            ['sourcePath' => __DIR__, 'translator' => self::TRANSLATOR],
            ['languages' => ['de'], 'translator' => 'Yii::t'],
            ['class' => AppMessageController::class, 'translator' => 'Yii::t'],
            ['sourcePath' => __DIR__],
        ];
    }
}

?>

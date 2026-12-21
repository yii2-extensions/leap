<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2044\fixture;

use yii\console\controllers\MessageController;

final class MessageTranslatorBothSpellings
{
    public function extractConfig(): array
    {
        return [
            'color' => null,
            'interactive' => true,
            'sourcePath' => __DIR__ . DIRECTORY_SEPARATOR . '..',
            'messagePath' => __DIR__,
            'languages' => ['de', 'es'],
            'translator' => 'Yii::t',
            'sort' => false,
        ];
    }

    public function controllerMap(): array
    {
        return [
            'message' => ['class' => MessageController::class, 'translator' => "Yii::t"],
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2044\fixture;

use yii\console\controllers\MessageController;

final class MessageTranslatorBothSpellings
{
    public function extractConfig(): array
    {
        return [
            'color' => null,
            'interactive' => true,
            'sourcePath' => __DIR__ . DIRECTORY_SEPARATOR . '..',
            'messagePath' => __DIR__,
            'languages' => ['de', 'es'],
            'translator' => ['Yii::t', '\Yii::t'],
            'sort' => false,
        ];
    }

    public function controllerMap(): array
    {
        return [
            'message' => ['class' => MessageController::class, 'translator' => ['Yii::t', '\Yii::t']],
        ];
    }
}

?>

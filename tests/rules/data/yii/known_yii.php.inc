<?php

declare(strict_types=1);

final class Yii extends \yii\BaseYii
{
    public static function trace($message, $category = 'application'): void {}
}

final class KnownYii
{
    public function run(): void
    {
        Yii::trace('message');
        \yii\BaseYii::trace('message');
    }
}

<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\config\MessageExtractTranslatorRector;

/**
 * Rector set adapting code to Yii 2.0.44, referenced by `yii\leap\LeapSetList::YII_2_0_44`.
 *
 * The rewrite remains valid on later Yii 2.0.x releases and on Yii 22.0.
 */
return static function (RectorConfig $rectorConfig): void {
    // Yii 2.0.44: the default `translator` of message extraction also matches `\Yii::t()` calls on PHP 8.
    $rectorConfig->rule(MessageExtractTranslatorRector::class);
};

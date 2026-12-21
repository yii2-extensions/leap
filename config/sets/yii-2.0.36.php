<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\config\RemoveStaticInlineValidatorRector;
use yii\leap\method\AddParentInitCallRector;

/**
 * Rector set adapting code to Yii 2.0.36, referenced by `yii\leap\LeapSetList::YII_2_0_36`.
 *
 * Both rewrites keep the behavior of earlier releases and remain valid on later Yii 2.0.x releases and on Yii 22.0.
 */
return static function (RectorConfig $rectorConfig): void {
    // Yii 2.0.36: closure inline validators are bound to the model, which fails for static closures.
    $rectorConfig->rule(RemoveStaticInlineValidatorRector::class);

    // Yii 2.0.36: `yii\base\Controller::init()` resolves the `request` and `response` of the controller.
    $rectorConfig->rule(AddParentInitCallRector::class);
};

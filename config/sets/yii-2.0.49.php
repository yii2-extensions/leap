<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\method\AddForwardedParameterRector;
use yii\leap\method\ForwardedParameter;

/**
 * Rector set adapting code to Yii 2.0.49, referenced by `yii\leap\LeapSetList::YII_2_0_49`.
 *
 * An override with the added optional parameter is also compatible with the methods of earlier releases, and remains
 * valid on later Yii 2.0.x releases and on Yii 22.0.
 */
return static function (RectorConfig $rectorConfig): void {
    // Yii 2.0.49: `select()` accepts a `$default` value; an override without it is incompatible.
    $rectorConfig->ruleWithConfiguration(
        AddForwardedParameterRector::class,
        [
            new ForwardedParameter('yii\console\Controller', 'select', 2, 'default'),
            new ForwardedParameter('yii\helpers\BaseConsole', 'select', 2, 'default'),
        ],
    );
};

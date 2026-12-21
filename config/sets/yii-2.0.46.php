<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\config\IgnoredProperty;
use yii\leap\config\RemoveIgnoredPropertyRector;
use yii\leap\method\InlinePoweredRector;

/**
 * Rector set of the rewrites valid from Yii 2.0.46, referenced by `yii\leap\LeapSetList::YII_2_0_46`.
 *
 * Each rewrite reproduces what Yii 2.0.46 and later releases do, including Yii 22.0; on Yii 2.0.45 and earlier it
 * would change behavior. The rules give the same result whether the analyzed project has Yii 2.0.x or Yii 22.0
 * installed.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(
        RemoveIgnoredPropertyRector::class,
        [
            // Yii 2.0.46: log files are always rotated by copy; before, `false` selected rotation by rename.
            new IgnoredProperty('yii\log\FileTarget', 'rotateByCopy'),
        ],
    );

    // Yii 2.0.46: the implementation of the deprecated `powered()` links to `https://www.yiiframework.com/`; before,
    // it linked to `http://www.yiiframework.com/`.
    $rectorConfig->rule(InlinePoweredRector::class);
};

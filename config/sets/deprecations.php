<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\LeapSetList;

/**
 * Rector set of every Yii 2.0.x release set, referenced by `yii\leap\LeapSetList::DEPRECATIONS`.
 *
 * Registers the `LeapSetList::YII_2_0_*` sets up to Yii 2.0.56, the newest released Yii 2.0.x, in ascending order.
 * Every rewrite remains valid on Yii 22.0, and the rules give the same result whether the analyzed project has
 * Yii 2.0.x or Yii 22.0 installed.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->sets(LeapSetList::upTo('2.0.56'));
};

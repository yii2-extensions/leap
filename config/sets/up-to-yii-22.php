<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\LeapSetList;

/**
 * Rector set for the whole upgrade to Yii 22.0, referenced by `yii\leap\LeapSetList::UP_TO_YII_22`.
 *
 * Registers the rules of `LeapSetList::DEPRECATIONS` and then those of `LeapSetList::YII_22`. Every rule gives the same
 * result whether the analyzed project has Yii 2.0.x or Yii 22.0 installed.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->sets([LeapSetList::DEPRECATIONS, LeapSetList::YII_22]);
};

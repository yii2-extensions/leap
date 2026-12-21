<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\LeapSetList;

/**
 * Registers the release sets of an application that upgrades to Yii 2.0.46.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->sets(LeapSetList::upTo('2.0.46'));
};

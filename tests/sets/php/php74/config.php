<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;
use yii\leap\LeapSetList;

/**
 * Applies `yii\leap\LeapSetList::PHP` for a project whose minimum PHP version is 7.4, the floor of Yii 2.0.54 and later
 * 2.0.x releases.
 *
 * Under PHPUnit, Rector does not read the PHP version from `composer.json`; `phpVersion()` sets it before the set is
 * imported, so it drives both the minimum versions of the rules and the PHP versions of the configured rules.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->phpVersion(PhpVersion::PHP_74);
    $rectorConfig->sets([LeapSetList::PHP]);
};

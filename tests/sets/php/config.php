<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;
use yii\leap\LeapSetList;

/**
 * Applies `yii\leap\LeapSetList::PHP` on PHP 8.6, the highest version Rector knows, so that every rule of the set is
 * active.
 *
 * Under PHPUnit, Rector does not read the PHP version from `composer.json`; `phpVersion()` sets it before the set is
 * imported, so it drives both the minimum versions of the rules and the PHP versions of the configured rules.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->phpVersion(PhpVersion::PHP_86);
    $rectorConfig->sets([LeapSetList::PHP]);
};

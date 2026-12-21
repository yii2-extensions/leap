<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Contract\Rector\RectorInterface;
use Rector\ValueObject\PhpVersion;
use yii\leap\LeapSetList;

/**
 * Applies `yii\leap\LeapSetList::PHP` on PHP 8.6 together with a project skip that limits every excluded rule to
 * another path, which would replace a skip declared by the set.
 */
return static function (RectorConfig $rectorConfig): void {
    /** @var array{excluded: array<class-string<RectorInterface>, string>} $classification */
    $classification = require dirname(__DIR__, 4) . '/config/php-rules.php';

    $rectorConfig->phpVersion(PhpVersion::PHP_86);
    $rectorConfig->sets([LeapSetList::PHP]);
    $rectorConfig->skip(array_fill_keys(array_keys($classification['excluded']), ['*/legacy/*']));
};

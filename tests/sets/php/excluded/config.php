<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Contract\Rector\RectorInterface;
use Rector\ValueObject\PhpVersion;

/**
 * Registers the stock rules that `yii\leap\LeapSetList::PHP` excludes, on PHP 8.6, to show what each one would change
 * in the code that the `skip_` fixtures of `tests/sets/php/fixture/` keep unchanged.
 */
return static function (RectorConfig $rectorConfig): void {
    /** @var array{excluded: array<class-string<RectorInterface>, string>} $classification */
    $classification = require dirname(__DIR__, 4) . '/config/php-rules.php';

    $rectorConfig->phpVersion(PhpVersion::PHP_86);
    $rectorConfig->rules(array_keys($classification['excluded']));
};

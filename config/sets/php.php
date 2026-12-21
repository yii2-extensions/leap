<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Contract\Rector\RectorInterface;
use Rector\Php\PhpVersionResolver\ComposerJsonPhpVersionResolver;
use Rector\ValueObject\PhpVersion;

/**
 * Rector set upgrading code to the PHP version the analyzed project declares, referenced by
 * `yii\leap\LeapSetList::PHP`.
 *
 * Registers the rules of Rector's version-based PHP set that `config/php-rules.php` does not exclude, in Rector's
 * order. Rector applies each rule only when the lower bound of `require.php` in the `composer.json` of the working
 * directory reaches the rule's minimum PHP version, and the configured rules are bound to their PHP version in the same
 * way. Rules are registered instead of skipped, so a `withSkip()` entry of the project cannot bring an excluded rule
 * back.
 */
return static function (RectorConfig $rectorConfig): void {
    // Rector's `withPhpSets()` requires the PHP version as well; without it, the configured rules below would be bound
    // to the PHP version that runs Rector.
    ComposerJsonPhpVersionResolver::resolveFromCwdOrFail();

    /**
     * @var array{
     *     rules: list<class-string<RectorInterface>>,
     *     excluded: array<class-string<RectorInterface>, string>,
     *     configured: list<array{class-string<ConfigurableRectorInterface>, PhpVersion::*, array<mixed>}>,
     * } $classification
     */
    $classification = require __DIR__ . '/../php-rules.php';

    $rectorConfig->rules(
        array_values(array_diff($classification['rules'], array_keys($classification['excluded']))),
    );

    // Constraint of `ReturnNeverTypeRector`: a `never` return type on an overridable method breaks every override that
    // returns, so the methods of non-final `BaseObject` descendants keep their declaration.
    $rectorConfig->typeGuardedClasses(['yii\base\BaseObject']);

    foreach ($classification['configured'] as [$rule, $phpVersion, $configuration]) {
        $rectorConfig->ruleWithConfigurationPhpVersionBound($rule, $configuration, $phpVersion);
    }
};

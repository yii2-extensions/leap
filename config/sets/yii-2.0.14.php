<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\MethodCall\RenameMethodRector;
use Rector\Renaming\ValueObject\MethodCallRename;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use yii\leap\config\CreateJunctionMigrationTemplateRector;
use yii\leap\config\IgnoredProperty;
use yii\leap\config\RemoveIgnoredPropertyRector;
use yii\leap\config\UniqueValidatorComboNotUniqueRector;
use yii\leap\constant\InlineRemovedClassConstantRector;
use yii\leap\constant\RemovedClassConstant;
use yii\leap\constant\ReplaceInheritedClassConstantRector;
use yii\leap\method\AliasMethodRename;
use yii\leap\method\BuildConditionRector;
use yii\leap\method\ClassNameToClassConstantRector;
use yii\leap\method\IsOldMssqlRector;
use yii\leap\method\PdoValueParameterRector;
use yii\leap\method\RenameAliasMethodRector;
use yii\leap\method\UserGetAuthManagerRector;
use yii\leap\name\InvalidParamExceptionRector;

/**
 * Rector set of the rewrites valid from Yii 2.0.14, referenced by `yii\leap\LeapSetList::YII_2_0_14`.
 *
 * The first step from the supported starting point Yii 2.0.13: the replacements that Yii 2.0.14 introduces, and the
 * deprecations whose replacements already exist in Yii 2.0.13. Each entry names the release that introduced its
 * replacement. Every rewrite remains valid on later Yii 2.0.x releases and on Yii 22.0, and the rules give the same
 * result whether the analyzed project has Yii 2.0.x or Yii 22.0 installed.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(
        RenameMethodRector::class,
        [
            // Yii 2.0.14: `trace()` is deprecated in favor of `debug()`, which takes the same arguments.
            new MethodCallRename('yii\BaseYii', 'trace', 'debug'),
            // `Yii` is also matched by name, because Yii 2.0.x does not autoload `Yii.php` and the class may not resolve.
            new MethodCallRename('Yii', 'trace', 'debug'),
        ],
    );

    // Yii 2.0.14: `className()` is deprecated in favor of the `::class` constant (PHP 5.5).
    $rectorConfig->rule(ClassNameToClassConstantRector::class);

    // Yii 2.0.14: `InvalidParamException` is deprecated in favor of its subclass `InvalidArgumentException`.
    $rectorConfig->rule(InvalidParamExceptionRector::class);

    $rectorConfig->ruleWithConfiguration(
        RemoveIgnoredPropertyRector::class,
        [
            // Yii 2.0.7: `generatePasswordHash()` ignores `passwordHashStrategy`.
            new IgnoredProperty('yii\base\Security', 'passwordHashStrategy'),
        ],
    );

    $rectorConfig->ruleWithConfiguration(
        RenameAliasMethodRector::class,
        [
            // Yii 2.0.7: `mget()`, `mset()` and `madd()` are aliases of `multiGet()`, `multiSet()` and `multiAdd()`,
            // which `CacheInterface` declares since Yii 2.0.13.
            new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'mget', 'multiGet'),
            new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'mset', 'multiSet'),
            new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'madd', 'multiAdd'),
            // Yii 2.0.11: `getHasChanged()` is an alias of `isChanged()`.
            new AliasMethodRename('yii\caching\Dependency', 'yii\caching\Dependency', 'getHasChanged', 'isChanged'),
        ],
    );

    $rectorConfig->ruleWithConfiguration(
        ReplaceInheritedClassConstantRector::class,
        [
            // Yii 2.0.13: the console exit codes moved to `ExitCode`, with the same values.
            new RenameClassAndConstFetch('yii\console\Controller', 'EXIT_CODE_NORMAL', 'yii\console\ExitCode', 'OK'),
            new RenameClassAndConstFetch(
                'yii\console\Controller',
                'EXIT_CODE_ERROR',
                'yii\console\ExitCode',
                'UNSPECIFIED_ERROR',
            ),
            // Yii 2.0.14: the address lengths moved to `IpHelper`, with the same values; `IpValidator` no longer
            // declares them.
            new RenameClassAndConstFetch(
                'yii\validators\IpValidator',
                'IPV4_ADDRESS_LENGTH',
                'yii\helpers\IpHelper',
                'IPV4_ADDRESS_LENGTH',
            ),
            new RenameClassAndConstFetch(
                'yii\validators\IpValidator',
                'IPV6_ADDRESS_LENGTH',
                'yii\helpers\IpHelper',
                'IPV6_ADDRESS_LENGTH',
            ),
        ],
    );

    // Yii 2.0.14: the `build*Condition()` methods are deprecated in favor of `buildCondition()`.
    $rectorConfig->rule(BuildConditionRector::class);

    // Yii 2.0.14: `isOldMssql()` is deprecated in favor of comparing `Schema::getServerVersion()`.
    $rectorConfig->rule(IsOldMssqlRector::class);

    // Yii 2.0.10: `comboNotUnique` is deprecated in favor of `message`.
    $rectorConfig->rule(UniqueValidatorComboNotUniqueRector::class);

    // Yii 2.0.8: the `createJunctionMigration.php` template is deprecated in favor of `createTableMigration.php`.
    $rectorConfig->rule(CreateJunctionMigrationTemplateRector::class);

    // Yii 2.0.9: `getAuthManager()` is deprecated; its implementation returns the application auth manager.
    $rectorConfig->rule(UserGetAuthManagerRector::class);

    $rectorConfig->ruleWithConfiguration(
        InlineRemovedClassConstantRector::class,
        [
            // Deprecated constants without a replacement constant, replaced with their values.
            new RemovedClassConstant('yii\i18n\DbMessageSource', 'CACHE_KEY_PREFIX', 'DbMessageSource'),
            // Yii 2.0.12: the mask length is no longer used by `Request`.
            new RemovedClassConstant('yii\web\Request', 'CSRF_MASK_LENGTH', 8),
        ],
    );

    // Yii 2.0.14: the `[$value, \PDO::PARAM_*]` parameter syntax is deprecated in favor of `PdoValue`.
    $rectorConfig->rule(PdoValueParameterRector::class);
};

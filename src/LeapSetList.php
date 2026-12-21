<?php

declare(strict_types=1);

namespace yii\leap;

use InvalidArgumentException;

use function array_values;
use function version_compare;

/**
 * Provides the paths of the Rector sets shipped with the package, for use with `RectorConfigBuilder::withSets()`.
 *
 * Each `YII_2_0_*` set holds the rewrites that become valid when the application runs that Yii 2.0.x release: the new
 * code needs that release or an earlier one, and stays valid on every later 2.0.x release and on Yii 22.0. Releases
 * without such a rewrite have no set. {@see upTo()} returns the sets for a target release in ascending order.
 */
final class LeapSetList
{
    /**
     * Applies every `YII_2_0_*` set, from {@see YII_2_0_14} to the newest released Yii 2.0.x: APIs deprecated in Yii
     * 2.0.x replaced with replacements that remain valid on Yii 22.0, and code adapted to the changes of the 2.0.x
     * releases.
     *
     * Equivalent to `upTo('2.0.56')`. The newest release set is {@see YII_2_0_50}, so applying the whole set needs
     * Yii 2.0.50 or later; use {@see upTo()} with the release the application runs for an older one. The rules give the
     * same result whether the analyzed project has Yii 2.0.x or Yii 22.0 installed.
     */
    public const string DEPRECATIONS = __DIR__ . '/../config/sets/deprecations.php';

    /**
     * Applies Rector's PHP upgrade rules up to the PHP version the analyzed project declares, without the rules that
     * break Yii conventions.
     *
     * The version is the lower bound of `require.php` in the `composer.json` of the directory Rector runs from, as for
     * Rector's own `withPhpSets()`; the set fails when it is missing. The set registers only the rules that
     * `config/php-rules.php` allows, and guards `yii\base\BaseObject` with `withTypeGuardedClasses()`, which a
     * project's own `withTypeGuardedClasses()` replaces. {@see upTo()} never includes it.
     */
    public const string PHP = __DIR__ . '/../config/sets/php.php';

    /**
     * Applies {@see DEPRECATIONS} and then {@see YII_22}: every rewrite of the upgrade from Yii 2.0.x to Yii 22.0.
     *
     * Every rule gives the same result whether the analyzed project has Yii 2.0.x or Yii 22.0 installed, so the set
     * performs the whole upgrade after the Composer switch; `upTo('22.0')` returns the same rules as separate sets.
     * Stepping through the Yii 2.0.x releases with {@see upTo()} first lets the application be tested between the
     * steps.
     */
    public const string UP_TO_YII_22 = __DIR__ . '/../config/sets/up-to-yii-22.php';

    /**
     * Adapts code to APIs that change in Yii 22.0: removed classes, properties and constants, and the native types,
     * parameters and visibility that Yii 22.0 requires from overrides of framework methods.
     *
     * The rewrites target Yii 22.0 only, so apply the set once the application requires it. The rules give the same
     * result whether the analyzed project has Yii 2.0.x or Yii 22.0 installed.
     */
    public const string YII_22 = __DIR__ . '/../config/sets/yii-22.php';

    /**
     * Rewrites valid from Yii 2.0.14, the first step from the supported starting point Yii 2.0.13: the replacements
     * that Yii 2.0.14 introduces, such as `Yii::debug()`, `InvalidArgumentException`, `yii\helpers\IpHelper` and
     * `yii\db\PdoValue`, and the deprecations whose replacements already exist in Yii 2.0.13.
     */
    public const string YII_2_0_14 = __DIR__ . '/../config/sets/yii-2.0.14.php';

    /**
     * Adapts code to Yii 2.0.36, which binds closure inline validators to the model and resolves the request and
     * response of controllers in `yii\base\Controller::init()`.
     */
    public const string YII_2_0_36 = __DIR__ . '/../config/sets/yii-2.0.36.php';

    /**
     * Adapts message extraction configuration to the `translator` default of Yii 2.0.44.
     */
    public const string YII_2_0_44 = __DIR__ . '/../config/sets/yii-2.0.44.php';

    /**
     * Rewrites valid from Yii 2.0.46, since which `yii\log\FileTarget::$rotateByCopy` has no effect and
     * `Yii::powered()` links to `https://www.yiiframework.com/`.
     */
    public const string YII_2_0_46 = __DIR__ . '/../config/sets/yii-2.0.46.php';

    /**
     * Adapts overrides of `select()` to the `$default` parameter that Yii 2.0.49 adds.
     */
    public const string YII_2_0_49 = __DIR__ . '/../config/sets/yii-2.0.49.php';

    /**
     * Adapts classes extending `yii\base\Object`, which Yii 2.0.50 removes.
     */
    public const string YII_2_0_50 = __DIR__ . '/../config/sets/yii-2.0.50.php';

    /**
     * The release sets, keyed by the Yii 2.0.x release they belong to, in ascending order.
     */
    private const array RELEASE_SETS = [
        '2.0.14' => self::YII_2_0_14,
        '2.0.36' => self::YII_2_0_36,
        '2.0.44' => self::YII_2_0_44,
        '2.0.46' => self::YII_2_0_46,
        '2.0.49' => self::YII_2_0_49,
        '2.0.50' => self::YII_2_0_50,
    ];

    /**
     * Returns the sets to apply for an application that runs, or is about to run, the Yii version `$yiiVersion`.
     *
     * For a Yii 2.0.x version, from the supported starting point `2.0.13`, the result holds every `YII_2_0_*` set of a
     * release lower than or equal to it, in ascending order; `2.0.13` and its patch releases have no rewrite, so they
     * return an empty list. For any `22.x` version, including development and pre-release versions such as
     * `22.0.x-dev`, the result holds every `YII_2_0_*` set followed by {@see YII_22}. {@see PHP} is never included,
     * because its target comes from `composer.json`, not from the Yii version.
     *
     * Versions are compared as Composer orders them: up to four numeric parts (`2.0.14.1`), an optional leading `v`,
     * and an optional `-dev`, `-alpha`, `-beta` or `-RC` suffix, with which the version comes before the release of
     * the same number (`2.0.57-dev` returns the sets up to Yii 2.0.56). A branch version (`2.0.x-dev`) comes after
     * every release of its line.
     *
     * Usage example:
     *
     * ```php
     * return \Rector\Config\RectorConfig::configure()
     *     ->withPaths([__DIR__ . '/controllers', __DIR__ . '/models'])
     *     ->withSets(\yii\leap\LeapSetList::upTo('2.0.36'));
     * ```
     *
     * @param string $yiiVersion Version of Yii the application upgrades to, such as `2.0.36` or `22.0`.
     *
     * @throws InvalidArgumentException if `$yiiVersion` is not a version string, is lower than `2.0.13`, or belongs to
     * neither the Yii 2.0.x line nor the Yii 22.x line.
     *
     * @return list<string> The set file paths, for `RectorConfigBuilder::withSets()`.
     */
    public static function upTo(string $yiiVersion): array
    {
        $version = YiiVersion::normalize($yiiVersion);

        if (YiiVersion::isYii22($version)) {
            return [...array_values(self::RELEASE_SETS), self::YII_22];
        }

        $sets = [];

        foreach (self::RELEASE_SETS as $release => $set) {
            if (version_compare("$release.0", $version, '<=')) {
                $sets[] = $set;
            }
        }

        return $sets;
    }
}

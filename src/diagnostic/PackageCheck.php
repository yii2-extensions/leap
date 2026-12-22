<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use Composer\Semver\Semver;
use Composer\Semver\VersionParser;
use InvalidArgumentException;
use UnexpectedValueException;
use yii\leap\YiiVersion;

use function array_keys;
use function array_slice;
use function count;
use function explode;
use function implode;
use function in_array;
use function sprintf;
use function str_contains;
use function str_starts_with;

/**
 * Checks the Composer metadata of an application against the target release: packages whose `yiisoft/yii2`
 * constraint rejects it, the constraints that the Yii extensions need on Yii 22.0, packages that pin a dependency of Yii
 * 22.0 to an incompatible range, and Bower packages that Yii 22.0 no longer needs.
 *
 * Constraints are evaluated with `composer/semver`, as Composer evaluates them.
 */
final class PackageCheck
{
    /**
     * Requirements of `framework/composer.json` on the 22.0 branch that applications commonly pin themselves.
     */
    private const array FRAMEWORK_22 = [
        'cebe/markdown' => '~1.2.0',
        'ezyang/htmlpurifier' => '^4.19',
        'psr/log' => '^3.0',
        'yiisoft/yii2-composer' => '~2.0.4',
    ];

    /**
     * Returns the Bower packages that remain installed for a Yii 22.0 target.
     *
     * @param list<array{name: string, version: string, require: array<string, string>}> $packages
     */
    public static function bower(array $packages, string $target): Result
    {
        if (!Requirements::isYii22($target)) {
            return Result::skipped('bower-packages', 'vendor', 'Yii 2.0.x releases require the Bower packages');
        }

        $installed = [];
        $requiredBy = [];

        foreach ($packages as $package) {
            if (str_starts_with($package['name'], 'bower-asset/')) {
                $installed[] = "{$package['name']} {$package['version']}";
            }

            foreach (array_keys($package['require']) as $dependency) {
                if (self::isApplicationPackage($package['name']) && str_starts_with($dependency, 'bower-asset/')) {
                    $requiredBy[$package['name']] = $package['name'];
                }
            }
        }

        if ($installed === []) {
            return new Result('bower-packages', 'vendor', Status::Pass, 'none installed', 'no Bower package', 'none.');
        }

        $action = 'Yii 22.0 neither requires Bower packages nor registers @bower: move the asset bundles to NPM '
            . 'packages, then remove the Bower packages and Asset Packagist';
        $action .= $requiredBy === []
            ? '.'
            : ' once these packages no longer require them: ' . implode(', ', $requiredBy) . '.';

        return new Result(
            'bower-packages',
            'vendor',
            Status::Warning,
            implode(', ', $installed),
            'no Bower package needed by Yii 22.0',
            $action,
        );
    }

    /**
     * Returns the constraint that each installed Yii package needs for the target, with the `fix` keys `package`,
     * `constraint`, `development` (it belongs in `require-dev`) and `optional`.
     *
     * For a Yii 2.0.x target, only the framework is returned: Composer resolves its extensions with it.
     *
     * An extension without a branch for Yii 22.0 is left to {@see yii()}. The framework itself is information, because
     * requiring it is the switch; so is `yiisoft/yii2-jquery` when it is not installed, because only applications that
     * use the client scripts of Yii 2.0.x need it.
     *
     * @param list<array{name: string, version: string, require: array<string, string>}> $packages
     * @param list<string> $development Names of the packages that belong in `require-dev`.
     *
     * @return list<Result>
     */
    public static function companions(array $packages, string $target, array $development): array
    {
        $versions = self::versions($target);
        $framework = $versions[count($versions) - 1];
        $changes = self::framework($packages, $target, $framework);

        if (!Requirements::isYii22($target)) {
            return $changes !== []
                ? $changes
                : [Result::skipped('composer-companion', 'vendor', 'the 22.x branches of the extensions need Yii 22.0')];
        }

        $jqueryConstraint = Yii22Packages::JQUERY;
        $jquery = [
            new Result(
                'composer-companion',
                'yiisoft/yii2-jquery',
                Status::Info,
                'not installed',
                "yiisoft/yii2-jquery:$jqueryConstraint when the application uses the client scripts of Yii 2.0.x",
                'Yii 22.0 no longer ships the client scripts of the validators, ActiveForm, GridView and Captcha: to keep '
                . "them, require yiisoft/yii2-jquery:$jqueryConstraint and add \\yii\\jquery\\Bootstrap::class to the "
                . 'bootstrap of the web configuration.',
                self::fix('yiisoft/yii2-jquery', $jqueryConstraint, false, true),
            ),
        ];

        foreach ($packages as ['name' => $name, 'version' => $version, 'require' => $require]) {
            if ($name === 'yiisoft/yii2-jquery') {
                $jquery = [];
            }

            $constraint = Yii22Packages::COMPANIONS[$name] ?? null;
            $yii = $require['yiisoft/yii2'] ?? '*';
            $accepts = self::accepts($yii, $versions);

            if ($constraint === null || ($accepts && !self::matches($version, '<22.0.0-dev'))) {
                continue;
            }

            $changes[] = new Result(
                'composer-companion',
                $name,
                $accepts ? Status::Warning : Status::Fail,
                "$version, which requires yiisoft/yii2 $yii",
                "$name:$constraint",
                $accepts
                    ? "require $name:$constraint in the same Composer update as yiisoft/yii2:$framework: the installed "
                        . 'release accepts Yii 22.0, but only that branch is developed for it.'
                    : "require $name:$constraint in the same Composer update as yiisoft/yii2:$framework: the installed "
                        . 'release rejects Yii 22.0.',
                self::fix($name, $constraint, in_array($name, $development, true)),
            );
        }

        if ($changes === []) {
            $changes[] = new Result(
                'composer-companion',
                'vendor',
                Status::Pass,
                'no Yii package below its 22.x branch',
                'the 22.x branch of every installed Yii package',
                'none.',
            );
        }

        return [...$changes, ...$jquery];
    }

    /**
     * Returns the packages, root package included, whose constraint on a Yii 22.0 dependency excludes the range that
     * Yii 22.0 requires.
     *
     * @param list<array{name: string, version: string, require: array<string, string>}> $packages
     *
     * @return list<Result>
     */
    public static function dependencies(array $packages, string $target): array
    {
        if (!Requirements::isYii22($target)) {
            return [
                Result::skipped(
                    'composer-dependency',
                    'vendor',
                    'only the Yii 22.0 dependencies are checked; Composer reports Yii 2.0.x conflicts on update',
                ),
            ];
        }

        $parser = new VersionParser();
        $results = [];

        foreach ($packages as $package) {
            foreach (self::FRAMEWORK_22 as $dependency => $range) {
                $constraint = $package['require'][$dependency] ?? null;

                if ($constraint === null || $package['name'] === 'yiisoft/yii2') {
                    continue;
                }

                $observed = "{$package['name']} requires $dependency $constraint";

                try {
                    $compatible = $parser->parseConstraints($constraint)->matches($parser->parseConstraints($range));
                } catch (UnexpectedValueException) {
                    $results[] = self::unreadable('composer-dependency', $package['name'], $observed);

                    continue;
                }

                if (!$compatible) {
                    $results[] = new Result(
                        'composer-dependency',
                        $package['name'],
                        Status::Fail,
                        $observed,
                        "a constraint that allows $dependency $range",
                        "update or replace {$package['name']}, which conflicts with the $dependency $range that Yii "
                        . '22.0 requires.',
                    );
                }
            }
        }

        if ($results === []) {
            return [
                new Result(
                    'composer-dependency',
                    'vendor',
                    Status::Pass,
                    'no conflicting constraint',
                    'constraints that allow ' . self::ranges(),
                    'none.',
                ),
            ];
        }

        return $results;
    }

    /**
     * Returns the installed packages whose `yiisoft/yii2` constraint rejects the target.
     *
     * For a 22.x release target such as `22.0`, the branch version `22.0.x-dev` also satisfies, because the release
     * line is installed from that branch until the release exists.
     *
     * @param list<array{name: string, version: string, require: array<string, string>}> $packages
     *
     * @return list<Result>
     */
    public static function yii(array $packages, string $target): array
    {
        $versions = self::versions($target);
        $results = [];
        $accepting = 0;

        foreach ($packages as $package) {
            $constraint = $package['require']['yiisoft/yii2'] ?? null;

            if ($constraint === null || $package['name'] === 'yiisoft/yii2') {
                continue;
            }

            $observed = "{$package['name']} {$package['version']} requires yiisoft/yii2 $constraint";

            try {
                $satisfied = Semver::satisfiedBy($versions, $constraint) !== [];
            } catch (UnexpectedValueException) {
                $results[] = self::unreadable('composer-yii', $package['name'], $observed);

                continue;
            }

            if ($satisfied) {
                $accepting++;
            } else {
                $results[] = new Result(
                    'composer-yii',
                    $package['name'],
                    Status::Fail,
                    $observed,
                    'a constraint that accepts ' . implode(' or ', $versions),
                    "update {$package['name']} to a release that supports Yii $target, or remove it; "
                    . "composer why-not yiisoft/yii2 $target lists the conflicts.",
                );
            }
        }

        if ($results === []) {
            return [
                new Result(
                    'composer-yii',
                    'vendor',
                    Status::Pass,
                    sprintf('installed packages constraining yiisoft/yii2: %d', $accepting),
                    'constraints that accept ' . implode(' or ', $versions),
                    'none.',
                ),
            ];
        }

        return $results;
    }

    /**
     * Returns whether a `yiisoft/yii2` constraint accepts one of `$versions`; an unreadable one, which {@see yii()}
     * reports, does.
     *
     * @param non-empty-list<string> $versions
     */
    private static function accepts(string $constraint, array $versions): bool
    {
        try {
            return Semver::satisfiedBy($versions, $constraint) !== [];
        } catch (UnexpectedValueException) {
            return true;
        }
    }

    /**
     * @return array{package: string, constraint: string, development: bool, optional: bool}
     */
    private static function fix(string $package, string $constraint, bool $development, bool $optional = false): array
    {
        return [
            'package' => $package,
            'constraint' => $constraint,
            'development' => $development,
            'optional' => $optional,
        ];
    }

    /**
     * Returns the change of the framework itself, or nothing when the installed version reaches the target.
     *
     * @param list<array{name: string, version: string, require: array<string, string>}> $packages
     *
     * @return list<Result>
     */
    private static function framework(array $packages, string $target, string $constraint): array
    {
        foreach ($packages as ['name' => $name, 'version' => $version]) {
            if ($name === 'yiisoft/yii2' && !self::reaches($version, $target)) {
                return [
                    new Result(
                        'composer-companion',
                        $name,
                        Status::Info,
                        $version,
                        "$name:$constraint",
                        Requirements::isYii22($target)
                            ? 'the switch itself: require it in the same Composer update as the extensions of this check.'
                            : 'the switch itself: require it and update with all dependencies.',
                        self::fix($name, $constraint, false),
                    ),
                ];
            }
        }

        return [];
    }

    /**
     * Returns whether `$name` is neither the framework, whose Bower requirements Yii 22.0 drops, nor a Bower package.
     */
    private static function isApplicationPackage(string $name): bool
    {
        return $name !== 'yiisoft/yii2' && !str_starts_with($name, 'bower-asset/');
    }

    /**
     * Returns whether an installed version is in the range `$range`; a version without a number, such as `dev-master`,
     * is in none.
     */
    private static function matches(string $version, string $range): bool
    {
        try {
            return Semver::satisfies($version, $range);
        } catch (UnexpectedValueException) {
            return false;
        }
    }

    private static function ranges(): string
    {
        $ranges = [];

        foreach (self::FRAMEWORK_22 as $dependency => $range) {
            $ranges[] = "$dependency $range";
        }

        return implode(', ', $ranges);
    }

    /**
     * Returns whether the installed framework version `$version` is the target or later; one that leap does not support,
     * such as a fork, is not.
     */
    private static function reaches(string $version, string $target): bool
    {
        try {
            return YiiVersion::covers($target, $version);
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    private static function unreadable(string $check, string $package, string $observed): Result
    {
        return new Result(
            $check,
            $package,
            Status::Warning,
            $observed,
            'a constraint that Composer parses',
            'the constraint could not be parsed; check it with composer why-not.',
        );
    }

    /**
     * Returns the versions that stand for the target: the target itself and, for a 22.x release, its branch.
     *
     * @return non-empty-list<string>
     */
    private static function versions(string $target): array
    {
        $normalized = YiiVersion::normalize($target);

        if (YiiVersion::isYii22($normalized) && !str_contains($normalized, '-')) {
            return [$target, implode('.', array_slice(explode('.', $normalized), 0, 2)) . '.x-dev'];
        }

        return [$target];
    }
}

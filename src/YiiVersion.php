<?php

declare(strict_types=1);

namespace yii\leap;

use InvalidArgumentException;

use function array_pad;
use function explode;
use function implode;
use function preg_match;
use function sprintf;
use function strtolower;
use function version_compare;

/**
 * Parses the Yii versions that {@see LeapSetList::upTo()} and the detection rules accept, so both address releases in
 * the same way.
 */
final class YiiVersion
{
    /**
     * Returns whether the version `$version` reaches the release `$release`, as `upTo()` orders them.
     *
     * @param string $release Release of a change, such as `2.0.36` or `22.0`.
     * @param string $version Version that the application runs or upgrades to.
     *
     * @throws InvalidArgumentException if either version is not supported, as for {@see normalize()}.
     */
    public static function covers(string $release, string $version): bool
    {
        return version_compare(self::normalize($release), self::normalize($version), '<=');
    }

    /**
     * Returns whether `$normalized`, a result of {@see normalize()}, belongs to the Yii 22.x line.
     */
    public static function isYii22(string $normalized): bool
    {
        return version_compare($normalized, '22.0.0.0-dev', '>=');
    }

    /**
     * Returns `$yiiVersion` in a form that `version_compare()` orders as Composer does: a release gets four numeric
     * parts, its missing parts being `0`, and the wildcard of a branch becomes `9999999`, above every release.
     *
     * Accepts up to four numeric parts (`2.0.14.1`), an optional leading `v`, an optional `-dev`, `-alpha`, `-beta` or
     * `-RC` suffix, and branch versions such as `2.0.x-dev`, from the supported starting point `2.0.13` on the Yii
     * 2.0.x line and any version of the Yii 22.x line.
     *
     * @throws InvalidArgumentException if `$yiiVersion` is not a version string, is lower than `2.0.13`, or belongs to
     * neither the Yii 2.0.x line nor the Yii 22.x line.
     */
    public static function normalize(string $yiiVersion): string
    {
        $version = self::parse($yiiVersion);

        if (self::isYii22($version) && version_compare($version, '23.0.0.0-dev', '<')) {
            return $version;
        }

        if (version_compare($version, '2.0.13.0', '<')) {
            throw new InvalidArgumentException(
                sprintf(
                    'Expected a Yii version from the supported starting point "2.0.13", got "%s".',
                    $yiiVersion,
                ),
            );
        }

        if (version_compare($version, '2.1.0.0-dev', '>=')) {
            throw new InvalidArgumentException(
                sprintf(
                    'Expected a Yii 2.0.x or Yii 22.x version, got "%s".',
                    $yiiVersion,
                ),
            );
        }

        return $version;
    }

    /**
     * Returns `$yiiVersion` normalized for `version_compare()`, without checking the supported lines.
     *
     * @throws InvalidArgumentException if `$yiiVersion` is neither a release nor a branch version.
     */
    private static function parse(string $yiiVersion): string
    {
        if (
            preg_match(
                '/^v?(?<numbers>\d+(?:\.\d+){0,3})(?<suffix>-(?:dev|alpha\d*|beta\d*|rc\d*))?$/i',
                $yiiVersion,
                $matches,
            ) === 1
        ) {
            return implode(
                '.',
                array_pad(explode('.', $matches['numbers']), 4, '0')
            )
            . strtolower($matches['suffix'] ?? '');
        }

        if (preg_match('/^v?(?<numbers>\d+(?:\.\d+){0,2})\.[x*]-dev$/i', $yiiVersion, $matches) === 1) {
            return $matches['numbers'] . '.9999999-dev';
        }

        throw new InvalidArgumentException(
            sprintf(
                'Expected a Yii version such as "2.0.36", "2.0.14.1", "2.0.x-dev" or "22.0", got "%s".',
                $yiiVersion,
            ),
        );
    }
}

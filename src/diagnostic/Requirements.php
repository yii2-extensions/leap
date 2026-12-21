<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use yii\leap\YiiVersion;

use function array_pad;
use function count;
use function explode;
use function implode;
use function preg_match;
use function version_compare;

/**
 * Holds the environment requirements of each Yii release that the runtime diagnostic compares with.
 *
 * PHP floors come from `require.php` of `framework/composer.json` at the release tags (`>=5.4.0` from 2.0.13 to
 * 2.0.49, `>=7.3.0` from 2.0.50 to 2.0.53, `>=7.4.0` from 2.0.54, `>=8.3` on the 22.0 branch). Database minimums for
 * Yii 22.0 come from the table of its upgrade guide; for Yii 2.0.x from its DAO guide, which names a minimum only for
 * PostgreSQL, SQL Server and CUBRID. The Yii framework enforces none of the database minimums in code.
 */
final class Requirements
{
    /**
     * Newest released Yii 2.0.x version, which the Yii 22.0 upgrade guide asks applications to reach first.
     */
    public const string LATEST_2_0 = '2.0.56';

    /**
     * Database minimums stated by the Yii 22.0 upgrade guide, keyed by engine; CUBRID is no longer supported.
     */
    private const array DATABASE_22 = [
        'mariadb' => '10.6',
        'mssql' => '15.0',
        'mysql' => '8.0',
        'oci' => '12.1',
        'pgsql' => '14',
        'sqlite' => '3.35',
    ];

    /**
     * Database minimums stated by the Yii 2.0 DAO guide, keyed by engine.
     */
    private const array DATABASE_2_0 = ['cubrid' => '9.3', 'mssql' => '10.0', 'pgsql' => '8.4'];

    /**
     * Returns the minimum server version of the engine `$engine` for the target `$target`, or `null` when the target
     * states none.
     */
    public static function database(string $target, string $engine): string|null
    {
        $minimums = self::isYii22($target) ? self::DATABASE_22 : self::DATABASE_2_0;

        return $minimums[$engine] ?? null;
    }

    /**
     * Returns whether `$target` belongs to the Yii 22.x line.
     */
    public static function isYii22(string $target): bool
    {
        return YiiVersion::isYii22(YiiVersion::normalize($target));
    }

    /**
     * Returns whether the version at the start of `$observed` (`8.3.14`, `10.6.12-MariaDB`) is at least `$minimum`,
     * comparing missing parts as `0`; a string without a version never meets it.
     */
    public static function meets(string $observed, string $minimum): bool
    {
        if (preg_match('/^\d+(?:\.\d+)*/', $observed, $matches) !== 1) {
            return false;
        }

        $observedParts = explode('.', $matches[0]);

        return version_compare(
            implode('.', array_pad($observedParts, count(explode('.', $minimum)), '0')),
            $minimum,
            '>=',
        );
    }

    /**
     * Returns the minimum PHP version of the target `$target`.
     */
    public static function php(string $target): string
    {
        return match (true) {
            self::isYii22($target) => '8.3',
            YiiVersion::covers('2.0.54', $target) => '7.4',
            YiiVersion::covers('2.0.50', $target) => '7.3',
            default => '5.4',
        };
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use InvalidArgumentException;
use yii\leap\YiiVersion;

use function sprintf;

/**
 * Reports the deployment steps that a component needs when the upgrade crosses the release that changed it: the file
 * layout of `FileCache` with a key prefix (2.0.39), the lock names of `MysqlMutex` (2.0.47) and the lock keys of
 * `PgsqlMutex` (2.0.56, also on the 22.0 branch).
 */
final class DeploymentCheck
{
    /**
     * Returns whether the upgrade from `$current` to `$target` crosses `$release`; a current version below the
     * supported starting point counts as older than every release.
     */
    public static function crosses(string $release, string $current, string $target): bool
    {
        try {
            $reached = YiiVersion::covers($release, $current);
        } catch (InvalidArgumentException) {
            $reached = false;
        }

        return !$reached && YiiVersion::covers($release, $target);
    }

    /**
     * Returns the results for the `FileCache` components `$caches`.
     *
     * @param array<string, array{keyPrefix: string, directoryLevel: int}> $caches Component properties, by ID.
     *
     * @return list<Result>
     */
    public static function fileCache(string $current, string $target, array $caches): array
    {
        if ($caches === []) {
            return [Result::skipped('file-cache', 'components', 'no yii\caching\FileCache component')];
        }

        if (!self::crosses('2.0.39', $current, $target)) {
            return [Result::skipped('file-cache', 'components', 'the upgrade does not cross Yii 2.0.39')];
        }

        $results = [];

        foreach ($caches as $id => $cache) {
            $observed = sprintf("keyPrefix '%s', directoryLevel %d", $cache['keyPrefix'], $cache['directoryLevel']);

            $results[] = $cache['keyPrefix'] !== '' && $cache['directoryLevel'] > 0
                ? new Result(
                    'file-cache',
                    $id,
                    Status::Warning,
                    $observed,
                    'a cache flushed after the deployment',
                    "flush the cache after deploying (yii cache/flush $id): Yii 2.0.39 places prefixed keys in other "
                    . 'directories, so the old files are never read again.',
                )
                : new Result('file-cache', $id, Status::Pass, $observed, 'no key prefix, or no directory levels', 'none.');
        }

        return $results;
    }

    /**
     * Returns the results for the mutex components `$ids` of the class `$class`, whose lock identity changes in
     * `$release` as `$change` says.
     *
     * @param list<string> $ids
     *
     * @return list<Result>
     */
    public static function mutex(
        string $check,
        string $class,
        string $release,
        string $change,
        string $current,
        string $target,
        array $ids,
    ): array {
        if ($ids === []) {
            return [Result::skipped($check, 'components', "no $class component")];
        }

        if (!self::crosses($release, $current, $target)) {
            return [Result::skipped($check, 'components', "the upgrade does not cross Yii $release")];
        }

        $results = [];

        foreach ($ids as $id) {
            $results[] = new Result(
                $check,
                $id,
                Status::Warning,
                $class,
                'no worker of the old release holding locks',
                "Yii $release $change: stop the workers of the old release before starting those of the new one.",
            );
        }

        return $results;
    }
}

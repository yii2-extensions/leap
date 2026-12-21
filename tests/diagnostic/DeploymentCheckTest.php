<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\DeploymentCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;

/**
 * Unit tests for {@see DeploymentCheck}.
 */
final class DeploymentCheckTest extends TestCase
{
    public function testCrosses(): void
    {
        self::assertTrue(DeploymentCheck::crosses('2.0.39', '2.0.38', '2.0.39'), 'Step onto the release.');
        self::assertFalse(DeploymentCheck::crosses('2.0.39', '2.0.39', '2.0.40'), 'Already on the release.');
        self::assertFalse(DeploymentCheck::crosses('2.0.39', '2.0.30', '2.0.38'), 'Target below the release.');
        self::assertTrue(DeploymentCheck::crosses('2.0.56', '2.0.55', '22.0'), 'Yii 22.0 holds the 2.0.56 changes.');
        self::assertTrue(DeploymentCheck::crosses('2.0.39', '2.0.12', '2.0.40'), 'Unsupported current version counts as older.');
    }

    public function testFileCacheSkips(): void
    {
        self::assertEquals(
            [Result::skipped('file-cache', 'components', 'no yii\caching\FileCache component')],
            DeploymentCheck::fileCache('2.0.38', '22.0', []),
            'No component.',
        );
        self::assertEquals(
            [Result::skipped('file-cache', 'components', 'the upgrade does not cross Yii 2.0.39')],
            DeploymentCheck::fileCache('2.0.39', '22.0', ['cache' => ['keyPrefix' => 'app', 'directoryLevel' => 1]]),
            'Not crossed.',
        );
    }

    public function testFileCacheWithPrefixWarns(): void
    {
        self::assertEquals(
            [
                new Result(
                    'file-cache',
                    'cache',
                    Status::Warning,
                    "keyPrefix 'app', directoryLevel 1",
                    'a cache flushed after the deployment',
                    'flush the cache after deploying (yii cache/flush cache): Yii 2.0.39 places prefixed keys in other '
                    . 'directories, so the old files are never read again.',
                ),
                new Result(
                    'file-cache',
                    'flat',
                    Status::Pass,
                    "keyPrefix 'app', directoryLevel 0",
                    'no key prefix, or no directory levels',
                    'none.',
                ),
                new Result(
                    'file-cache',
                    'plain',
                    Status::Pass,
                    "keyPrefix '', directoryLevel 2",
                    'no key prefix, or no directory levels',
                    'none.',
                ),
            ],
            DeploymentCheck::fileCache(
                '2.0.38',
                '22.0',
                [
                    'cache' => ['keyPrefix' => 'app', 'directoryLevel' => 1],
                    'flat' => ['keyPrefix' => 'app', 'directoryLevel' => 0],
                    'plain' => ['keyPrefix' => '', 'directoryLevel' => 2],
                ],
            ),
            'Only prefixed caches with directory levels change layout.',
        );
    }

    public function testMutexSkips(): void
    {
        self::assertEquals(
            [Result::skipped('pgsql-mutex', 'components', 'no yii\mutex\PgsqlMutex component')],
            DeploymentCheck::mutex('pgsql-mutex', 'yii\mutex\PgsqlMutex', '2.0.56', 'x', '2.0.55', '22.0', []),
            'No component.',
        );
        self::assertEquals(
            [Result::skipped('pgsql-mutex', 'components', 'the upgrade does not cross Yii 2.0.56')],
            DeploymentCheck::mutex('pgsql-mutex', 'yii\mutex\PgsqlMutex', '2.0.56', 'x', '2.0.40', '2.0.55', ['mutex']),
            'Not crossed.',
        );
    }

    public function testMutexWarnsPerComponent(): void
    {
        self::assertEquals(
            [
                new Result(
                    'mysql-mutex',
                    'mutex',
                    Status::Warning,
                    'yii\mutex\MysqlMutex',
                    'no worker of the old release holding locks',
                    'Yii 2.0.47 changes the names: stop the workers of the old release before starting those of the new one.',
                ),
            ],
            DeploymentCheck::mutex('mysql-mutex', 'yii\mutex\MysqlMutex', '2.0.47', 'changes the names', '2.0.46', '2.0.47', ['mutex']),
            'Warning.',
        );
        self::assertCount(
            2,
            DeploymentCheck::mutex('mysql-mutex', 'yii\mutex\MysqlMutex', '2.0.47', 'x', '2.0.46', '2.0.47', ['a', 'b']),
            'One result per component.',
        );
    }
}

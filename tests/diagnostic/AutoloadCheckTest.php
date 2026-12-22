<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\AutoloadCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;

/**
 * Unit tests for {@see AutoloadCheck}.
 */
final class AutoloadCheckTest extends TestCase
{
    public function testAutoloadedClassesPass(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-autoload',
                    'composer.json',
                    Status::Pass,
                    'no class that only the Yii 2.0.x autoloader finds',
                    'Composer autoload rules for the application classes',
                    'none.',
                ),
            ],
            AutoloadCheck::run('22.0', []),
            'Pass.',
        );
    }

    public function testMissingRulesFail(): void
    {
        self::assertEquals(
            [
                self::missing('app\\', '', 2, 'app\A in A.php', 'add "app\\\\": "" to'),
                self::missing('common\\', 'src/common/', 1, 'common\C in src/common/C.php', 'add "common\\\\": "src/common/" to'),
            ],
            AutoloadCheck::run(
                '22.0',
                [
                    'app\\' => ['path' => '', 'classes' => ['A.php' => 'app\A', 'b/B.php' => 'app\b\B']],
                    'common\\' => ['path' => 'src/common/', 'classes' => ['src/common/C.php' => 'common\C']],
                ],
            ),
            'One failure per namespace, with the rule as composer.json writes it.',
        );
    }

    public function testSkippedFor2xAndWithoutAGeneratedAutoloader(): void
    {
        self::assertEquals(
            [Result::skipped('composer-autoload', 'composer.json', 'Yii 2.0.x autoloads classes through aliases')],
            AutoloadCheck::run('2.0.56', []),
            'Target.',
        );
        self::assertEquals(
            [Result::skipped('composer-autoload', 'composer.json', 'no vendor/composer/autoload_psr4.php')],
            AutoloadCheck::run('22.0', null),
            'Autoloader.',
        );
    }

    private static function missing(string $namespace, string $path, int $count, string $sample, string $rule): Result
    {
        return new Result(
            'composer-autoload',
            $namespace,
            Status::Fail,
            "classes that only the Yii 2.0.x autoloader finds: $count, such as $sample",
            "a Composer autoload rule for $namespace",
            "$rule autoload.psr-4 in composer.json and run composer dump-autoload: Yii 22.0 has no autoloader of its own, so "
            . 'these classes, controllers included, are not found.',
            ['namespace' => $namespace, 'path' => $path],
        );
    }
}

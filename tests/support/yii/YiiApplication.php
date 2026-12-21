<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\BaseYii;
use yii\console\Application;
use yii\db\Connection;

use function dirname;
use function is_array;

/**
 * Creates Yii console applications for the tests of the runtime diagnostic and the migrations.
 *
 * Loads the framework `Yii.php`, which Composer does not autoload on Yii 2.0.x; the test classes that use it run in
 * separate processes, so the global `Yii` class and its autoloader never reach the Rector and PHPStan tests.
 */
final class YiiApplication
{
    /**
     * Returns a console application with the configuration `$config` merged over an in-memory SQLite `db`.
     *
     * @param array<string, mixed> $config
     */
    public static function create(array $config = []): Application
    {
        require_once dirname(__DIR__, 3) . '/vendor/yiisoft/yii2/Yii.php';

        $components = $config['components'] ?? [];
        unset($config['components']);

        $app = new Application(
            [
                'id' => 'leap-test',
                'basePath' => dirname(__DIR__, 2),
                'vendorPath' => dirname(__DIR__, 3) . '/vendor',
                'components' => [
                    'db' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:'],
                    ...(is_array($components) ? $components : []),
                ],
                ...$config,
            ],
        );

        BaseYii::$app = $app;

        return $app;
    }
}

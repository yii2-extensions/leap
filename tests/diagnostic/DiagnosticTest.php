<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use Closure;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use stdClass;
use yii\BaseYii;
use yii\caching\DbCache;
use yii\caching\FileCache;
use yii\db\Connection;
use yii\db\Exception as DbException;
use yii\i18n\DbMessageSource;
use yii\i18n\PhpMessageSource;
use yii\leap\db\Reader;
use yii\leap\db\Statement;
use yii\leap\diagnostic\Diagnostic;
use yii\leap\diagnostic\Options;
use yii\leap\diagnostic\Report;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;
use yii\leap\tests\support\ListItem;
use yii\leap\tests\support\TemporaryApplication;
use yii\leap\tests\support\yii\FakeCatalog;
use yii\leap\tests\support\yii\PrefixedFileCache;
use yii\leap\tests\support\yii\YiiApplication;
use yii\log\DbTarget;
use yii\mutex\MysqlMutex;
use yii\mutex\PgsqlMutex;
use yii\rbac\DbManager;
use yii\web\AssetManager;
use yii\web\DbSession;
use yii\web\Session;

use function array_filter;
use function array_keys;
use function array_search;
use function array_slice;
use function array_values;
use function dirname;

use const DIRECTORY_SEPARATOR;
use const PHP_VERSION;

/**
 * Tests for {@see Diagnostic} on Yii 2.0.56 console applications with SQLite connections.
 *
 * Connections whose driver name is forced to `sqlsrv` or `mysql` take the SQL Server and MySQL paths; their catalog
 * is then held in memory ({@see FakeCatalog}). The SQL Server catalog itself is proven by the `mssql` group.
 */
#[RunTestsInSeparateProcesses]
final class DiagnosticTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/fixture';

    /**
     * Creates a cache; a component defined by this callable names no class, so the diagnostic does not inspect it.
     */
    public static function fileCache(): FileCache
    {
        return new FileCache();
    }

    public function testAliasesOf22Runtime(): void
    {
        $app = YiiApplication::create(['aliases' => ['@npm' => self::FIXTURES]]);
        $app->setAliases(['@bower' => null]);

        $report = (new Diagnostic($app, new Options(), null, '22.0.x-dev'))->run('22.0');

        self::assertSame(
            'set by the application to ' . self::FIXTURES . ', exists',
            self::first($report, 'alias-npm')->observed,
            'An alias other than the 22.0 default is the application one.',
        );
        self::assertSame('undefined', self::first($report, 'alias-bower')->observed, 'Yii 22.0 does not register @bower.');

        $app->setAliases(['@npm' => $app->getBasePath() . DIRECTORY_SEPARATOR . 'node_modules']);
        $default = (new Diagnostic($app, new Options(), null, '22.0.x-dev'))->run('22.0');

        self::assertSame(
            'Yii 22.0 default ' . $app->getBasePath() . DIRECTORY_SEPARATOR . 'node_modules, missing',
            self::first($default, 'alias-npm')->observed,
            'The 22.0 default of the running application.',
        );
        self::assertSame([], self::first($default, 'alias-npm')->fix, 'No alias to change.');

        $app->setAliases(['@npm' => null]);
        $undefined = (new Diagnostic($app, new Options(), null, '22.0.x-dev'))->run('22.0');

        self::assertSame(
            self::first($default, 'alias-npm')->observed,
            self::first($undefined, 'alias-npm')->observed,
            'An undefined alias falls back to the 22.0 default.',
        );
    }

    public function testAliasesWithFrameworkDefaults(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'assetManager' => [
                        'class' => AssetManager::class,
                        'bundles' => ['app\Bundle' => ['sourcePath' => '@bower/lib', 'js' => ['a.js']]],
                    ],
                ],
            ],
        );
        $vendor = $app->getVendorPath();

        $report = (new Diagnostic($app))->run('22.0');

        self::assertEquals(
            new Result(
                'alias-bower',
                '@bower',
                Status::Fail,
                "framework default $vendor" . DIRECTORY_SEPARATOR . 'bower; used by components.assetManager.bundles.app\Bundle.sourcePath',
                'no @bower path, or @bower set by the application',
                'replace the @bower/ paths with @npm/ paths, or set the @bower alias in the application configuration: '
                . 'Yii 22.0 no longer registers it.',
            ),
            self::first($report, 'alias-bower'),
            'The 2.0.x default disappears on Yii 22.0.',
        );
        self::assertSame(
            'Yii 22.0 default ' . $app->getBasePath() . DIRECTORY_SEPARATOR . 'node_modules, missing',
            self::first($report, 'alias-npm')->observed,
            'The 2.0.x @npm default becomes <basePath>/node_modules.',
        );

        $unsupported = (new Diagnostic($app, new Options(), null, '2.0.12'))->run('22.0');

        self::assertSame(
            self::first($report, 'alias-npm')->observed,
            self::first($unsupported, 'alias-npm')->observed,
            'A version below the supported start counts as Yii 2.0.x.',
        );
    }

    public function testBowerAliasSetByTheApplication(): void
    {
        $app = YiiApplication::create(['aliases' => ['@bower' => '@vendor/bower-asset']]);
        $vendor = $app->getVendorPath();

        $report = (new Diagnostic($app))->run('22.0');

        self::assertSame(
            "set by the application to $vendor/bower-asset",
            self::first($report, 'alias-bower')->observed,
            'An alias other than the 2.0.x default is the application one.',
        );

        $app->setAliases(['@bower' => $vendor . DIRECTORY_SEPARATOR . 'bower']);
        $on22 = (new Diagnostic($app, new Options(), null, '22.0.x-dev'))->run('22.0');

        self::assertSame(
            "set by the application to $vendor" . DIRECTORY_SEPARATOR . 'bower',
            self::first($on22, 'alias-bower')->observed,
            'Yii 22.0 registers no @bower, so any value comes from the application.',
        );
    }

    public function testCatalogFailuresStayInTheReport(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'mssql' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'sqlsrv'],
                    'mysql' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'mysql'],
                    'session' => ['class' => DbSession::class, 'db' => 'mssql'],
                    'authManager' => ['class' => DbManager::class, 'db' => 'mssql'],
                    'dbCache' => ['class' => DbCache::class, 'db' => 'mysql'],
                ],
            ],
        );
        $failing = new class implements Reader {
            public function rows(Statement $statement): array
            {
                throw new DbException('secret host', [], '08001');
            }
        };

        $report = (new Diagnostic($app, new Options(), static fn(Connection $db): Reader => $failing))->run('22.0');
        $expected = static fn(string $check, string $subject): Result => new Result(
            $check,
            $subject,
            Status::Fail,
            'check failed (yii\db\Exception, code 08001)',
            'a reachable database and a resolvable component',
            'fix the connection or the component configuration and run the diagnostic again.',
        );

        self::assertEquals([$expected('mssql-session', 'session')], self::results($report, 'mssql-session'), 'Session.');
        self::assertEquals([$expected('mssql-rbac', 'authManager')], self::results($report, 'mssql-rbac'), 'RBAC.');
        self::assertEquals([$expected('mysql-charset', 'tables')], self::results($report, 'mysql-charset'), 'Charset.');
        self::assertSame('php', ListItem::at($report->results, 0)->check, 'Earlier results are kept.');
        self::assertNotSame([], self::results($report, 'pgsql-mutex'), 'Later checks still run.');
        self::assertStringNotContainsString('secret', $report->json(), 'Exception messages are not printed.');
    }

    public function testComposerMetadataMissing(): void
    {
        $app = YiiApplication::create(['vendorPath' => self::FIXTURES . '/empty/packages']);

        $report = (new Diagnostic($app))->run('22.0');

        self::assertEquals(
            Result::skipped('composer-yii', 'vendor', 'no vendor/composer/installed.json'),
            self::first($report, 'composer-yii'),
            'Skipped.',
        );
        self::assertSame([], self::results($report, 'bower-packages'), 'No package result.');
        self::assertSame(Status::Skipped, self::first($report, 'composer-platform')->status, 'No root composer.json.');
    }

    public function testComposerMetadataOfTheVendorPath(): void
    {
        $app = YiiApplication::create(['vendorPath' => self::FIXTURES . '/composer2/packages']);

        $report = (new Diagnostic($app))->run('22.0');

        self::assertSame(Status::Fail, self::first($report, 'composer-platform')->status, 'Platform 7.4.33 is below 8.3.');
        self::assertSame(
            ['vendor/widget', 'vendor/legacy'],
            array_keys(self::statuses(self::results($report, 'composer-yii'))),
            'Every installed package that rejects 22.0.',
        );
        self::assertSame(
            ['vendor/logger-one', 'vendor/logger-two', 'app/root'],
            array_keys(self::statuses(self::results($report, 'composer-dependency'))),
            'Installed packages, then the root package.',
        );
        self::assertSame(Status::Pass, self::first($report, 'bower-packages')->status, 'No Bower package installed.');
        self::assertTrue($report->failed(), 'A failure fails the report.');
    }

    public function testConnectionComponentFailureStaysInTheReport(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'broken' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'secretOption' => 1],
                    'other' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:'],
                ],
            ],
        );

        $report = (new Diagnostic($app))->run('22.0');
        $databases = self::results($report, 'database');

        self::assertEquals(
            new Result(
                'database',
                'broken',
                Status::Fail,
                'check failed (yii\\base\\UnknownPropertyException, code 0)',
                'a reachable database and a resolvable component',
                'fix the connection or the component configuration and run the diagnostic again.',
            ),
            ListItem::at($databases, 0),
            'The failed component is reported by its ID.',
        );
        self::assertSame(
            ['broken' => Status::Fail, 'db' => Status::Pass, 'other' => Status::Pass],
            self::statuses($databases),
            'The other connections are still checked, before and after the failed one.',
        );
        self::assertSame(3, array_search(ListItem::at($databases, 0), $report->results, true), 'After the Yii check.');
        self::assertSame('php', ListItem::at($report->results, 0)->check, 'Earlier results are kept.');
        self::assertNotSame([], self::results($report, 'pgsql-mutex'), 'Later checks still run.');
        self::assertStringNotContainsString('secretOption', $report->json(), 'Exception messages are not printed.');
    }

    public function testDatabasePoolsAndFailures(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'db' => [
                        'class' => Connection::class,
                        'masters' => [['dsn' => 'sqlite::memory:'], 'invalid'],
                        'slaves' => [[], ['class' => stdClass::class, 'dsn' => 'sqlite::memory:']],
                        'slaveConfig' => ['dsn' => 'sqlite::memory:'],
                    ],
                    'broken' => ['class' => Connection::class, 'dsn' => 'sqlite:/nonexistent/leap/db.sqlite'],
                ],
            ],
        );

        $results = self::results((new Diagnostic($app))->run('22.0'), 'database');

        self::assertSame(
            ['db (master 1)', 'db (master 2)', 'db (slave 1)', 'db (slave 2)', 'broken'],
            [ListItem::at($results, 0)->subject, ListItem::at($results, 1)->subject, ListItem::at($results, 2)->subject, ListItem::at($results, 3)->subject, ListItem::at($results, 4)->subject],
            'Each pool member is one result; the main DSN is not probed when masters are configured.',
        );
        self::assertSame(Status::Pass, ListItem::at($results, 0)->status, 'Master.');
        self::assertSame(Status::Pass, ListItem::at($results, 2)->status, 'Slave configured through the shared configuration.');
        self::assertSame(
            'connection failed (Exception, code 0)',
            ListItem::at($results, 1)->observed,
            'An invalid pool member is reported without its configuration.',
        );
        self::assertSame(Status::Fail, ListItem::at($results, 3)->status, 'A pool member of another class.');
        self::assertSame('connection failed (yii\db\Exception, code 14)', ListItem::at($results, 4)->observed, 'No DSN in the result.');
        self::assertSame(
            'check the connection configuration; the server version could not be read.',
            ListItem::at($results, 1)->action,
            'Action.',
        );
        self::assertSame(Status::Fail, ListItem::at($results, 1)->status, 'A wrong configuration fails.');
        self::assertSame(Status::Warning, ListItem::at($results, 4)->status, 'A server that does not answer is not verified.');
    }

    public function testDatabaseThatCannotBeOpenedNamesItsDriver(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'db' => ['class' => Connection::class, 'dsn' => 'CUBRID:host=localhost;dbname=leap'],
                    'alias' => ['class' => Connection::class, 'dsn' => 'leap'],
                    'empty' => ['class' => Connection::class],
                ],
            ],
        );

        $results = self::results((new Diagnostic($app))->run('22.0'), 'database');

        self::assertSame(
            ['db' => Status::Fail, 'alias' => Status::Warning, 'empty' => Status::Fail],
            self::statuses($results),
            'CUBRID is removed, and a connection without DSN is a wrong configuration.',
        );
        self::assertSame('CUBRID, connection failed (yii\db\Exception, code 0)', ListItem::at($results, 0)->observed, 'Observed.');
    }

    public function testDatabaseWithoutConnection(): void
    {
        $app = YiiApplication::create();
        $app->set('db', null);

        $report = (new Diagnostic($app))->run('22.0');

        self::assertEquals(
            Result::skipped('database', 'components', 'no yii\db\Connection component'),
            self::first($report, 'database'),
            'Skipped.',
        );
    }

    public function testDeploymentComponentsFromDefinitions(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'cache' => ['class' => FileCache::class, 'keyPrefix' => 'app'],
                    'flat' => ['__class' => FileCache::class, 'keyPrefix' => 'app', 'directoryLevel' => 0],
                    'plain' => FileCache::class,
                    'stub' => PrefixedFileCache::class,
                    'unset' => ['class' => FileCache::class, 'keyPrefix' => null, 'directoryLevel' => null],
                    'lock' => ['class' => MysqlMutex::class],
                    'lock2' => MysqlMutex::class,
                    'pglock' => PgsqlMutex::class,
                    'pglock2' => ['class' => PgsqlMutex::class],
                    'both' => ['class' => FileCache::class, '__class' => PrefixedFileCache::class],
                    'callable' => [self::class, 'fileCache'],
                    'factory' => static fn(): FileCache => new FileCache(),
                ],
            ],
        );
        $live = new FileCache(['cachePath' => self::FIXTURES, 'keyPrefix' => 'live', 'directoryLevel' => 3]);
        $app->set('live', $live);

        $report = (new Diagnostic($app, new Options(), null, '2.0.30'))->run('22.0');
        $caches = self::results($report, 'file-cache');

        self::assertSame(
            ['cache', 'flat', 'plain', 'stub', 'unset', 'both', 'live'],
            array_keys(self::statuses($caches)),
            'Closures are not inspected.',
        );
        self::assertSame("keyPrefix 'stub', directoryLevel 2", ListItem::at($caches, 3)->observed, 'Defaults of the named class.');
        self::assertSame("keyPrefix '', directoryLevel 0", ListItem::at($caches, 4)->observed, "'null' values disable the layout change.");
        self::assertSame("keyPrefix 'app', directoryLevel 1", ListItem::at($caches, 0)->observed, 'Class defaults fill the definition.');
        self::assertSame("keyPrefix 'app', directoryLevel 0", ListItem::at($caches, 1)->observed, 'Definition values win.');
        self::assertSame("keyPrefix '', directoryLevel 1", ListItem::at($caches, 2)->observed, 'A class name uses the defaults.');
        self::assertSame("keyPrefix 'live', directoryLevel 3", ListItem::at($caches, 6)->observed, 'An instance is read directly.');
        self::assertSame("keyPrefix 'stub', directoryLevel 2", ListItem::at($caches, 5)->observed, 'The __class item names the class.');
        self::assertSame(['lock', 'lock2'], array_keys(self::statuses(self::results($report, 'mysql-mutex'))), 'MySQL mutexes.');
        self::assertSame(['pglock', 'pglock2'], array_keys(self::statuses(self::results($report, 'pgsql-mutex'))), 'PostgreSQL mutexes.');
        self::assertFalse($app->has('cache', true), 'Definitions are read without instantiating the component.');
    }

    public function testMissingConfigurationSkipsTheChecksOfTheApplication(): void
    {
        $root = TemporaryApplication::create(
            [
                'composer.json' => '{}',
                'common/models/User.php' => '<?php namespace common\models; use yii\web\JqueryAsset; class User {}',
                'common/models/Other.php' => '<?php namespace elsewhere\models; class Other {}',
                'vendor/composer/autoload_psr4.php' => '<?php return [];',
                'vendor/composer/installed.json' => '{"packages": []}',
            ],
        );

        try {
            $app = YiiApplication::create(['basePath' => $root, 'vendorPath' => "$root/vendor"]);
            $report = (new Diagnostic($app, new Options(session: 'web', authManager: 'acl'), null, null, 'config/console.php'))->run('22.0');
            $configured = (new Diagnostic($app))->run('22.0');
        } finally {
            TemporaryApplication::remove($root);
        }

        $skipped = [];

        foreach ($report->results as $result) {
            if ($result->status === Status::Skipped) {
                $skipped[$result->check] = $result->subject;
                self::assertSame(
                    "the console configuration 'config/console.php' does not exist; name one with --config=<file>",
                    $result->action,
                    'Reason.',
                );
            }
        }

        self::assertSame(
            [
                'database' => 'components',
                'mssql-session' => 'web',
                'mssql-rbac' => 'acl',
                'mysql-charset' => 'tables',
                'alias-bower' => '@bower',
                'alias-npm' => '@npm',
                'file-cache' => 'components',
                'mysql-mutex' => 'components',
                'pgsql-mutex' => 'components',
            ],
            $skipped,
            'Checks that need the components or aliases.',
        );
        self::assertSame(self::checks($configured), self::checks($report), 'The order does not change.');
        self::assertFalse($report->application, 'The report says so.');
        self::assertTrue($configured->application, 'With a configuration.');
        self::assertSame(
            [['namespace' => 'common\\', 'path' => 'common/']],
            [self::first($report, 'composer-autoload')->fix],
            'An alias is assumed for the directory.',
        );
        self::assertCount(1, self::results($report, 'composer-autoload'), 'Only for classes in the directory of their namespace.');
        self::assertSame(Status::Pass, self::first($configured, 'composer-autoload')->status, 'The configured aliases decide.');
        self::assertSame('jquery', self::first($report, 'npm-packages')->subject, 'The sources are read.');
    }

    public function testMssqlChecksReadTheCatalogOfTheComponents(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'mssql' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'sqlsrv', 'tablePrefix' => 'x_'],
                    'session' => ['class' => DbSession::class, 'db' => 'mssql'],
                    'authManager' => ['class' => DbManager::class, 'db' => 'mssql'],
                ],
            ],
        );
        $catalog = new FakeCatalog(
            tables: ['[x_session]' => ['dbo', 'x_session'], '[x_auth_item]' => ['dbo', 'x_auth_item']],
            columns: ['[dbo].[x_session]' => [['name' => 'data', 'type_name' => 'nvarchar', 'max_length' => '-1', 'is_nullable' => '1']]],
            triggers: [['schema_name' => 'dbo', 'name' => 'trigger_auth_item_child', 'is_instead_of_trigger' => '1']],
        );

        $report = (new Diagnostic($app, new Options(), self::factory($catalog)))->run('22.0');

        self::assertSame('[dbo].[x_session].[data]', self::first($report, 'mssql-session')->subject, 'Session table of the component.');
        self::assertSame(Status::Fail, self::first($report, 'mssql-session')->status, 'Character column.');
        self::assertSame(
            ['x_auth_item_child', 'x_auth_assignment', 'x_auth_rule', '[dbo].[trigger_auth_item_child]'],
            array_slice(array_keys(self::statuses(self::results($report, 'mssql-rbac'))), 0, 4),
            'Prefixed tables of the DbManager.',
        );
    }

    public function testMssqlChecksSkipOtherDriversAndTargets(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'session' => ['class' => DbSession::class],
                    'authManager' => ['class' => DbManager::class],
                ],
            ],
        );

        $report = (new Diagnostic($app))->run('22.0');

        self::assertEquals(
            Result::skipped('mssql-session', '{{%session}}', "the session connection uses the 'sqlite' driver, not SQL Server"),
            self::first($report, 'mssql-session'),
            'Session on SQLite.',
        );
        self::assertEquals(
            Result::skipped('mssql-rbac', 'authManager', "the DbManager connection uses the 'sqlite' driver, not SQL Server"),
            self::first($report, 'mssql-rbac'),
            'RBAC on SQLite.',
        );

        $old = (new Diagnostic($app))->run('2.0.55');

        self::assertEquals(
            Result::skipped('mssql-session', 'session', 'the session column change belongs to Yii 22.0'),
            self::first($old, 'mssql-session'),
            'Session for a 2.0.x target.',
        );
        self::assertEquals(
            Result::skipped('mssql-rbac', 'authManager', 'the RBAC schema change belongs to Yii 22.0'),
            self::first($old, 'mssql-rbac'),
            'RBAC for a 2.0.x target.',
        );
        self::assertEquals(
            Result::skipped('mysql-charset', 'tables', 'the charset change belongs to Yii 22.0'),
            self::first($old, 'mysql-charset'),
            'Charset for a 2.0.x target.',
        );
    }

    public function testMssqlChecksWithoutComponents(): void
    {
        $app = YiiApplication::create(['components' => ['session' => ['class' => Session::class]]]);

        $report = (new Diagnostic($app, new Options(session: 'session', authManager: 'acl')))->run('22.0');

        self::assertEquals(
            Result::skipped(
                'mssql-session',
                'session',
                "the application has no yii\\web\\DbSession component 'session'; pass --sessionTable when only the web "
                . 'application configures it',
            ),
            self::first($report, 'mssql-session'),
            'Session component of another class.',
        );
        self::assertEquals(
            Result::skipped('mssql-rbac', 'acl', "the application has no yii\\rbac\\DbManager component 'acl'"),
            self::first($report, 'mssql-rbac'),
            'Missing DbManager.',
        );
    }

    public function testMssqlSessionTableOption(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'web' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'dblib'],
                    'session' => ['class' => DbSession::class],
                ],
            ],
        );
        $catalog = new FakeCatalog(
            tables: ['[web].[sessions]' => ['web', 'sessions']],
            columns: ['[web].[sessions]' => [['name' => 'data', 'type_name' => 'varbinary', 'max_length' => '-1', 'is_nullable' => '1']]],
        );

        $report = (new Diagnostic($app, new Options(sessionTable: 'web.sessions', sessionDb: 'web'), self::factory($catalog)))->run('22.0');

        self::assertSame(Status::Pass, self::first($report, 'mssql-session')->status, 'The given table on the given connection.');

        $missing = (new Diagnostic($app, new Options(sessionTable: 'web.sessions', sessionDb: 'session')))->run('22.0');

        self::assertEquals(
            Result::skipped('mssql-session', 'web.sessions', "the component 'session' is not a yii\\db\\Connection"),
            self::first($missing, 'mssql-session'),
            'The connection option must name a connection.',
        );

        $absent = (new Diagnostic($app, new Options(sessionTable: 'web.sessions', sessionDb: 'none')))->run('22.0');

        self::assertSame(Status::Skipped, self::first($absent, 'mssql-session')->status, 'Unknown connection ID.');
    }

    public function testMysqlCharsetOfEveryComponentOfAClass(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'mysql' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'mysql'],
                    'pageCache' => ['class' => DbCache::class, 'db' => 'mysql', 'cacheTable' => 'page_cache'],
                    'dataCache' => ['class' => DbCache::class, 'db' => 'mysql', 'cacheTable' => 'data_cache'],
                ],
            ],
        );
        $catalog = new FakeCatalog(collations: ['page_cache' => 'utf8mb4_bin', 'data_cache' => 'utf8mb4_bin']);

        $results = self::results((new Diagnostic($app, new Options(), self::factory($catalog)))->run('22.0'), 'mysql-charset');

        self::assertSame(
            ['cache table page_cache (mysql)' => Status::Pass, 'cache table data_cache (mysql)' => Status::Pass],
            self::statuses($results),
            'Both cache components are checked.',
        );
    }

    public function testMysqlCharsetOfTheFrameworkTables(): void
    {
        $app = YiiApplication::create(
            [
                'components' => [
                    'mysql' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'mysql'],
                    'dbCache' => ['class' => DbCache::class, 'db' => 'mysql'],
                    'session' => ['class' => DbSession::class, 'db' => 'mysql'],
                    'authManager' => ['class' => DbManager::class, 'db' => 'mysql'],
                    'i18n' => [
                        'translations' => [
                            'app*' => ['class' => DbMessageSource::class, 'db' => 'mysql'],
                            'yii' => ['class' => PhpMessageSource::class],
                        ],
                    ],
                    'log' => [
                        'targets' => [
                            ['class' => DbTarget::class, 'db' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'mysqli', 'charset' => 'utf8']],
                        ],
                    ],
                ],
            ],
        );
        $catalog = new FakeCatalog(collations: ['session' => 'utf8_unicode_ci', 'cache' => 'utf8mb4_0900_ai_ci', 'log' => 'utf8mb3_general_ci']);

        $results = self::results((new Diagnostic($app, new Options(), self::factory($catalog)))->run('22.0'), 'mysql-charset');

        self::assertSame(
            [
                'cache table cache (mysql)' => Status::Pass,
                'session table session (mysql)' => Status::Info,
                'RBAC table auth_item (mysql)' => Status::Skipped,
                'RBAC table auth_item_child (mysql)' => Status::Skipped,
                'RBAC table auth_assignment (mysql)' => Status::Skipped,
                'RBAC table auth_rule (mysql)' => Status::Skipped,
                'message source table source_message (mysql)' => Status::Skipped,
                'message table message (mysql)' => Status::Skipped,
                'log table log (connection)' => Status::Pass,
            ],
            self::statuses($results),
            'Every framework table of a MySQL connection, by connection.',
        );
    }

    public function testMysqlCharsetWithoutMysqlTables(): void
    {
        $report = (new Diagnostic(YiiApplication::create(['components' => ['cache' => ['class' => DbCache::class]]])))->run('22.0');

        self::assertEquals(
            Result::skipped('mysql-charset', 'tables', 'no framework table on a MySQL or MariaDB connection'),
            self::first($report, 'mysql-charset'),
            'Skipped.',
        );
    }

    public function testRunStartsWithTheRuntimeChecks(): void
    {
        $report = (new Diagnostic(YiiApplication::create()))->run('22.0');

        self::assertSame('22.0', $report->target, 'Target.');
        self::assertSame(BaseYii::getVersion(), $report->yiiVersion, 'Running Yii version by default.');
        self::assertSame('PHP ' . PHP_VERSION, ListItem::at($report->results, 0)->observed, 'Running PHP version.');
        self::assertSame('composer-platform', ListItem::at($report->results, 1)->check, 'Platform second.');
        self::assertSame('yii', ListItem::at($report->results, 2)->check, 'Yii version third.');
        self::assertSame(
            ['php', 'composer-platform', 'yii', 'database', 'mssql-session', 'mssql-rbac', 'mysql-charset', 'composer-yii', 'composer-dependency', 'bower-packages', 'composer-companion', 'composer-companion', 'composer-autoload', 'alias-bower', 'alias-npm', 'npm-packages', 'file-cache', 'mysql-mutex', 'pgsql-mutex'],
            self::checks($report),
            'Check order.',
        );
        self::assertSame(dirname(__DIR__, 2) . '/vendor', YiiApplication::create()->getVendorPath(), 'The package vendor path.');
    }

    public function testSourcesOfTheApplication(): void
    {
        $root = TemporaryApplication::create(
            [
                'composer.json' => '{"require-dev": {"yiisoft/yii2-gii": "~2.2.0"}}',
                'controllers/SiteController.php' => '<?php namespace app\controllers; use yii\widgets\MaskedInput; use yii\widgets\Pjax; class SiteController {}',
                'other/A.php' => '<?php namespace other; class A {}',
                'node_modules/jquery/dist/jquery.js' => '',
                'vendor/composer/autoload_psr4.php' => '<?php return [];',
                'vendor/composer/installed.json' => '{"packages": [{"name": "yiisoft/yii2-gii", "version": "2.2.7", '
                    . '"require": {"yiisoft/yii2": "~2.0.46"}}]}',
            ],
        );

        try {
            $app = YiiApplication::create(['basePath' => $root, 'vendorPath' => "$root/vendor", 'aliases' => ['@other' => "$root/other"]]);
            $report = (new Diagnostic($app))->run('22.0');
            $app->setAliases(['@npm' => '@vendor/npm-asset']);
            $elsewhere = (new Diagnostic($app))->run('22.0');
            $app->setAliases(['@npm' => "$root/node_modules"]);
            TemporaryApplication::remove("$root/node_modules");
            $installDirectory = (new Diagnostic($app))->run('22.0');
        } finally {
            TemporaryApplication::remove($root);
        }

        self::assertSame(
            ['alias' => '@npm', 'path' => 'node_modules'],
            self::first($elsewhere, 'alias-npm')->fix,
            'The directory of npm install.',
        );
        self::assertSame(Status::Warning, self::first($installDirectory, 'alias-npm')->status, 'Packages not installed.');
        self::assertSame([], self::first($installDirectory, 'alias-npm')->fix, 'The alias is right.');
        self::assertSame(
            ['app\\' => Status::Fail, 'other\\' => Status::Fail],
            self::statuses(self::results($report, 'composer-autoload')),
            'Every namespace.',
        );
        self::assertSame(
            ['namespace' => 'app\\', 'path' => ''],
            self::first($report, 'composer-autoload')->fix,
            'The rule of the application namespace.',
        );
        self::assertSame(
            ['package' => 'yiisoft/yii2-gii', 'constraint' => '22.x-dev', 'development' => true, 'optional' => false],
            self::first($report, 'composer-companion')->fix,
            'The section of the root composer.json is kept.',
        );
        self::assertSame(
            ['inputmask' => Status::Warning, 'yii2-pjax' => Status::Warning],
            self::statuses(self::results($report, 'npm-packages')),
            'Only the packages that are not in the Yii 22.0 default directory.',
        );
    }

    /**
     * @return list<string>
     */
    private static function checks(Report $report): array
    {
        $checks = [];

        foreach ($report->results as $result) {
            $checks[] = $result->check;
        }

        return $checks;
    }

    /**
     * @return Closure(Connection): Reader
     */
    private static function factory(FakeCatalog $catalog): Closure
    {
        return static fn(Connection $db): Reader => $catalog;
    }

    private static function first(Report $report, string $check): Result
    {
        $results = self::results($report, $check);
        self::assertNotSame([], $results, "A result of '$check' must exist.");

        return ListItem::at($results, 0);
    }

    /**
     * @return list<Result>
     */
    private static function results(Report $report, string $check): array
    {
        return array_values(array_filter($report->results, static fn(Result $result): bool => $result->check === $check));
    }

    /**
     * @param list<Result> $results
     *
     * @return array<string, Status>
     */
    private static function statuses(array $results): array
    {
        $statuses = [];

        foreach ($results as $result) {
            $statuses[$result->subject] = $result->status;
        }

        return $statuses;
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use Closure;
use Exception;
use PDO;
use ReflectionClass;
use yii\base\Application;
use yii\BaseYii;
use yii\caching\DbCache;
use yii\caching\FileCache;
use yii\db\Connection;
use yii\db\Exception as DbException;
use yii\di\Instance;
use yii\i18n\DbMessageSource;
use yii\leap\db\ConnectionReader;
use yii\leap\db\Reader;
use yii\leap\db\Row;
use yii\leap\migration\MssqlUpgrade;
use yii\leap\mssql\Inspector;
use yii\leap\mssql\RbacTableNames;
use yii\leap\YiiVersion;
use yii\log\DbTarget;
use yii\mutex\MysqlMutex;
use yii\mutex\PgsqlMutex;
use yii\rbac\DbManager;
use yii\web\DbSession;

use function array_keys;
use function array_merge;
use function array_search;
use function dirname;
use function in_array;
use function is_a;
use function is_array;
use function is_dir;
use function is_int;
use function is_object;
use function is_string;
use function spl_object_id;
use function sprintf;
use function str_starts_with;
use function strstr;
use function strtolower;

use const DIRECTORY_SEPARATOR;
use const PHP_VERSION;

/**
 * Collects the runtime facts of a running Yii application and runs every diagnostic check for a target release.
 *
 * It only reads: it opens the configured database connections and queries their catalogs, reads the Composer metadata
 * and the tokens of the application sources, and checks directories. Components are instantiated only when their definition names a class the checks need (a
 * database connection, `DbSession`, `DbManager`, `DbCache`, `DbMessageSource`); `FileCache` and mutex components are
 * read from their definitions, because instantiating them can create directories or open connections. Credentials and
 * DSNs are never part of a result.
 */
final readonly class Diagnostic
{
    private string $currentVersion;

    /**
     * @var Closure(Connection): Reader
     */
    private Closure $readerFactory;

    /**
     * @param Application $app Application to inspect.
     * @param Options $options Components and tables to inspect.
     * @param Closure(Connection): Reader|null $readerFactory Creates the catalog reader of a connection; defaults to
     * {@see ConnectionReader}.
     * @param string|null $currentVersion Yii version the application runs; defaults to `Yii::getVersion()`.
     * @param string|null $missingConfiguration Console configuration that does not exist, so `$app` holds no component
     * or alias of the application and the checks that need them are skipped; `null` for the configured application.
     */
    public function __construct(
        private Application $app,
        private Options $options = new Options(),
        Closure|null $readerFactory = null,
        string|null $currentVersion = null,
        private string|null $missingConfiguration = null,
    ) {
        $this->currentVersion = $currentVersion ?? BaseYii::getVersion();
        $this->readerFactory = $readerFactory ?? static fn(Connection $db): Reader => new ConnectionReader($db);
    }

    /**
     * Runs every check for the target `$target`, which must be a version that {@see YiiVersion::normalize()} accepts.
     */
    public function run(string $target): Report
    {
        $current = $this->currentVersion;
        $root = ComposerMetadata::root($this->app->getVendorPath());
        $packages = ComposerMetadata::installed($this->app->getVendorPath());

        $results = [
            PhpCheck::run(PHP_VERSION, $target),
            PhpCheck::platform($root['platform'] ?? null, $root !== null, $target),
            YiiCheck::run($current, $target),
            ...$this->configured(
                [
                    'database' => 'components',
                    'mssql-session' => $this->options->session,
                    'mssql-rbac' => $this->options->authManager,
                    'mysql-charset' => 'tables',
                ],
                fn(): array => $this->storage($target),
            ),
        ];

        if ($packages === null) {
            $results[] = Result::skipped('composer-yii', 'vendor', 'no vendor/composer/installed.json');
        } else {
            $withRoot = $root === null ? $packages : [...$packages, $root['package']];
            $results = [
                ...$results,
                ...PackageCheck::yii($packages, $target),
                ...PackageCheck::dependencies($withRoot, $target),
                PackageCheck::bower($packages, $target),
                ...PackageCheck::companions(
                    $packages,
                    $target,
                    ComposerMetadata::development($this->app->getVendorPath()),
                ),
            ];
        }

        $sources = new ApplicationSources($this->app->getVendorPath());

        return new Report(
            $target,
            $current,
            [
                ...$results,
                ...AutoloadCheck::run($target, $sources->aliasNamespaces($this->missingConfiguration !== null)),
                ...$this->assets($current, $target, $sources),
                ...$this->configured(
                    ['file-cache' => 'components', 'mysql-mutex' => 'components', 'pgsql-mutex' => 'components'],
                    fn(): array => $this->deployment($current, $target),
                ),
            ],
            $this->missingConfiguration === null,
        );
    }

    /**
     * Returns the results of the asset aliases and the NPM packages.
     *
     * @return list<Result>
     */
    private function assets(string $current, string $target, ApplicationSources $sources): array
    {
        $vendor = $this->app->getVendorPath();
        $base = $this->app->getBasePath();

        try {
            $on22 = YiiVersion::isYii22(YiiVersion::normalize($current));
        } catch (Exception) {
            $on22 = false;
        }

        $npm = BaseYii::getAlias('@npm', false);
        $npmDefault = $on22 ? $base . DIRECTORY_SEPARATOR . 'node_modules' : $vendor . DIRECTORY_SEPARATOR . 'npm';
        $npmFramework = $npm === false || $npm === $npmDefault;
        $npmDirectory = $npmFramework ? $base . DIRECTORY_SEPARATOR . 'node_modules' : $npm;
        $bower = BaseYii::getAlias('@bower', false);
        $references = [];
        $this->collectBowerReferences($this->app->getComponents(true), 'components', $references);

        return [
            ...$this->configured(
                ['alias-bower' => '@bower', 'alias-npm' => '@npm'],
                static fn(): array => [
                    AliasCheck::bower(
                        $target,
                        $bower === false ? null : $bower,
                        !$on22 && $bower === $vendor . DIRECTORY_SEPARATOR . 'bower',
                        $references,
                    ),
                    AliasCheck::npm(
                        $target,
                        $npmDirectory,
                        is_dir($npmDirectory),
                        $npmFramework,
                        dirname($vendor),
                    ),
                ],
            ),
            ...AssetCheck::run($target, $npmDirectory, $npmFramework, $sources->names()),
        ];
    }

    /**
     * Returns the charset results of the framework tables on MySQL and MariaDB connections.
     *
     * @param array<string, Connection> $connections
     *
     * @return list<Result>
     */
    private function charsets(array $connections, string $target): array
    {
        if (!Requirements::isYii22($target)) {
            return [Result::skipped('mysql-charset', 'tables', 'the charset change belongs to Yii 22.0')];
        }

        $groups = [];

        foreach ($this->frameworkTables() as [$db, $table, $purpose]) {
            if (in_array($db->getDriverName(), ['mysql', 'mysqli'], true)) {
                $groups[spl_object_id($db)]['db'] = $db;
                $groups[spl_object_id($db)]['tables'][] = [$table, $purpose];
            }
        }

        if ($groups === []) {
            return [Result::skipped('mysql-charset', 'tables', 'no framework table on a MySQL or MariaDB connection')];
        }

        $results = [];

        foreach ($groups as $group) {
            $db = $group['db'];
            $reader = ($this->readerFactory)($db);
            $tables = [];

            foreach ($group['tables'] as [$table, $purpose]) {
                $raw = $db->getSchema()->getRawTableName($table);
                $rows = $reader->rows(CharsetCheck::collationQuery($raw));
                $tables[] = [
                    'table' => $raw,
                    'purpose' => $purpose,
                    'collation' => $rows === [] ? null : Row::string($rows[0], 'TABLE_COLLATION'),
                ];
            }

            $subject = array_search($db, $connections, true);
            $results = [
                ...$results,
                ...CharsetCheck::run(
                    is_string($subject) ? $subject : 'connection',
                    CharsetCheck::effectiveCharset($db->charset, $db->dsn),
                    $tables,
                ),
            ];
        }

        return $results;
    }

    /**
     * Appends to `$references` the paths of the strings under `$value` that start with `@bower`.
     *
     * @param list<string> $references
     */
    private function collectBowerReferences(mixed $value, string $path, array &$references): void
    {
        if (is_string($value) && str_starts_with($value, '@bower')) {
            $references[] = $path;
        } elseif (is_array($value)) {
            foreach ($value as $key => $item) {
                $this->collectBowerReferences($item, "$path.$key", $references);
            }
        }
    }

    /**
     * Returns the instantiated components whose definition names a class of `$class`, keyed by ID.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return array<string, T>
     */
    private function components(string $class): array
    {
        $components = [];

        foreach (array_keys($this->definitions($class)) as $id) {
            $component = $this->app->get($id);

            if ($component instanceof $class) {
                $components[$id] = $component;
            }
        }

        return $components;
    }

    /**
     * Returns the results of `$run`, or one skipped result per check when the application has no configuration.
     *
     * @param array<string, string> $checks Subjects of the skipped results, keyed by check.
     * @param Closure(): list<Result> $run
     *
     * @return list<Result>
     */
    private function configured(array $checks, Closure $run): array
    {
        if ($this->missingConfiguration === null) {
            return $run();
        }

        $results = [];

        foreach ($checks as $check => $subject) {
            $results[] = Result::skipped(
                $check,
                $subject,
                "the console configuration '$this->missingConfiguration' does not exist; name one with --config=<file>",
            );
        }

        return $results;
    }

    /**
     * Returns the connection that a component property holds once the component is initialized.
     *
     * @param array<mixed>|Connection|string $db
     */
    private static function connection(array|Connection|string $db): Connection
    {
        return Instance::ensure($db, Connection::class);
    }

    private function database(string $subject, Connection|null $db, string $target): Result
    {
        try {
            if ($db === null) {
                throw new Exception('invalid pool configuration');
            }

            $version = $db->getMasterPdo()->getAttribute(PDO::ATTR_SERVER_VERSION);

            return DatabaseCheck::run($subject, $db->getDriverName() ?? '', is_string($version) ? $version : '', $target);
        } catch (Exception $e) {
            $observed = sprintf('connection failed (%s, code %s)', $e::class, $e->getCode());

            // Yii wraps the error of the driver; any other exception is a wrong configuration.
            if ($db !== null && $e instanceof DbException) {
                return DatabaseCheck::unverified($subject, strtolower((string) strstr($db->dsn, ':', true)), $observed, $target);
            }

            return new Result(
                'database',
                $subject,
                Status::Fail,
                $observed,
                'a reachable database server',
                'check the connection configuration; the server version could not be read.',
            );
        }
    }

    /**
     * Returns the database results of every connection and pool member.
     *
     * @param array<string, Connection> $connections
     *
     * @return list<Result>
     */
    private function databases(array $connections, string $target): array
    {
        if ($connections === []) {
            return [Result::skipped('database', 'components', 'no yii\db\Connection component')];
        }

        $results = [];

        foreach ($connections as $id => $db) {
            $members = [];
            $number = 0;

            foreach ($db->masters as $config) {
                $members[sprintf('%s (master %d)', $id, ++$number)] = $this->poolMember($db, $config, $db->masterConfig);
            }

            if ($members === []) {
                $members[$id] = $db;
            }

            $number = 0;

            foreach ($db->slaves as $config) {
                $members[sprintf('%s (slave %d)', $id, ++$number)] = $this->poolMember($db, $config, $db->slaveConfig);
            }

            foreach ($members as $subject => $member) {
                $results[] = $this->database($subject, $member, $target);
            }
        }

        return $results;
    }

    /**
     * Returns the class that a component definition names, or an empty string when it names none (a callable array); a
     * closure names `Closure`. `ServiceLocator::set()` stores a `__class` item as `class`.
     */
    private static function definitionClass(mixed $definition): string
    {
        $name = match (true) {
            is_object($definition) => $definition::class,
            is_array($definition) => $definition['class'] ?? null,
            default => $definition,
        };

        return is_string($name) ? $name : '';
    }

    /**
     * Returns the component definitions whose class is `$class` or a subclass, with that class, keyed by ID.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return array<string, array{class: class-string<T>, definition: mixed}>
     */
    private function definitions(string $class): array
    {
        $definitions = [];

        foreach ($this->app->getComponents(true) as $id => $definition) {
            $name = self::definitionClass($definition);

            if (is_string($id) && is_a($name, $class, true)) {
                $definitions[$id] = ['class' => $name, 'definition' => $definition];
            }
        }

        return $definitions;
    }

    /**
     * Returns the deployment steps of the cache and mutex components.
     *
     * @return list<Result>
     */
    private function deployment(string $current, string $target): array
    {
        return [
            ...DeploymentCheck::fileCache($current, $target, $this->fileCaches()),
            ...DeploymentCheck::mutex(
                'mysql-mutex',
                MysqlMutex::class,
                '2.0.47',
                'prefixes the lock names with the database name',
                $current,
                $target,
                array_keys($this->definitions(MysqlMutex::class)),
            ),
            ...DeploymentCheck::mutex(
                'pgsql-mutex',
                PgsqlMutex::class,
                '2.0.56',
                'derives other advisory lock keys from the lock names',
                $current,
                $target,
                array_keys($this->definitions(PgsqlMutex::class)),
            ),
        ];
    }

    private static function failure(string $check, string $subject, Exception $e): Result
    {
        return new Result(
            $check,
            $subject,
            Status::Fail,
            sprintf('check failed (%s, code %s)', $e::class, $e->getCode()),
            'a reachable database and a resolvable component',
            'fix the connection or the component configuration and run the diagnostic again.',
        );
    }

    /**
     * Returns the key prefix and directory levels of the `FileCache` components, read from their definitions with the
     * class defaults, without instantiating them.
     *
     * @return array<string, array{keyPrefix: string, directoryLevel: int}>
     */
    private function fileCaches(): array
    {
        $caches = [];

        foreach ($this->definitions(FileCache::class) as $id => ['class' => $class, 'definition' => $definition]) {
            $values = $definition instanceof FileCache
                ? ['keyPrefix' => $definition->keyPrefix, 'directoryLevel' => $definition->directoryLevel]
                : array_merge(
                    (new ReflectionClass($class))->getDefaultProperties(),
                    is_array($definition) ? $definition : [],
                );

            $caches[$id] = [
                'keyPrefix' => is_string($values['keyPrefix'] ?? null) ? $values['keyPrefix'] : '',
                'directoryLevel' => is_int($values['directoryLevel'] ?? null) ? $values['directoryLevel'] : 0,
            ];
        }

        return $caches;
    }

    /**
     * Returns the framework tables in use: connection, raw table expression and purpose.
     *
     * @return list<array{Connection, string, string}>
     */
    private function frameworkTables(): array
    {
        $tables = [];

        foreach ($this->components(DbCache::class) as $cache) {
            $tables[] = [self::connection($cache->db), $cache->cacheTable, 'cache'];
        }

        foreach ($this->components(DbSession::class) as $session) {
            $tables[] = [self::connection($session->db), $session->sessionTable, 'session'];
        }

        foreach ($this->components(DbManager::class) as $manager) {
            foreach ([$manager->itemTable, $manager->itemChildTable, $manager->assignmentTable, $manager->ruleTable] as $table) {
                $tables[] = [self::connection($manager->db), $table, 'RBAC'];
            }
        }

        $i18n = $this->app->getI18n();

        foreach (array_keys($i18n->translations) as $category) {
            $source = $i18n->getMessageSource((string) $category);

            if ($source instanceof DbMessageSource) {
                $tables[] = [self::connection($source->db), $source->sourceMessageTable, 'message source'];
                $tables[] = [self::connection($source->db), $source->messageTable, 'message'];
            }
        }

        foreach ($this->app->getLog()->targets as $target) {
            if ($target instanceof DbTarget) {
                $tables[] = [self::connection($target->db), $target->logTable, 'log'];
            }
        }

        return $tables;
    }

    /**
     * Returns the results of `$run`, or one failure of the check `$check` when a connection, a component or a catalog
     * query fails, so the report keeps the results of the other checks.
     *
     * The failure names the exception class and code only: messages can hold connection details.
     *
     * @param Closure(): list<Result> $run
     *
     * @return list<Result>
     */
    private function guarded(string $check, string $subject, Closure $run): array
    {
        try {
            return $run();
        } catch (Exception $e) {
            return [self::failure($check, $subject, $e)];
        }
    }

    /**
     * Returns the session result, or its failure as {@see guarded()} reports one.
     */
    private function guardedSession(string $target): Result
    {
        try {
            return $this->session($target);
        } catch (Exception $e) {
            return self::failure('mssql-session', $this->options->session, $e);
        }
    }

    /**
     * Returns the connection of one pool member, configured as `Connection` opens it, or `null` for an invalid
     * configuration.
     *
     * @param array<mixed> $shared
     */
    private function poolMember(Connection $db, mixed $config, array $shared): Connection|null
    {
        if (!is_array($config)) {
            return null;
        }

        $config = array_merge($shared, $config);
        $class = $config['class'] ?? $db::class;

        if (!is_string($class) || !is_a($class, Connection::class, true)) {
            return null;
        }

        unset($config['class']);

        return BaseYii::createObject($class, [$config]);
    }

    /**
     * @return list<Result>
     */
    private function rbac(string $target): array
    {
        if (!Requirements::isYii22($target)) {
            return [Result::skipped('mssql-rbac', $this->options->authManager, 'the RBAC schema change belongs to Yii 22.0')];
        }

        $manager = $this->app->has($this->options->authManager) ? $this->app->get($this->options->authManager) : null;

        if (!$manager instanceof DbManager) {
            return [
                Result::skipped(
                    'mssql-rbac',
                    $this->options->authManager,
                    "the application has no yii\\rbac\\DbManager component '{$this->options->authManager}'",
                ),
            ];
        }

        $db = self::connection($manager->db);
        $driver = $db->getDriverName() ?? '';

        if (!MssqlUpgrade::isMssql($driver)) {
            return [
                Result::skipped(
                    'mssql-rbac',
                    $this->options->authManager,
                    "the DbManager connection uses the '$driver' driver, not SQL Server",
                ),
            ];
        }

        $schema = $db->getSchema();
        $plan = (new Inspector(($this->readerFactory)($db)))->rbac(
            new RbacTableNames(
                $schema->getRawTableName($manager->itemTable),
                $schema->getRawTableName($manager->itemChildTable),
                $schema->getRawTableName($manager->assignmentTable),
                $schema->getRawTableName($manager->ruleTable),
            ),
        );

        return MssqlCheck::rbac($plan);
    }

    private function session(string $target): Result
    {
        if (!Requirements::isYii22($target)) {
            return Result::skipped('mssql-session', $this->options->session, 'the session column change belongs to Yii 22.0');
        }

        if ($this->options->sessionTable !== null) {
            $db = $this->app->has($this->options->sessionDb) ? $this->app->get($this->options->sessionDb) : null;
            $table = $this->options->sessionTable;

            if (!$db instanceof Connection) {
                return Result::skipped(
                    'mssql-session',
                    $table,
                    "the component '{$this->options->sessionDb}' is not a yii\\db\\Connection",
                );
            }
        } else {
            $session = $this->app->has($this->options->session) ? $this->app->get($this->options->session) : null;

            if (!$session instanceof DbSession) {
                return Result::skipped(
                    'mssql-session',
                    $this->options->session,
                    "the application has no yii\\web\\DbSession component '{$this->options->session}'; pass "
                    . '--sessionTable when only the web application configures it',
                );
            }

            $db = self::connection($session->db);
            $table = $session->sessionTable;
        }

        $driver = $db->getDriverName() ?? '';

        if (!MssqlUpgrade::isMssql($driver)) {
            return Result::skipped(
                'mssql-session',
                $table,
                "the session connection uses the '$driver' driver, not SQL Server",
            );
        }

        $plan = (new Inspector(($this->readerFactory)($db)))->session($db->getSchema()->getRawTableName($table));

        return MssqlCheck::session($plan);
    }

    /**
     * Returns the results that read the database connections of the application.
     *
     * @return list<Result>
     */
    private function storage(string $target): array
    {
        $connections = [];
        $failures = [];

        // A connection that cannot be created fails alone: the other connections are still checked.
        foreach (array_keys($this->definitions(Connection::class)) as $id) {
            try {
                $connection = $this->app->get($id);
            } catch (Exception $e) {
                $failures[] = self::failure('database', $id, $e);

                continue;
            }

            if ($connection instanceof Connection) {
                $connections[$id] = $connection;
            }
        }

        return [
            ...$failures,
            ...$this->databases($connections, $target),
            $this->guardedSession($target),
            ...$this->guarded('mssql-rbac', $this->options->authManager, fn(): array => $this->rbac($target)),
            ...$this->guarded('mysql-charset', 'tables', fn(): array => $this->charsets($connections, $target)),
        ];
    }
}

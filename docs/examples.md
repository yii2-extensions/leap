# Usage examples

Each section shows one transformation of a package set: the application code before and after running Rector with the
configuration from the [configuration guide](configuration.md). The rules write fully qualified names; enable
`withImportNames()` to import them. The last sections show the findings of the detection rules for code that no set
rewrites.

## Upgrade the basic template to Yii 22.0

The commands for an application created from `yiisoft/yii2-app-basic`, run from its root. `init` writes the
configuration of the two tools, and `check` reports what the environment needs:

```bash
composer require --dev yii2-extensions/leap:^0.1@dev
vendor/bin/leap init 22.0
vendor/bin/leap check 22.0
vendor/bin/phpstan analyse --configuration=phpstan-leap.neon --memory-limit=1G
vendor/bin/rector process --dry-run
vendor/bin/rector process
```

The template has no `autoload` section, because Yii 2.0.x finds `app\controllers\SiteController` through the `@app`
alias. Yii 22.0 does not, and the check gives the rule (line shortened):

```text
[FAIL] composer-autoload app\: observed classes that only the Yii 2.0.x autoloader finds: 19, such as app\assets\AppAsset in assets/AppAsset.php; ...; add "app\\": "" to autoload.psr-4 in composer.json and run composer dump-autoload: ...
```

Add the rule to `composer.json`, install the NPM packages of the `npm-packages` results, raise the constraints as
[Raising the Composer constraints](configuration.md#raising-the-composer-constraints) shows, and check again:

```bash
composer update --with-all-dependencies
vendor/bin/leap check 22.0
```

## Replace `Yii::trace()` with `Yii::debug()`

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.14 deprecates `trace()` in favor of `debug()`, which
takes the same arguments.

Before:

```php
use Yii;

Yii::trace('Rendering index.', __METHOD__);
\yii\BaseYii::trace($message);
```

After:

```php
use Yii;

Yii::debug('Rendering index.', __METHOD__);
\yii\BaseYii::debug($message);
```

`trace()` calls on classes unrelated to `Yii` and `yii\BaseYii` are left unchanged.

## Replace `className()` with `::class`

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.14 deprecates `yii\base\BaseObject::className()`.

Before:

```php
class Post extends \yii\base\Model
{
    public static function names(\yii\base\Model $model): array
    {
        return [User::className(), self::className(), $model::className()];
    }
}
```

After:

```php
class Post extends \yii\base\Model
{
    public static function names(\yii\base\Model $model): array
    {
        return [User::class, static::class, \get_class($model)];
    }
}
```

`self::className()` becomes `static::class`, because `className()` returns the class it is called on. Classes that
override `className()` and receivers that may be strings, such as a `$modelClass` property, are left unchanged.

## Throw `InvalidArgumentException` instead of `InvalidParamException`

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.14 deprecates `yii\base\InvalidParamException`.

Before:

```php
throw new \yii\base\InvalidParamException('Unknown status.');
```

After:

```php
throw new \yii\base\InvalidArgumentException('Unknown status.');
```

`catch (InvalidParamException $e)` blocks keep catching the new exception on Yii 2.0.x and are left unchanged. An import
of `InvalidParamException` is removed once neither the code nor a PHPDoc comment uses it.

## Remove ignored configuration

Sets: `LeapSetList::YII_2_0_14` for `Security::$passwordHashStrategy`, which has no effect since Yii 2.0.7, and
`LeapSetList::YII_2_0_46` for `FileTarget::$rotateByCopy`, which has no effect since Yii 2.0.46; both are part of
`DEPRECATIONS`.

Before:

```php
'targets' => [
    ['class' => \yii\log\FileTarget::class, 'levels' => ['error'], 'rotateByCopy' => false],
],
```

After:

```php
'targets' => [
    ['class' => \yii\log\FileTarget::class, 'levels' => ['error']],
],
```

An array without a `class` or `__class` item, such as `'security' => ['passwordHashStrategy' => 'crypt']` under
`components`, is left unchanged.

## Use the `multi*()` cache methods

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. `Cache::mget()`, `mset()` and `madd()` are aliases of
`multiGet()`, `multiSet()` and `multiAdd()`, which every `yii\caching\CacheInterface` implementation declares.
`Dependency::getHasChanged()` becomes `isChanged()` the same way.

Before:

```php
$values = Yii::$app->cache->mget(['a', 'b']);
Yii::$app->cache->mset(['a' => 1], 60);
```

After:

```php
$values = Yii::$app->cache->multiGet(['a', 'b']);
Yii::$app->cache->multiSet(['a' => 1], 60);
```

Calls on receivers of unknown type and on caches whose class declares its own `mget()` are left unchanged.

## Use `ExitCode` constants

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.13 moves the console exit codes to
`yii\console\ExitCode`.

Before:

```php
class ImportController extends \yii\console\Controller
{
    public function actionIndex(): int
    {
        return self::EXIT_CODE_NORMAL;
    }
}
```

After:

```php
class ImportController extends \yii\console\Controller
{
    public function actionIndex(): int
    {
        return \yii\console\ExitCode::OK;
    }
}
```

A controller that redeclares `EXIT_CODE_NORMAL` or `EXIT_CODE_ERROR` keeps its own constant.

## Replace `build*Condition()` with `buildCondition()`

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.14 deprecates the `build*Condition()` methods of
`yii\db\QueryBuilder`.

Before:

```php
$sql = $queryBuilder->buildInCondition('IN', ['id', $ids], $params);
$sql = $queryBuilder->buildHashCondition(['status' => 1], $params);
$sql = $queryBuilder->buildAndCondition('AND', $operands, $params);
```

After:

```php
$sql = $queryBuilder->buildCondition(['IN', 'id', $ids], $params);
$sql = $queryBuilder->buildCondition(new \yii\db\conditions\HashCondition(['status' => 1]), $params);
$sql = $queryBuilder->buildCondition(\array_merge(['AND'], $operands), $params);
```

## Inline `isOldMssql()`

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.14 deprecates `yii\db\mssql\QueryBuilder::isOldMssql()`.

Before:

```php
if ($this->isOldMssql()) {
    // ...
}
```

After:

```php
if (\version_compare($this->db->getSchema()->getServerVersion(), '11', '<')) {
    // ...
}
```

## Replace `comboNotUnique` with `message`

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.10 deprecates `UniqueValidator::$comboNotUnique`.

Before:

```php
[['a1', 'a2'], 'unique', 'targetAttribute' => ['a1', 'a2'], 'comboNotUnique' => 'Already taken.'],
['a1', 'unique', 'targetAttribute' => 'a2', 'comboNotUnique' => 'Never shown.'],
```

After:

```php
[['a1', 'a2'], 'unique', 'targetAttribute' => ['a1', 'a2'], 'message' => 'Already taken.'],
['a1', 'unique', 'targetAttribute' => 'a2'],
```

Yii uses `comboNotUnique` only with more than one target attribute and no `message`, so the option is removed where it
has no effect.

## Replace the junction migration template

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.8 deprecates `@yii/views/createJunctionMigration.php`;
the default `create_junction` template is `@yii/views/createTableMigration.php`.

Before:

```php
'generatorTemplateFiles' => [
    'create_junction' => '@yii/views/createJunctionMigration.php',
],
```

After:

```php
'generatorTemplateFiles' => [
    'create_junction' => '@yii/views/createTableMigration.php',
],
```

## Replace `User::getAuthManager()` calls

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.9 deprecates `yii\web\User::getAuthManager()`, which
returns the application auth manager.

Before:

```php
class WebUser extends \yii\web\User
{
    public function canManage(): bool
    {
        return $this->getAuthManager() !== null;
    }
}
```

After:

```php
class WebUser extends \yii\web\User
{
    public function canManage(): bool
    {
        return \Yii::$app->getAuthManager() !== null;
    }
}
```

Overrides of `getAuthManager()` are left unchanged: renaming them to `getAccessChecker()` would ignore
`User::$accessChecker`.

## Inline `Yii::powered()`

Set: `LeapSetList::YII_2_0_46`, part of `DEPRECATIONS`. Yii 2.0.14 deprecates `Yii::powered()`, and Yii 22.0 removes it;
its implementation links to `https://www.yiiframework.com/` from Yii 2.0.46.

Before:

```php
<p class="float-right"><?= Yii::powered() ?></p>
```

After:

```php
<p class="float-right"><?= \Yii::t('yii', 'Powered by {yii}', ['yii' => '<a href="https://www.yiiframework.com/" rel="external">' . \Yii::t('yii', 'Yii Framework') . '</a>']) ?></p>
```

`Request::CSRF_MASK_LENGTH` and `DbMessageSource::CACHE_KEY_PREFIX`, deprecated without a replacement, become their
values `8` and `'DbMessageSource'` the same way, through `LeapSetList::YII_2_0_14`.

## Use the `IpHelper` address lengths

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.14 moves the address length constants from
`yii\validators\IpValidator` to `yii\helpers\IpHelper`, with the same values.

Before:

```php
class SubnetValidator extends \yii\validators\IpValidator
{
    public function maxPrefix(bool $ipv6): int
    {
        return $ipv6 ? static::IPV6_ADDRESS_LENGTH : self::IPV4_ADDRESS_LENGTH;
    }
}
```

After:

```php
class SubnetValidator extends \yii\validators\IpValidator
{
    public function maxPrefix(bool $ipv6): int
    {
        return $ipv6 ? \yii\helpers\IpHelper::IPV6_ADDRESS_LENGTH : \yii\helpers\IpHelper::IPV4_ADDRESS_LENGTH;
    }
}
```

A subclass that declares the constant itself is left unchanged.

## Pass typed command parameters as `PdoValue`

Set: `LeapSetList::YII_2_0_14`, part of `DEPRECATIONS`. Yii 2.0.14 deprecates the `[$value, \PDO::PARAM_*]` parameter
syntax in favor of `yii\db\PdoValue`.

Before:

```php
$db->createCommand('UPDATE {{post}} SET [[data]] = :data', [':data' => [$data, \PDO::PARAM_LOB]])->execute();
```

After:

```php
$db->createCommand('UPDATE {{post}} SET [[data]] = :data', [':data' => new \yii\db\PdoValue($data, \PDO::PARAM_LOB)])->execute();
```

Only array literals passed to `Connection::createCommand()` or `Command::bindValues()` change; parameters built in a
variable or passed to query conditions are left unchanged.

## Remove `static` from inline validators

Set: `LeapSetList::YII_2_0_36`, part of `DEPRECATIONS`. From Yii 2.0.36, closure inline validators are bound to the
model, which fails for a static closure.

Before:

```php
public function rules()
{
    $model = $this;

    return [
        ['title', static function ($attribute, $params, $validator, $current) use ($model): void {
            if (!is_string($current)) {
                $validator->addError($model, $attribute, 'Not a string.');
            }
        }],
    ];
}
```

After:

```php
public function rules()
{
    $model = $this;

    return [
        ['title', function ($attribute, $params, $validator, $current) use ($model): void {
            if (!is_string($current)) {
                $validator->addError($model, $attribute, 'Not a string.');
            }
        }],
    ];
}
```

Closures that use `$this`, `static`, `get_called_class()` or static variables are left unchanged, because binding them
to the model could change their result.

## Call `parent::init()` in controllers

Set: `LeapSetList::YII_2_0_36`, part of `DEPRECATIONS`. From Yii 2.0.36, `yii\base\Controller::init()` resolves the
`request` and `response` of the controller.

Before:

```php
class PostController extends \yii\web\Controller
{
    public function init()
    {
        $this->layout = 'post';
    }
}
```

After:

```php
class PostController extends \yii\web\Controller
{
    public function init()
    {
        parent::init();
        $this->layout = 'post';
    }
}
```

An `init()` that calls `parent::init()` after other statements, or whose parent class inherits `init()` from an
application or extension class, such as `yii\rest\ActiveController`, is left unchanged.

## Extract the messages of `\Yii::t()` calls

Set: `LeapSetList::YII_2_0_44`, part of `DEPRECATIONS`. Yii 2.0.44 changes the default `translator` of
`yii\console\controllers\MessageController` to `['Yii::t', '\Yii::t']`, because `'Yii::t'` misses `\Yii::t()` calls on
PHP 8.

Before:

```php
return [
    'sourcePath' => __DIR__ . DIRECTORY_SEPARATOR . '..',
    'languages' => ['de'],
    'translator' => 'Yii::t',
];
```

After:

```php
return [
    'sourcePath' => __DIR__ . DIRECTORY_SEPARATOR . '..',
    'languages' => ['de'],
    'translator' => ['Yii::t', '\Yii::t'],
];
```

Other `translator` values, such as custom function names, are left unchanged.

## Accept the default of `select()`

Set: `LeapSetList::YII_2_0_49`, part of `DEPRECATIONS`. Yii 2.0.49 adds a `$default` parameter to
`yii\console\Controller::select()` and `yii\helpers\BaseConsole::select()`.

Before:

```php
class PromptController extends \yii\console\Controller
{
    public function select($prompt, $options = [])
    {
        return parent::select($prompt, $options);
    }
}
```

After:

```php
class PromptController extends \yii\console\Controller
{
    public function select($prompt, $options = [], $default = null)
    {
        return parent::select($prompt, $options, $default);
    }
}
```

## Extend `BaseObject` instead of `Object`

Set: `LeapSetList::YII_2_0_50`, part of `DEPRECATIONS`. Yii 2.0.50 removes the compatibility class `yii\base\Object`.

Before:

```php
use yii\base\Object;

class Settings extends Object
{
}
```

After:

```php
class Settings extends \yii\base\BaseObject
{
}
```

Other references to `yii\base\Object`, such as `instanceof` checks and type declarations, are left unchanged for review,
and so is an import that they still use.

## Upgrade one Yii 2.0.x release at a time

Sets: the release sets that `LeapSetList::upTo()` returns. An application on Yii 2.0.45 that moves to Yii 2.0.46 runs
the sets up to 2.0.46 after requiring that release:

```php
return RectorConfig::configure()
    ->withPaths([__DIR__ . '/config', __DIR__ . '/controllers', __DIR__ . '/models'])
    ->withBootstrapFiles([__DIR__ . '/vendor/yiisoft/yii2/Yii.php'])
    ->withSets(LeapSetList::upTo('2.0.46'));
```

With `upTo('2.0.45')`, `'rotateByCopy' => false` and `Yii::powered()` stay unchanged, because they still behave
differently on that release; with `upTo('2.0.46')`, both are rewritten as shown above.

## Replace `ApcCache` with `ApcuCache`

Set: `LeapSetList::YII_22`. Yii 22.0 replaces `yii\caching\ApcCache` with `yii\caching\ApcuCache`, which has no
`useApcu` property.

Before:

```php
'cache' => ['class' => \yii\caching\ApcCache::class, 'useApcu' => true],
```

After:

```php
'cache' => ['class' => \yii\caching\ApcuCache::class],
```

`ApcCache` without `'useApcu' => true` uses the legacy APC extension and is left unchanged.

## Catch `InvalidArgumentException`

Set: `LeapSetList::YII_22`. Yii 22.0 removes `yii\base\InvalidParamException`, so `catch`, `instanceof` and type
declarations that name it no longer match anything.

Before:

```php
try {
    $model->load($data);
} catch (\yii\base\InvalidParamException $exception) {
    Yii::warning($exception->getMessage());
}
```

After:

```php
try {
    $model->load($data);
} catch (\yii\base\InvalidArgumentException $exception) {
    Yii::warning($exception->getMessage());
}
```

A type list that already names `InvalidArgumentException` drops `InvalidParamException` instead.

## Forward the connection in Active Record overrides

Set: `LeapSetList::YII_22`. Yii 22.0 adds an optional `$db` parameter to `Query::populate()`,
`ActiveQueryTrait::createModels()`, `ActiveRecord::populateRecord()` and `ActiveRecord::getTableSchema()`.

Before:

```php
class Post extends \yii\db\ActiveRecord
{
    public static function populateRecord($record, $row)
    {
        parent::populateRecord($record, $row);
        $record->loadTags();
    }
}
```

After:

```php
class Post extends \yii\db\ActiveRecord
{
    public static function populateRecord($record, $row, $db = null)
    {
        parent::populateRecord($record, $row, $db);
        $record->loadTags();
    }
}
```

## Add the return types of Yii 22.0

Set: `LeapSetList::YII_22`. Yii 22.0 declares native return types, such as `BaseObject::className(): string`,
`InlineAction::runWithParams(): mixed` and `Session::count(): int`, so overrides without them are fatal errors.

Before:

```php
class LoggedInlineAction extends \yii\base\InlineAction
{
    public function runWithParams($params)
    {
        Yii::info("Running {$this->id}.");

        return parent::runWithParams($params);
    }
}
```

After:

```php
class LoggedInlineAction extends \yii\base\InlineAction
{
    public function runWithParams($params): mixed
    {
        Yii::info("Running {$this->id}.");

        return parent::runWithParams($params);
    }
}
```

An override that may end without returning a value, or that contains `return;`, is left unchanged.

## Make `Captcha::getClientOptions()` overrides public

Set: `LeapSetList::YII_22`. Yii 22.0 declares `yii\captcha\Captcha::getClientOptions()` `public`.

Before:

```php
class AppCaptcha extends \yii\captcha\Captcha
{
    protected function getClientOptions()
    {
        return ['refreshUrl' => '/site/captcha'];
    }
}
```

After:

```php
class AppCaptcha extends \yii\captcha\Captcha
{
    public function getClientOptions()
    {
        return ['refreshUrl' => '/site/captcha'];
    }
}
```

## Remove configuration of removed properties

Set: `LeapSetList::YII_22`. Yii 22.0 removes `Connection::$commandClass` and the JSON and array flags of the MySQL and
PostgreSQL `ColumnSchema` classes. A value that behaves on Yii 2.0.x as Yii 22.0 does is removed.

Before:

```php
'db' => [
    'class' => \yii\db\Connection::class,
    'dsn' => 'pgsql:host=localhost;dbname=app',
    'commandClass' => \yii\db\Command::class,
],
```

After:

```php
'db' => [
    'class' => \yii\db\Connection::class,
    'dsn' => 'pgsql:host=localhost;dbname=app',
],
```

A custom `commandClass` must move to `Connection::$commandMap` by hand. The Yii 2.0.x default `true` of
`deserializeArrayColumnToArrayExpression` is left unchanged: Yii 22.0 returns array columns as PHP arrays instead of
`ArrayExpression` objects.

## Upgrade code to the PHP version of the application

Set: `LeapSetList::PHP`, with `"php": ">=7.4"` in the `require` section of the application's `composer.json`. Rector
applies the PHP rules up to PHP 7.4 and nothing above it.

Before:

```php
public function normalize(array $params)
{
    list($sort, $order) = explode(',', $params['sort']);
    $limit = isset($params['limit']) ? $params['limit'] : 20;

    if ($this->page === null) {
        $this->page = 1;
    }

    return array($sort, $order, $limit, strpos($this->query, '*') !== false);
}
```

After:

```php
public function normalize(array $params)
{
    [$sort, $order] = explode(',', $params['sort']);
    $limit = $params['limit'] ?? 20;

    $this->page ??= 1;

    return [$sort, $order, $limit, strpos($this->query, '*') !== false];
}
```

`strpos() !== false` becomes `str_contains()` only once `require.php` reaches `>=8.0`, and
`PDO::MYSQL_ATTR_INIT_COMMAND` becomes `Pdo\Mysql::ATTR_INIT_COMMAND` only from `>=8.5`.

## Keep event handlers and configured callbacks unchanged

Set: `LeapSetList::PHP`, on any PHP version. The code below stays as it is, while Rector's own PHP sets rewrite every
marked line.

```php
public function events(): array
{
    // `$this->afterUpdate(...)` would create a new closure, which `off()` cannot match.
    return [ActiveRecord::EVENT_AFTER_UPDATE => [$this, 'afterUpdate']];
}

public function columns(): array
{
    return [
        [
            'attribute' => 'total',
            // `array_sum(...)` would receive the four arguments that `DataColumn` passes.
            'value' => function ($row) {
                return array_sum($row);
            },
        ],
    ];
}

public function label(): string
{
    // `match` would compare the attribute that `load()` filled with `'1'` strictly.
    switch ($this->status) {
        case 1:
            return 'paid';
        default:
            return 'pending';
    }
}
```

The [configuration guide](configuration.md#php-set) lists every rule that the set leaves out.

## Report what the sets cannot rewrite

With the detection enabled as described in the [configuration guide](configuration.md#enabling-the-detection) and
`targetYii: '22.0'`, this code of a Yii 2.0.x application gets findings that no Rector set resolves:

```php
final class AppSecurity extends \yii\base\Security
{
    // Method AppSecurity::generateSalt(): deprecated since Yii 2.0.55, no longer used by the framework, and removed in
    // Yii 22.0. [leap.removedMethod]
    // Tip: Use generatePasswordHash() or password_hash(); Yii no longer generates salts.
    protected function generateSalt($cost = 13)
    {
        return '';
    }
}

class m180101_000000_rbac_tables extends \m140506_102106_rbac_init
{
    // Method m180101_000000_rbac_tables::isMSSQL(): incompatible with the native signature that Yii 22.0 declares in
    // the RBAC migration. [leap.changedSignature]
    // Tip: Declare it as isMSSQL(): bool; the signature is also valid on Yii 2.0.x.
    protected function isMSSQL()
    {
        return false;
    }
}

final class User extends \yii\db\ActiveRecord implements \yii\web\IdentityInterface
{
    // Method User::getAuthKey(): since Yii 2.0.41, User::switchIdentity() stores the auth key in the
    // session, so a login with sessions throws here. [leap.changedBehavior]
    // Tip: Return the auth key, or null to skip the session check, instead of throwing.
    public function getAuthKey()
    {
        throw new \yii\base\NotSupportedException();
    }
}
```

## Report code that a set rewrites

A finding for code that a set rewrites names the set in its tip, and disappears once Rector has run it:

```php
// Call to yii\BaseYii::trace(): deprecated since Yii 2.0.14 in favor of Yii::debug() and removed in Yii 22.0.
// Tip: Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code.
Yii::trace('Rendering the index page.', __METHOD__);

// Reference to yii\caching\ApcCache (class item): removed in Yii 22.0 and replaced by yii\caching\ApcuCache.
// Tip: Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_22 rewrites this code.
return ['class' => 'yii\caching\ApcCache', 'useApcu' => true];
```

## Gate a deployment on the environment check

Run the check in the deployment script of the release that switches to Yii 22.0; a failing check stops the script with
exit code `1`, and the JSON format keeps the details for the deployment log:

```bash
vendor/bin/leap check 22.0 --env=prod --format=json > runtime/leap-check.json || exit 1
```

A console application without the session component of the web application checks the web session table directly:

```bash
php yii leap/check 22.0 --sessionTable='{{%session}}' --sessionDb=db
```

## Migrate the SQL Server schema at the switch

In the maintenance window of the switch, after the database backup and the deployment of the Yii 22.0 code, apply the
two leap migrations, check again, and serve requests only then:

```bash
php yii migrate/new all --migrationPath=@vendor/yii2-extensions/leap/migrations
php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations --interactive=0
php yii leap/check 22.0
```

`migrate/new all` lists everything `migrate/up` would apply; without `all` it stops after ten migrations. When the
`migrate` controller of the application configures `migrationNamespaces`, the list also holds the pending migrations of
those namespaces, which `--interactive=0` applies without asking.

```text
*** applying m261127_000001_leap_mssql_session_data
    > converting [dbo].[session].[data] from nvarchar(max) NULL to varbinary(max) NULL.
    > execute SQL: ALTER TABLE [dbo].[session] ADD [data_binary] VARBINARY(MAX) NULL ... done (time: 0.001s)
    ...
*** applying m261127_000002_leap_mssql_rbac_cascades
    > [dbo].[trigger_delete_auth_item_child]: present, required absent.
    > [dbo].[auth_item_child].[child]: ON DELETE NO ACTION ON UPDATE NO ACTION, not trusted, required ON DELETE NO ACTION ON UPDATE NO ACTION, trusted.
    > execute SQL: DROP TRIGGER [dbo].[trigger_delete_auth_item_child] ... done (time: 0.001s)
    ...
```

Running the command again changes nothing: both migrations are recorded, and a migration run again on a migrated
database only reports "nothing to change".

[Back to documentation](../README.md#documentation)

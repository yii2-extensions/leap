# Configuration guide

The package ships Rector sets and PHPStan rules. An application enables the sets in its own Rector configuration, and
Rector applies the rules of every enabled set to the configured paths; the PHPStan rules report the upgrade changes that
no set can rewrite safely, see [Detecting upgrade changes](#detecting-upgrade-changes). A console command checks what
only the running application knows, and two migrations change the SQL Server schema for Yii 22.0, see
[Checking the environment](#checking-the-environment).

## Generating the configuration

Run `init` from the root of the application with the Yii version it upgrades to, as `LeapSetList::upTo()` accepts it:

```bash
vendor/bin/leap init 22.0
```

It writes two files and names them. The sections below describe their contents, so both can be edited or written by
hand:

- `rector.php` applies `LeapSetList::upTo()` of the target to the sources of the application.
- `phpstan-leap.neon` runs only the [detection rules](#enabling-the-detection) on the same sources, with the target as
  `targetYii` and the installed Yii version as `currentYii`.

The sources are every top-level directory that holds a PHP file, and every path that the `autoload` and `autoload-dev`
sections of `composer.json` name. These are left out at every level, unless `composer.json` names them:

- hidden directories, and directories named `vendor`, `node_modules` or `runtime`;
- web roots: a directory named `web`, `public`, `public_html`, `www` or `htdocs` that holds an `index.php`.

When `composer.json` names a path inside one of them, such as `src/runtime/generated`, only the rest of that directory
is left out: `init` lists what it holds at that moment, so run it again with `--overwrite` when it holds other files
later.

A symbolic link to a directory in the application root is left out unless `composer.json` names it, so that Rector does
not rewrite code outside the application. PHP files in the application root are left out too. In both files, `init` also
excludes the files that declare `Yii`, or another framework class, without a parent class, such as
`config/__autocomplete.php` of the basic template. They exist for IDE autocompletion, but PHPStan reads them in place of
the framework class and then misses calls such as `Yii::trace()`.

`init` keeps a file that exists, says so, and writes the missing one; it does not compare the contents of the kept file
with the target. `--overwrite` replaces both.

| Exit code | Meaning                                                                                    |
| --------- | ------------------------------------------------------------------------------------------ |
| `0`       | Both files exist now: each one was created, replaced or kept, as the output says.          |
| `1`       | A file cannot be written, no source was found, Yii is not installed, or the root is wrong. |
| `64`      | Unknown command or option, or a target that is missing or not [supported](#release-sets).  |

Rector starts its parallel workers with `PHP_BINARY`, which is empty when PHP is embedded in another program, such as a
static binary. The generated `rector.php` calls `withoutParallel()` in that case only. PHPStan has no such option in its
configuration: run it with `--debug` there.

## Rector configuration

`vendor/bin/leap init` writes this file. To write it by hand, create `rector.php` in the application root, or add the
set to an existing configuration. Use paths that exist in the application:

```php
<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\LeapSetList;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/controllers', __DIR__ . '/models'])
    ->withBootstrapFiles([__DIR__ . '/vendor/yiisoft/yii2/Yii.php'])
    ->withSets(LeapSetList::upTo('2.0.36'));
```

`LeapSetList::upTo()` returns the paths of the sets for the Yii version it receives, which `withSets()` takes; see
[Release sets](#release-sets).

Yii 2.0.x does not autoload the `Yii` class: entry scripts require `Yii.php`. Without the bootstrap file Rector cannot
resolve `Yii::` calls, so rules that depend on types see their results as unknown; for example, `LeapSetList::PHP` then
casts `Yii::getVersion()` and `Yii::$app->charset` to `string` where they are passed to `strpos()`. Yii 22.0 autoloads
`Yii`, so the line is not needed there.

`withSets()` accepts the set paths together with Rector's own sets, and the other `RectorConfig::configure()` options,
such as `withSkip()`, apply to the rules of the package sets as well.

## Available sets

| Constant or method          | Purpose                                                                                    |
| --------------------------- | ------------------------------------------------------------------------------------------ |
| `LeapSetList::upTo()`       | Returns the release sets up to a Yii version, plus `YII_22` for a Yii 22.x version.        |
| `LeapSetList::YII_2_0_14`   | Rewrites valid from Yii 2.0.14, including deprecations whose replacements exist in 2.0.13. |
| `LeapSetList::YII_2_0_36`   | Adapts inline validators and controller `init()` overrides to Yii 2.0.36.                  |
| `LeapSetList::YII_2_0_44`   | Adapts message extraction configuration to the `translator` default of Yii 2.0.44.         |
| `LeapSetList::YII_2_0_46`   | Removes `rotateByCopy` and inlines `Yii::powered()`, as valid from Yii 2.0.46.             |
| `LeapSetList::YII_2_0_49`   | Adds the `$default` parameter of Yii 2.0.49 to `select()` overrides.                       |
| `LeapSetList::YII_2_0_50`   | Replaces the parent class `yii\base\Object`, which Yii 2.0.50 removes.                     |
| `LeapSetList::DEPRECATIONS` | Applies every release set, as `upTo('2.0.56')` does; needs Yii 2.0.50 or later.            |
| `LeapSetList::YII_22`       | Adapts code to APIs that Yii 22.0 removes or changes; valid only on Yii 22.0.              |
| `LeapSetList::UP_TO_YII_22` | Applies `DEPRECATIONS` and then `YII_22`.                                                  |
| `LeapSetList::PHP`          | Applies Rector's PHP rules up to the application's PHP version, except those Yii breaks.   |

Run `upTo()` with each Yii 2.0.x release the application moves to, as described in
[Upgrading through Yii 2.0.x releases](#upgrading-through-yii-20x-releases), and `UP_TO_YII_22` (or `YII_22`) after
Composer has installed Yii 22.0. See [Upgrading to Yii 22.0](#upgrading-to-yii-220) for the order of the steps. `PHP` is
independent of the Yii version, and `upTo()` never includes it; see [PHP set](#php-set).

## Release sets

Each `YII_2_0_*` set holds the rewrites that become valid when the application runs that Yii 2.0.x release: the new code
needs that release or an earlier one, and stays valid on every later 2.0.x release and on Yii 22.0. Replacements that
already exist in Yii 2.0.13, the supported starting point, belong to `YII_2_0_14`, the first step. A release whose
upgrade notes need no rewrite has no set.

`LeapSetList::upTo()` accepts the versions Composer uses: up to four numeric parts (`2.0.14.1`, `2.0.49.4`), an optional
leading `v`, an optional `-dev`, `-alpha`, `-beta` or `-RC` suffix, and branch versions such as `2.0.x-dev`:

- A Yii 2.0.x version returns every release set of a release lower than or equal to it, in ascending order. `2.0.40`
  returns the sets up to `YII_2_0_36`, and `2.0.57-dev`, which comes before the release 2.0.57, those up to Yii 2.0.56.
- `2.0.13` and its patch releases return an empty list: the starting point needs no rewrite, and Rector then warns that
  the configuration registers no rules or sets.
- Any `22.x` version, including development and pre-release versions such as `22.0.x-dev`, returns every release set
  followed by `YII_22`.
- A version below `2.0.13`, a version of another line, such as `2.1` or `23.0`, and a string that is not a version, such
  as `dev-master`, throw `InvalidArgumentException`.

Each rule rewrites code only when the types Rector resolves prove that the new code behaves as the release requires, and
leaves every other occurrence unchanged. The "Left unchanged" column lists those cases; review them by hand.

| Rule                                    | Code                                                                                                     | Rewritten to                                                             | Set          | Left unchanged                                                                                                                                                  |
| --------------------------------------- | -------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ | ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `RenameMethodRector` (Rector)           | `Yii::trace()`, `yii\BaseYii::trace()` and subclass calls                                                | `debug()`                                                                | `YII_2_0_14` | Calls on unrelated classes; callables and strings                                                                                                               |
| `ClassNameToClassConstantRector`        | `Foo::className()`, `self::`, `static::`, `parent::className()`, `$object::className()`                  | `Foo::class`, `static::class`, `get_class($object)`                      | `YII_2_0_14` | Classes that override `className()`, unknown classes, string receivers                                                                                          |
| `InvalidParamExceptionRector`           | `new InvalidParamException()`, `extends InvalidParamException`                                           | `InvalidArgumentException`                                               | `YII_2_0_14` | `catch`, `instanceof`, type declarations, `::class` and docblocks                                                                                               |
| `RemoveIgnoredPropertyRector`           | `Security::$passwordHashStrategy`, ignored since 2.0.7                                                   | Removed                                                                  | `YII_2_0_14` | Arrays without a `class` or `__class` item (such as `'security' => [...]`), values or receivers with side effects                                               |
| `RenameAliasMethodRector`               | `Cache::mget()`, `mset()`, `madd()`, aliases since 2.0.7                                                 | `multiGet()`, `multiSet()`, `multiAdd()`                                 | `YII_2_0_14` | Receivers of unknown type, classes or interfaces that declare `mget()` themselves, nullsafe calls, method declarations                                          |
| `RenameAliasMethodRector`               | `Dependency::getHasChanged()`, an alias since 2.0.11                                                     | `isChanged()`                                                            | `YII_2_0_14` | As above                                                                                                                                                        |
| `ReplaceInheritedClassConstantRector`   | `console\Controller::EXIT_CODE_NORMAL`, `EXIT_CODE_ERROR`                                                | `ExitCode::OK`, `ExitCode::UNSPECIFIED_ERROR`                            | `YII_2_0_14` | Subclasses that redeclare the constant, class expressions other than a variable                                                                                 |
| `ReplaceInheritedClassConstantRector`   | `IpValidator::IPV4_ADDRESS_LENGTH`, `IPV6_ADDRESS_LENGTH`                                                | `IpHelper::IPV4_ADDRESS_LENGTH`, `IPV6_ADDRESS_LENGTH`                   | `YII_2_0_14` | As above                                                                                                                                                        |
| `BuildConditionRector`                  | `QueryBuilder::buildHashCondition()` and the seven other `build*Condition()`                             | `buildCondition()` with a `HashCondition` or the operator prepended      | `YII_2_0_14` | Overrides, named or unpacked arguments, other argument counts, first-class callables                                                                            |
| `IsOldMssqlRector`                      | `mssql\QueryBuilder::isOldMssql()`                                                                       | `version_compare($this->db->getSchema()->getServerVersion(), '11', '<')` | `YII_2_0_14` | Subclasses that override `isOldMssql()`                                                                                                                         |
| `UniqueValidatorComboNotUniqueRector`   | `comboNotUnique` in `unique` rules and `UniqueValidator` configuration                                   | `message`, or removed where Yii ignores it                               | `YII_2_0_14` | A `message` that may be `null`, a non-literal `targetAttribute`, a removed value with side effects                                                              |
| `CreateJunctionMigrationTemplateRector` | `'create_junction' => '@yii/views/createJunctionMigration.php'`                                          | `'@yii/views/createTableMigration.php'`                                  | `YII_2_0_14` | Other keys and paths                                                                                                                                            |
| `UserGetAuthManagerRector`              | `$this->getAuthManager()` in `web\User` subclasses                                                       | `Yii::$app->getAuthManager()`                                            | `YII_2_0_14` | Overrides of `getAuthManager()`, receivers typed as `web\User` itself, receivers other than a variable                                                          |
| `InlineRemovedClassConstantRector`      | `DbMessageSource::CACHE_KEY_PREFIX`, `Request::CSRF_MASK_LENGTH`                                         | `'DbMessageSource'`, `8`                                                 | `YII_2_0_14` | Subclasses that redeclare the constant, class expressions other than a variable                                                                                 |
| `PdoValueParameterRector`               | `[$value, \PDO::PARAM_*]` in an array passed to `Connection::createCommand()` or `Command::bindValues()` | `new \yii\db\PdoValue($value, \PDO::PARAM_*)`                            | `YII_2_0_14` | Parameters in variables or query conditions, named or unpacked arguments, other array shapes, receivers whose class overrides the method                        |
| `RemoveStaticInlineValidatorRector`     | `static function` and `static fn` validators at the second position of a rule in `rules()` of a `Model`  | The closure without `static`                                             | `YII_2_0_36` | Closures that use `$this`, `static`, `get_called_class()` or static variables; `each` rules, `addRule()`, `DynamicModel::validateData()`, closures in variables |
| `AddParentInitCallRector`               | `init()` overrides in `yii\base\Controller` subclasses without a static `init()` call                    | `parent::init();` as the first statement                                 | `YII_2_0_36` | Overrides that call `parent::init()` later, controllers whose parent class inherits `init()` from another class, such as `rest\ActiveController`                |
| `MessageExtractTranslatorRector`        | `'translator' => 'Yii::t'` in an array with `sourcePath` or a `MessageController` class item             | `['Yii::t', '\Yii::t']`                                                  | `YII_2_0_44` | Other values, arrays without `sourcePath` or class item, subclasses of `MessageController`                                                                      |
| `RemoveIgnoredPropertyRector`           | `FileTarget::$rotateByCopy`, ignored since 2.0.46                                                        | Removed                                                                  | `YII_2_0_46` | As for `passwordHashStrategy`                                                                                                                                   |
| `InlinePoweredRector`                   | `Yii::powered()`, `yii\BaseYii::powered()`                                                               | The `Yii::t('yii', 'Powered by {yii}', ...)` call it returns             | `YII_2_0_46` | Calls with arguments, `self::`, `static::` and `parent::` calls, callables                                                                                      |
| `AddForwardedParameterRector`           | Overrides of `console\Controller::select($prompt, $options = [])` and `BaseConsole::select()`            | `$default = null` appended and passed on to `parent::` calls             | `YII_2_0_49` | Overrides with other parameter lists, bodies that use `$default`, `parent::` calls with other arguments                                                         |
| `ObjectToBaseObjectRector`              | `extends yii\base\Object` and the imports of `yii\base\Object`                                           | `extends \yii\base\BaseObject`; imports no name uses any longer removed  | `YII_2_0_50` | `instanceof`, type declarations, `new`, `::class`, strings, PHPDoc and group imports; an import that such a reference still uses                                |

The rules live in the `yii\leap\config`, `yii\leap\constant`, `yii\leap\method` and `yii\leap\name` namespaces.
`DEPRECATIONS` applies every set of the table, so it needs Yii 2.0.50 or later: on earlier releases some rewrites change
behavior. Before Yii 2.0.46, `'rotateByCopy' => false` still selected rotation by rename and `Yii::powered()` linked to
`http://www.yiiframework.com/`; before Yii 2.0.50, a class that extended `yii\base\Object` still matched `instanceof`
checks and type declarations of that class. The rules give the same result whichever Yii 2.0.x release, or Yii 22.0, the
analyzed project has installed: none of them depends on a class or member that only a newer release declares.

The rules that read configuration arrays, here and in the Yii 22.0 set, leave an array unchanged when its literal does
not prove the value of an option: the array repeats the key, unpacks another array into it, or has a key that is not a
string or integer literal. They remove a value only when it is written as a literal, a constant, a variable, or an
array, strict comparison or condition of those: any other expression, such as a call, an assignment, a property read or
a string conversion, may run code that the removal would drop.

Notes on the behavior of individual rules:

- `ClassNameToClassConstantRector`: `className()` returns the late static binding class, so `self::className()` and
  `parent::className()` also become `static::class`. Yii 22.0 keeps `className()` without a deprecation, so this rewrite
  is a cleanup there rather than a requirement. `::class` needs PHP 5.5, while Yii 2.0.13 to 2.0.49 support PHP 5.4:
  skip the rule on PHP 5.4.
- `InvalidParamExceptionRector`: on Yii 2.0.x `InvalidArgumentException` extends `InvalidParamException`, so the new
  instances are still caught by existing `catch (InvalidParamException $e)` blocks. The user-visible exception name
  changes from "Invalid Parameter" to "Invalid Argument".
- `RenameAliasMethodRector`: `Yii::$app->cache` and the other expressions that start at `Yii::$app` are typed through
  `yii\BaseYii::$app`, because Yii 2.0.x does not autoload `Yii.php`. A cache component whose class overrides `mget()`
  cannot be detected from a call on `Yii::$app->cache`; after the rewrite, that override no longer runs.
- `ReplaceInheritedClassConstantRector`: Yii 2.0.14 removes the address length constants from `IpValidator`, so code
  that still reads them fails there; `IpHelper` declares them with the same values from Yii 2.0.14.
- `BuildConditionRector`: `buildHashCondition($condition, $params)` becomes
  `buildCondition(new \yii\db\conditions\HashCondition($condition), $params)`, which is what Yii 2.0.x does; passing the
  array directly would build different SQL for an empty array.
- `PdoValueParameterRector`: Yii 2.0.14.2 and later releases, including Yii 22.0, bind both forms with the same value
  and type; Yii 2.0.14 and 2.0.14.1 bind only `PdoValue`. A command class configured through `Connection::$commandMap`
  that overrides `bindValues()` cannot be seen from the call.
- `RemoveStaticInlineValidatorRector`: from Yii 2.0.36 the validator binds the closure to the model, which PHP refuses
  for a static closure with the warning "Cannot bind an instance to a static closure"; Yii's error handler turns it into
  an exception. Without `static`, a closure that uses neither the object nor the class it is bound to behaves the same
  on every release. A coding standard fixer that adds `static` to closures, such as PHP-CS-Fixer's `static_lambda`,
  brings the failure back; exclude the model files from it.
- `AddParentInitCallRector`: from Yii 2.0.36, `yii\base\Controller::init()` resolves the `request` and `response`
  properties; without the call they stay the strings `'request'` and `'response'`, so CSRF validation of web
  controllers, `redirect()`, `asJson()` and similar methods fail. Before Yii 2.0.36 the call reaches the empty
  `yii\base\BaseObject::init()`. Like every controller from Yii 2.0.36, the controller then needs the `request` and
  `response` components when it is created.
- `MessageExtractTranslatorRector`: on PHP 8, `'Yii::t'` does not match `\Yii::t()` calls, so `yii message/extract`
  missed their messages; on PHP 7 both values extract the same messages.
- `AddForwardedParameterRector`: an override without the parameter is incompatible with the method of Yii 2.0.49, a
  fatal error on PHP 8. The added parameter is also compatible with the method of earlier releases.
- `ObjectToBaseObjectRector`: `yii\base\Object` is an empty subclass of `yii\base\BaseObject` on Yii 2.0.13 to 2.0.49.
  PHP 7.2 and later cannot declare a class named `Object`, so on the PHP versions that Yii 2.0.50 requires, code that
  still names it fails to load; an unaliased import of it is a compile error. Names are matched as written, without
  reflection.
- `InlinePoweredRector`: Yii 2.0.x and Yii 22.0 ship no translation of the two messages, so the call renders the same
  English text on both unless the application translates the `yii` category itself, which the call keeps using.
- The rules emit fully qualified names, such as `\yii\console\ExitCode::OK`. `withImportNames()` imports them and, by
  default, removes the imports that become unused. Without it, the rules that replace a removed class
  (`InvalidParamExceptionRector`, `ObjectToBaseObjectRector` and, in the Yii 22.0 set, `ApcCacheToApcuCacheRector` and
  `InvalidParamExceptionTypeRector`) remove the imports of that class that the code no longer uses. Apart from
  `ObjectToBaseObjectRector`, they keep an import that a PHPDoc comment, such as `@throws`, still names; the detection
  rules report it until the comment is changed.

## Upgrading through Yii 2.0.x releases

Move the application one release at a time, or several at once, from Yii 2.0.13 to the newest 2.0.x:

1. When the target release raises the minimum PHP version (see the table below), move the application to that PHP
   version and raise `require.php` in `composer.json` first; [PHP set](#php-set) then upgrades the code as a step of its
   own.
2. Require the target release of `yiisoft/yii2` with Composer.
3. Run Rector with `LeapSetList::upTo()` and that release, first with `--dry-run`, and review the diff.
4. Read the notes of the release in Yii's [UPGRADE.md](https://github.com/yiisoft/yii2/blob/master/framework/UPGRADE.md)
   for the changes no rule covers, run the application's tests and commit the result.

The rules give the same result whichever release is installed, so both orders of steps 2 and 3 are valid. Requiring the
release first is recommended: Rector then resolves the classes of the extensions the application will run with, such as
a base controller that a newer extension release gives an `init()` method, and the tests run on the final state right
after the rewrite. Running Rector first works as well, but the rewritten code can need the new release, for example
`Yii::debug()`, which Yii 2.0.13 does not declare; commit both changes together. `upTo()` of a later release also
applies the sets of the earlier ones, which find nothing left to rewrite in code they already processed.

Releases with upgrade notes, the section of UPGRADE.md that describes each one, and what the sets rewrite there; read
the remaining notes of each release in UPGRADE.md:

| Release | UPGRADE.md section                                  | Rewritten by the sets                                                                                                                                                                                                    |
| ------- | --------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 2.0.14  | Upgrade from Yii 2.0.13                             | `YII_2_0_14`: `Yii::trace()`, `className()`, `InvalidParamException`, `IpValidator` constants, `[$value, \PDO::PARAM_*]` parameters, `build*Condition()`, `isOldMssql()`, and the deprecations of Yii 2.0.13 and earlier |
| 2.0.15  | Upgrade from Yii 2.0.14                             | None                                                                                                                                                                                                                     |
| 2.0.16  | Upgrade from Yii 2.0.15                             | None                                                                                                                                                                                                                     |
| 2.0.17  | Upgrade from Yii 2.0.16                             | None                                                                                                                                                                                                                     |
| 2.0.21  | Upgrade from Yii 2.0.20                             | None                                                                                                                                                                                                                     |
| 2.0.29  | Upgrade from Yii 2.0.28                             | None                                                                                                                                                                                                                     |
| 2.0.31  | Upgrade from Yii 2.0.30                             | None                                                                                                                                                                                                                     |
| 2.0.32  | Upgrade from Yii 2.0.31                             | None                                                                                                                                                                                                                     |
| 2.0.33  | Upgrade from Yii 2.0.32                             | None                                                                                                                                                                                                                     |
| 2.0.35  | Upgrade from Yii 2.0.34                             | None                                                                                                                                                                                                                     |
| 2.0.36  | Upgrade from Yii 2.0.35                             | `YII_2_0_36`: `static` closure validators, `parent::init()` in controller `init()` overrides                                                                                                                             |
| 2.0.37  | Upgrade from Yii 2.0.36                             | None                                                                                                                                                                                                                     |
| 2.0.38  | Upgrade from Yii 2.0.37                             | None                                                                                                                                                                                                                     |
| 2.0.39  | Upgrade from Yii 2.0.38                             | None                                                                                                                                                                                                                     |
| 2.0.40  | Upgrade from Yii 2.0.39.3                           | None                                                                                                                                                                                                                     |
| 2.0.41  | Upgrade from Yii 2.0.40                             | None                                                                                                                                                                                                                     |
| 2.0.42  | Upgrade from Yii 2.0.41                             | None                                                                                                                                                                                                                     |
| 2.0.43  | Upgrade from Yii 2.0.42                             | None                                                                                                                                                                                                                     |
| 2.0.44  | Upgrade from Yii 2.0.43                             | `YII_2_0_44`: the `translator` of message extraction configuration                                                                                                                                                       |
| 2.0.45  | Upgrade from Yii 2.0.44                             | None                                                                                                                                                                                                                     |
| 2.0.46  | Upgrade from Yii 2.0.45                             | `YII_2_0_46`: `rotateByCopy` configuration, `Yii::powered()`                                                                                                                                                             |
| 2.0.47  | Upgrade from Yii 2.0.46                             | None                                                                                                                                                                                                                     |
| 2.0.49  | Upgrade from Yii 2.0.48                             | `YII_2_0_49`: `select()` overrides                                                                                                                                                                                       |
| 2.0.50  | Upgrade from Yii 2.0.49 and Upgrade from Yii 2.0.50 | `YII_2_0_50`: classes extending `yii\base\Object`                                                                                                                                                                        |
| 2.0.52  | Upgrade from Yii 2.0.51                             | None                                                                                                                                                                                                                     |
| 2.0.53  | Upgrade from Yii 2.0.52                             | None                                                                                                                                                                                                                     |
| 2.0.54  | Upgrade from Yii 2.0.53                             | None                                                                                                                                                                                                                     |
| 2.0.56  | Upgrade from Yii 2.0.55                             | None                                                                                                                                                                                                                     |

A section "Upgrade from Yii 2.0.N" describes the release after 2.0.N; the section "Upgrade from Yii 2.0.50" describes
2.0.50 itself. Releases without a section, such as 2.0.48 and 2.0.55, have only changelog entries. "None" means the
notes of that release ask for behavior, configuration, database or environment changes that no rule can make safely.

Minimum PHP version of each Yii release, from the `php` requirement of its `composer.json`:

| Yii release            | Minimum PHP |
| ---------------------- | ----------- |
| 2.0.13 to 2.0.49       | 5.4         |
| 2.0.50 to 2.0.53       | 7.3         |
| 2.0.54 and later 2.0.x | 7.4         |
| 22.0                   | 8.3         |

The rewrites of the release sets need no newer PHP version than the release they belong to, except `::class`, which
`ClassNameToClassConstantRector` writes and which needs PHP 5.5.

## Yii 22.0 set

`LeapSetList::YII_22` rewrites code that would fail on Yii 22.0 into code that only Yii 22.0 accepts, so apply it once
the application requires Yii 22.0. Each rule rewrites code only when the new form provably behaves like the old one and
leaves every other occurrence unchanged; the "Left unchanged" column lists the cases to review by hand. The rules match
removed classes by name and check class hierarchies through classes that both lines declare, so they give the same
result whether the analyzed project has Yii 2.0.x or Yii 22.0 installed.

| Rule                               | Yii 2.0.x code                                                                                                                                                                                                                                                                                                                       | Yii 22.0 code                                                                  | Left unchanged                                                                                                                                                                               |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ApcCacheToApcuCacheRector`        | `ApcCache` with `'useApcu' => true` in configuration arrays and `new ApcCache([...])`; `useApcu` on `ApcuCache`                                                                                                                                                                                                                      | `ApcuCache`, without `useApcu`                                                 | `ApcCache` without `useApcu` or with another value (legacy APC), subclasses, class names given as other expressions, type references                                                         |
| `InvalidParamExceptionTypeRector`  | `catch`, `instanceof`, parameter, return and property types naming `InvalidParamException`                                                                                                                                                                                                                                           | `InvalidArgumentException`                                                     | `::class`, strings and PHPDoc; a `catch` clause after one that already catches `InvalidArgumentException`                                                                                    |
| `AddForwardedParameterRector`      | Overrides of `Query::populate($rows)`, `ActiveQueryTrait::createModels($rows)`, `ActiveRecord::populateRecord($record, $row)`, `ActiveRecord::getTableSchema()`                                                                                                                                                                      | `$db = null` appended and passed on to `parent::` calls with the old arguments | Overrides with other parameter lists or a variadic parameter, bodies that use `$db`, `parent::` calls in closures or with named or unpacked arguments                                        |
| `AddOverrideReturnTypeRector`      | Overrides of `BaseObject::className()`, `InlineAction::runWithParams()`, the `InCondition` getters, the `InConditionBuilder` methods, the MSSQL `PDO` methods, and the `ArrayAccess`, `Countable`, iterator and session handler methods of `CookieCollection`, `HeaderCollection`, `Session`, `SessionHandler` and `SessionIterator` | The return type Yii 22.0 declares                                              | Methods that may end without `return`, contain `return;` or `yield`, or return a value whose native type does not prove the type; for `void`, methods that return a value or contain `yield` |
| `MakeOverridePublicRector`         | `protected` overrides of `Captcha::getClientOptions()`                                                                                                                                                                                                                                                                               | `public`                                                                       | Methods of other classes, such as `ActiveForm::getClientOptions()`, which stays `protected`                                                                                                  |
| `RemoveObsoletePropertyRector`     | `commandClass` set to `yii\db\Command`; `disableJsonSupport`, `disableArraySupport` and `deserializeArrayColumnToArrayExpression` set to `false`                                                                                                                                                                                     | Removed                                                                        | Other values, values that are not constant expressions, subclasses that declare the property, arrays without a class item, assignments                                                       |
| `InlineRemovedClassConstantRector` | `ErrorException::E_HHVM_FATAL_ERROR`                                                                                                                                                                                                                                                                                                 | `16777217`                                                                     | Subclasses that redeclare the constant, class expressions other than a variable                                                                                                              |

Notes on the behavior of individual rules:

- `ApcCacheToApcuCacheRector`: `ApcCache` without `useApcu` uses the legacy APC extension, which Yii 22.0 does not
  support; replace it with another cache by hand.
- `InvalidParamExceptionTypeRector`: on Yii 22.0 `InvalidArgumentException` extends `\BadMethodCallException` and
  nothing can throw `InvalidParamException`, so a `catch (InvalidParamException $e)` that caught both classes on Yii
  2.0.x catches exactly the same exceptions as `catch (InvalidArgumentException $e)`.
- `AddForwardedParameterRector`: Yii 22.0 populates Active Record models through the connection of the query, which it
  passes as `$db`; forwarding it keeps an override consistent with the framework method it calls.
- `AddOverrideReturnTypeRector`: only native types count, so a value documented as `@return string` without a native
  type does not prove `string`. A `return parent::className()` in an override of `className()` does, because Yii 22.0
  declares the type on the parent. `void` is added to `offsetSet()`, `offsetUnset()`, `rewind()` and `next()` overrides
  that return no value, including abstract ones.
- `RemoveObsoletePropertyRector`: Yii 22.0 returns PostgreSQL array columns as PHP arrays, which Yii 2.0.x does only
  with `'deserializeArrayColumnToArrayExpression' => false`. With the default `true`, the values change from
  `ArrayExpression` objects to arrays on Yii 22.0, so that configuration is left for review.

The rules of `YII_22` live in the same namespaces as the deprecation rules.

## Upgrading to Yii 22.0

Every rule of the release sets and of `YII_22` gives the same result whether the analyzed project has Yii 2.0.x or Yii
22.0 installed. Rules that prove a rewrite through a deprecated member, for example by checking that a call reaches the
`mget()` that `yii\caching\Cache` declares, accept the member being absent, as on Yii 22.0, as long as no class below
the framework class declares it, its `set` method or its own `__call()` or `__set()`. So `UP_TO_YII_22` performs the
whole upgrade after the Composer switch. The lower-risk path tests each step on a working application:

1. While the application requires Yii 2.0.x, step through the releases as described in
   [Upgrading through Yii 2.0.x releases](#upgrading-through-yii-20x-releases), up to the newest 2.0.x release, where
   `upTo()` returns the same sets as `LeapSetList::DEPRECATIONS`; run the tests and commit the result.
2. Run `vendor/bin/leap check 22.0` (see [Checking the environment](#checking-the-environment)) and fix what can be
   fixed before the switch: the PHP and database server versions, the Composer autoload rules and the asset packages.
3. Require Yii 22.0 with Composer, together with the extensions that the check lists, see
   [Raising the Composer constraints](#raising-the-composer-constraints).
4. Apply `LeapSetList::YII_22`, or `LeapSetList::UP_TO_YII_22` (the same sets as `upTo('22.0')`) if step 1 was skipped,
   and review the diff together with the
   [Yii 22.0 upgrade guide](https://github.com/yiisoft/yii2/blob/22.0/framework/UPGRADE-22.md).
5. On SQL Server, run the [migrations](#sql-server-migrations) in the maintenance window in which the Yii 22.0 code is
   deployed, before it serves requests.

A behavior attached at runtime that provides a property or method of the same name as a removed member cannot be seen by
any rule; review such behaviors by hand.

## PHP set

`LeapSetList::PHP` registers the rules of Rector's version-based PHP set and its polyfill set, the sets that
`withPhpSets()` adds, except the rules listed below, and keeps Rector's mechanics:

- Rector reads the PHP version from the lower bound of `require.php` in the `composer.json` of the directory it runs
  from, or `config.platform.php` when `require.php` is missing. The set fails with Rector's own message when neither
  exists, as `withPhpSets()` does, instead of falling back to the PHP version that runs Rector.
- A rule applies only when that version reaches the rule's minimum PHP version. Rector lists a few rules in its PHP sets
  without a minimum version, such as `ExplicitPublicClassMethodRector` and `RemoveParentCallWithoutParentRector`; their
  results are valid on every PHP version.
- The configured rules, such as the PHP 8.5 renames of `PDO::MYSQL_ATTR_*` to `Pdo\Mysql::ATTR_*` and the removal of
  `curl_close()`, are registered only when the version reaches the PHP version they target.
- When the application's own `require` lists a `symfony/polyfill-php*` package, Rector also applies the rules that the
  polyfill makes safe, such as `str_contains()`, above the declared version.

To upgrade, raise `require.php` to the level the application's Yii release allows, apply the set, review the diff and
run the application's tests:

| Yii release            | `require.php` |
| ---------------------- | ------------- |
| 2.0.13 to 2.0.49       | `>=5.4`       |
| 2.0.50 to 2.0.53       | `>=7.3`       |
| 2.0.54 and later 2.0.x | `>=7.4`       |
| 22.0                   | `>=8.3`       |

```php
return RectorConfig::configure()
    ->withPaths([__DIR__ . '/controllers', __DIR__ . '/models'])
    ->withBootstrapFiles([__DIR__ . '/vendor/yiisoft/yii2/Yii.php'])
    ->withSets([LeapSetList::PHP]);
```

The set never registers these rules:

| Rector rule                                             | PHP | Reason                                                                                                                                                                                               |
| ------------------------------------------------------- | --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `RemoveExtraParametersRector`                           | 7.1 | Drops arguments beyond the parameters of the resolved method, which an override that declares more parameters still reads.                                                                           |
| `GetClassOnNullRector`                                  | 7.2 | `get_class($x)` becomes `$x !== null ? get_class($x) : self::class`: the operand runs twice and `null` yields the enclosing class instead of an error.                                               |
| `ChangeSwitchToMatchRector`                             | 8.0 | `switch` compares loosely and `match` strictly, so a `switch` with `true` or `false` cases on an untyped model attribute that `load()` filled with `'1'` takes another branch.                       |
| `ClassPropertyAssignToConstructorPromotionRector`       | 8.0 | Renames constructor parameters, which `Yii::createObject()` and `'__construct()'` configuration pass by name, and moves assignments ahead of `parent::__construct($config)`.                         |
| `GetDebugTypeRector`                                    | 8.0 | `get_debug_type()` returns `int`, `float`, `bool` and `null` where `gettype()` returned `integer`, `double`, `boolean` and `NULL`, which breaks code that compares the names.                        |
| `MbStrContainsRector`                                   | 8.0 | Keeps the encoding argument, so `mb_strpos($s, $n, 0, Yii::$app->charset) !== false` becomes `str_contains()` with three arguments, which throws `ArgumentCountError`.                               |
| `ArrayToFirstClassCallableRector`                       | 8.1 | `[$this, 'handler']` in a variable or configuration array becomes `$this->handler(...)`, a new closure each time, so `Component::off()`, which compares handlers by identity, no longer detaches it. |
| `ClosureDelegatingCallToFirstClassCallableRector`       | 8.1 | Yii calls callbacks in configuration arrays with extra arguments (`DataColumn::$value` receives four), so `array_sum(...)` throws `ArgumentCountError`.                                              |
| `ArrowFunctionDelegatingCallToFirstClassCallableRector` | 8.1 | The same extra arguments reach the delegated function, so `max(...)` compares the key, the index and the column too.                                                                                 |
| `OrdSingleByteRector`                                   | 8.5 | `ord($s)` becomes `ord($s[0])`, which raises an "Uninitialized string offset" warning for an empty string; Yii's error handler turns it into an `ErrorException`.                                    |
| `SleepToSerializeRector`                                | 8.5 | Rewrites `__sleep()` into a generated `__serialize()` also in subclasses of `yii\db\Connection` and `yii\db\BatchQueryResult`, which define serialization hooks; no option limits it.                |
| `WakeupToUnserializeRector`                             | 8.5 | The generated `__unserialize()` assigns only keys that match property names, so protected and private state, whose serialized keys are mangled, is lost.                                             |

The PHP 8.6 function aliases (`is_integer()` to `is_int()` and similar) and the removal of the third argument of
`define()` are not applied either: Rector registers them only in its deprecated `php86.php` set, without the PHP version
bound that the version-based set gives every other configured rule.

Three groups of entries of the configured rules are left out as well. `jpeg2wbmp()` and `png2wbmp()` are not renamed to
`imagecreatefromjpeg()` and `imagecreatefrompng()`: the removed functions convert a file with five arguments, and the
new ones load it with one. The `PDO::pgsql*()` and `PDO::sqlite*()` methods are not renamed to their PHP 8.5 names,
which only `Pdo\Pgsql` and `Pdo\Sqlite` declare, while `new PDO()`, as Yii creates its connections, returns a plain
`PDO`. `PDO::SQLITE_ATTR_OPEN_FLAGS` is not renamed, because the constant Rector names does not exist.

`ReturnNeverTypeRector` (PHP 8.1) is registered with a constraint. It adds a `never` return type to methods that always
throw, and an override that returns normally then fails to load. The set calls `withTypeGuardedClasses()` with
`yii\base\BaseObject`, so Rector skips the methods of non-final classes that extend it: controllers, models, components
and widgets. Methods of final classes and of classes outside that hierarchy still get `never`.

Every other rule of the version-based set is registered, including high-volume rules such as short array syntax,
`list()` destructuring, `??=`, `str_contains()` and `#[\Override]` on redeclared properties (PHP 8.5). Skip any of them
with `withSkip()`, as shown in [Skipping a rule](#skipping-a-rule).

Options of the application's configuration that interact with the set:

- Excluded rules are not registered, rather than skipped, so a `withSkip()` entry of the application cannot enable one
  elsewhere: Rector stores each skipped rule once, and a path-limited entry for a rule would replace a skip of that rule
  everywhere. Only an explicit `withRules()` adds an excluded rule.
- `withPhpSets()`, `withPhpLevel()` and Rector's `SetList`/`LevelSetList` PHP sets register the excluded rules again; do
  not combine them with `LeapSetList::PHP`.
- `withTypeGuardedClasses()` replaces the list that the set gives; include `yii\base\BaseObject` in it. The guard also
  applies to the type declaration rules of the application's other sets.
- `withPhpVersion()` changes the minimum version check of the rules but not the configured rules, which the set binds
  when it loads. Change `require.php` instead.
- The set also rewrites files that must keep running on older PHP versions, such as a requirements checker; skip their
  paths.

Rector can stop on a few large class files, such as `yii\base\Model`, with a "Failed to scan trailing parameter comment"
system error while it writes other files, with `withPhpSets()` as well; running it again applies the rest.

## Skipping a rule

`withSkip()` disables a rule for the whole configuration or for some paths. The rules of `LeapSetList::PHP` are Rector's
own classes, such as `Rector\Php74\Rector\Assign\NullCoalescingOperatorRector`:

```php
<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\config\RemoveIgnoredPropertyRector;
use yii\leap\LeapSetList;
use yii\leap\method\ClassNameToClassConstantRector;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/controllers', __DIR__ . '/models'])
    ->withSets([LeapSetList::DEPRECATIONS])
    ->withSkip(
        [
            RemoveIgnoredPropertyRector::class,
            ClassNameToClassConstantRector::class => [__DIR__ . '/models/legacy'],
        ],
    );
```

## Running Rector

Preview the changes without modifying files, then apply them:

```bash
vendor/bin/rector process --dry-run
vendor/bin/rector process
```

Review the resulting diff before committing it.

## Detecting upgrade changes

The Rector sets rewrite only what they can prove correct. Most upgrade changes cannot be rewritten safely: a removed
method without replacement, an override whose framework method is no longer called, a property that a release starts to
declare, a behavior that changes for some arguments. The package reports them with PHPStan rules, so an application
learns what changes, where, and what to do, before and after it switches Yii versions.

Each finding is reported only when the code provably reaches the framework symbol: the receiver, the configured class or
the parent class must be the framework class or a subclass that does not handle the member itself. Code whose types are
unknown is never reported, and every rule gives the same findings whether the project has Yii 2.0.x or Yii 22.0
installed.

### Enabling the detection

PHPStan is installed with Rector, which requires it. Include the configuration of the package in a PHPStan configuration
of the application, and set the Yii version that the application upgrades to:

```neon
includes:
    - vendor/yii2-extensions/leap/extension.neon

parameters:
    level: 0
    paths:
        - controllers
        - models
        - config
    leap:
        targetYii: '22.0'
```

`phpstan/extension-installer` does not include the file: the package declares no PHPStan extension in `composer.json`,
so installing it for Rector never adds findings to an existing PHPStan run. On Yii 2.0.x, add
`vendor/yiisoft/yii2/Yii.php` to `bootstrapFiles` when the analysis reports `Yii` as an unknown class; the rules read a
`Yii` class that the analysis does not know as `yii\BaseYii`.

To run only the detection rules, without the rules of a PHPStan level, use a separate configuration with
`customRulesetUsed` and no `level`. `vendor/bin/leap init` writes one for the application. By hand, exclude the files
that redeclare `Yii` for IDE autocompletion, because PHPStan would read them in place of the framework class:

```neon
includes:
    - vendor/yii2-extensions/leap/extension.neon

parameters:
    customRulesetUsed: true
    paths:
        - controllers
        - models
        - config
    excludePaths:
        - config/__autocomplete.php
    leap:
        targetYii: '22.0'
        currentYii: '2.0.56'
```

```bash
vendor/bin/phpstan analyse --configuration=phpstan-leap.neon
```

Rules that other installed PHPStan extensions register, such as `phpstan/phpstan-strict-rules`, still run; every finding
of the package has an identifier that starts with `leap.`.

### Parameters

| Parameter               | Default  | Purpose                                                                                                |
| ----------------------- | -------- | ------------------------------------------------------------------------------------------------------ |
| `leap.targetYii`        | `2.0.56` | Yii version that the application upgrades to; changes of every release up to it are reported.          |
| `leap.currentYii`       | `null`   | Yii version that the application runs; behavior, signature and collision changes up to it are omitted. |
| `leap.componentClasses` | `{}`     | Component ids mapped to the class that the analysis assumes for them; off by default.                  |

`targetYii` and `currentYii` accept the versions that `LeapSetList::upTo()` accepts, from `2.0.13` to any `22.x`, and
compare them in the same way, so the findings for a target match the sets that `upTo()` returns for it. The default is
the newest released Yii 2.0.x, as for `LeapSetList::DEPRECATIONS`. An application on Yii 2.0.30 that prepares Yii 2.0.40
sets `targetYii: '2.0.40'` and `currentYii: '2.0.30'`; one that prepares the major upgrade sets `targetYii: '22.0'`.
Deprecations and removals are reported whatever `currentYii` is, because they remain to be resolved.

`componentClasses` is the only check that relies on an assumption. With
`componentClasses: {cache: yii\caching\Cache, security: yii\base\Security}`, the rules treat the configuration of
`components.security` without a `class` item as a `yii\base\Security` configuration, and `Yii::$app->cache` or
`Yii::$app->get('cache')` as a `yii\caching\Cache` where the analysis knows no concrete class for them. Such findings
never suggest a Rector set, because the sets make no assumption.

### Reading a finding

A finding names the code, the framework symbol and the Yii release of the change, and its tip gives the action. When a
Rector set of the package rewrites the code, the tip names the `upTo()` call to run instead. Two findings of
`vendor/bin/phpstan analyse --error-format=prettyJson` for a Yii 2.0.13 controller with `targetYii: '22.0'`:

```json
[
  {
    "message": "Call to yii\\BaseYii::trace(): deprecated since Yii 2.0.14 in favor of Yii::debug() and removed in Yii 22.0.",
    "line": 20,
    "ignorable": true,
    "tip": "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code.",
    "identifier": "leap.removedMethod"
  },
  {
    "message": "Call to yii\\web\\View::registerJs(): Yii 22.0 no longer registers jQuery for POS_READY and POS_LOAD scripts, which it wraps in DOMContentLoaded and load listeners, and this script uses jQuery.",
    "line": 32,
    "ignorable": true,
    "tip": "Register yii\\web\\JqueryAsset for the view (or install yiisoft/yii2-jquery), or rewrite the script without jQuery.",
    "identifier": "leap.changedBehavior"
  }
]
```

The table format of PHPStan prints the same message, identifier and tip under each line.

| Identifier              | Meaning                                                                                           |
| ----------------------- | ------------------------------------------------------------------------------------------------- |
| `leap.removedClass`     | Reference to a class that a release deprecates and removes.                                       |
| `leap.removedMethod`    | Call, callable or override of a method that a release deprecates and removes.                     |
| `leap.removedProperty`  | Access, declaration or configuration option of a property that a release deprecates and removes.  |
| `leap.removedPath`      | Alias, file, view or DSN that a release removes.                                                  |
| `leap.deprecatedMember` | Use of a member that a release deprecates without removing it.                                    |
| `leap.changedSignature` | Declaration or argument that a native signature of a release makes incompatible.                  |
| `leap.changedBehavior`  | Code that keeps running, but whose result changes with a release.                                 |
| `leap.memberCollision`  | Member of an application class that a release starts to declare, call or assign in the framework. |

### Upgrade workflow

1. Set `targetYii` to the release that the application upgrades to, and `currentYii` to the one it runs.
2. Run the detection and read the findings.
3. Run Rector with `LeapSetList::upTo()` of the target; it rewrites the code whose findings name a set.
4. Run the detection again: the remaining findings need a manual change. Fix them and run the application's tests.
5. Require the target release with Composer, run the tests again, and repeat from step 1 for the next release.

Findings whose tip names `LeapSetList::YII_22` concern Yii 22.0 code; run that set once the application requires Yii
22.0, as described in [Upgrading to Yii 22.0](#upgrading-to-yii-220).

### Detected changes

The list is generated from the registry `config/detections.php`; a test of the package fails when it differs. "Reported
at" names the code positions: calls (`call`, `nullsafeCall`, `staticCall`), `callable` arrays and strings,
`methodDeclaration` and `propertyDeclaration` in subclasses, property `fetch` and `assign`, configuration arrays
(`classConfig` with a `class` item, `newConfig` passed to `new`, `validatorRule` and `eachRule` in `rules()`,
`componentConfig`), class references (`new`, `extends`, `implements`, `instanceof`, `catch`, `type`, `classConstant` for
`::class`, `staticAccess`, `classString`, `import`, `classItem`), string literals (`text`) and `include` paths.

<!-- detections:start -->

#### Yii 2.0.14

| Symbol                                            | Reported at                                                                                                    | Identifier             | Rewritten by | Inventory          |
| ------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- | ---------------------- | ------------ | ------------------ |
| `yii\BaseYii::trace()`                            | staticCall                                                                                                     | `leap.removedMethod`   | `YII_2_0_14` | D01                |
| `yii\BaseYii::trace()`                            | callable                                                                                                       | `leap.removedMethod`   | none         | D01                |
| `yii\base\InvalidParamException`                  | new, extends                                                                                                   | `leap.removedClass`    | `YII_2_0_14` | D05, V2014-12      |
| `yii\base\InvalidParamException`                  | catch, instanceof, type                                                                                        | `leap.removedClass`    | `YII_22`     | D05, N01           |
| `yii\base\InvalidParamException`                  | classConstant, staticAccess, classString, import, classItem                                                    | `leap.removedClass`    | none         | D05                |
| `yii\base\Security::$passwordHashStrategy`        | classConfig, newConfig, componentConfig                                                                        | `leap.removedProperty` | `YII_2_0_14` | D06, V2014-B01     |
| `yii\base\View::$cacheStack`                      | fetch, assign                                                                                                  | `leap.removedProperty` | none         | D09, V2014-16      |
| `yii\base\View::$dynamicPlaceholders`             | fetch, assign                                                                                                  | `leap.removedProperty` | none         | D10, V2014-17      |
| `yii\caching\Cache::madd()`                       | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D13                |
| `yii\caching\Cache::madd()`                       | nullsafeCall, staticCall, callable, methodDeclaration                                                          | `leap.removedMethod`   | none         | D13                |
| `yii\caching\Cache::mget()`                       | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D11                |
| `yii\caching\Cache::mget()`                       | nullsafeCall, staticCall, callable, methodDeclaration                                                          | `leap.removedMethod`   | none         | D11                |
| `yii\caching\Cache::mset()`                       | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D12                |
| `yii\caching\Cache::mset()`                       | nullsafeCall, staticCall, callable, methodDeclaration                                                          | `leap.removedMethod`   | none         | D12                |
| `yii\caching\Dependency::getHasChanged()`         | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D14                |
| `yii\caching\Dependency::getHasChanged()`         | nullsafeCall, staticCall, callable, methodDeclaration                                                          | `leap.removedMethod`   | none         | D14                |
| `yii\caching\XCache`                              | new, extends, implements, instanceof, catch, type, classConstant, staticAccess, classString, import, classItem | `leap.removedClass`    | none         | V2054-02, C03, C04 |
| `yii\caching\ZendDataCache`                       | new, extends, implements, instanceof, catch, type, classConstant, staticAccess, classString, import, classItem | `leap.removedClass`    | none         | V2054-02, C03, C04 |
| `yii\db\ActiveQuery::populate()`                  | methodDeclaration                                                                                              | `leap.changedBehavior` | none         | V2014-07           |
| `yii\db\ActiveQueryTrait::createModels()`         | methodDeclaration                                                                                              | `leap.changedBehavior` | none         | V2014-07           |
| `yii\db\Connection::$commandClass`                | classConfig, newConfig, componentConfig                                                                        | `leap.removedProperty` | `YII_22`     | D17, V2014-15, N03 |
| `yii\db\Connection::$commandClass`                | fetch, assign                                                                                                  | `leap.removedProperty` | none         | D17, V2014-15      |
| `yii\db\Expression`                               | instanceof, type                                                                                               | `leap.changedBehavior` | none         | V2014-03           |
| `yii\db\QueryBuilder::$conditionBuilders`         | fetch, assign, propertyDeclaration                                                                             | `leap.removedProperty` | none         | D20, V2014-06      |
| `yii\db\QueryBuilder::buildAndCondition()`        | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D22                |
| `yii\db\QueryBuilder::buildAndCondition()`        | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D22                |
| `yii\db\QueryBuilder::buildBetweenCondition()`    | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D24                |
| `yii\db\QueryBuilder::buildBetweenCondition()`    | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D24                |
| `yii\db\QueryBuilder::buildExistsCondition()`     | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D27                |
| `yii\db\QueryBuilder::buildExistsCondition()`     | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D27                |
| `yii\db\QueryBuilder::buildHashCondition()`       | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D21                |
| `yii\db\QueryBuilder::buildHashCondition()`       | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D21                |
| `yii\db\QueryBuilder::buildInCondition()`         | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D25                |
| `yii\db\QueryBuilder::buildInCondition()`         | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D25                |
| `yii\db\QueryBuilder::buildLikeCondition()`       | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D26                |
| `yii\db\QueryBuilder::buildLikeCondition()`       | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D26                |
| `yii\db\QueryBuilder::buildNotCondition()`        | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D23                |
| `yii\db\QueryBuilder::buildNotCondition()`        | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D23                |
| `yii\db\QueryBuilder::buildSimpleCondition()`     | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D28                |
| `yii\db\QueryBuilder::buildSimpleCondition()`     | nullsafeCall, staticCall, methodDeclaration                                                                    | `leap.removedMethod`   | none         | D28                |
| `yii\db\mssql\QueryBuilder::isOldMssql()`         | call                                                                                                           | `leap.removedMethod`   | `YII_2_0_14` | D29                |
| `yii\db\mssql\QueryBuilder::isOldMssql()`         | methodDeclaration                                                                                              | `leap.removedMethod`   | none         | D29, S9.09         |
| `yii\db\mssql\QueryBuilder::isOldMssql()`         | nullsafeCall, staticCall                                                                                       | `leap.removedMethod`   | none         | D29                |
| `yii\validators\UniqueValidator::$comboNotUnique` | classConfig, validatorRule                                                                                     | `leap.removedProperty` | `YII_2_0_14` | D36, V2014-B09     |
| `yii\validators\UniqueValidator::$comboNotUnique` | newConfig, fetch, assign                                                                                       | `leap.removedProperty` | none         | D36, V2014-B09     |
| `yii\web\User::getAuthManager()`                  | staticCall, methodDeclaration                                                                                  | `leap.removedMethod`   | none         | D40                |
| `~^@yii/views/createJunctionMigration\.php$~`     | text                                                                                                           | `leap.removedPath`     | `YII_2_0_14` | D37, V2014-B10     |

#### Yii 2.0.14.1

| Symbol                                                                | Reported at            | Identifier             | Rewritten by | Inventory     |
| --------------------------------------------------------------------- | ---------------------- | ---------------------- | ------------ | ------------- |
| `yii\db\mysql\ColumnSchema::$disableJsonSupport`                      | classConfig, newConfig | `leap.removedProperty` | `YII_22`     | D30, V2014-27 |
| `yii\db\pgsql\ColumnSchema::$deserializeArrayColumnToArrayExpression` | classConfig, newConfig | `leap.removedProperty` | `YII_22`     | D33, V2014-30 |
| `yii\db\pgsql\ColumnSchema::$disableArraySupport`                     | classConfig, newConfig | `leap.removedProperty` | `YII_22`     | D32, V2014-29 |
| `yii\db\pgsql\ColumnSchema::$disableJsonSupport`                      | classConfig, newConfig | `leap.removedProperty` | `YII_22`     | D31, V2014-28 |

#### Yii 2.0.16

| Symbol                                       | Reported at       | Identifier             | Rewritten by | Inventory |
| -------------------------------------------- | ----------------- | ---------------------- | ------------ | --------- |
| `yii\db\ActiveQuery::getTableNameAndAlias()` | methodDeclaration | `leap.memberCollision` | none         | V2016-C08 |
| `yii\db\Command::logQuery()`                 | methodDeclaration | `leap.memberCollision` | none         | V2016-C08 |

#### Yii 2.0.17

| Symbol                              | Reported at         | Identifier             | Rewritten by | Inventory     |
| ----------------------------------- | ------------------- | ---------------------- | ------------ | ------------- |
| `yii\web\DbSession::$fields`        | propertyDeclaration | `leap.memberCollision` | none         | V2017-01, X14 |
| `yii\web\DbSession::close()`        | methodDeclaration   | `leap.changedBehavior` | none         | V2017-01      |
| `yii\web\DbSession::writeSession()` | methodDeclaration   | `leap.changedBehavior` | none         | V2017-01      |

#### Yii 2.0.21

| Symbol                                          | Reported at                                       | Identifier             | Rewritten by | Inventory     |
| ----------------------------------------------- | ------------------------------------------------- | ---------------------- | ------------ | ------------- |
| `yii\db\Query::$select`                         | fetch                                             | `leap.changedBehavior` | none         | V2021-01      |
| `yii\db\Query::addSelect()`                     | methodDeclaration                                 | `leap.changedBehavior` | none         | V2021-01      |
| `yii\db\Query::getUnaliasedColumnsFromSelect()` | call, nullsafeCall, staticCall, methodDeclaration | `leap.removedMethod`   | none         | D19, V2021-03 |
| `yii\db\Query::getUniqueColumns()`              | call, nullsafeCall, staticCall, methodDeclaration | `leap.removedMethod`   | none         | D18, V2021-02 |
| `yii\db\Query::select()`                        | methodDeclaration                                 | `leap.changedBehavior` | none         | V2021-01      |

#### Yii 2.0.26

| Symbol                                | Reported at       | Identifier             | Rewritten by | Inventory |
| ------------------------------------- | ----------------- | ---------------------- | ------------ | --------- |
| `yii\rbac\DbManager::isEmptyUserId()` | methodDeclaration | `leap.memberCollision` | none         | V2016-C08 |

#### Yii 2.0.32

| Symbol                               | Reported at       | Identifier             | Rewritten by | Inventory |
| ------------------------------------ | ----------------- | ---------------------- | ------------ | --------- |
| `yii\i18n\Formatter::formatNumber()` | methodDeclaration | `leap.memberCollision` | none         | V2032-C01 |

#### Yii 2.0.33

| Symbol                                   | Reported at                                       | Identifier             | Rewritten by | Inventory           |
| ---------------------------------------- | ------------------------------------------------- | ---------------------- | ------------ | ------------------- |
| `yii\helpers\BaseArrayHelper::filter()`  | staticCall                                        | `leap.changedBehavior` | none         | V2033-01            |
| `yii\web\UploadedFile::deleteTempFile()` | call, nullsafeCall, staticCall, methodDeclaration | `leap.removedMethod`   | none         | V2032-C02, V2033-02 |
| `yii\web\UploadedFile::isUploadedFile()` | call, nullsafeCall, staticCall, methodDeclaration | `leap.removedMethod`   | none         | V2032-C02, V2033-02 |

#### Yii 2.0.35

| Symbol                                        | Reported at | Identifier             | Rewritten by | Inventory |
| --------------------------------------------- | ----------- | ---------------------- | ------------ | --------- |
| `yii\validators\ExistValidator::$targetClass` | eachRule    | `leap.changedBehavior` | none         | V2035-01  |

#### Yii 2.0.36

| Symbol                                        | Reported at         | Identifier             | Rewritten by | Inventory |
| --------------------------------------------- | ------------------- | ---------------------- | ------------ | --------- |
| `yii\base\Controller::$request`               | propertyDeclaration | `leap.memberCollision` | none         | V2036-06  |
| `yii\base\Controller::$response`              | propertyDeclaration | `leap.memberCollision` | none         | V2036-06  |
| `yii\base\Controller::init()`                 | methodDeclaration   | `leap.changedBehavior` | `YII_2_0_36` | V2036-05  |
| `yii\base\DynamicModel::addRule()`            | call, nullsafeCall  | `leap.changedBehavior` | none         | V2036-04  |
| `yii\validators\Validator::createValidator()` | staticCall          | `leap.changedBehavior` | none         | V2036-04  |

#### Yii 2.0.37

| Symbol                        | Reported at       | Identifier             | Rewritten by | Inventory |
| ----------------------------- | ----------------- | ---------------------- | ------------ | --------- |
| `yii\db\Exception::getCode()` | integerComparison | `leap.changedBehavior` | none         | V2037-01  |

#### Yii 2.0.38

| Symbol                                        | Reported at         | Identifier             | Rewritten by | Inventory |
| --------------------------------------------- | ------------------- | ---------------------- | ------------ | --------- |
| `yii\rbac\DbManager::$checkAccessAssignments` | propertyDeclaration | `leap.memberCollision` | none         | V2038-C02 |

#### Yii 2.0.41

| Symbol                                    | Reported at       | Identifier             | Rewritten by | Inventory |
| ----------------------------------------- | ----------------- | ---------------------- | ------------ | --------- |
| `yii\web\IdentityInterface::getAuthKey()` | methodDeclaration | `leap.changedBehavior` | none         | V2041-01  |

#### Yii 2.0.43

| Symbol                                     | Reported at                 | Identifier             | Rewritten by | Inventory     |
| ------------------------------------------ | --------------------------- | ---------------------- | ------------ | ------------- |
| `yii\db\ColumnSchemaBuilder::$categoryMap` | assign, propertyDeclaration | `leap.changedBehavior` | none         | V2043-03, X11 |

#### Yii 2.0.44

| Symbol                          | Reported at        | Identifier             | Rewritten by | Inventory |
| ------------------------------- | ------------------ | ---------------------- | ------------ | --------- |
| `yii\caching\Cache::mset()`     | call, nullsafeCall | `leap.changedBehavior` | none         | V2044-02  |
| `yii\caching\Cache::multiSet()` | call, nullsafeCall | `leap.changedBehavior` | none         | V2044-02  |

#### Yii 2.0.46

| Symbol                                             | Reported at                           | Identifier             | Rewritten by | Inventory     |
| -------------------------------------------------- | ------------------------------------- | ---------------------- | ------------ | ------------- |
| `yii\log\FileTarget::$rotateByCopy`                | classConfig, newConfig                | `leap.removedProperty` | `YII_2_0_46` | D35, V2046-02 |
| `yii\validators\ExistValidator::$targetAttribute`  | classConfig, newConfig, validatorRule | `leap.changedBehavior` | none         | V2046-03      |
| `yii\validators\UniqueValidator::$targetAttribute` | classConfig, newConfig, validatorRule | `leap.changedBehavior` | none         | V2046-03      |

#### Yii 2.0.48

| Symbol                       | Reported at         | Identifier             | Rewritten by | Inventory |
| ---------------------------- | ------------------- | ---------------------- | ------------ | --------- |
| `yii\web\View::$isPageEnded` | propertyDeclaration | `leap.memberCollision` | none         | V2048-C01 |

#### Yii 2.0.50

| Symbol            | Reported at                                                                        | Identifier          | Rewritten by | Inventory |
| ----------------- | ---------------------------------------------------------------------------------- | ------------------- | ------------ | --------- |
| `yii\base\Object` | extends                                                                            | `leap.removedClass` | `YII_2_0_50` | V2050-C01 |
| `yii\base\Object` | new, instanceof, type, classConstant, staticAccess, classString, import, classItem | `leap.removedClass` | none         | V2050-C01 |

#### Yii 2.0.53

| Symbol                                             | Reported at                              | Identifier           | Rewritten by | Inventory     |
| -------------------------------------------------- | ---------------------------------------- | -------------------- | ------------ | ------------- |
| `yii\base\ErrorHandler::convertExceptionToError()` | call, nullsafeCall, staticCall, callable | `leap.removedMethod` | none         | D04, V2053-01 |

#### Yii 2.0.55

| Symbol                                   | Reported at                                       | Identifier           | Rewritten by | Inventory     |
| ---------------------------------------- | ------------------------------------------------- | -------------------- | ------------ | ------------- |
| `yii\base\Security::generateSalt()`      | call, nullsafeCall, staticCall, methodDeclaration | `leap.removedMethod` | none         | D08, V2055-02 |
| `yii\base\Security::shouldUseLibreSSL()` | call, nullsafeCall, staticCall, methodDeclaration | `leap.removedMethod` | none         | D07, V2055-01 |

#### Yii 2.0.56

| Symbol                                                    | Reported at                           | Identifier              | Rewritten by | Inventory     |
| --------------------------------------------------------- | ------------------------------------- | ----------------------- | ------------ | ------------- |
| `yii\BaseYii::t()`                                        | staticCall                            | `leap.changedBehavior`  | none         | V2056-C02     |
| `yii\validators\FileValidator::$checkExtensionByMimeType` | classConfig, newConfig, validatorRule | `leap.changedBehavior`  | none         | V2056-09      |
| `yii\web\Session::$_forceRegenerateId`                    | fetch, assign                         | `leap.deprecatedMember` | none         | D39, V2056-06 |

#### Yii 22.0

| Symbol                                                                       | Reported at                                                                                                    | Identifier              | Rewritten by | Inventory |
| ---------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- | ----------------------- | ------------ | --------- |
| `m140506_102106_rbac_init::buildFkClause()`                                  | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M07       |
| `m140506_102106_rbac_init::getAuthManager()`                                 | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M07       |
| `m140506_102106_rbac_init::isMSSQL()`                                        | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M07       |
| `m140506_102106_rbac_init::isOracle()`                                       | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M07       |
| `m170907_052038_rbac_add_index_on_auth_assignment_user_id::getAuthManager()` | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M07       |
| `m180523_151638_rbac_updates_indexes_without_prefix::getAuthManager()`       | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M07       |
| `yii\BaseYii::$classMap`                                                     | fetch, assign                                                                                                  | `leap.removedProperty`  | none         | A02, P08  |
| `yii\BaseYii::autoload()`                                                    | call, nullsafeCall, staticCall, callable                                                                       | `leap.removedMethod`    | none         | A01, P08  |
| `yii\base\Action::getModule()`                                               | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\base\Action::resolveStandaloneParams()`                                 | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\base\Action::runWithParams()`                                           | call, nullsafeCall, staticCall                                                                                 | `leap.changedSignature` | none         | M02       |
| `yii\base\Action::setModule()`                                               | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\base\ErrorHandler::handleHhvmError()`                                   | call, nullsafeCall, staticCall, callable, methodDeclaration                                                    | `leap.removedMethod`    | none         | H03       |
| `yii\base\InlineAction::$actionMethod`                                       | propertyDeclaration                                                                                            | `leap.changedSignature` | none         | N16       |
| `yii\base\Module::$actionMap`                                                | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16       |
| `yii\base\Module::$actionNamespace`                                          | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16       |
| `yii\base\Module::createStandaloneAction()`                                  | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\base\Module::runMappedAction()`                                         | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\base\Module::runStandaloneAction()`                                     | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\caching\ApcCache`                                                       | new, classItem                                                                                                 | `leap.removedClass`     | `YII_22`     | C01, C02  |
| `yii\caching\ApcCache`                                                       | extends, instanceof, catch, type, classConstant, staticAccess, classString, import                             | `leap.removedClass`     | none         | C01       |
| `yii\captcha\Captcha::$clientScript`                                         | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\captcha\Captcha::getClientOptions()`                                    | methodDeclaration                                                                                              | `leap.changedSignature` | `YII_22`     | N02, X08  |
| `yii\captcha\Captcha::getClientOptions()`                                    | methodDeclaration                                                                                              | `leap.changedBehavior`  | none         | F09       |
| `yii\captcha\Captcha::registerClientScript()`                                | methodDeclaration                                                                                              | `leap.changedBehavior`  | none         | F09       |
| `yii\captcha\CaptchaValidator::$clientScript`                                | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\captcha\CaptchaValidator::getClientOptions()`                           | methodDeclaration                                                                                              | `leap.changedBehavior`  | none         | F09       |
| `yii\data\Pagination::resolveRoute()`                                        | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\data\Sort::resolveRoute()`                                              | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\ActiveQueryTrait::createModels()`                                    | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M08       |
| `yii\db\ActiveRecord::getTableSchema()`                                      | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M08       |
| `yii\db\ActiveRecord::populateRecord()`                                      | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M08       |
| `yii\db\ColumnSchema::defaultPhpTypecast()`                                  | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\ColumnSchema::isType()`                                              | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\Connection::$commandMap`                                             | classConfig, newConfig, componentConfig                                                                        | `leap.changedBehavior`  | none         | N03       |
| `yii\db\Query::$unionLimit`                                                  | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16       |
| `yii\db\Query::$unionOffset`                                                 | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16       |
| `yii\db\Query::$unionOrderBy`                                                | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16       |
| `yii\db\Query::populate()`                                                   | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M08       |
| `yii\db\QueryBuilder::buildUnionOrderByAndLimit()`                           | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\QueryBuilder::concatUnionSql()`                                      | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\QueryBuilder::prepareSelectQuery()`                                  | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\QueryBuilder::prepareUpsertSets()`                                   | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\Schema::$systemSchemaNames`                                          | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16       |
| `yii\db\Schema::resolveRawTableName()`                                       | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\conditions\InCondition::fromArrayDefinition()`                       | methodDeclaration                                                                                              | `leap.changedSignature` | none         | M04       |
| `yii\db\conditions\InConditionBuilder::getRawValuesFromTraversableObject()`  | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | M05       |
| `yii\db\cubrid\ColumnSchemaBuilder`                                          | new, extends, implements, instanceof, catch, type, classConstant, staticAccess, classString, import, classItem | `leap.removedClass`     | none         | R08       |
| `yii\db\cubrid\QueryBuilder`                                                 | new, extends, implements, instanceof, catch, type, classConstant, staticAccess, classString, import, classItem | `leap.removedClass`     | none         | R08       |
| `yii\db\cubrid\Schema`                                                       | new, extends, implements, instanceof, catch, type, classConstant, staticAccess, classString, import, classItem | `leap.removedClass`     | none         | R08       |
| `yii\db\cubrid\conditions\LikeConditionBuilder`                              | new, extends, implements, instanceof, catch, type, classConstant, staticAccess, classString, import, classItem | `leap.removedClass`     | none         | R08       |
| `yii\db\mssql\QueryBuilder::getAllColumnNames()`                             | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.09     |
| `yii\db\mssql\QueryBuilder::newBuildOrderByAndLimit()`                       | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.09     |
| `yii\db\mssql\QueryBuilder::oldBuildOrderByAndLimit()`                       | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.09     |
| `yii\db\mssql\Schema::resolveTableNames()`                                   | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.03     |
| `yii\db\mysql\QueryBuilder::buildOffsetFetch()`                              | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\mysql\QueryBuilder::isMariaDb()`                                     | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\mysql\Schema::isOldMysql()`                                          | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.08     |
| `yii\db\mysql\Schema::resolveTableNames()`                                   | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.03     |
| `yii\db\oci\Schema::resolveTableNames()`                                     | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.03     |
| `yii\db\pgsql\QueryBuilder::buildLimit()`                                    | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\db\pgsql\Schema::resolveTableNames()`                                   | call, nullsafeCall, staticCall, methodDeclaration                                                              | `leap.removedMethod`    | none         | S9.03     |
| `yii\filters\AccessRule::matchController()`                                  | methodDeclaration                                                                                              | `leap.changedBehavior`  | none         | AR03      |
| `yii\grid\CheckboxColumn::$clientScript`                                     | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\grid\GridView::$clientScript`                                           | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\helpers\BaseUrl::resolveCurrentRoute()`                                 | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\log\Target::formatMessageText()`                                        | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\rbac\DbManager::removeAllItemsManualCascade()`                          | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::removeAllItemsSoftCascade()`                            | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::removeAllRulesManualCascade()`                          | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::removeItemManualCascade()`                              | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::removeItemSoftCascade()`                                | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::removeRuleManualCascade()`                              | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::requiresSoftCascade()`                                  | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::updateItemManualCascade()`                              | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::updateItemSoftCascade()`                                | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\rbac\DbManager::updateRuleManualCascade()`                              | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | M07       |
| `yii\validators\BooleanValidator::$clientScript`                             | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\CompareValidator::$clientScript`                             | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\EmailValidator::$clientScript`                               | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\FileValidator::$clientScript`                                | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\FilterValidator::$clientScript`                              | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\ImageValidator::$clientScript`                               | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\IpValidator::$clientScript`                                  | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\NumberValidator::$clientScript`                              | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\RangeValidator::$clientScript`                               | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\RegularExpressionValidator::$clientScript`                   | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\RequiredValidator::$clientScript`                            | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\StringValidator::$clientScript`                              | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\TrimValidator::$clientScript`                                | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\UrlValidator::$clientScript`                                 | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\validators\Validator::clientValidateAttribute()`                        | methodDeclaration                                                                                              | `leap.changedBehavior`  | none         | F09       |
| `yii\validators\Validator::getFormattedClientMessage()`                      | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\web\Controller::bindActionParamsToCallable()`                           | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\web\CookieCollection::count()`                                          | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\CookieCollection::getIterator()`                                    | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\CookieCollection::offsetExists()`                                   | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\CookieCollection::offsetGet()`                                      | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\CookieCollection::offsetSet()`                                      | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\CookieCollection::offsetUnset()`                                    | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\HeaderCollection::count()`                                          | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\HeaderCollection::getIterator()`                                    | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\HeaderCollection::offsetExists()`                                   | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\HeaderCollection::offsetGet()`                                      | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\HeaderCollection::offsetSet()`                                      | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\HeaderCollection::offsetUnset()`                                    | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\Session::count()`                                                   | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\Session::getIterator()`                                             | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\Session::offsetExists()`                                            | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\Session::offsetGet()`                                               | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\Session::offsetSet()`                                               | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\Session::offsetUnset()`                                             | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\SessionHandler::gc()`                                               | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\SessionHandler::read()`                                             | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\SessionIterator::current()`                                         | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\SessionIterator::key()`                                             | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\SessionIterator::next()`                                            | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\SessionIterator::rewind()`                                          | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\SessionIterator::valid()`                                           | methodDeclaration                                                                                              | `leap.changedSignature` | none         | N27       |
| `yii\web\View::registerJs()`                                                 | call, nullsafeCall                                                                                             | `leap.changedBehavior`  | none         | F10       |
| `yii\web\View::wrapLoadScript()`                                             | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\web\View::wrapReadyScript()`                                            | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\widgets\ActiveField::generateLabel()`                                   | methodDeclaration                                                                                              | `leap.memberCollision`  | none         | N17       |
| `yii\widgets\ActiveField::getClientOptions()`                                | methodDeclaration                                                                                              | `leap.changedBehavior`  | none         | F09       |
| `yii\widgets\ActiveForm::$clientScript`                                      | propertyDeclaration                                                                                            | `leap.memberCollision`  | none         | N16, F07  |
| `yii\widgets\ActiveForm::getClientOptions()`                                 | methodDeclaration                                                                                              | `leap.changedBehavior`  | none         | F09       |
| `~(?:\{YII2_PATH\}\|/yiisoft/yii2)/classes\.php$~`                           | include                                                                                                        | `leap.removedPath`      | none         | A04       |
| `~^@bower/~`                                                                 | text                                                                                                           | `leap.removedPath`      | none         | F01, F03  |
| `~^cubrid:~i`                                                                | text                                                                                                           | `leap.removedPath`      | none         | R08       |

<!-- detections:end -->

### What is not detected

The rules report what the code shows. They do not report changes that depend on the environment or on data: PHP and
database server versions, the charset of existing tables, the MSSQL session column and RBAC foreign keys, installed
extensions and their Composer constraints, front-end packages on disk, or deployment steps such as clearing caches and
assets directories; [Checking the environment](#checking-the-environment) covers most of them. Behavior changes that
only tests can catch, such as generated SQL, rendered HTML or routing, are not reported either. Read them in Yii's
[UPGRADE.md](https://github.com/yiisoft/yii2/blob/master/framework/UPGRADE.md) for Yii 2.0.x and
[UPGRADE-22.md](https://github.com/yiisoft/yii2/blob/22.0/framework/UPGRADE-22.md) for Yii 22.0.

Within the code, a rule also stands aside when the proof is missing: receivers of unknown type, classes configured
through dependency injection container definitions or behaviors attached at runtime, options configured by variables,
and methods that traits provide. PHPDoc types are not checked; on Yii 22.0, PHPStan reports a removed class in PHPDoc
itself.

## Checking the environment

Some upgrade requirements are facts of the running application, not of its code: the PHP and database server versions,
the schema of the SQL Server session and RBAC tables, the charset of existing MySQL tables, the Composer constraints of
installed packages, the Composer autoload rules and the directories behind the asset aliases.
`yii\leap\console\LeapController` checks them from the application's own console, with its configuration and
connections, and reports what the target release requires.

The command only reads: it opens the configured database connections and queries their catalogs, reads the generated
files of `vendor/composer` and the root `composer.json` (it never runs Composer), reads the application sources without
running them, and checks directories. It never changes the application, its database or its files, and never prints a
credential or a DSN.

It runs inside the application, so the console needs PHP 8.3 or later, like the rest of the package. The Yii APIs it
uses exist with the same signatures from Yii 2.0.13 to Yii 22.0: `yii\console\Controller::options()`, `ExitCode`,
`Connection::getMasterPdo()`, `useMaster()`, the pool properties `masters`, `slaves`, `masterConfig` and `slaveConfig`,
and `Schema::getRawTableName()`. Its tests run on Yii 2.0.56.

### Registering the command

`vendor/bin/leap check` needs no registration: it loads the console configuration of the application and adds the
controller for that run only. Register the controller to run the check through the `yii` script of the application.

Add the controller to the `controllerMap` of the console configuration (`config/console.php` in the basic template,
`console/config/main.php` in the advanced one):

```php
'controllerMap' => [
    'leap' => \yii\leap\console\LeapController::class,
],
```

### Running the check

From the root of the application:

```bash
vendor/bin/leap check 22.0
```

With the controller registered, `php yii leap/check 22.0` is equivalent: same options, output and exit codes.

`vendor/bin/leap check` accepts two more options, for what the `yii` script decides:

| Option     | Default              | Purpose                                                                             |
| ---------- | -------------------- | ----------------------------------------------------------------------------------- |
| `--config` | `config/console.php` | File that returns the console configuration.                                        |
| `--env`    | `dev`                | Value of `YII_ENV`. `YII_DEBUG` is `false` for `prod` and `true` for any other one. |

It loads the Composer autoloader, defines both constants unless they are defined, and loads `Yii.php` before the
configuration, in the order of the `yii` script of the basic template. An application whose script does more, such as
one with several configuration files, passes a file that does the same and returns the merged configuration:

```php
<?php

// leap-console.php, for: vendor/bin/leap check 22.0 --config=leap-console.php
require __DIR__ . '/common/config/bootstrap.php';
require __DIR__ . '/console/config/bootstrap.php';

return yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/common/config/main.php',
    require __DIR__ . '/common/config/main-local.php',
    require __DIR__ . '/console/config/main.php',
    require __DIR__ . '/console/config/main-local.php',
);
```

Without `config/console.php` and without `--config`, as in the advanced template, the checks that need no configuration
still run, from the root of the application: `php`, `composer-platform`, `yii`, every `composer-*` check,
`bower-packages` and `npm-packages`. Two values that the configuration would give are assumed:

- `composer-autoload` assumes `@app` for the root and an alias for every top-level directory, such as `@common` for
  `common/`, as the two templates define them.
- `npm-packages` looks in `node_modules` of the root.

The other checks are reported as skipped, with the missing file and the `--config` option as the reason, and do not
count for the exit code. A file named with `--config` must exist: otherwise the command ends with `64`.

```text
[SKIP] database components: skipped: the console configuration 'config/console.php' does not exist; name one with --config=<file>
```

The argument is the target release, with the same syntax and meaning as `LeapSetList::upTo()`: `2.0.36`, `2.0.14.1`,
`2.0.x-dev` or `22.0`. `php yii leap 22.0` runs the same action.

| Option           | Default       | Purpose                                                                              |
| ---------------- | ------------- | ------------------------------------------------------------------------------------ |
| `--format`       | `text`        | `text` prints one line per check and a summary; `json` prints one JSON document.     |
| `--session`      | `session`     | ID of the `yii\web\DbSession` component checked on SQL Server.                       |
| `--sessionTable` | none          | Session table to check instead of the component, on the connection of `--sessionDb`. |
| `--sessionDb`    | `db`          | Connection ID for `--sessionTable`.                                                  |
| `--authManager`  | `authManager` | ID of the `yii\rbac\DbManager` component checked on SQL Server.                      |

A console application usually has no session component, because only the web application configures one; pass
`--sessionTable` (and `--sessionDb` when the table lives on another connection) to check the web session table.

The exit code can gate a deployment script:

| Exit code | Meaning                                                                                                                                                           |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `0`       | No check that ran failed; warnings and skipped checks are included here.                                                                                          |
| `1`       | At least one check failed, whether it blocks the upgrade or not.                                                                                                  |
| `64`      | Unsupported target, unknown format, or no usable configuration: a `--config` file that does not exist or return an array, or a directory without `composer.json`. |

### Reading the output

Each line holds the status, the check, the subject, the observed value, the required value and the action; a skipped
check gives its reason instead. Output of an application on Yii 2.0.56 with a SQL Server whose RBAC and session tables
were created by the Yii 2.0.x migrations (lines shortened to the checks that apply):

```text
[PASS] php console: observed PHP 8.5.11; required PHP 8.3 or later; none; the web server may run another PHP version, check it as well.
[PASS] composer-platform config.platform.php: observed unset; required unset, or PHP 8.3 or later; none; Composer resolves the dependencies against the PHP that runs it.
[PASS] yii yiisoft/yii2: observed Yii 2.0.56; required a version below Yii 22.0; none.
[PASS] database db: observed SQL Server 16.00.4325 (2022); required SQL Server 15.0 (2019) or later; none.
[FAIL] mssql-session [dbo].[session].[data]: observed nvarchar(max) NULL; required varbinary(max) NULL; after a backup, in the maintenance window of the switch, run the migration m261127_000001_leap_mssql_session_data (php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations).
[FAIL] mssql-rbac [dbo].[trigger_delete_auth_item_child]: observed present; required absent; after a backup, in the maintenance window of the switch, run the migration m261127_000002_leap_mssql_rbac_cascades (php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations).
[FAIL] mssql-rbac [dbo].[auth_item_child].[child]: observed ON DELETE NO ACTION ON UPDATE NO ACTION, not trusted; required ON DELETE NO ACTION ON UPDATE NO ACTION, trusted; after a backup, in the maintenance window of the switch, run the migration m261127_000002_leap_mssql_rbac_cascades (php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations).
[WARN] bower-packages vendor: observed bower-asset/inputmask 5.0.10, bower-asset/jquery 3.7.1, bower-asset/punycode v2.3.1, bower-asset/yii2-pjax 2.0.9; required no Bower package needed by Yii 22.0; Yii 22.0 neither requires Bower packages nor registers @bower: move the asset bundles to NPM packages, then remove the Bower packages and Asset Packagist.
[INFO] alias-bower @bower: observed set by the application to /app/vendor/bower-asset; required no @bower path, or @bower set by the application; the alias keeps resolving on Yii 22.0; remove it once no asset bundle uses Bower packages.
[SKIP] mysql-charset tables: skipped: no framework table on a MySQL or MariaDB connection
Yii 2.0.56 to 22.0: 20 checks, 6 passed, 7 failed, 2 warnings, 1 info, 4 skipped.
```

| Status | Meaning                                                                                                                                          |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| `PASS` | The environment meets the requirement.                                                                                                           |
| `FAIL` | The environment does not meet a requirement of the target; the exit code becomes `1`.                                                            |
| `WARN` | A change or a deployment step is probably needed, but the command cannot decide it.                                                              |
| `INFO` | Information that needs no change, such as the optional charset conversion.                                                                       |
| `SKIP` | The check did not run: it does not apply (another driver, no such component, another release) or needs a missing configuration; with the reason. |

With `--format=json` the document holds `target`, `yii` (the running version), `application`, `counts` per status and
`results`. `application` is `false` when there was no console configuration, so the checks of the application components
were skipped.

Each result has `check`, `subject`, `status`, `blocking`, `observed`, `required` and `action`. A skipped result has the
status `skipped`, empty `observed` and `required`, and the reason in `action`.

`blocking` is `true` when the upgrade must not start before the finding is fixed, because no rewrite or Composer change
makes this environment run the target: a failure of `php`, `composer-platform` or `database`. Any other finding has
`false` and can be fixed during or after the upgrade, a database server that could not be reached included.

A result whose action a tool can apply also has `fix`:

| Check                | Keys of `fix`                                                                       |
| -------------------- | ----------------------------------------------------------------------------------- |
| `composer-companion` | `package`, `constraint`, `development` (it belongs in `require-dev`) and `optional` |
| `composer-autoload`  | `namespace` and `path` of the missing `autoload.psr-4` rule                         |
| `npm-packages`       | `package` and `constraint` for `npm install`                                        |
| `alias-npm`          | `alias` to set, and its `path`, relative to the application root                    |

The `alias-npm` fix is `{"alias": "@npm", "path": "node_modules"}`. The basic template sets the alias in
`config/web.php`, `config/console.php` and `config/test.php`; the check reads only the console configuration, so change
every file that defines it. There is no `fix` when the alias is already right and only the packages are missing.

### Raising the Composer constraints

`composer require yiisoft/yii2:22.0.x-dev` alone fails while an installed extension rejects Yii 22.0. The
`composer-companion` results name the constraint of every installed package that has to rise with it:

```json
{
  "check": "composer-companion",
  "subject": "yiisoft/yii2-gii",
  "status": "fail",
  "observed": "2.2.7, which requires yiisoft/yii2 ~2.0.46",
  "required": "yiisoft/yii2-gii:22.x-dev",
  "action": "require yiisoft/yii2-gii:22.x-dev in the same Composer update as yiisoft/yii2:22.0.x-dev: the installed release rejects Yii 22.0.",
  "fix": {
    "package": "yiisoft/yii2-gii",
    "constraint": "22.x-dev",
    "development": true,
    "optional": false
  }
}
```

Change every constraint first and update once. One `composer require` with all the packages also resolves, but it moves
the development packages to `require`. For the basic template:

```bash
composer require --no-update yiisoft/yii2:22.0.x-dev yiisoft/yii2-bootstrap5:22.x-dev yiisoft/yii2-symfonymailer:22.x-dev
composer require --dev --no-update yiisoft/yii2-debug:22.x-dev yiisoft/yii2-faker:22.x-dev yiisoft/yii2-gii:22.x-dev
composer update --with-all-dependencies
```

The result with `optional` set is `yiisoft/yii2-jquery`, for applications that keep the client scripts of Yii 2.0.x.

For a Yii 2.0.x target, the check names only `yiisoft/yii2`, with the target itself as the constraint, such as `2.0.56`:
Composer resolves the extensions with it. When the installed version already reaches the target, no result names the
framework. Composer refuses a release with a known security advisory, so an older target can fail to install.

### Checks

| Check                 | Inspects                                                                                                            | Applies                               | Fails or warns when                                                                                                                                                                                                                                                                                                                                  |
| --------------------- | ------------------------------------------------------------------------------------------------------------------- | ------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `php`                 | `PHP_VERSION` of the console                                                                                        | Every target                          | Fails below the floor of the target: 5.4 (2.0.13 to 2.0.49), 7.3 (2.0.50 to 2.0.53), 7.4 (2.0.54 and later), 8.3 (22.0).                                                                                                                                                                                                                             |
| `composer-platform`   | `config.platform.php` of the root `composer.json`                                                                   | Every target                          | Fails when set below the PHP floor: Composer then refuses the target release.                                                                                                                                                                                                                                                                        |
| `yii`                 | `Yii::getVersion()`                                                                                                 | Every target                          | Warns below Yii 2.0.56 for a 22.x target, as the Yii 22.0 guide asks to reach the latest 2.0.x first.                                                                                                                                                                                                                                                |
| `database`            | Driver and server version of every `yii\db\Connection` component, each master and slave of a pool                   | Every target                          | Fails below the minimum: Yii 22.0 requires MySQL 8.0, MariaDB 10.6, SQL Server 2019, Oracle 12.1, PostgreSQL 14 and SQLite 3.35, and no longer supports CUBRID; Yii 2.0.x names PostgreSQL 8.4, SQL Server 2008 and CUBRID 9.3. Warns when the connection cannot be opened: the version was not verified. Fails for a wrong component configuration. |
| `mssql-session`       | Type of the `data` column of the `DbSession` table                                                                  | 22.x, session on SQL Server           | Fails unless `varbinary(max) NULL`; run the session migration.                                                                                                                                                                                                                                                                                       |
| `mssql-rbac`          | Triggers of the item table, actions and trust of the four RBAC foreign keys                                         | 22.x, `DbManager` on SQL Server       | Fails for a legacy trigger, other actions, a missing key or a key that is disabled or not trusted; warns for an unknown `INSTEAD OF` trigger.                                                                                                                                                                                                        |
| `mysql-charset`       | Charset of the cache, session, RBAC, message source and log tables in use                                           | 22.x, MySQL or MariaDB                | Never fails: reports the optional `ALTER TABLE ... CONVERT TO CHARACTER SET` of the Yii 22.0 guide as `INFO`.                                                                                                                                                                                                                                        |
| `composer-yii`        | `yiisoft/yii2` constraint of every installed package                                                                | Every target                          | Fails when a package rejects the target; for a 22.x release target, the branch version `22.0.x-dev` also satisfies.                                                                                                                                                                                                                                  |
| `composer-dependency` | Constraints on `psr/log`, `ezyang/htmlpurifier`, `cebe/markdown` and `yiisoft/yii2-composer`, root package included | 22.x                                  | Fails when a constraint excludes the range that Yii 22.0 requires (`^3.0`, `^4.19`, `~1.2.0`, `~2.0.4`).                                                                                                                                                                                                                                             |
| `bower-packages`      | Installed `bower-asset/*` packages                                                                                  | 22.x                                  | Warns while Bower packages remain, naming the packages that still require them.                                                                                                                                                                                                                                                                      |
| `composer-companion`  | Installed `yiisoft/yii2-*` extensions that have a 22.x branch                                                       | 22.x                                  | Fails for a release that rejects Yii 22.0; warns for an older release that accepts it. Reports `yiisoft/yii2` itself, also for a Yii 2.0.x target, and a missing `yiisoft/yii2-jquery` as `INFO`.                                                                                                                                                    |
| `composer-autoload`   | Application classes and the autoload rules that Composer generated                                                  | 22.x                                  | Fails for a namespace whose classes only `Yii::autoload()` finds, through the alias of the same name (`app\` through `@app`): Yii 22.0 removes that autoloader.                                                                                                                                                                                      |
| `alias-bower`         | `@bower` and the `@bower` paths in the component configuration                                                      | 22.x                                  | Fails when a configured path uses `@bower` and only the Yii 2.0.x default defines it.                                                                                                                                                                                                                                                                |
| `alias-npm`           | The directory that `@npm` resolves to on Yii 22.0                                                                   | 22.x                                  | Warns when it does not exist: Yii 22.0 points `@npm` to `<basePath>/node_modules` unless the application sets it.                                                                                                                                                                                                                                    |
| `npm-packages`        | NPM packages of the framework and extension asset bundles whose classes the sources name                            | 22.x                                  | Warns when a package is not below `@npm`: a page that registers the bundle fails, unless the web configuration replaces its files.                                                                                                                                                                                                                   |
| `file-cache`          | `keyPrefix` and `directoryLevel` of `FileCache` components                                                          | Upgrades that cross 2.0.39            | Warns for a prefixed cache with directory levels: flush it after deploying.                                                                                                                                                                                                                                                                          |
| `mysql-mutex`         | `MysqlMutex` components                                                                                             | Upgrades that cross 2.0.47            | Warns: lock names change, so stop the old workers before starting the new ones.                                                                                                                                                                                                                                                                      |
| `pgsql-mutex`         | `PgsqlMutex` components                                                                                             | Upgrades that cross 2.0.56 (and 22.0) | Warns: advisory lock keys change, so stop the old workers before starting the new ones.                                                                                                                                                                                                                                                              |

Components are recognized by the class their definition names. Database connections, `DbSession`, `DbManager`, `DbCache`
and `DbMessageSource` components are instantiated to read their tables; `FileCache` and mutex components are read from
their definitions, because instantiating them can create directories or open connections. A component defined by a
closure is not inspected. The web application configuration is not loaded by the console: a `@bower` path or a session
table that only the web configuration names is not seen, so pass `--sessionTable` and keep the detection rules, which
report `@bower/` literals in code.

### SQL Server migrations

Yii 22.0 changes two schemas on SQL Server. The package ships one migration for each, in its `migrations` directory:

| Migration                                 | Change                                                                                                     |
| ----------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| `m261127_000001_leap_mssql_session_data`  | Converts the `data` column of the `DbSession` table to `varbinary(max) NULL`, keeping the stored sessions. |
| `m261127_000002_leap_mssql_rbac_cascades` | Drops the legacy RBAC triggers and gives the RBAC foreign keys the actions and trust of Yii 22.0.          |

> [!IMPORTANT] Back up the database first, as the Yii 22.0 upgrade guide asks. Run the migrations in the maintenance
> window in which the Yii 22.0 code is deployed, before it serves requests: Yii 2.0.x code cannot write sessions to the
> `varbinary(max)` column ("Implicit conversion from data type nvarchar to varbinary(max) is not allowed"), and without
> the triggers its `DbManager` cannot remove or rename an item that is a child of another one.

```bash
php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations
```

The option replaces the migration path of the `migrate` controller, so the command lists the two leap migrations and
records them in the migration history like any other migration. It does not replace `migrationNamespaces`: when the
application configures namespaces for the controller, their pending migrations are listed and applied as well. Review
the list that the command prints before confirming it. Both read the catalog first: on a database already in the
required state they change nothing and say so, and running them again succeeds without a statement. On a connection
whose driver is not `sqlsrv`, `mssql` or `dblib`, or when the tables do not exist, they change nothing and say so; when
only some RBAC tables exist, the RBAC migration fails without a change. Each runs in one transaction, which SQL Server
supports for these statements: a failure, such as an orphan row that prevents re-checking a foreign key, rolls back
every change.

The session migration converts the table of the `session` component when the console configures a `DbSession`, on its
connection; otherwise `{{%session}}`, the table of Yii's own session migration, on the migration connection. SQL Server
rejects the `ALTER COLUMN` statement of the Yii 22.0 guide for a character column ("Implicit conversion from data type
nvarchar(max) to varbinary(max) is not allowed", also on an empty table), so the migration adds a `varbinary(max)`
column, copies the UTF-8 bytes of each value into it, which are the bytes the PHP session handler wrote, drops the old
column and gives the new one its name; a binary column of another length is altered in place. Yii 22.0 reads the
converted sessions unchanged.

The RBAC migration changes the tables of the `authManager` component (`DbManager`), with their table prefix and schema,
on its connection. It discovers the constraint and trigger names in the catalog:

1. Drops the `INSTEAD OF` triggers that the Yii 2.0.x migrations create on the item table: `trigger_auth_item_child`,
   and `trigger_<item child table>`, `trigger_delete_<item child table>` and `trigger_update_<item child table>`, which
   carry the table prefix. Any other `INSTEAD OF` trigger is reported and kept.
2. Recreates `auth_item_child.parent` and `auth_assignment.item_name` with `ON DELETE CASCADE ON UPDATE CASCADE`, and
   `auth_item.rule_name` with `ON DELETE SET NULL ON UPDATE CASCADE`, under their current names.
3. Keeps `auth_item_child.child` without actions and checks it again (`WITH CHECK CHECK CONSTRAINT`) when it is disabled
   or not trusted, which the legacy update trigger leaves it after a rename. A missing key is added without a name, so
   SQL Server names it as for a fresh install.

The result matches a fresh Yii 22.0 install, apart from the names that SQL Server generates for constraints.

Change the components or the session table through container definitions of the console configuration, which the
`migrate` command applies to the migrations it creates:

```php
'container' => [
    'definitions' => [
        'm261127_000001_leap_mssql_session_data' => [
            'class' => 'm261127_000001_leap_mssql_session_data',
            'sessionTable' => 'web.sessions',
        ],
        'm261127_000002_leap_mssql_rbac_cascades' => [
            'class' => 'm261127_000002_leap_mssql_rbac_cascades',
            'authManagerComponent' => 'rbac',
        ],
    ],
],
```

Each definition needs its `class` member: the migration classes are not autoloaded, so the container cannot check the
name when the application starts. `sessionComponent` names another `DbSession` component; `sessionTable`, when set, is
converted on the migration connection and the component is not consulted.

Neither migration can be reverted faithfully: Yii 22.0 may store bytes that no character column holds, and the legacy
trigger definitions differ between installations. `migrate/down` therefore fails for them, with a message to restore the
backup. The removed framework migration `m200409_110543_rbac_update_mssql_trigger` stays in the migration history; it
does not affect `migrate/up`, and the Yii 22.0 guide gives the statement that removes its row when an application needs
`migrate/down --all`.

### What the check does not cover

Steps that need a person or the web server: the PHP version of the web server, clearing the schema and data caches,
restarting long-running workers, removing published assets directories, and the visual review of widgets that lost their
Bootstrap defaults. Session strict mode, `linkAssets` and container definitions of widget defaults belong to the web
configuration, which the console does not load. Composer conflicts of Yii 2.0.x releases beyond the `yiisoft/yii2`
constraint are reported by Composer itself on update.

[Back to documentation](../README.md#documentation)

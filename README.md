<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg">
        <source media="(prefers-color-scheme: light)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg">
        <img src="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg" alt="Yii Framework" width="80%">
    </picture>
    <h1 align="center">Leap</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/yii2-extensions/leap/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/leap/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/yii2-extensions/leap" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/yii2-extensions/leap.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/yii2-extensions/leap/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyii2-extensions%2Fleap%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/yii2-extensions/leap/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/leap/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Automated upgrades for Yii2 applications, powered by Rector</strong><br>
    <em>Rector sets for Yii deprecations, Yii 22.0 and PHP upgrades, PHPStan rules that report what they cannot rewrite, and a console check of the running environment</em>
</p>

## Features

<picture>
    <source media="(min-width: 768px)" srcset="https://raw.githubusercontent.com/yii2-extensions/leap/main/docs/svgs/features.svg">
    <img src="https://raw.githubusercontent.com/yii2-extensions/leap/main/docs/svgs/features-mobile.svg" alt="Feature Overview" style="width: 100%;">
</picture>

## Quick start

### Installation

```bash
composer require --dev yii2-extensions/leap:^0.1@dev
```

### Basic usage

From the root of the application, write its Rector and PHPStan configuration for the Yii release it upgrades to:

```bash
vendor/bin/leap init 22.0
```

```text
Created rector.php
Created phpstan-leap.neon
Sources: assets, commands, config, controllers, mail, models, tests, views, widgets
Left out, redeclares a framework class: config/__autocomplete.php
```

Then check the environment, read what needs a manual change, preview the rewrites and apply them:

```bash
vendor/bin/leap check 22.0
vendor/bin/phpstan analyse --configuration=phpstan-leap.neon --memory-limit=1G
vendor/bin/rector process --dry-run
vendor/bin/rector process
```

`init` keeps an existing file unless `--overwrite` is passed, and `leap` never runs Rector, PHPStan or Composer. The
[configuration guide](https://github.com/yii2-extensions/leap/blob/main/docs/configuration.md#generating-the-configuration)
explains which directories `init` picks.

### Manual configuration

Instead of `init`, register the sets of the Yii release in a `rector.php` of your own, choosing paths that exist in your
application:

```php
<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\LeapSetList;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/controllers', __DIR__ . '/models'])
    ->withSets(LeapSetList::upTo('2.0.36'));
```

On Yii 2.0.x, also pass `vendor/yiisoft/yii2/Yii.php` to `withBootstrapFiles()`, because Yii 2.0.x does not autoload the
`Yii` class; the
[configuration guide](https://github.com/yii2-extensions/leap/blob/main/docs/configuration.md#rector-configuration)
shows the recommended `rector.php` for every set.

`LeapSetList::upTo()` takes a Yii version, from `2.0.13` to any `22.x`, and returns the release sets up to it in
ascending order: an application on Yii 2.0.13 can step to any later release and get exactly the rewrites that are valid
there. `LeapSetList::DEPRECATIONS` applies every release set, as `upTo('2.0.56')` does, so it needs Yii 2.0.50 or later.
The sets replace APIs deprecated in Yii 2.0.x and adapt code to the changes of the 2.0.x releases; every rewrite also
works on Yii 22.0:

| Code                                                             | Rewritten to                                        | Set          |
| ---------------------------------------------------------------- | --------------------------------------------------- | ------------ |
| `Yii::trace()`                                                   | `Yii::debug()`                                      | `YII_2_0_14` |
| `BaseObject::className()`                                        | `::class`, or `get_class()` on an object            | `YII_2_0_14` |
| `new InvalidParamException()`, `extends InvalidParamException`   | `InvalidArgumentException`                          | `YII_2_0_14` |
| `Security::$passwordHashStrategy` configuration                  | Removed, ignored since 2.0.7                        | `YII_2_0_14` |
| `Cache::mget()`, `mset()`, `madd()`                              | `multiGet()`, `multiSet()`, `multiAdd()`            | `YII_2_0_14` |
| `Dependency::getHasChanged()`                                    | `isChanged()`                                       | `YII_2_0_14` |
| `console\Controller::EXIT_CODE_NORMAL`, `EXIT_CODE_ERROR`        | `ExitCode::OK`, `ExitCode::UNSPECIFIED_ERROR`       | `YII_2_0_14` |
| `IpValidator::IPV4_ADDRESS_LENGTH`, `IPV6_ADDRESS_LENGTH`        | The `IpHelper` constants                            | `YII_2_0_14` |
| `QueryBuilder::build*Condition()`                                | `buildCondition()`                                  | `YII_2_0_14` |
| `mssql\QueryBuilder::isOldMssql()`                               | `version_compare()` on `Schema::getServerVersion()` | `YII_2_0_14` |
| `UniqueValidator::$comboNotUnique`                               | `message`, or removed where it has no effect        | `YII_2_0_14` |
| `@yii/views/createJunctionMigration.php` template                | `@yii/views/createTableMigration.php`               | `YII_2_0_14` |
| `web\User::getAuthManager()` calls                               | `Yii::$app->getAuthManager()`                       | `YII_2_0_14` |
| `DbMessageSource::CACHE_KEY_PREFIX`, `Request::CSRF_MASK_LENGTH` | Their values, `'DbMessageSource'` and `8`           | `YII_2_0_14` |
| `[$value, \PDO::PARAM_*]` command parameters                     | `new PdoValue($value, \PDO::PARAM_*)`               | `YII_2_0_14` |
| `static` closures as inline validators in `rules()`              | The same closures without `static`                  | `YII_2_0_36` |
| Controller `init()` overrides without `parent::init()`           | `parent::init()` as the first statement             | `YII_2_0_36` |
| `'translator' => 'Yii::t'` in message extraction configuration   | `['Yii::t', '\Yii::t']`                             | `YII_2_0_44` |
| `FileTarget::$rotateByCopy` configuration                        | Removed, ignored since 2.0.46                       | `YII_2_0_46` |
| `Yii::powered()`                                                 | The `Yii::t()` call it returns                      | `YII_2_0_46` |
| `select($prompt, $options = [])` overrides in console code       | A `$default = null` parameter, forwarded            | `YII_2_0_49` |
| `extends yii\base\Object`                                        | `extends yii\base\BaseObject`                       | `YII_2_0_50` |

A rewrite belongs to the release from which it is valid: before Yii 2.0.46, for example, `'rotateByCopy' => false` still
selected rotation by rename and `Yii::powered()` linked to `http://`. Every rule rewrites only code whose types prove
the rewrite correct and leaves anything else unchanged. For each step, require the next release with Composer, run
`upTo()` with that release, and run the application's tests; the
[configuration guide](https://github.com/yii2-extensions/leap/blob/main/docs/configuration.md#upgrading-through-yii-20x-releases)
explains the steps, lists every release with upgrade notes, what each rule skips and how to disable a single rule with
`withSkip()`. The other notes of each release, such as behavior and environment changes, are in Yii's
[UPGRADE.md](https://github.com/yiisoft/yii2/blob/master/framework/UPGRADE.md).

### Upgrading to Yii 22.0

Every rule gives the same result whether the analyzed project has Yii 2.0.x or Yii 22.0 installed, so
`LeapSetList::UP_TO_YII_22`, which applies `DEPRECATIONS` and then `LeapSetList::YII_22`, performs the whole upgrade
after Composer has installed Yii 22.0; `upTo('22.0')` returns the same sets. Stepping through the 2.0.x releases first,
while the application still runs Yii 2.0.x, tests those steps on a working application before the switch; then run
`YII_22` or `UP_TO_YII_22`:

```php
return RectorConfig::configure()
    ->withPaths([__DIR__ . '/controllers', __DIR__ . '/models'])
    ->withSets([LeapSetList::UP_TO_YII_22]);
```

`YII_22` adapts code to APIs that only Yii 22.0 provides or requires:

| Yii 2.0.x code                                                                                          | Yii 22.0 code                                        |
| ------------------------------------------------------------------------------------------------------- | ---------------------------------------------------- |
| `ApcCache` configured with `'useApcu' => true`                                                          | `ApcuCache`, without `useApcu`                       |
| `catch`, `instanceof` and type declarations naming `InvalidParamException`                              | `InvalidArgumentException`                           |
| Overrides of `populate()`, `createModels()`, `populateRecord()`, `getTableSchema()`                     | A `$db = null` parameter, forwarded to `parent::`    |
| Overrides of `className()`, `InlineAction::runWithParams()`, `Session::count()` and other typed methods | The native return type, where every return proves it |
| `protected` overrides of `Captcha::getClientOptions()`                                                  | `public`                                             |
| `commandClass`, `disableJsonSupport`, `disableArraySupport`, `deserializeArrayColumnToArrayExpression`  | Removed when the value behaves as Yii 22.0 does      |
| `ErrorException::E_HHVM_FATAL_ERROR`                                                                    | `16777217`                                           |

Code whose new form cannot be proven, such as `ApcCache` on the legacy APC extension or a non-default
`deserializeArrayColumnToArrayExpression`, is left unchanged for review; the configuration guide lists these cases, and
the detection rules below report them.

### Detecting upgrade changes

Most upgrade changes cannot be rewritten safely, so the package also ships PHPStan rules that report them: removed
methods and classes without replacement, overrides that the framework no longer calls, members that a release starts to
declare, and behavior changes for the arguments that trigger them. `vendor/bin/leap init` writes `phpstan-leap.neon`
with the rules; by hand, include them in a PHPStan configuration and set the Yii version the application upgrades to:

```neon
includes:
    - vendor/yii2-extensions/leap/extension.neon

parameters:
    customRulesetUsed: true
    paths:
        - controllers
        - models
        - config
    leap:
        targetYii: '22.0'
        currentYii: '2.0.56'
```

```bash
vendor/bin/phpstan analyse --configuration=phpstan-leap.neon
```

With `customRulesetUsed` and no `level`, only the rules of the package and of other installed PHPStan extensions run.
Each finding names the code, the framework symbol and the release, has an identifier such as `leap.removedMethod` or
`leap.changedBehavior`, and a tip with the action; when a set rewrites the code, the tip names the `upTo()` call to run.
A finding is reported only when the types prove that the code reaches the framework symbol. Detect, run the matching
`upTo()` sets, detect again, fix what remains by hand, then require the next release and repeat. The
[configuration guide](https://github.com/yii2-extensions/leap/blob/main/docs/configuration.md#detecting-upgrade-changes)
lists every detected change by release, the parameters and what the rules cannot see, such as database servers,
installed extensions and front-end assets.

### Checking the environment

What only the running application knows, such as the PHP and database server versions, the SQL Server session and RBAC
schema, installed Composer packages, the autoload rules and the asset packages, is checked by a command that runs with
the console configuration of the application:

```bash
vendor/bin/leap check 22.0
```

To run it through the application's own `yii` script instead, register its controller in the console configuration:

```php
'controllerMap' => [
    'leap' => \yii\leap\console\LeapController::class,
],
```

```bash
php yii leap/check 22.0
```

```text
[PASS] php console: observed PHP 8.5.11; required PHP 8.3 or later; none; the web server may run another PHP version, check it as well.
[PASS] database db: observed SQL Server 16.00.4325 (2022); required SQL Server 15.0 (2019) or later; none.
[FAIL] mssql-session [dbo].[session].[data]: observed nvarchar(max) NULL; required varbinary(max) NULL; after a backup, in the maintenance window of the switch, run the migration m261127_000001_leap_mssql_session_data (php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations).
[SKIP] mysql-charset tables: skipped: no framework table on a MySQL or MariaDB connection
Yii 2.0.56 to 22.0: 20 checks, 6 passed, 7 failed, 2 warnings, 1 info, 4 skipped.
```

The command only reads, prints one line per check (or JSON with `--format=json`, which also tells whether a finding
blocks the upgrade) and exits with `1` when a check fails, so it can gate a deployment. On SQL Server, the two migrations of the package change the session column and the RBAC
foreign keys as Yii 22.0 requires; run them with Yii's `migrate` command at the switch. Detect, rewrite, detect again,
check the environment, then switch: the
[configuration guide](https://github.com/yii2-extensions/leap/blob/main/docs/configuration.md#checking-the-environment)
describes every check, its options and the migrations.

### Upgrading PHP

`LeapSetList::PHP` applies Rector's PHP upgrade rules up to the PHP version the application declares, the lower bound of
`require.php` in its `composer.json`, as Rector's own `withPhpSets()` does, without the rules that break Yii code.
`upTo()` never includes it, because its target comes from `composer.json`, not from the Yii release. Yii 2.0.13 to
2.0.49 require PHP 5.4, 2.0.50 to 2.0.53 PHP 7.3, 2.0.54 and later 2.0.x releases PHP 7.4, and Yii 22.0 PHP 8.3; move
the application to the PHP version of a release before requiring it, and apply the set as a step of its own:

1. Raise `require.php` in the application's `composer.json` to the level its Yii release allows: `>=7.3` for Yii 2.0.50
   to 2.0.53, `>=7.4` for Yii 2.0.54 and later 2.0.x releases, `>=8.3` for Yii 22.0.
2. Run the set, first with `--dry-run`:

   ```php
   return RectorConfig::configure()
       ->withPaths([__DIR__ . '/controllers', __DIR__ . '/models'])
       ->withSets([LeapSetList::PHP]);
   ```

3. Review the diff and run the application's tests.

No rewrite needs a newer PHP version than the declared one: with `>=7.4`, `PDO::MYSQL_ATTR_*` constants and
`curl_close()` stay as they are, and `strpos() !== false` becomes `str_contains()` only if the application also requires
`symfony/polyfill-php80`. The set leaves out these Rector rules, which would change what Yii code does:

| Rector rule                                             | PHP | What it would break                                                                                      |
| ------------------------------------------------------- | --- | -------------------------------------------------------------------------------------------------------- |
| `RemoveExtraParametersRector`                           | 7.1 | Drops call arguments that an override of the called method still reads                                   |
| `GetClassOnNullRector`                                  | 7.2 | Evaluates the operand twice and returns the enclosing class name for `null` instead of failing           |
| `ChangeSwitchToMatchRector`                             | 8.0 | `match` compares strictly: a `switch` with `true` or `false` cases on a loose value takes another branch |
| `ClassPropertyAssignToConstructorPromotionRector`       | 8.0 | Renames constructor parameters that `Yii::createObject()` passes by name                                 |
| `GetDebugTypeRector`                                    | 8.0 | Code that compares type names receives `int` instead of `integer` and `null` instead of `NULL`           |
| `MbStrContainsRector`                                   | 8.0 | Keeps the encoding argument of `mb_strpos()`, so `str_contains()` throws `ArgumentCountError`            |
| `ArrayToFirstClassCallableRector`                       | 8.1 | `Component::off()` can no longer detach a handler stored as a new closure                                |
| `ClosureDelegatingCallToFirstClassCallableRector`       | 8.1 | Yii passes extra arguments to configured callbacks, so `array_sum(...)` throws `ArgumentCountError`      |
| `ArrowFunctionDelegatingCallToFirstClassCallableRector` | 8.1 | The same extra arguments reach functions such as `max(...)`                                              |
| `OrdSingleByteRector`                                   | 8.5 | `ord($s[0])` warns on an empty string, which Yii turns into an `ErrorException`                          |
| `SleepToSerializeRector`                                | 8.5 | Rewrites `__sleep()` also in subclasses of `yii\db\Connection`, whose serialization Yii controls         |
| `WakeupToUnserializeRector`                             | 8.5 | The generated `__unserialize()` drops protected and private state                                        |

`ReturnNeverTypeRector` (PHP 8.1) stays, but skips the methods of non-final `yii\base\BaseObject` descendants, whose
overrides would fail with a `never` return type. Every other rule stays, including high-volume ones such as short array
syntax, `list()` destructuring, `??=`, `str_contains()` and `#[\Override]` on redeclared properties; skip any of them
with `withSkip()`. The configuration guide explains the guard and the options that interact with the set.

## Documentation

Guides for installing the package, configuring its Rector sets and PHPStan rules, and testing the package itself.

- 📚 [Installation Guide](https://github.com/yii2-extensions/leap/blob/main/docs/installation.md)
- ⚙️ [Configuration Guide](https://github.com/yii2-extensions/leap/blob/main/docs/configuration.md)
- 💡 [Usage Examples](https://github.com/yii2-extensions/leap/blob/main/docs/examples.md)
- 🧪 [Testing Guide](https://github.com/yii2-extensions/leap/blob/main/docs/testing.md)

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://yii2-framework.github.io/docs/project/ai-agents/) covers skill installation, client setup and
verification.

- 🧭 [`yii2-framework` skill](https://yii2-framework.github.io/docs/guide/skills/yii2-framework/): Yii 22.0 application
  conventions.

The hosted documentation covers Yii 22.0. If it does not match the installed revision or is unavailable, use the
[repository guides](#documentation), the source PHPDoc and the [changelog](CHANGELOG.md).

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.3-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.3/en.php)
[![Yii 2.0.13+](https://img.shields.io/badge/%3E%3D2.0.13-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/releases/tag/2.0.13)
[![Yii 22.0.x](https://img.shields.io/badge/22.0.x-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/tree/22.0)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/yii2-extensions/leap/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/yii2-extensions/leap/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/yii2-extensions/leap/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F1474567071%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/1474567071?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/yii2-extensions/leap/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/yii2-extensions/leap)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/yii2-extensions/leap/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/yii2-extensions/leap/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)
[![Join our Subreddit](https://img.shields.io/badge/-Join%20our%20Subreddit-FF4500.svg?style=for-the-badge&logo=reddit&logoColor=white&labelColor=000000)](https://www.reddit.com/r/Yii2/)
[![Join on Telegram](https://img.shields.io/badge/-Join%20on%20Telegram-26A5E4.svg?style=for-the-badge&logo=telegram&logoColor=white&labelColor=000000)](https://t.me/yii_framework_in_english)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)

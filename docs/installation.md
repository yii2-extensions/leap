# Installation guide

## System requirements

- [`PHP`](https://www.php.net/downloads) 8.3 or higher in the environment that runs Composer and Rector.
- [`Composer`](https://getcomposer.org/download/) for dependency management.
- [`Rector`](https://getrector.com/) 2.9.7 or higher, installed as a dependency of the package.
- [`PHPStan`](https://phpstan.org/) 2.3.5 or higher, installed as a dependency of the package and of Rector, for the
  detection rules.
- [`yiisoft/yii2`](https://github.com/yiisoft/yii2) `~2.0.13 || ^22.0@dev`: the console command and the migrations of
  the package extend Yii classes. Every release from 2.0.13 satisfies it, and so does the `22.0.x-dev` branch when the
  application requires it.
- [`composer/semver`](https://github.com/composer/semver) 3.4 or higher and the `pdo` extension, for the environment
  check; the command runs in the application's console, so the console needs PHP 8.3 or higher as well.
- The `tokenizer` extension, which PHP enables by default, to read the application sources without running them.

The package installs beside Yii 2.0.x from 2.0.13 and beside Yii 22.0. `LeapSetList::upTo()` returns the sets for any
Yii release from 2.0.13, the supported starting point; applying the whole `LeapSetList::DEPRECATIONS` set requires Yii
2.0.50 or later. The [configuration guide](configuration.md#release-sets) lists the release set of each rewrite.
`LeapSetList::YII_22` and `LeapSetList::UP_TO_YII_22` produce code that requires Yii 22.0; apply them once the
application requires it. `LeapSetList::PHP` needs `require.php` in the application's `composer.json`: the version it
declares, not the PHP version that runs Rector, limits the rules the set applies. The detection rules run in PHPStan
once a PHPStan configuration includes `vendor/yii2-extensions/leap/extension.neon`; `phpstan/extension-installer` does
not include it, see the [configuration guide](configuration.md#enabling-the-detection). The environment check runs with
`vendor/bin/leap check`, or as `php yii leap/check` once the console configuration registers its controller, see
[Checking the environment](configuration.md#checking-the-environment).

## Installation

Install the package as a development dependency of the application with [Composer](https://getcomposer.org/download/).

```bash
composer require --dev yii2-extensions/leap:^0.1@dev
```

The application must explicitly allow the `0.1.x` development branch, as shown in the command above.

Composer installs the command `vendor/bin/leap`. Run it from the root of the application to write `rector.php` and
`phpstan-leap.neon`, then continue with [Generating the configuration](configuration.md#generating-the-configuration):

```bash
vendor/bin/leap init 22.0
```

[Back to documentation](../README.md#documentation)

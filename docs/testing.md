# Testing

This package provides a consistent set of [Composer](https://getcomposer.org/) scripts for local validation.

Tool references:

- [Actionlint](https://github.com/rhysd/actionlint) for GitHub Actions workflow linting.
- [Codespell](https://github.com/codespell-project/codespell) for spelling checks.
- [Composer Require Checker](https://github.com/maglnet/ComposerRequireChecker) for dependency definition checks.
- [Easy Coding Standard (ECS)](https://github.com/easy-coding-standard/easy-coding-standard) for coding standards.
- [EditorConfig Checker](https://github.com/editorconfig-checker/editorconfig-checker) for EditorConfig compliance.
- [Gitleaks](https://github.com/gitleaks/gitleaks) for secret scanning.
- [Infection](https://infection.github.io/) for mutation testing.
- [Markdownlint-cli2](https://github.com/DavidAnson/markdownlint-cli2) for Markdown linting.
- [PHPStan](https://phpstan.org/) for static analysis.
- [PHPUnit](https://phpunit.de/) for unit tests.
- [Prettier](https://prettier.io/) for Markdown and YAML formatting checks.
- [Rector](https://github.com/rectorphp/rector) for automated refactoring.
- [Yamllint](https://github.com/adrienverge/yamllint) for YAML linting.
- [Zizmor](https://github.com/zizmorcore/zizmor) for GitHub Actions security audits.

## Automated refactoring (Rector)

Run Rector to apply automated code refactoring. This command modifies files.

```bash
composer rector
```

Preview the refactoring without modifying files.

```bash
composer rector-check
```

## Coding standards (ECS)

Check coding standards without modifying files.

```bash
composer ecs-check
```

Apply coding standard fixes. Review the changes before keeping them.

```bash
composer ecs
```

## Dependency definition check

Verify that runtime dependencies are correctly declared in `composer.json`.

```bash
composer check-dependencies
```

## Mutation testing (Infection)

Run mutation testing.

```bash
composer mutation
```

Run mutation testing with PHPStan static analysis enabled.

```bash
composer mutation-static
```

Thresholds, thread count and memory options live in `infection.json5`. CI enforces the same thresholds.

## Repository quality checks

CI runs actionlint, codespell, EditorConfig Checker, markdownlint-cli2, Prettier and yamllint through the shared
[yii2-framework/actions](https://github.com/yii2-framework/actions) quality workflow. The repository's formatting rules
stay in `.editorconfig`.

Make actionlint and ShellCheck available on `PATH` to lint workflows locally.

```bash
composer actionlint
```

## Static analysis (PHPStan)

Run static analysis.

```bash
composer static
```

## Unit tests (PHPUnit)

Run the full test suite. It needs no database server: the SQL Server integration tests are in the `mssql` group, which
`phpunit.xml.dist` excludes, see [SQL Server integration tests](#sql-server-integration-tests).

```bash
composer tests
```

## Workflow security checks

CI runs zizmor and Gitleaks through the shared security workflow. Gitleaks uses its default rules. The Gitleaks scan
requires `GITLEAKS_LICENSE` in the workflow.

Make zizmor available on `PATH` to audit the workflows locally with the same pedantic persona.

```bash
composer zizmor
```

Zizmor needs GitHub API access for its online audits. Use the offline flag to run without API access.

```bash
composer zizmor -- --offline
```

Report hosted CI execution and its PHP/OS matrix separately from these local commands. Keep generated reports in ignored
`internal/`.

## Passing extra arguments

Composer scripts support forwarding additional arguments using `--`.

Run PHPUnit with code coverage report generation.

```bash
composer tests -- --coverage-html internal/coverage
```

Run PHPStan with a different memory limit.

```bash
composer static -- --memory-limit=512M
```

## Rector set fixtures

Each set has a test class in `tests/sets/<set>/` that extends Rector's `AbstractRectorTestCase` and loads the set
through its `LeapSetList` constant. The test runs every `*.php.inc` file in the `fixture/` directory next to it.

- A fixture with a `-----` separator line holds the input code above the line and the expected output below it.
- A fixture without the separator must stay unchanged; its name starts with `skip_`.

Run the tests of one set.

```bash
composer tests -- tests/sets/deprecations
```

While a fixture runs, Rector writes its input to a temporary `.php` file in the fixture directory and deletes it
afterwards. Delete any such file that an interrupted run leaves behind, because PHPStan and ECS analyze `tests/`.

Set `UPDATE_TESTS=1` to make a failing fixture record Rector's actual output below the separator, and review the change
before keeping it. Running with `UPDATE_TESTS=1` also adds a separator and an output to a failing `skip_` fixture, so
restore such a fixture by hand. PHPUnit fails a test that prints output, which catches a rule that reports a change on a
fixture without changing it. `LeapSetListTest` checks that every `LeapSetList` constant points to an existing file that
returns a Rector configuration callable, and `RuleContractTest` checks the rule definitions and the configuration
validation of the package rules.

Each Yii 2.0.x release set with rules of its own has a directory `tests/sets/yii20NN/` (for example
`tests/sets/yii2036/` for `LeapSetList::YII_2_0_36`) with the fixtures of those rules. The fixtures of the rules that
replace deprecated APIs stay in `tests/sets/deprecations/`, which runs them through the whole stack.
`tests/sets/stepping/` runs the same input through `LeapSetList::upTo('2.0.45')` and `upTo('2.0.46')`, to show that a
rewrite waits for its release. `ReleaseSetContractTest` holds the expected rules and configuration entries of every
release set in one place: it checks each set against them, checks that `DEPRECATIONS` registers the stack of all of them
and everything it registered before the release sets existed, that no rule or entry belongs to two release sets, and
that every `config/sets/yii-2.0.*.php` file has a constant and is returned by `upTo()`. `LeapSetListTest` covers the
version boundaries of `upTo()`. Update the expectations of `ReleaseSetContractTest` together with a set file.

The fixtures run against the Yii 2.0.x development dependency, where the framework still declares the deprecated
members. `tests/support/stub/` holds small class hierarchies shaped like Yii 22.0, which no longer declares them:
`tests/reflection/DeclaringClassTest.php` checks the reflection helpers on them, and `tests/removed/` runs the
configurable deprecation rules on them with its own configuration and fixtures.

`LeapSetList::PHP` has three fixture directories, one per PHP version: `tests/sets/php/` runs on PHP 8.6, where every
rule of the set is active, and `tests/sets/php/php74/` and `tests/sets/php/php83/` check that nothing above their
version applies. Rector's test case does not read the PHP version from `composer.json`, so each `config.php` calls
`phpVersion()` before importing the set; that value drives both the minimum versions of the rules and the PHP versions
of the configured rules. `tests/sets/php/excluded/` registers the stock rules that the set excludes and shows what each
one changes in the input of the matching `skip_` fixture; all excluded rules run together there, so the expected output
of `mb_str_contains.php.inc` also shows `RemoveExtraParametersRector` dropping the encoding argument that
`MbStrContainsRector` keeps. `tests/sets/php/userskip/` runs the `skip_` fixtures with path-limited `withSkip()` entries
for every excluded rule. `PhpRuleClassificationTest` compares `config/php-rules.php` with the PHP sets of the installed
Rector and fails, naming the rules, when a Rector release adds, removes, reorders or reconfigures one; classify each new
rule there, with a one-line reason when it is excluded.

The rules live in `src/` and the set files under `config/sets/` register them. PCOV collects coverage only below
`pcov.directory`, which defaults to `src/` when that directory exists, so set it to the repository root when generating
coverage of the set files. The build workflow passes the same value.

```bash
php -d pcov.directory=. vendor/bin/phpunit --coverage-html internal/coverage
```

Infection mutates code inside classes only, so it generates no mutants for the set files or `config/php-rules.php`.
`tests/bootstrap.php` loads every class in `src/` before the tests run: PHPStan, which Rector runs, restores PHP's
default `file` stream wrapper when it locates a class through autoloading, which removes the include interceptor that
Infection uses to load mutated code, so a class loaded later would run unmutated.

## Detection rule tests

The PHPStan rules in `src/rules/` read the registry `config/detections.php` and are enabled by `extension.neon`. Their
tests in `tests/rules/` extend PHPStan's `RuleTestCase` through `tests/support/DetectionRuleTestCase.php`: each test
builds a registry of its own entries, analyzes a data file of `tests/rules/data/fixtures/`, and compares the line,
identifier, message and tip of every finding. The data files use the `.php.inc` suffix, so PHPStan and ECS skip them
when they analyze the package, and they never run: `tests/support/FixtureClassLocator.php`, registered by
`tests/bootstrap.php`, lets PHPStan locate the classes they declare through an autoloader that it reads without running.

Run the detection rule tests.

```bash
composer tests -- tests/rules
```

The rule tests run in separate processes: PHPStan's test case replaces the reflection provider and PHP version that
PHPStan keeps in static state, which the container of the Rector set tests shares in the same process. They also restore
`E_ALL` before each analysis, so a PHP warning raised by a rule fails the test. `VersionIndependenceTest` runs the rules
on the stubs of `tests/support/stub/` shaped like Yii 2.0.x and Yii 22.0 and expects the same findings on both.
`RegistryContractTest` checks every registry entry and that the list of detected changes in `docs/configuration.md`
matches the registry; set `UPDATE_DOCS=1` to rewrite that list after a registry change, and review the diff.
`ExtensionConfigurationTest` checks the services and default parameters of `extension.neon`.

## Environment check and migration tests

The decisions of the environment check and of the SQL Server migrations live in small classes without services
(`src/diagnostic/`, `src/mssql/`), tested with plain values in `tests/diagnostic/` and `tests/mssql/`: observed
versions, catalog rows held in memory (`tests/support/yii/FakeCatalog.php`) and Composer metadata of the fixture
directories in `tests/diagnostic/fixture/`. The SQL text of every catalog query and schema statement is pinned there, so
mutation testing needs no database server.

`tests/console/`, `tests/diagnostic/DiagnosticTest.php`, `tests/migration/` and `tests/db/` run the controller, the
collector and the migrations in Yii 2.0.56 console applications with in-memory SQLite connections. A connection whose
driver name is forced to `sqlsrv` or `mysql` takes the SQL Server or MySQL path, with the catalog held in memory. These
tests load the framework `Yii.php`, which Composer does not autoload on Yii 2.0.x, so they run in separate processes,
away from the Rector and PHPStan tests.

`tests/setup/` and `tests/console/CommandLineTest.php` cover `vendor/bin/leap`. They create their applications in the
temporary directory (`tests/support/TemporaryApplication.php`), because Git ignores directories such as `vendor` and
`runtime` that the detection of the sources must see. The checks whose failure blocks the upgrade are listed only in
`src/diagnostic/Result.php`; add a case to `tests/diagnostic/ReportProvider.php` with a new check. `bin/leap` itself
only locates the autoloader; no test runs it.

## Yii 22.0 package data

`src/diagnostic/Yii22Packages.php` is the only place with the constraints of the `composer-companion` check and the NPM
packages of the `npm-packages` check. No test compares it with Packagist, because the suite uses no network. Before a
release, and when Yii 22.0 or an extension publishes a stable 22.x release, compare each entry:

```bash
composer show --all --available yiisoft/yii2-gii
composer show --all --available yiisoft/yii2-gii 22.x-dev
```

The first command lists the versions, the second the `yiisoft/yii2` constraint of the branch. The NPM constraints are in
`package.json` of the 22.x branches of `yiisoft/yii2` and the extensions, and the directories in the `$sourcePath` of
their asset bundles. Update the date in the class PHPDoc with the lists.

## SQL Server integration tests

`tests/integration/mssql/` runs the catalog queries and both migrations against a real SQL Server: the schema that the
Yii 2.0.55 RBAC and session migrations create, seeded and with a child item renamed through the legacy trigger; the
migrated schema compared with the schema of a fresh Yii 22.0 install; idempotence; a table prefix and non-default
schemas; and the rollback of a failed migration. The Yii 22.0 schema is transcribed from the 22.0 branch, and the
statements that the 22.0 `DbManager` issues are run on the migrated tables.

The tests need the `pdo_sqlsrv` extension and a dedicated database: they drop and create the RBAC and session tables of
the schemas `dbo`, `rbac`, `web` and `fresh`. Start a server, for example with Docker, and create the database:

```bash
docker run -d --rm --name leap-mssql -e ACCEPT_EULA=Y -e 'MSSQL_SA_PASSWORD=YourStrong!Passw0rd' -p 1433:1433 mcr.microsoft.com/mssql/server:2022-latest
docker exec leap-mssql /opt/mssql-tools18/bin/sqlcmd -C -S localhost -U SA -P 'YourStrong!Passw0rd' -Q 'CREATE DATABASE yiitest'
```

The connection defaults to `sqlsrv:Server=127.0.0.1,1433;Database=yiitest;Encrypt=no;TrustServerCertificate=yes` with
the user `SA` and the password above; set `LEAP_TEST_MSSQL_DSN`, `LEAP_TEST_MSSQL_USERNAME` and
`LEAP_TEST_MSSQL_PASSWORD` to use another server. Run the group:

```bash
composer tests -- --group mssql
```

Stop the container afterwards with `docker stop leap-mssql`.

[Back to documentation](../README.md#documentation)

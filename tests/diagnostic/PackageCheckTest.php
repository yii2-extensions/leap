<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\PackageCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;
use yii\leap\tests\support\ListItem;

/**
 * Unit tests for {@see PackageCheck}.
 *
 * {@see PackageCheckProvider} for test case data providers.
 */
final class PackageCheckTest extends TestCase
{
    public function testBowerPackagesAbsentPass(): void
    {
        self::assertEquals(
            new Result('bower-packages', 'vendor', Status::Pass, 'none installed', 'no Bower package', 'none.'),
            PackageCheck::bower([self::package('npm-asset/jquery', '3.7.1')], '22.0'),
            'Pass.',
        );
    }

    public function testBowerPackagesRequiredOnlyByTheFramework(): void
    {
        $result = PackageCheck::bower([self::package('bower-asset/jquery', '3.7.1')], '22.0');

        self::assertStringEndsWith('remove the Bower packages and Asset Packagist.', $result->action, 'No requirer list.');
    }

    public function testBowerPackagesSkippedFor2x(): void
    {
        self::assertEquals(
            Result::skipped('bower-packages', 'vendor', 'Yii 2.0.x releases require the Bower packages'),
            PackageCheck::bower([], '2.0.55'),
            'Skipped.',
        );
    }
    public function testBowerPackagesWarnForYii22(): void
    {
        self::assertEquals(
            new Result(
                'bower-packages',
                'vendor',
                Status::Warning,
                'bower-asset/inputmask 5.0.10, bower-asset/jquery 3.7.1',
                'no Bower package needed by Yii 22.0',
                'Yii 22.0 neither requires Bower packages nor registers @bower: move the asset bundles to NPM '
                    . 'packages, then remove the Bower packages and Asset Packagist once these packages no longer '
                    . 'require them: vendor/widget.',
            ),
            PackageCheck::bower(
                [
                    self::package('bower-asset/inputmask', '5.0.10', ['bower-asset/jquery' => '>=1.7']),
                    self::package('bower-asset/jquery', '3.7.1'),
                    self::package('yiisoft/yii2', '2.0.55', ['bower-asset/jquery' => '3.7.*']),
                    self::package('vendor/widget', '1.0.0', ['bower-asset/jquery' => '*']),
                    self::package('vendor/widget', '1.0.0', ['bower-asset/inputmask' => '*']),
                ],
                '22.0',
            ),
            'Warning naming the requiring application packages once.',
        );
    }

    public function testCompanionsBelowTheirBranch(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-companion',
                    'yiisoft/yii2',
                    Status::Info,
                    '2.0.56',
                    'yiisoft/yii2:22.0.x-dev',
                    'the switch itself: require it in the same Composer update as the extensions of this check.',
                    ['package' => 'yiisoft/yii2', 'constraint' => '22.0.x-dev', 'development' => false, 'optional' => false],
                ),
                new Result(
                    'composer-companion',
                    'yiisoft/yii2-gii',
                    Status::Fail,
                    '2.2.7, which requires yiisoft/yii2 ~2.0.46',
                    'yiisoft/yii2-gii:22.x-dev',
                    'require yiisoft/yii2-gii:22.x-dev in the same Composer update as yiisoft/yii2:22.0.x-dev: the '
                    . 'installed release rejects Yii 22.0.',
                    ['package' => 'yiisoft/yii2-gii', 'constraint' => '22.x-dev', 'development' => true, 'optional' => false],
                ),
                new Result(
                    'composer-companion',
                    'yiisoft/yii2-symfonymailer',
                    Status::Warning,
                    '4.0.0, which requires yiisoft/yii2 >=2.0.4',
                    'yiisoft/yii2-symfonymailer:22.x-dev',
                    'require yiisoft/yii2-symfonymailer:22.x-dev in the same Composer update as yiisoft/yii2:22.0.x-dev: '
                    . 'the installed release accepts Yii 22.0, but only that branch is developed for it.',
                    ['package' => 'yiisoft/yii2-symfonymailer', 'constraint' => '22.x-dev', 'development' => false, 'optional' => false],
                ),
                new Result(
                    'composer-companion',
                    'yiisoft/yii2-jquery',
                    Status::Info,
                    'not installed',
                    'yiisoft/yii2-jquery:^1.0@dev when the application uses the client scripts of Yii 2.0.x',
                    'Yii 22.0 no longer ships the client scripts of the validators, ActiveForm, GridView and Captcha: to '
                    . 'keep them, require yiisoft/yii2-jquery:^1.0@dev and add \yii\jquery\Bootstrap::class to the '
                    . 'bootstrap of the web configuration.',
                    ['package' => 'yiisoft/yii2-jquery', 'constraint' => '^1.0@dev', 'development' => false, 'optional' => true],
                ),
            ],
            PackageCheck::companions(
                [
                    self::package('yiisoft/yii2', '2.0.56'),
                    self::package('vendor/widget', '1.0.0', ['yiisoft/yii2' => '~2.0.0']),
                    self::package('yiisoft/yii2-gii', '2.2.7', ['yiisoft/yii2' => '~2.0.46']),
                    self::package('yiisoft/yii2-symfonymailer', '4.0.0', ['yiisoft/yii2' => '>=2.0.4']),
                ],
                '22.0',
                ['yiisoft/yii2-gii'],
            ),
            'A package without a 22.x branch is left to composer-yii.',
        );
    }

    public function testCompanionsOnTheirBranchPass(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-companion',
                    'vendor',
                    Status::Pass,
                    'no Yii package below its 22.x branch',
                    'the 22.x branch of every installed Yii package',
                    'none.',
                ),
            ],
            PackageCheck::companions(
                [
                    self::package('yiisoft/yii2', '22.0.x-dev'),
                    self::package('yiisoft/yii2-jquery', 'dev-master', ['yiisoft/yii2' => '^22.0@dev']),
                    self::package('yiisoft/yii2-gii', '22.x-dev', ['yiisoft/yii2' => '^22.0@dev']),
                    self::package('yiisoft/yii2-debug', 'dev-fork', ['yiisoft/yii2' => 'not-a-constraint']),
                    self::package('yiisoft/yii2-faker', ''),
                ],
                '22.0',
                [],
            ),
            'Branches, forks and an unreadable constraint or version need nothing.',
        );
    }

    public function testCompanionsSkippedFor2x(): void
    {
        self::assertEquals(
            [Result::skipped('composer-companion', 'vendor', 'the 22.x branches of the extensions need Yii 22.0')],
            PackageCheck::companions([], '2.0.56', []),
            'Skipped.',
        );
    }

    public function testDependenciesCompatiblePass(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-dependency',
                    'vendor',
                    Status::Pass,
                    'no conflicting constraint',
                    'constraints that allow cebe/markdown ~1.2.0, ezyang/htmlpurifier ^4.19, psr/log ^3.0, '
                    . 'yiisoft/yii2-composer ~2.0.4',
                    'none.',
                ),
            ],
            PackageCheck::dependencies([self::package('vendor/logger', '1.0.0', ['psr/log' => '^2.0 || ^3.0'])], '22.0'),
            'Pass.',
        );
    }

    public function testDependenciesSkippedFor2x(): void
    {
        self::assertSame(Status::Skipped, ListItem::at(PackageCheck::dependencies([], '2.0.55'), 0)->status, 'Only Yii 22.0 is checked.');
    }

    public function testDependencyConflictsFail(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-dependency',
                    'vendor/logger',
                    Status::Fail,
                    'vendor/logger requires psr/log ^1.1',
                    'a constraint that allows psr/log ^3.0',
                    'update or replace vendor/logger, which conflicts with the psr/log ^3.0 that Yii 22.0 requires.',
                ),
                new Result(
                    'composer-dependency',
                    'app/root',
                    Status::Warning,
                    'app/root requires cebe/markdown not-a-constraint',
                    'a constraint that Composer parses',
                    'the constraint could not be parsed; check it with composer why-not.',
                ),
                new Result(
                    'composer-dependency',
                    'app/root',
                    Status::Fail,
                    'app/root requires psr/log ^1.0',
                    'a constraint that allows psr/log ^3.0',
                    'update or replace app/root, which conflicts with the psr/log ^3.0 that Yii 22.0 requires.',
                ),
            ],
            PackageCheck::dependencies(
                [
                    self::package('yiisoft/yii2', '2.0.55', ['cebe/markdown' => '~1.0.0']),
                    self::package('vendor/logger', '1.0.0', ['psr/log' => '^1.1', 'ezyang/htmlpurifier' => '^4.17']),
                    self::package('app/root', '', ['cebe/markdown' => 'not-a-constraint', 'psr/log' => '^1.0']),
                ],
                '22.0',
            ),
            'The framework itself is not checked; ^4.17 overlaps ^4.19.',
        );
    }

    #[DataProviderExternal(PackageCheckProvider::class, 'frameworkConstraints')]
    public function testFrameworkConstraintOfEveryTarget(string $installed, string $target, string|null $constraint): void
    {
        $constraints = [];

        foreach (PackageCheck::companions([self::package('vendor/a', '1.0.0'), self::package('yiisoft/yii2', $installed)], $target, []) as $result) {
            if ($result->subject === 'yiisoft/yii2') {
                $constraints[] = $result->fix['constraint'] ?? null;
            }
        }

        self::assertSame($constraint === null ? [] : [$constraint], $constraints, 'Constraint of the switch.');
    }

    public function testFrameworkOf2xTarget(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-companion',
                    'yiisoft/yii2',
                    Status::Info,
                    '2.0.50',
                    'yiisoft/yii2:2.0.56',
                    'the switch itself: require it and update with all dependencies.',
                    ['package' => 'yiisoft/yii2', 'constraint' => '2.0.56', 'development' => false, 'optional' => false],
                ),
            ],
            PackageCheck::companions(
                [
                    self::package('yiisoft/yii2', '2.0.50'),
                    self::package('yiisoft/yii2-gii', '2.2.7', ['yiisoft/yii2' => '~2.0.46']),
                ],
                '2.0.56',
                [],
            ),
            'Only the framework.',
        );
    }

    public function testYiiConstraintOf2xTarget(): void
    {
        $results = PackageCheck::yii([self::package('vendor/a', '1.0.0', ['yiisoft/yii2' => '~2.0.45'])], '2.0.40');

        self::assertSame(Status::Fail, ListItem::at($results, 0)->status, 'The release itself is checked.');
        self::assertSame('a constraint that accepts 2.0.40', ListItem::at($results, 0)->required, 'No branch for a 2.0.x target.');
    }

    public function testYiiConstraintOfAPreRelease22Target(): void
    {
        $results = PackageCheck::yii([self::package('vendor/a', '1.0.0', ['yiisoft/yii2' => '22.0.x-dev'])], '22.0.0-beta1');

        self::assertSame('a constraint that accepts 22.0.0-beta1', ListItem::at($results, 0)->required, 'No branch for a pre-release.');
    }

    public function testYiiConstraintsAcceptingTheTargetPass(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-yii',
                    'vendor',
                    Status::Pass,
                    'installed packages constraining yiisoft/yii2: 2',
                    'constraints that accept 22.0 or 22.0.x-dev',
                    'none.',
                ),
            ],
            PackageCheck::yii(
                [
                    self::package('yiisoft/yii2', '2.0.55', ['yiisoft/yii2' => '2.0.55']),
                    self::package('vendor/c', '1.0.0', ['php' => '>=8.3']),
                    self::package('vendor/a', '1.0.0', ['yiisoft/yii2' => '~2.0.55 || ^22.0@dev']),
                    self::package('vendor/b', '1.0.0', ['yiisoft/yii2' => '22.0.x-dev']),
                ],
                '22.0',
            ),
            'The branch version also satisfies.',
        );
    }

    public function testYiiConstraintsRejectingTheTargetFail(): void
    {
        self::assertEquals(
            [
                new Result(
                    'composer-yii',
                    'vendor/odd',
                    Status::Warning,
                    'vendor/odd 1.0.0 requires yiisoft/yii2 not-a-constraint',
                    'a constraint that Composer parses',
                    'the constraint could not be parsed; check it with composer why-not.',
                ),
                new Result(
                    'composer-yii',
                    'vendor/old',
                    Status::Fail,
                    'vendor/old 2.1.0 requires yiisoft/yii2 ~2.0.14',
                    'a constraint that accepts 22.0.x-dev',
                    'update vendor/old to a release that supports Yii 22.0.x-dev, or remove it; composer why-not '
                    . 'yiisoft/yii2 22.0.x-dev lists the conflicts.',
                ),
            ],
            PackageCheck::yii(
                [
                    self::package('vendor/odd', '1.0.0', ['yiisoft/yii2' => 'not-a-constraint']),
                    self::package('vendor/old', '2.1.0', ['yiisoft/yii2' => '~2.0.14']),
                ],
                '22.0.x-dev',
            ),
            'A branch target is the only version.',
        );
    }

    /**
     * @param array<string, string> $require
     *
     * @return array{name: string, version: string, require: array<string, string>}
     */
    private static function package(string $name, string $version, array $require = []): array
    {
        return ['name' => $name, 'version' => $version, 'require' => $require];
    }
}

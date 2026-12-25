<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\AssetCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;
use yii\leap\tests\support\TemporaryApplication;

/**
 * Unit tests for {@see AssetCheck}.
 */
final class AssetCheckTest extends TestCase
{
    public function testInstalledPackagesPass(): void
    {
        $root = TemporaryApplication::create(['jquery/dist/jquery.js' => '', 'bootstrap/dist/a.css' => '']);

        try {
            $results = AssetCheck::run('22.0', $root, true, ['yii\bootstrap5\Nav', 'yii\web\YiiAsset']);
        } finally {
            TemporaryApplication::remove($root);
        }

        self::assertEquals([self::pass('bootstrap, jquery installed')], $results, 'Pass.');
    }

    public function testMissingPackageOfTheFrameworkDefault(): void
    {
        self::assertEquals(
            [
                self::missing(
                    'jquery',
                    '~3.6.4',
                    '@npm/jquery/dist',
                    'yii\web\JqueryAsset',
                    '/missing/app/node_modules',
                    '/missing/app.',
                ),
            ],
            AssetCheck::run('22.0', '/missing/app/node_modules', true, ['yii\web\JqueryAsset', 'yii\web\YiiAsset']),
            'The install directory is the parent.',
        );
    }

    public function testMissingPackagesWarn(): void
    {
        $root = TemporaryApplication::create(['jquery/dist/jquery.js' => '']);

        try {
            $results = AssetCheck::run('22.0', $root, false, ['app\Nav', 'yii\bootstrap5\Nav', 'yii\widgets\Pjax']);
        } finally {
            TemporaryApplication::remove($root);
        }

        self::assertEquals(
            [
                self::missing(
                    'bootstrap',
                    '^5.3.2',
                    '@npm/bootstrap/dist',
                    'yii\bootstrap5\Nav',
                    $root,
                    'the application root and point the @npm alias to its node_modules directory, the Yii 22.0 default, in '
                    . 'every configuration that defines it (web, console and usually tests).',
                ),
                self::missing(
                    'yii2-pjax',
                    '^2.0.8',
                    '@npm/yii2-pjax',
                    'yii\widgets\Pjax',
                    $root,
                    'the application root and point the @npm alias to its node_modules directory, the Yii 22.0 default, in '
                    . 'every configuration that defines it (web, console and usually tests).',
                ),
            ],
            $results,
            'One warning per missing package.',
        );
    }

    public function testNoBundleInUsePasses(): void
    {
        self::assertEquals(
            [self::pass('no framework bundle with an NPM package in use')],
            AssetCheck::run('22.0', '/missing', true, ['yii\bootstrap5', 'yii\web\YiiAssetOther', 'app\yii\jui\A']),
            'Similar names are not bundles.',
        );
    }

    public function testSkippedFor2x(): void
    {
        self::assertEquals(
            [Result::skipped('npm-packages', '@npm', 'Yii 2.0.x installs its assets as Bower packages')],
            AssetCheck::run('2.0.56', '/missing', true, ['yii\web\YiiAsset']),
            'Skipped.',
        );
    }

    private static function missing(
        string $package,
        string $constraint,
        string $path,
        string $class,
        string $directory,
        string $where,
    ): Result {
        return new Result(
            'npm-packages',
            $package,
            Status::Warning,
            "$path missing, used through $class",
            "$path in $directory",
            "run npm install $package@$constraint in $where A page that registers the bundle fails otherwise, unless the "
            . 'asset manager replaces its files.',
            ['package' => $package, 'constraint' => $constraint],
        );
    }

    private static function pass(string $observed): Result
    {
        return new Result(
            'npm-packages',
            '@npm',
            Status::Pass,
            $observed,
            'the NPM packages of the framework bundles in use',
            'none.',
        );
    }
}

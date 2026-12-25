<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\AliasCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;

/**
 * Unit tests for {@see AliasCheck}.
 */
final class AliasCheckTest extends TestCase
{
    public function testBowerDefaultWithoutReferencesPasses(): void
    {
        self::assertEquals(
            new Result(
                'alias-bower',
                '@bower',
                Status::Pass,
                'framework default /app/vendor/bower',
                'no @bower path, or @bower set by the application',
                'none for the console configuration; the web configuration is not loaded here, and the leap PHPStan '
                . 'rules report @bower/ paths in code.',
            ),
            AliasCheck::bower('22.0', '/app/vendor/bower', true, []),
            'Pass.',
        );
    }

    public function testBowerDefaultWithReferencesFails(): void
    {
        self::assertEquals(
            new Result(
                'alias-bower',
                '@bower',
                Status::Fail,
                'framework default /app/vendor/bower; used by components.assetManager.bundles.x.sourcePath, c.y',
                'no @bower path, or @bower set by the application',
                'replace the @bower/ paths with @npm/ paths, or set the @bower alias in the application configuration: '
                . 'Yii 22.0 no longer registers it.',
            ),
            AliasCheck::bower('22.0', '/app/vendor/bower', true, ['components.assetManager.bundles.x.sourcePath', 'c.y']),
            'Failure.',
        );
    }

    public function testBowerSetByTheApplicationIsInformation(): void
    {
        self::assertEquals(
            new Result(
                'alias-bower',
                '@bower',
                Status::Info,
                'set by the application to /app/vendor/bower-asset; used by c.x',
                'no @bower path, or @bower set by the application',
                'the alias keeps resolving on Yii 22.0; remove it once no asset bundle uses Bower packages.',
            ),
            AliasCheck::bower('22.0', '/app/vendor/bower-asset', false, ['c.x']),
            'Information.',
        );
    }

    public function testBowerSkippedFor2x(): void
    {
        self::assertEquals(
            Result::skipped('alias-bower', '@bower', 'Yii 2.0.x registers @bower'),
            AliasCheck::bower('2.0.55', '/app/vendor/bower', true, ['c.x']),
            'Skipped.',
        );
    }

    public function testBowerUndefinedWithoutReferencesPasses(): void
    {
        self::assertSame(Status::Pass, AliasCheck::bower('22.0', null, false, [])->status, 'Nothing uses it.');
    }

    public function testBowerUndefinedWithReferencesFails(): void
    {
        $result = AliasCheck::bower('22.0', null, false, ['c.x']);

        self::assertSame(Status::Fail, $result->status, 'An undefined alias does not resolve.');
        self::assertSame('undefined; used by c.x', $result->observed, 'Observed text.');
    }

    public function testNpmAliasOutsideTheInstallDirectoryWarnsWithAFix(): void
    {
        self::assertEquals(
            new Result(
                'alias-npm',
                '@npm',
                Status::Warning,
                'set by the application to /app/vendor/npm-asset, missing',
                'an existing directory with the NPM packages of the asset bundles',
                'point the @npm alias to node_modules in the application root, where npm install puts the packages, in every '
                . 'configuration that defines it (web, console and usually tests), before the switch; an asset bundle '
                . 'under @npm fails to publish otherwise.',
                ['alias' => '@npm', 'path' => 'node_modules'],
            ),
            AliasCheck::npm('22.0', '/app/vendor/npm-asset', false, false, '/app'),
            'Warning with the values of the alias.',
        );
    }

    public function testNpmDefaultOutsideTheApplicationRootGivesNoFix(): void
    {
        $result = AliasCheck::npm('22.0', '/app/console/node_modules', false, true, '/app');

        self::assertSame(Status::Warning, $result->status, 'The directory is missing.');
        self::assertSame([], $result->fix, 'The application sets no alias to change.');
    }

    public function testNpmExistingDirectoryPasses(): void
    {
        self::assertEquals(
            new Result(
                'alias-npm',
                '@npm',
                Status::Pass,
                'Yii 22.0 default /app/node_modules, exists',
                'an existing directory with the NPM packages of the asset bundles',
                'none.',
            ),
            AliasCheck::npm('22.0', '/app/node_modules', true, true, '/app'),
            'Pass.',
        );
    }

    public function testNpmMissingDirectoryWarns(): void
    {
        self::assertEquals(
            new Result(
                'alias-npm',
                '@npm',
                Status::Warning,
                'set by the application to /app/node_modules, missing',
                'an existing directory with the NPM packages of the asset bundles',
                'install the NPM packages that the asset bundles use (npm install) there, or set the @npm alias, before '
                . 'the switch; an asset bundle under @npm fails to publish otherwise.',
            ),
            AliasCheck::npm('22.0', '/app/node_modules', false, false, '/app'),
            'Only the packages are missing.',
        );
        self::assertSame([], AliasCheck::npm('22.0', 'C:\app/node_modules', false, false, 'C:/app')->fix, 'Windows alias.');
        self::assertSame([], AliasCheck::npm('22.0', 'C:/app/node_modules', false, false, 'C:\app')->fix, 'Windows root.');
    }

    public function testNpmSkippedFor2x(): void
    {
        self::assertEquals(
            Result::skipped('alias-npm', '@npm', 'the @npm change belongs to Yii 22.0'),
            AliasCheck::npm('2.0.55', '/app/node_modules', false, true, '/app'),
            'Skipped.',
        );
    }
}

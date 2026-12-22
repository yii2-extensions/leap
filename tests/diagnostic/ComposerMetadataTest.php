<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\ComposerMetadata;
use yii\leap\tests\support\TemporaryApplication;

use function array_column;
use function bin2hex;
use function chmod;
use function file_put_contents;
use function is_readable;
use function mkdir;
use function random_bytes;
use function restore_error_handler;
use function rmdir;
use function set_error_handler;
use function sys_get_temp_dir;
use function unlink;

/**
 * Unit tests for {@see ComposerMetadata}, on fixture vendor directories.
 *
 * {@see ComposerMetadataProvider} for test case data providers.
 */
final class ComposerMetadataTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/fixture';

    public function testDevelopmentPackages(): void
    {
        $root = TemporaryApplication::create(
            [
                'composer.json' => '{"require": {"a/a": "*"}, "require-dev": {"b/b": "*"}}',
                'vendor/composer/installed.json' => '{"packages": [], "dev-package-names": ["c/c", 5, "b/b"]}',
                'other/vendor/composer/installed.json' => '{"dev-package-names": "c/c"}',
                'other/composer.json' => '{"require-dev": "b/b"}',
            ],
        );

        try {
            self::assertSame(['c/c', 'b/b', 'b/b'], ComposerMetadata::development("$root/vendor"), 'Both sources.');
            self::assertSame([], ComposerMetadata::development("$root/other/vendor"), 'Unusable values.');
            self::assertSame([], ComposerMetadata::development("$root/missing/vendor"), 'No files.');
        } finally {
            TemporaryApplication::remove($root);
        }
    }

    public function testDirectoryAndRootOfANestedVendorDirectory(): void
    {
        $root = TemporaryApplication::create(
            [
                'composer.json' => '{"name": "app/nested", "require-dev": {"b/b": "*"}, "config": {"platform": {"php": "8.2.0"}}}',
                'lib/vendor/composer/installed.php' => "<?php return ['root' => ['install_path' => __DIR__ . '/../../../']];",
            ],
        );

        try {
            self::assertSame($root, ComposerMetadata::directory("$root/lib/vendor"), 'Root package.');
            self::assertSame('8.2.0', ComposerMetadata::root("$root/lib/vendor")['platform'] ?? null, 'Platform.');
            self::assertSame(['b/b'], ComposerMetadata::development("$root/lib/vendor"), 'Development packages.');
        } finally {
            TemporaryApplication::remove($root);
        }
    }

    #[DataProviderExternal(ComposerMetadataProvider::class, 'unusableRoots')]
    public function testDirectoryWithoutAUsableRootIsTheParent(string $installed): void
    {
        $root = TemporaryApplication::create(['lib/vendor/composer/installed.php' => $installed]);

        try {
            self::assertSame("$root/lib", ComposerMetadata::directory("$root/lib/vendor"), 'Parent directory.');
        } finally {
            TemporaryApplication::remove($root);
        }
    }

    public function testInstalledReadsTheAliasOfABranch(): void
    {
        $root = TemporaryApplication::create(
            [
                'vendor/composer/installed.json' => '[{"name": "a/a", "version": "dev-main", "extra": {"branch-alias": {"dev-main": "2.0.x-dev"}}},'
                    . '{"name": "b/b", "version": "dev-fork", "extra": {"branch-alias": {"dev-main": "2.0.x-dev"}}},'
                    . '{"name": "c/c", "version": "dev-main", "extra": {"branch-alias": {"dev-main": 2}}},'
                    . '{"name": "d/d", "version": "dev-main", "extra": {"branch-alias": "dev-main"}},'
                    . '{"name": "e/e", "version": "dev-main", "extra": "none"}]',
            ],
        );

        try {
            self::assertSame(
                ['2.0.x-dev', 'dev-fork', 'dev-main', 'dev-main', 'dev-main'],
                array_column(ComposerMetadata::installed("$root/vendor") ?? [], 'version'),
                'Only the alias of the installed branch counts.',
            );
        } finally {
            TemporaryApplication::remove($root);
        }
    }

    public function testInstalledReadsTheComposer1List(): void
    {
        self::assertSame(
            [['name' => 'vendor/widget', 'version' => '1.0.0', 'require' => ['yiisoft/yii2' => '~2.0.13']]],
            ComposerMetadata::installed(self::FIXTURES . '/composer1/packages'),
            'Composer 1 writes a plain list.',
        );
    }

    public function testInstalledReadsTheComposer2Object(): void
    {
        self::assertSame(
            [
                ['name' => 'vendor/widget', 'version' => '1.2.0', 'require' => ['yiisoft/yii2' => '~2.0.14']],
                ['name' => 'vendor/legacy', 'version' => '3.0.0', 'require' => ['yiisoft/yii2' => '~2.0.20']],
                ['name' => 'vendor/logger-one', 'version' => '1.0.0', 'require' => ['psr/log' => '^1.0']],
                ['name' => 'vendor/logger-two', 'version' => '1.0.0', 'require' => ['psr/log' => '^2.0']],
                ['name' => 'vendor/plain', 'version' => '', 'require' => []],
            ],
            ComposerMetadata::installed(self::FIXTURES . '/composer2/packages'),
            'Entries without a name and values that are not strings are skipped.',
        );
    }

    public function testInstalledWithADirectoryInPlaceOfTheFileIsNull(): void
    {
        $root = TemporaryApplication::create(['vendor/composer/installed.json/a.txt' => '']);
        $errors = [];
        set_error_handler(
            static function (int $level, string $message) use (&$errors): bool {
                $errors[] = $message;

                return true;
            },
        );

        try {
            self::assertNull(ComposerMetadata::installed("$root/vendor"), 'A directory is no metadata.');
            self::assertSame([], $errors, 'The directory is not opened.');
        } finally {
            restore_error_handler();
            TemporaryApplication::remove($root);
        }
    }

    public function testInstalledWithAnUnreadableFileIsNull(): void
    {
        $vendor = sys_get_temp_dir() . '/leap-unreadable-' . bin2hex(random_bytes(4));
        $file = "$vendor/composer/installed.json";

        mkdir("$vendor/composer", 0o777, true);
        file_put_contents($file, '[]');
        chmod($file, 0o000);

        if (is_readable($file)) {
            // Windows refuses to remove a file that is read-only.
            chmod($file, 0o644);
            unlink($file);
            rmdir("$vendor/composer");
            rmdir($vendor);
            self::markTestSkipped('The platform or the user ignores file modes.');
        }

        try {
            $errors = [];
            set_error_handler(
                static function (int $level, string $message) use (&$errors): bool {
                    $errors[] = $message;

                    return true;
                },
            );

            self::assertNull(ComposerMetadata::installed($vendor), 'An unreadable file is no metadata.');
            self::assertSame([], $errors, 'The file is not opened.');
        } finally {
            restore_error_handler();
            chmod($file, 0o644);
            unlink($file);
            rmdir("$vendor/composer");
            rmdir($vendor);
        }
    }

    public function testInstalledWithoutAValidFileIsNull(): void
    {
        self::assertNull(ComposerMetadata::installed(self::FIXTURES . '/empty/packages'), 'Missing file.');
        self::assertNull(ComposerMetadata::installed(self::FIXTURES . '/broken/packages'), 'Not a JSON object or list.');
    }

    public function testRootMergesDevRequirementsAndReadsThePlatform(): void
    {
        self::assertSame(
            [
                'package' => [
                    'name' => 'app/root',
                    'version' => '',
                    'require' => ['php' => '>=8.3', 'yiisoft/yii2' => '~2.0.55', 'psr/log' => '^1.1'],
                ],
                'platform' => '7.4.33',
            ],
            ComposerMetadata::root(self::FIXTURES . '/composer2/packages'),
            'Root package.',
        );
    }

    public function testRootWithoutAValidFileIsNull(): void
    {
        self::assertNull(ComposerMetadata::root(self::FIXTURES . '/empty/packages'), 'Missing file.');
        self::assertNull(ComposerMetadata::root(self::FIXTURES . '/broken/packages'), 'Invalid JSON.');
    }

    public function testRootWithoutNameOrPlatformPhp(): void
    {
        self::assertSame(
            [
                'package' => ['name' => 'root package', 'version' => '', 'require' => ['yiisoft/yii2' => '~2.0.13']],
                'platform' => null,
            ],
            ComposerMetadata::root(self::FIXTURES . '/composer1/packages'),
            'Defaults.',
        );
    }
}

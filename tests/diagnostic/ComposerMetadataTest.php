<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\ComposerMetadata;

use function bin2hex;
use function chmod;
use function file_put_contents;
use function is_readable;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

/**
 * Unit tests for {@see ComposerMetadata}, on fixture vendor directories.
 */
final class ComposerMetadataTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/fixture';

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

    public function testInstalledWithAnUnreadableFileIsNull(): void
    {
        $vendor = sys_get_temp_dir() . '/leap-unreadable-' . bin2hex(random_bytes(4));
        $file = "$vendor/composer/installed.json";

        mkdir("$vendor/composer", 0o777, true);
        file_put_contents($file, '[]');
        chmod($file, 0o000);

        try {
            if (is_readable($file)) {
                self::markTestSkipped('The platform or the user ignores file modes.');
            }

            self::assertNull(ComposerMetadata::installed($vendor), 'An unreadable file is no metadata.');
        } finally {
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

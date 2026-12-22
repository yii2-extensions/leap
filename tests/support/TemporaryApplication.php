<?php

declare(strict_types=1);

namespace yii\leap\tests\support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function bin2hex;
use function dirname;
use function file_put_contents;
use function is_dir;
use function json_encode;
use function mkdir;
use function random_bytes;
use function realpath;
use function rmdir;
use function str_replace;
use function sys_get_temp_dir;
use function unlink;

use const DIRECTORY_SEPARATOR;
use const JSON_THROW_ON_ERROR;

/**
 * Creates application trees in the temporary directory, because Git ignores directories such as `vendor` and `runtime`
 * that the tests need.
 */
final class TemporaryApplication
{
    /**
     * Returns the files that Composer writes for an installation of `$packages`, names with their versions.
     *
     * @param array<mixed> $composer Root `composer.json`.
     * @param array<string, string> $packages
     *
     * @return array<string, string>
     */
    public static function composer(array $composer, array $packages): array
    {
        $installed = [];

        foreach ($packages as $name => $version) {
            $installed[] = ['name' => $name, 'version' => $version];
        }

        return [
            'composer.json' => json_encode($composer, JSON_THROW_ON_ERROR),
            'vendor/composer/installed.json' => json_encode(['packages' => $installed], JSON_THROW_ON_ERROR),
            'vendor/yiisoft/yii2/Yii.php' => '<?php',
            'vendor/yiisoft/yii2/web/Application.php' => '<?php',
        ];
    }
    /**
     * Creates the files `$files`, contents keyed by relative path, and returns the root with `/` separators.
     *
     * @param array<string, string> $files
     */
    public static function create(array $files): string
    {
        $root = str_replace('\\', '/', (string) realpath(sys_get_temp_dir())) . '/leap-app-' . bin2hex(random_bytes(6));
        mkdir($root);

        foreach ($files as $path => $contents) {
            if (!is_dir(dirname("$root/$path"))) {
                mkdir(dirname("$root/$path"), 0o777, true);
            }

            file_put_contents("$root/$path", $contents);
        }

        return $root;
    }

    public static function remove(string $root): void
    {
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($entries as $entry) {
            if ($entry instanceof SplFileInfo) {
                $path = $entry->getPathname();

                if ($entry->isLink()) {
                    // Windows removes a link to a directory with `rmdir()`, also once its target is gone.
                    (DIRECTORY_SEPARATOR === '\\' && @rmdir($path)) || unlink($path);
                } else {
                    $entry->isDir() ? rmdir($path) : unlink($path);
                }
            }
        }

        rmdir($root);
    }
}

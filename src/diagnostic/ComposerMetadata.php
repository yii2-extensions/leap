<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use JsonException;

use function array_filter;
use function array_keys;
use function array_values;
use function dirname;
use function file_get_contents;
use function is_array;
use function is_file;
use function is_readable;
use function is_string;
use function json_decode;
use function realpath;

use const DIRECTORY_SEPARATOR;
use const JSON_THROW_ON_ERROR;

/**
 * Reads the Composer metadata of an application: the packages that Composer installed and the root `composer.json`.
 *
 * Reads `vendor/composer/installed.json` (the Composer 2 object and the Composer 1 list) and the `composer.json` of
 * {@see directory()}; it never runs Composer.
 */
final class ComposerMetadata
{
    /**
     * Returns the names of the packages that belong in `require-dev`: those that the root `composer.json` lists there,
     * and those that Composer installed only for them.
     *
     * @return list<string>
     */
    public static function development(string $vendorPath): array
    {
        $installed = self::read(self::installedPath($vendorPath))['dev-package-names'] ?? [];
        $root = self::read(self::rootPath($vendorPath))['require-dev'] ?? [];

        return array_values(
            array_filter(
                [
                    ...(is_array($installed) ? $installed : []),
                    ...array_keys(is_array($root) ? $root : []),
                ],
                is_string(...),
            ),
        );
    }

    /**
     * Returns the root directory of the application: the one above the vendor path that Composer 2 records as the root
     * package, or else the parent directory. They differ for a nested `config.vendor-dir`, such as `lib/vendor`.
     */
    public static function directory(string $vendorPath): string
    {
        $parent = dirname($vendorPath);
        $root = self::recordedRoot($vendorPath);
        $directory = $parent;

        while ($root !== null && realpath($directory) !== $root) {
            $above = dirname($directory);

            if ($above === $directory) {
                return $parent;
            }

            $directory = $above;
        }

        return $directory;
    }

    /**
     * Returns the installed packages, or `null` when `installed.json` is missing or unreadable.
     *
     * @return list<array{name: string, version: string, require: array<string, string>}>|null
     */
    public static function installed(string $vendorPath): array|null
    {
        $data = self::read(self::installedPath($vendorPath));

        if ($data === null) {
            return null;
        }

        $packages = [];
        $entries = isset($data['packages']) && is_array($data['packages']) ? $data['packages'] : $data;

        foreach ($entries as $entry) {
            if (is_array($entry) && isset($entry['name']) && is_string($entry['name'])) {
                $packages[] = self::package($entry, $entry['name']);
            }
        }

        return $packages;
    }

    /**
     * Returns the root package (its `require` and `require-dev` merged) and its `config.platform.php`, or `null` when
     * the root `composer.json` is missing or unreadable.
     *
     * @return array{package: array{name: string, version: string, require: array<string, string>}, platform: string|null}|null
     */
    public static function root(string $vendorPath): array|null
    {
        $data = self::read(self::rootPath($vendorPath));

        if ($data === null) {
            return null;
        }

        $name = isset($data['name']) && is_string($data['name']) ? $data['name'] : 'root package';

        $package = self::package($data, $name);
        $dev = self::package(['require' => $data['require-dev'] ?? []], $name);

        $package['require'] = [
            ...$package['require'],
            ...$dev['require'],
        ];
        $config = $data['config'] ?? null;

        $platform = is_array($config) ? $config['platform'] ?? null : null;
        $php = is_array($platform) ? $platform['php'] ?? null : null;

        return [
            'package' => $package,
            'platform' => is_string($php) ? $php : null,
        ];
    }

    private static function installedPath(string $vendorPath): string
    {
        return $vendorPath . DIRECTORY_SEPARATOR . 'composer' . DIRECTORY_SEPARATOR . 'installed.json';
    }

    /**
     * Returns a package, whose version is the alias of its branch when it declares one, such as `2.0.x-dev` for
     * `dev-master`.
     *
     * @param array<mixed> $entry
     *
     * @return array{name: string, version: string, require: array<string, string>}
     */
    private static function package(array $entry, string $name): array
    {
        $require = [];

        foreach (
            isset($entry['require']) && is_array($entry['require']) ? $entry['require'] : [] as $package => $constraint
        ) {
            if (is_string($package) && is_string($constraint)) {
                $require[$package] = $constraint;
            }
        }

        $version = isset($entry['version']) && is_string($entry['version']) ? $entry['version'] : '';

        $extra = $entry['extra'] ?? null;

        $aliases = is_array($extra) ? $extra['branch-alias'] ?? null : null;
        $alias = is_array($aliases) ? $aliases[$version] ?? null : null;

        return [
            'name' => $name,
            'version' => is_string($alias) ? $alias : $version,
            'require' => $require,
        ];
    }

    /**
     * @return array<mixed>|null
     */
    private static function read(string $path): array|null
    {
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        try {
            $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    /**
     * Returns the canonical root directory that `vendor/composer/installed.php` records, or `null` without one.
     */
    private static function recordedRoot(string $vendorPath): string|null
    {
        $path = $vendorPath . DIRECTORY_SEPARATOR . 'composer' . DIRECTORY_SEPARATOR . 'installed.php';
        $installed = is_file($path) ? require $path : null;
        $root = is_array($installed) ? $installed['root'] ?? null : null;
        $directory = is_array($root) ? $root['install_path'] ?? null : null;
        $canonical = is_string($directory) ? realpath($directory) : false;

        return $canonical === false ? null : $canonical;
    }

    private static function rootPath(string $vendorPath): string
    {
        return self::directory($vendorPath) . DIRECTORY_SEPARATOR . 'composer.json';
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use JsonException;

use function dirname;
use function file_get_contents;
use function is_array;
use function is_file;
use function is_readable;
use function is_string;
use function json_decode;

use const DIRECTORY_SEPARATOR;
use const JSON_THROW_ON_ERROR;

/**
 * Reads the Composer metadata of an application: the packages that Composer installed and the root `composer.json`.
 *
 * Reads `vendor/composer/installed.json` (the Composer 2 object and the Composer 1 list) and the `composer.json` of the
 * parent directory of the vendor path; it never runs Composer.
 */
final class ComposerMetadata
{
    /**
     * Returns the installed packages, or `null` when `installed.json` is missing or unreadable.
     *
     * @return list<array{name: string, version: string, require: array<string, string>}>|null
     */
    public static function installed(string $vendorPath): array|null
    {
        $data = self::read($vendorPath . DIRECTORY_SEPARATOR . 'composer' . DIRECTORY_SEPARATOR . 'installed.json');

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
        $data = self::read(dirname($vendorPath) . DIRECTORY_SEPARATOR . 'composer.json');

        if ($data === null) {
            return null;
        }

        $name = isset($data['name']) && is_string($data['name']) ? $data['name'] : 'root package';
        $package = self::package($data, $name);
        $dev = self::package(['require' => $data['require-dev'] ?? []], $name);
        $package['require'] = [...$package['require'], ...$dev['require']];
        $config = $data['config'] ?? null;
        $platform = is_array($config) ? $config['platform'] ?? null : null;
        $php = is_array($platform) ? $platform['php'] ?? null : null;

        return [
            'package' => $package,
            'platform' => is_string($php) ? $php : null,
        ];
    }

    /**
     * @param array<mixed> $entry
     *
     * @return array{name: string, version: string, require: array<string, string>}
     */
    private static function package(array $entry, string $name): array
    {
        $require = [];

        foreach (isset($entry['require']) && is_array($entry['require']) ? $entry['require'] : [] as $package => $constraint) {
            if (is_string($package) && is_string($constraint)) {
                $require[$package] = $constraint;
            }
        }

        return [
            'name' => $name,
            'version' => isset($entry['version']) && is_string($entry['version']) ? $entry['version'] : '',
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
}

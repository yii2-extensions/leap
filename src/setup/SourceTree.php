<?php

declare(strict_types=1);

namespace yii\leap\setup;

use function array_unique;
use function basename;
use function file_exists;
use function file_get_contents;
use function in_array;
use function is_array;
use function is_dir;
use function is_file;
use function is_link;
use function is_readable;
use function is_string;
use function json_decode;
use function rtrim;
use function scandir;
use function sort;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

use const SCANDIR_SORT_DESCENDING;

/**
 * Finds the PHP sources of an application.
 *
 * The sources are every top-level directory that holds a PHP file, and every path that the `autoload` and
 * `autoload-dev` sections of the root `composer.json` name. Hidden directories, `node_modules`, `runtime` and `vendor`
 * directories and web roots (a directory named `htdocs`, `public`, `public_html`, `web` or `www` that holds an
 * `index.php`) are left out at every level, unless `composer.json` names them; when it names a path inside one, only the
 * rest of that directory is left out. PHP files in the application root are left out too, and so are symbolic links to
 * directories there that `composer.json` does not name.
 *
 * All paths are relative to the application root and use `/`.
 */
final readonly class SourceTree
{
    private const array DEPENDENCY_NAMES = ['node_modules', 'runtime', 'vendor'];
    private const array WEB_ROOT_NAMES = ['htdocs', 'public', 'public_html', 'web', 'www'];

    /**
     * @param list<string> $paths Source directories and files, none inside another unless a hidden directory, which
     * Rector and PHPStan do not enter, separates them.
     * @param list<string> $excluded Directories and files below `$paths` that are not sources.
     * @param list<string> $files Readable PHP files below `$paths`.
     */
    private function __construct(public array $paths, public array $excluded, public array $files) {}

    /**
     * Returns the sources of the application in the directory `$root`.
     *
     * @param string $vendor Composer vendor directory, relative to `$root`.
     */
    public static function scan(string $root, string $vendor): self
    {
        $declared = self::declaredPaths($root);

        $candidates = $declared;

        foreach (self::entries($root) as $entry) {
            // Rector would rewrite the target of a link, which can be outside the application.
            $isLink = is_link("$root/$entry") && !in_array($entry, $declared, true);

            if (is_dir("$root/$entry") && !$isLink && !self::isExcluded($root, $entry, $vendor, $declared)) {
                $candidates[] = $entry;
            }
        }

        $candidates = array_unique($candidates);
        sort($candidates);

        $paths = [];
        $excluded = [];
        $files = [];

        foreach ($candidates as $candidate) {
            if (self::isInside($candidate, $paths)) {
                continue;
            }

            $skipped = [];

            $found = is_file("$root/$candidate") ? [$candidate] : self::files($root, $candidate, $vendor, $declared, $skipped);

            if ($found !== []) {
                $paths[] = $candidate;
                $excluded = [...$excluded, ...$skipped];
                $files = [...$files, ...$found];
            }
        }

        return new self($paths, $excluded, $files);
    }

    /**
     * Returns the paths that `composer.json` autoloads and that exist. The root itself is not one of them:
     * its directories are found by their content.
     *
     * @return list<string>
     */
    private static function declaredPaths(string $root): array
    {
        $composer = is_file("$root/composer.json")
            ? json_decode((string) file_get_contents("$root/composer.json"), true)
            : null;

        $paths = [];

        foreach (['autoload', 'autoload-dev'] as $section) {
            $autoload = is_array($composer) ? $composer[$section] ?? [] : [];

            foreach (['classmap', 'files', 'psr-0', 'psr-4'] as $type) {
                $rules = is_array($autoload) ? $autoload[$type] ?? [] : [];

                foreach (is_array($rules) ? $rules : [] as $rule) {
                    foreach (is_array($rule) ? $rule : [$rule] as $path) {
                        $path = is_string($path) ? self::normalize($path) : '';

                        if ($path !== '' && file_exists("$root/$path")) {
                            $paths[] = $path;
                        }
                    }
                }
            }
        }

        return $paths;
    }

    /**
     * Returns the names in a directory in alphabetical order, or an empty list when it cannot be read.
     *
     * @return list<string>
     */
    private static function entries(string $directory): array
    {
        // scandir() orders by the locale and sort() does not: the reverse listing keeps one from passing for the other.
        $names = is_readable($directory) ? scandir($directory, SCANDIR_SORT_DESCENDING) : false;

        $entries = [];

        foreach ($names === false ? [] : $names as $entry) {
            if (!str_starts_with($entry, '.')) {
                $entries[] = $entry;
            }
        }

        sort($entries);

        return $entries;
    }

    /**
     * Returns the PHP files below `$directory` and appends the paths it leaves out to `$excluded`. Symbolic links to
     * directories are not followed.
     *
     * @param bool $declaredOnly Whether only the paths of `$declared` are sources.
     * @param list<string> $declared
     * @param list<string> $excluded
     *
     * @return list<string>
     */
    private static function files(
        string $root,
        string $directory,
        string $vendor,
        array $declared,
        array &$excluded,
        bool $declaredOnly = false,
    ): array {
        $files = [];

        foreach (self::entries("$root/$directory") as $entry) {
            $path = "$directory/$entry";

            $isDirectory = is_dir("$root/$path");

            if ($isDirectory ? is_link("$root/$path") : !str_ends_with($entry, '.php') || !is_readable("$root/$path")) {
                continue;
            }

            $isExcluded = $declaredOnly && !in_array($path, $declared, true)
                || self::isExcluded($root, $path, $vendor, $declared);

            if ($isExcluded && ($path === $vendor || !self::holdsAny($path, $declared))) {
                $excluded[] = $path;
            } elseif ($isDirectory) {
                $files = [
                    ...$files,
                    ...self::files($root, $path, $vendor, $declared, $excluded, $isExcluded),
                ];
            } else {
                $files[] = $path;
            }
        }

        return $files;
    }

    /**
     * @param list<string> $paths
     */
    private static function holdsAny(string $directory, array $paths): bool
    {
        foreach ($paths as $path) {
            if (str_starts_with($path, "$directory/")) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $declared
     */
    private static function isExcluded(string $root, string $path, string $vendor, array $declared): bool
    {
        $name = basename($path);

        return $path === $vendor
            || (
                !in_array($path, $declared, true)
                && (
                    in_array($name, self::DEPENDENCY_NAMES, true)
                    || (in_array($name, self::WEB_ROOT_NAMES, true) && is_file("$root/$path/index.php"))
                )
            );
    }

    /**
     * Returns whether the scan of a directory of `$directories` reaches `$path`; it does not enter hidden directories.
     *
     * @param list<string> $directories
     */
    private static function isInside(string $path, array $directories): bool
    {
        foreach ($directories as $directory) {
            if (str_starts_with($path, "$directory/") && !str_contains(substr($path, strlen($directory)), '/.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns a Composer path without `./`, a trailing slash and Windows separators.
     */
    private static function normalize(string $path): string
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');

        while (str_starts_with($path, './')) {
            $path = substr($path, 2);
        }

        return $path === '.'
            ? ''
            : $path;
    }
}

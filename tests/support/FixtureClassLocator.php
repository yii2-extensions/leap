<?php

declare(strict_types=1);

namespace yii\leap\tests\support;

use function file_get_contents;
use function glob;
use function is_string;
use function ltrim;
use function preg_match;
use function preg_match_all;
use function spl_autoload_register;
use function spl_autoload_unregister;
use function strtolower;

/**
 * Lets PHPStan locate the classes that the detection rule fixtures declare.
 *
 * The rules look classes up by name, which in a real analysis also finds the analyzed files. In a rule test, PHPStan
 * locates them through autoloaders: it reads the file that an autoloader includes without running it. The fixtures
 * contain code for Yii releases other than the installed one, so they must never run.
 */
final class FixtureClassLocator
{
    /**
     * Autoloaders registered per fixture directory.
     *
     * @var array<string, \Closure(string): void>
     */
    private static array $autoloaders = [];

    /**
     * Registers an autoloader for the classes declared by the `*.php.inc` files of `$directory`.
     */
    public static function register(string $directory): void
    {
        $classes = [];

        $files = glob("$directory/*.php.inc");

        foreach ($files === false ? [] : $files as $file) {
            $code = (string) file_get_contents($file);
            $namespace = preg_match('/^namespace\s+([^;\s]+);/m', $code, $match) === 1 ? $match[1] . '\\' : '';

            preg_match_all('/^(?:(?:final|abstract|readonly)\s+)*(?:class|interface|trait|enum)\s+(\w+)/m', $code, $matches);

            foreach ($matches[1] as $class) {
                $classes[strtolower(ltrim($namespace . $class, '\\'))] = $file;
            }
        }

        $autoloader = static function (string $class) use ($classes): void {
            $file = $classes[strtolower($class)] ?? null;

            if (is_string($file)) {
                require $file;
            }
        };

        self::$autoloaders[$directory] = $autoloader;
        spl_autoload_register($autoloader);
    }

    /**
     * Removes the autoloader registered for `$directory`.
     */
    public static function unregister(string $directory): void
    {
        $autoloader = self::$autoloaders[$directory] ?? null;

        if ($autoloader !== null) {
            spl_autoload_unregister($autoloader);
            unset(self::$autoloaders[$directory]);
        }
    }
}

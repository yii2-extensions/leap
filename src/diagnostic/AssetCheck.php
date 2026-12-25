<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use function dirname;
use function implode;
use function in_array;
use function is_dir;
use function str_ends_with;
use function str_starts_with;

/**
 * Checks that the NPM packages behind the asset bundles that the application uses are installed where Yii 22.0 looks
 * for them. {@see Yii22Packages::ASSETS} maps the classes to the packages.
 */
final class AssetCheck
{
    /**
     * Returns one warning per missing package, with the `fix` keys `package` and `constraint`. It is a warning because
     * the web configuration, which may serve the bundle from elsewhere, is not loaded.
     *
     * @param string $directory Directory of `@npm` on Yii 22.0.
     * @param bool $frameworkDefault Whether `$directory` is the Yii 22.0 default `<basePath>/node_modules`.
     * @param list<string> $names Qualified names that the application sources use.
     *
     * @return list<Result>
     */
    public static function run(string $target, string $directory, bool $frameworkDefault, array $names): array
    {
        if (!Requirements::isYii22($target)) {
            return [
                Result::skipped(
                    'npm-packages',
                    '@npm',
                    'Yii 2.0.x installs its assets as Bower packages',
                ),
            ];
        }

        $installed = [];
        $missing = [];

        foreach (Yii22Packages::ASSETS as $package => ['constraint' => $constraint, 'path' => $path, 'classes' => $classes]) {
            $user = self::firstUse($names, $classes);

            if ($user === null) {
                continue;
            }

            if (is_dir("$directory/$path")) {
                $installed[] = $package;

                continue;
            }

            $install = "run npm install $package@$constraint in ";

            $install .= $frameworkDefault
                ? dirname($directory) . '.'
                : 'the application root and point the @npm alias to its node_modules directory, the Yii 22.0 default, in '
                    . 'every configuration that defines it (web, console and usually tests).';

            $missing[] = new Result(
                'npm-packages',
                $package,
                Status::Warning,
                "@npm/$path missing, used through $user",
                "@npm/$path in $directory",
                "$install A page that registers the bundle fails otherwise, unless the asset manager replaces its files.",
                [
                    'package' => $package,
                    'constraint' => $constraint,
                ],
            );
        }

        if ($missing !== []) {
            return $missing;
        }

        return [
            new Result(
                'npm-packages',
                '@npm',
                Status::Pass,
                $installed === []
                    ? 'no framework bundle with an NPM package in use'
                    : implode(', ', $installed) . ' installed',
                'the NPM packages of the framework bundles in use',
                'none.',
            ),
        ];
    }

    /**
     * Returns the first name of `$names` that `$classes` lists or whose namespace it lists.
     *
     * @param list<string> $names
     * @param list<string> $classes
     */
    private static function firstUse(array $names, array $classes): string|null
    {
        foreach ($names as $name) {
            if (in_array($name, $classes, true)) {
                return $name;
            }

            foreach ($classes as $class) {
                if (str_ends_with($class, '\\') && str_starts_with($name, $class)) {
                    return $name;
                }
            }
        }

        return null;
    }
}

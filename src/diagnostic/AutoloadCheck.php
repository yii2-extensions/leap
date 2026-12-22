<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use function array_key_first;
use function count;
use function json_encode;
use function sprintf;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * Checks that Composer autoloads the application classes. Yii 2.0.x registers `Yii::autoload()`, which finds a class
 * through the path alias of its namespace (`app\` through `@app`); Yii 22.0 removes it.
 */
final class AutoloadCheck
{
    /**
     * Returns one failure per namespace of `$namespaces`, with the `fix` keys `namespace` and `path` of the missing
     * `autoload.psr-4` rule.
     *
     * @param array<string, array{path: string, classes: non-empty-array<string, string>}>|null $namespaces Result of
     * {@see ApplicationSources::aliasNamespaces()}.
     *
     * @return list<Result>
     */
    public static function run(string $target, array|null $namespaces): array
    {
        if (!Requirements::isYii22($target)) {
            return [
                Result::skipped(
                    'composer-autoload',
                    'composer.json',
                    'Yii 2.0.x autoloads classes through aliases',
                ),
            ];
        }

        if ($namespaces === null) {
            return [
                Result::skipped(
                    'composer-autoload',
                    'composer.json',
                    'no vendor/composer/autoload_psr4.php',
                ),
            ];
        }

        $results = [];

        foreach ($namespaces as $namespace => ['path' => $path, 'classes' => $classes]) {
            $file = array_key_first($classes);
            $rule = sprintf(
                '%s: %s',
                json_encode($namespace, JSON_THROW_ON_ERROR),
                json_encode($path, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            );

            $results[] = new Result(
                'composer-autoload',
                $namespace,
                Status::Fail,
                sprintf(
                    'classes that only the Yii 2.0.x autoloader finds: %d, such as %s in %s',
                    count($classes),
                    $classes[$file],
                    $file,
                ),
                "a Composer autoload rule for $namespace",
                "add $rule to autoload.psr-4 in composer.json and run composer dump-autoload: Yii 22.0 has no autoloader "
                . 'of its own, so these classes, controllers included, are not found.',
                [
                    'namespace' => $namespace,
                    'path' => $path,
                ],
            );
        }

        if ($results === []) {
            return [
                new Result(
                    'composer-autoload',
                    'composer.json',
                    Status::Pass,
                    'no class that only the Yii 2.0.x autoloader finds',
                    'Composer autoload rules for the application classes',
                    'none.',
                ),
            ];
        }

        return $results;
    }
}

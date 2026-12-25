<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use function implode;
use function str_replace;

/**
 * Checks the `@bower` and `@npm` aliases against Yii 22.0, which no longer registers `@bower` and points `@npm` to
 * `<basePath>/node_modules` instead of `<vendorPath>/npm`.
 */
final class AliasCheck
{
    /**
     * Returns the result for `@bower`: `$value` is its current value (`null` when undefined), `$frameworkDefault`
     * tells whether that value is the Yii 2.0.x default that Yii 22.0 drops, and `$references` lists the configuration
     * paths whose value starts with `@bower`.
     *
     * @param list<string> $references
     */
    public static function bower(string $target, string|null $value, bool $frameworkDefault, array $references): Result
    {
        if (!Requirements::isYii22($target)) {
            return Result::skipped(
                'alias-bower',
                '@bower',
                'Yii 2.0.x registers @bower',
            );
        }

        $applicationDefined = $value !== null && !$frameworkDefault;
        $observed = $value === null
            ? 'undefined'
            : ($frameworkDefault ? 'framework default ' : 'set by the application to ') . $value;

        if ($references !== []) {
            $observed .= '; used by ' . implode(', ', $references);

            if (!$applicationDefined) {
                return new Result(
                    'alias-bower',
                    '@bower',
                    Status::Fail,
                    $observed,
                    'no @bower path, or @bower set by the application',
                    'replace the @bower/ paths with @npm/ paths, or set the @bower alias in the application '
                    . 'configuration: Yii 22.0 no longer registers it.',
                );
            }
        }

        if ($applicationDefined) {
            return new Result(
                'alias-bower',
                '@bower',
                Status::Info,
                $observed,
                'no @bower path, or @bower set by the application',
                'the alias keeps resolving on Yii 22.0; remove it once no asset bundle uses Bower packages.',
            );
        }

        return new Result(
            'alias-bower',
            '@bower',
            Status::Pass,
            $observed,
            'no @bower path, or @bower set by the application',
            'none for the console configuration; the web configuration is not loaded here, and the leap PHPStan rules '
            . 'report @bower/ paths in code.',
        );
    }

    /**
     * Returns the result for `@npm`: `$directory` is the directory it resolves to on Yii 22.0, `$exists` whether that
     * directory exists, `$frameworkDefault` whether it comes from the Yii 22.0 default `<basePath>/node_modules`, and
     * `$root` the application root, where `npm install` creates `node_modules`.
     *
     * An alias of the application that points elsewhere gives the `fix` keys `alias` and `path`, relative to the root.
     */
    public static function npm(
        string $target,
        string $directory,
        bool $exists,
        bool $frameworkDefault,
        string $root,
    ): Result {
        if (!Requirements::isYii22($target)) {
            return Result::skipped(
                'alias-npm',
                '@npm',
                'the @npm change belongs to Yii 22.0',
            );
        }

        $source = $frameworkDefault ? 'Yii 22.0 default ' : 'set by the application to ';
        $required = 'an existing directory with the NPM packages of the asset bundles';

        if ($exists) {
            return new Result(
                'alias-npm',
                '@npm',
                Status::Pass,
                "{$source}{$directory}, exists",
                $required,
                'none.',
            );
        }

        if (
            !$frameworkDefault
            && str_replace('\\', '/', $directory) !== str_replace('\\', '/', $root) . '/node_modules'
        ) {
            return new Result(
                'alias-npm',
                '@npm',
                Status::Warning,
                "{$source}{$directory}, missing",
                $required,
                'point the @npm alias to node_modules in the application root, where npm install puts the packages, in every '
                . 'configuration that defines it (web, console and usually tests), before the switch; an asset bundle '
                . 'under @npm fails to publish otherwise.',
                [
                    'alias' => '@npm',
                    'path' => 'node_modules',
                ],
            );
        }

        return new Result(
            'alias-npm',
            '@npm',
            Status::Warning,
            "{$source}{$directory}, missing",
            $required,
            'install the NPM packages that the asset bundles use (npm install) there, or set the @npm alias, before the '
            . 'switch; an asset bundle under @npm fails to publish otherwise.',
        );
    }
}

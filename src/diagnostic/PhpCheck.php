<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

/**
 * Compares the PHP version of the console and the PHP platform that Composer resolves against with the floor of the
 * target release.
 */
final class PhpCheck
{
    /**
     * Returns the result for `config.platform.php` of the root `composer.json`: `$platform` is its value, `null` when
     * unset, and `$composerJson` tells whether the file was found.
     */
    public static function platform(string|null $platform, bool $composerJson, string $target): Result
    {
        if (!$composerJson) {
            return Result::skipped(
                'composer-platform',
                'composer.json',
                'no composer.json in the parent directory of the vendor path',
            );
        }

        $floor = Requirements::php($target);
        $required = "unset, or PHP $floor or later";

        if ($platform === null) {
            return new Result(
                'composer-platform',
                'config.platform.php',
                Status::Pass,
                'unset',
                $required,
                'none; Composer resolves the dependencies against the PHP that runs it.',
            );
        }

        if (Requirements::meets($platform, $floor)) {
            return new Result('composer-platform', 'config.platform.php', Status::Pass, $platform, $required, 'none.');
        }

        return new Result(
            'composer-platform',
            'config.platform.php',
            Status::Fail,
            $platform,
            $required,
            "raise config.platform.php in composer.json to $floor or later, or remove it, before the Composer switch to "
            . "Yii $target; Composer refuses the target release otherwise.",
        );
    }

    /**
     * Returns the result for the PHP version `$phpVersion` of the running console.
     */
    public static function run(string $phpVersion, string $target): Result
    {
        $floor = Requirements::php($target);
        $required = "PHP $floor or later";

        if (Requirements::meets($phpVersion, $floor)) {
            return new Result(
                'php',
                'console',
                Status::Pass,
                "PHP $phpVersion",
                $required,
                'none; the web server may run another PHP version, check it as well.',
            );
        }

        return new Result(
            'php',
            'console',
            Status::Fail,
            "PHP $phpVersion",
            $required,
            "upgrade PHP for the console and the web server to $floor or later before the switch to Yii $target.",
        );
    }
}

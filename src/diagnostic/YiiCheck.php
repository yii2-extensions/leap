<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use InvalidArgumentException;
use yii\leap\YiiVersion;

/**
 * Compares the Yii version that the application runs with the target release.
 */
final class YiiCheck
{
    /**
     * Returns the result for the running Yii version `$current` and the target `$target`.
     */
    public static function run(string $current, string $target): Result
    {
        $observed = "Yii $current";

        try {
            YiiVersion::normalize($current);
        } catch (InvalidArgumentException) {
            return new Result(
                'yii',
                'yiisoft/yii2',
                Status::Warning,
                $observed,
                'Yii 2.0.13 or later',
                'leap supports upgrades from Yii 2.0.13; update the application to Yii 2.0.13 by hand first.',
            );
        }

        if (YiiVersion::covers($target, $current)) {
            return new Result(
                'yii',
                'yiisoft/yii2',
                Status::Info,
                $observed,
                "a version below Yii $target",
                "the application already runs Yii $target or later; run the diagnostic for the next target.",
            );
        }

        if (Requirements::isYii22($target) && !YiiVersion::covers(Requirements::LATEST_2_0, $current)) {
            return new Result(
                'yii',
                'yiisoft/yii2',
                Status::Warning,
                $observed,
                'Yii ' . Requirements::LATEST_2_0 . ' before Yii 22.0',
                'update to the latest Yii 2.0.x release and apply its UPGRADE.md notes first, as the Yii 22.0 upgrade '
                . 'guide recommends.',
            );
        }

        return new Result('yii', 'yiisoft/yii2', Status::Pass, $observed, "a version below Yii $target", 'none.');
    }
}

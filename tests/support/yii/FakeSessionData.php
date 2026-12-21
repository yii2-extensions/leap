<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\leap\migration\MssqlSessionData;
use yii\leap\migration\MssqlUpgrade;

/**
 * Runs {@see MssqlSessionData} against the catalog of {@see FakeUpgradeMigrations}.
 */
final class FakeSessionData extends MssqlSessionData
{
    protected function upgrade(): MssqlUpgrade
    {
        return FakeUpgradeMigrations::upgrade();
    }
}

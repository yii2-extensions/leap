<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\leap\migration\MssqlRbacCascades;
use yii\leap\migration\MssqlUpgrade;

/**
 * Runs {@see MssqlRbacCascades} against the catalog of {@see FakeUpgradeMigrations}.
 */
final class FakeRbacCascades extends MssqlRbacCascades
{
    protected function upgrade(): MssqlUpgrade
    {
        return FakeUpgradeMigrations::upgrade();
    }
}

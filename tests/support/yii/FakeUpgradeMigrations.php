<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\leap\migration\MssqlUpgrade;

/**
 * Creates upgrades whose catalog and executor are held in memory, for the migration test doubles.
 */
final class FakeUpgradeMigrations
{
    public static FakeCatalog $catalog;

    public static RecordingExecutor $executor;

    public static function upgrade(): MssqlUpgrade
    {
        return new MssqlUpgrade(
            self::$catalog,
            self::$executor,
            static function (string $message): void {
                echo "    > $message\n";
            },
        );
    }
}

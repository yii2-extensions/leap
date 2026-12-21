<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

final class SkipCreateJunctionMigrationTemplate
{
    private const KEY = 'create_junction';

    public function config(string $template): array
    {
        return [
            'create_table' => '@yii/views/createJunctionMigration.php',
            'create_junction' => '@app/views/createJunctionMigration.php',
            'create_junction' => $template,
            self::KEY => '@yii/views/createJunctionMigration.php',
            '@yii/views/createJunctionMigration.php',
        ];
    }
}

?>

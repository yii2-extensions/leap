<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\console\controllers\MigrateController;

final class CreateJunctionMigrationTemplate
{
    public function config(): array
    {
        return [
            'controllerMap' => [
                'migrate' => [
                    'class' => MigrateController::class,
                    'generatorTemplateFiles' => [
                        'create_table' => '@app/views/createTableMigration.php',
                        'create_junction' => '@yii/views/createJunctionMigration.php',
                    ],
                ],
            ],
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\console\controllers\MigrateController;

final class CreateJunctionMigrationTemplate
{
    public function config(): array
    {
        return [
            'controllerMap' => [
                'migrate' => [
                    'class' => MigrateController::class,
                    'generatorTemplateFiles' => [
                        'create_table' => '@app/views/createTableMigration.php',
                        'create_junction' => '@yii/views/createTableMigration.php',
                    ],
                ],
            ],
        ];
    }
}

?>

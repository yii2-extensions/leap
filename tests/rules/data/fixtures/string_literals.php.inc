<?php

declare(strict_types=1);

namespace leap\fixture\strings;

final class Strings
{
    public function run(string $path): array
    {
        require YII2_PATH . '/classes.php';
        include __DIR__ . '/../vendor/yiisoft/yii2/classes.php';
        require_once 'vendor/yiisoft/yii2/classes.php';
        require $path . '/classes.php';
        require __FILE__;
        require 'app/classes.php';

        return [
            'sourcePath' => '@bower/jquery/dist',
            '@bower/key' => 'value',
            'alias' => '@bower',
            'npm' => '@npm/jquery/dist',
            'dsn' => 'cubrid:dbname=app',
            'other' => 'cubrid:dbname=app',
            'cubrid:dbname=app',
            'generatorTemplateFiles' => [
                'create_junction' => '@yii/views/createJunctionMigration.php',
                'create_table' => '@yii/views/createJunctionMigration.php',
            ],
        ];
    }

    public function more(string $path): string
    {
        require $path . '/yiisoft/yii2/classes.php';
        $dsn = 'cubrid:dbname=app';

        return $dsn;
    }
}

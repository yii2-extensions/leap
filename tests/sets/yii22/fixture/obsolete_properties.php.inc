<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\db\Command;
use yii\db\Connection;

class ReplicaConnection extends Connection
{
}

final class ObsoletePropertyClasses
{
    public const COMMAND = 'yii\db\Command';
}

final class ObsoleteProperties
{
    public function config(): array
    {
        return [
            'db' => ['class' => Connection::class, 'dsn' => 'pgsql:host=localhost', 'commandClass' => Command::class],
            'replica' => ['class' => ReplicaConnection::class, 'commandClass' => '\yii\db\Command'],
            'logDb' => ['__class' => 'yii\db\Connection', 'commandClass' => ObsoletePropertyClasses::COMMAND],
            'schemaMap' => [
                'mysql' => [
                    'class' => 'yii\db\mysql\Schema',
                    'columnSchemaClass' => ['class' => 'yii\db\mysql\ColumnSchema', 'disableJsonSupport' => false],
                ],
                'pgsql' => [
                    'class' => 'yii\db\pgsql\Schema',
                    'columnSchemaClass' => [
                        'class' => 'yii\db\pgsql\ColumnSchema',
                        'disableJsonSupport' => false,
                        'disableArraySupport' => false,
                        'deserializeArrayColumnToArrayExpression' => false,
                    ],
                ],
            ],
        ];
    }

    public function create(): Connection
    {
        return new Connection(['dsn' => 'sqlite::memory:', 'commandClass' => 'yii\db\Command']);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\db\Command;
use yii\db\Connection;

class ReplicaConnection extends Connection
{
}

final class ObsoletePropertyClasses
{
    public const COMMAND = 'yii\db\Command';
}

final class ObsoleteProperties
{
    public function config(): array
    {
        return [
            'db' => ['class' => Connection::class, 'dsn' => 'pgsql:host=localhost'],
            'replica' => ['class' => ReplicaConnection::class],
            'logDb' => ['__class' => 'yii\db\Connection'],
            'schemaMap' => [
                'mysql' => [
                    'class' => 'yii\db\mysql\Schema',
                    'columnSchemaClass' => ['class' => 'yii\db\mysql\ColumnSchema'],
                ],
                'pgsql' => [
                    'class' => 'yii\db\pgsql\Schema',
                    'columnSchemaClass' => [
                        'class' => 'yii\db\pgsql\ColumnSchema',
                    ],
                ],
            ],
        ];
    }

    public function create(): Connection
    {
        return new Connection(['dsn' => 'sqlite::memory:']);
    }
}

?>

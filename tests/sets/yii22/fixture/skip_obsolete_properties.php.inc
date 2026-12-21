<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\db\Command;
use yii\db\Connection;

final class CustomCommand extends Command
{
}

final class CommandClassConnection extends Connection
{
    public $commandClass = 'yii\leap\tests\sets\yii22\fixture\CustomCommand';
}

final class SkipObsoleteProperties
{
    public function config(Command $command, bool $disabled, array $config): array
    {
        return [
            ['class' => Connection::class, 'commandClass' => CustomCommand::class],
            ['class' => Connection::class, 'commandClass' => $command::class],
            ['class' => Connection::class, 'commandClass' => $this->commandClass()],
            ['class' => CommandClassConnection::class, 'commandClass' => Command::class],
            ['class' => 'yii\db\mysql\ColumnSchema', 'disableJsonSupport' => true],
            ['class' => 'yii\db\mysql\ColumnSchema', 'disableJsonSupport' => $disabled],
            ['class' => 'yii\db\mysql\ColumnSchema', 'disableJsonSupport' => $this->disabled()],
            ['class' => 'yii\db\pgsql\ColumnSchema', 'deserializeArrayColumnToArrayExpression' => true],
            ['class' => 'yii\db\Command', 'disableJsonSupport' => false],
            ['commandClass' => Command::class],
            new Connection($config),
            new Connection(['commandClass' => CustomCommand::class]),
        ];
    }

    /**
     * @return class-string<Command>
     */
    private function commandClass(): string
    {
        return 'yii\db\Command';
    }

    private function disabled(): false
    {
        return false;
    }
}

?>

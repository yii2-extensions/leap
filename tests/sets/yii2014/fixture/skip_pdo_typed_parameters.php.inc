<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2014\fixture;

use PDO;
use yii\db\Command;
use yii\db\Connection;

final class CustomConnection extends Connection
{
    public function createCommand($sql = null, $params = [])
    {
        return parent::createCommand($sql, $params);
    }
}

final class CustomCommand extends Command
{
    public function bindValues($values)
    {
        return parent::bindValues($values);
    }
}

final class CommandFactory
{
    public function createCommand(string $sql, array $params): array
    {
        return [$sql, $params];
    }
}

final class SkipPdoTypedParameters
{
    public function run(
        Connection $db,
        CustomConnection $customDb,
        CustomCommand $command,
        CommandFactory $factory,
        PDO $pdo,
        string $sql,
        string $value,
        array $pair,
    ): void {
        $params = [':p' => [$value, PDO::PARAM_STR]];
        $db->createCommand($sql, $params);
        $db->createCommand($sql, [
            ':one' => [$value],
            ':empty' => [],
            ':three' => [$value, PDO::PARAM_STR, 'extra'],
            ':keyed' => ['value' => $value, 'type' => PDO::PARAM_STR],
            ':reference' => [&$value, PDO::PARAM_STR],
            ':spread' => [...$pair, PDO::PARAM_STR],
            ':fetch' => [$value, PDO::FETCH_ASSOC],
            ':object' => [$value, $pdo::PARAM_STR],
            ':dynamic' => [$value, PDO::{'PARAM_STR'}],
            ':other' => [$value, Command::PARAM_STR],
            ...[$value, PDO::PARAM_STR],
        ]);
        $db->createCommand($sql, params: [':named' => [$value, PDO::PARAM_STR]]);
        $db->createCommand($sql, ...[[$value, PDO::PARAM_STR]]);
        $db->createCommand(...);
        $command->bindValues(...);
        $db->createCommand($sql)->bindValues(...);
        $db->createCommand($sql)->bindValues();
        $customDb->createCommand($sql, [':custom' => [$value, PDO::PARAM_STR]]);
        $command->bindValues([':custom' => [$value, PDO::PARAM_STR]]);
        $factory->createCommand($sql, [':unrelated' => [$value, PDO::PARAM_STR]]);
        $db->getSchema()->quoteValue([$value, PDO::PARAM_STR]);
    }
}

?>

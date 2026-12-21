<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2014\fixture;

use PDO;
use yii\db\Connection;

final class PdoTypedParametersToPdoValue
{
    public function save(Connection $db, string $data, int $id, bool $active): void
    {
        $db->createCommand(
            'UPDATE {{post}} SET [[data]] = :data, [[active]] = :active WHERE [[id]] = :id',
            [':data' => [$data, \PDO::PARAM_LOB], ':active' => [$active, PDO::PARAM_BOOL], ':id' => $id],
        )->execute();

        $db->createCommand('SELECT * FROM {{post}} WHERE [[id]] = ?')->bindValues([1 => [$id, PDO::PARAM_INT]])->queryAll();
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2014\fixture;

use PDO;
use yii\db\Connection;

final class PdoTypedParametersToPdoValue
{
    public function save(Connection $db, string $data, int $id, bool $active): void
    {
        $db->createCommand(
            'UPDATE {{post}} SET [[data]] = :data, [[active]] = :active WHERE [[id]] = :id',
            [':data' => new \yii\db\PdoValue($data, \PDO::PARAM_LOB), ':active' => new \yii\db\PdoValue($active, PDO::PARAM_BOOL), ':id' => $id],
        )->execute();

        $db->createCommand('SELECT * FROM {{post}} WHERE [[id]] = ?')->bindValues([1 => new \yii\db\PdoValue($id, PDO::PARAM_INT)])->queryAll();
    }
}

?>

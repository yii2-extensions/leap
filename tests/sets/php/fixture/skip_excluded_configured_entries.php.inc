<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use PDO;

final class SqliteFunctions
{
    public function register(PDO $pdo): void
    {
        $pdo->sqliteCreateFunction('lower_ascii', 'strtolower');
        $pdo->pgsqlGetPid();
    }

    public function attributes(): array
    {
        return [PDO::SQLITE_ATTR_OPEN_FLAGS => 1];
    }

    public function convert(string $source, string $destination): void
    {
        jpeg2wbmp($source, $destination, 100, 100, 0);
        png2wbmp($source, $destination, 100, 100, 0);
    }
}

?>

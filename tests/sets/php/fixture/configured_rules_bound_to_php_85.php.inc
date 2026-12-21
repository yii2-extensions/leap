<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use PDO;

final class MysqlConnectionConfig
{
    public function config(): array
    {
        return [
            'class' => 'yii\db\Connection',
            'dsn' => 'mysql:host=localhost;dbname=app',
            'attributes' => [PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'],
        ];
    }

    public function download(string $url): string
    {
        $handle = curl_init($url);
        $body = (string) curl_exec($handle);
        curl_close($handle);

        return $body;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use PDO;

final class MysqlConnectionConfig
{
    public function config(): array
    {
        return [
            'class' => 'yii\db\Connection',
            'dsn' => 'mysql:host=localhost;dbname=app',
            'attributes' => [\Pdo\Mysql::ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'],
        ];
    }

    public function download(string $url): string
    {
        $handle = curl_init($url);
        $body = (string) curl_exec($handle);

        return $body;
    }
}

?>

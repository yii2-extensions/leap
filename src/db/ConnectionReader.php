<?php

declare(strict_types=1);

namespace yii\leap\db;

use yii\db\Connection;

use function is_array;

/**
 * Runs read-only queries on the primary server of a Yii database connection.
 *
 * Queries run through `Connection::useMaster()`, so a configured replica never answers a catalog query.
 */
final readonly class ConnectionReader implements Reader
{
    public function __construct(private Connection $db) {}

    public function rows(Statement $statement): array
    {
        $rows = $this->db->useMaster(
            static fn(Connection $db): array => $db->createCommand($statement->sql, $statement->params)->queryAll(),
        );

        $result = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row)) {
                $result[] = Row::keyed($row);
            }
        }

        return $result;
    }
}

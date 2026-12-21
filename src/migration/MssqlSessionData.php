<?php

declare(strict_types=1);

namespace yii\leap\migration;

use yii\BaseYii;
use yii\db\Connection;
use yii\db\Migration;
use yii\di\Instance;
use yii\web\DbSession;

/**
 * Converts the `data` column of the `DbSession` table on SQL Server to the `varbinary(max) NULL` column that Yii 22.0
 * creates and reads, keeping the stored session payloads.
 *
 * The table and connection are those of the `DbSession` component {@see $sessionComponent} when the console
 * application configures it; otherwise the migration converts {@see $sessionTable}, or `{{%session}}` (the table that
 * Yii's own session migration creates), on the migration connection. On another database driver, or when the table
 * does not exist, it changes nothing and says so. The change cannot be reverted faithfully (Yii 22.0 may store bytes
 * that no character column holds), so {@see safeDown()} fails.
 *
 * Run it with the `migrate` command and the `--migrationPath` of the package's `migrations` directory; see
 * `docs/configuration.md`.
 */
class MssqlSessionData extends Migration
{
    /**
     * ID of the `DbSession` application component whose table and connection the migration converts.
     */
    public string $sessionComponent = 'session';

    /**
     * Session table to convert on the migration connection; when set, the component is not consulted.
     */
    public string|null $sessionTable = null;

    public function safeDown()
    {
        echo "    > failed: the session column conversion cannot be reverted; restore the database backup instead.\n";

        return false;
    }

    public function safeUp()
    {
        $db = Instance::ensure($this->db, Connection::class);
        $table = $this->sessionTable ?? $this->session()->sessionTable ?? '{{%session}}';

        return $this->upgrade()->session($db->getDriverName() ?? '', $db->getSchema()->getRawTableName($table));
    }

    /**
     * Switches to the connection of the session component, so that the transaction of `safeUp()` covers the changed
     * tables.
     */
    public function up(): bool
    {
        $session = $this->sessionTable === null ? $this->session() : null;

        if ($session !== null) {
            $this->db = $session->db;
        }

        return parent::up() !== false;
    }

    /**
     * Returns the upgrade that reads and changes the migration connection.
     */
    protected function upgrade(): MssqlUpgrade
    {
        return MssqlUpgrade::forMigration($this);
    }

    /**
     * Returns the configured `DbSession` component, or `null` when the application has no such component.
     */
    private function session(): DbSession|null
    {
        $app = BaseYii::$app;

        if ($app === null || !$app->has($this->sessionComponent)) {
            return null;
        }

        $session = $app->get($this->sessionComponent);

        return $session instanceof DbSession ? $session : null;
    }
}

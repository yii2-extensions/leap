<?php

declare(strict_types=1);

namespace yii\leap\migration;

use yii\BaseYii;
use yii\db\Connection;
use yii\db\Migration;
use yii\di\Instance;
use yii\leap\mssql\RbacTableNames;
use yii\rbac\DbManager;

/**
 * Brings the `DbManager` tables on SQL Server to the schema that Yii 22.0 creates: drops the legacy `INSTEAD OF`
 * triggers of the Yii 2.0.x RBAC migrations, recreates `auth_item_child.parent` and `auth_assignment.item_name` with
 * `ON DELETE CASCADE ON UPDATE CASCADE` and `auth_item.rule_name` with `ON DELETE SET NULL ON UPDATE CASCADE`, and keeps
 * `auth_item_child.child` without actions, checked again when it is not trusted.
 *
 * The tables and connection are those of the `DbManager` component {@see $authManagerComponent}, table prefix and
 * schema included; constraint and trigger names are read from the catalog. On another database driver, or when the
 * component is not a `DbManager`, it changes nothing and says so. The legacy triggers cannot be recreated faithfully
 * (their definitions differ between installations), so {@see safeDown()} fails.
 *
 * Run it with the `migrate` command and the `--migrationPath` of the package's `migrations` directory; see
 * `docs/configuration.md`.
 */
class MssqlRbacCascades extends Migration
{
    /**
     * ID of the `DbManager` application component whose tables the migration changes.
     */
    public string $authManagerComponent = 'authManager';

    public function safeDown()
    {
        echo "    > failed: the RBAC trigger removal cannot be reverted; restore the database backup instead.\n";

        return false;
    }

    public function safeUp()
    {
        $manager = $this->authManager();

        if ($manager === null) {
            echo "    > skipped: the component '{$this->authManagerComponent}' is not a DbManager; nothing to change.\n";

            return true;
        }

        $db = Instance::ensure($this->db, Connection::class);
        $schema = $db->getSchema();
        $names = new RbacTableNames(
            $schema->getRawTableName($manager->itemTable),
            $schema->getRawTableName($manager->itemChildTable),
            $schema->getRawTableName($manager->assignmentTable),
            $schema->getRawTableName($manager->ruleTable),
        );

        return $this->upgrade()->rbac($db->getDriverName() ?? '', $names);
    }

    /**
     * Switches to the connection of the `DbManager` component, so that the transaction of `safeUp()` covers the
     * changed tables.
     */
    public function up(): bool
    {
        $manager = $this->authManager();

        if ($manager !== null) {
            $this->db = $manager->db;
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
     * Returns the configured `DbManager` component, or `null` when the application has no such component.
     */
    private function authManager(): DbManager|null
    {
        $app = BaseYii::$app;

        if ($app === null || !$app->has($this->authManagerComponent)) {
            return null;
        }

        $manager = $app->get($this->authManagerComponent);

        return $manager instanceof DbManager ? $manager : null;
    }
}

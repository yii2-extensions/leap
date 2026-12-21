<?php

declare(strict_types=1);

namespace yii\leap\migration;

use Closure;
use yii\db\Connection;
use yii\db\Migration;
use yii\di\Instance;
use yii\leap\db\ConnectionReader;
use yii\leap\db\Executor;
use yii\leap\db\MigrationExecutor;
use yii\leap\db\Reader;
use yii\leap\mssql\Inspector;
use yii\leap\mssql\RbacIssue;
use yii\leap\mssql\RbacTableNames;
use yii\leap\mssql\SessionState;

use function count;
use function implode;
use function in_array;
use function sprintf;

/**
 * Applies the SQL Server schema changes that Yii 22.0 requires for `DbSession` and `DbManager`, reading the catalog
 * first so that a database already in the required state is left unchanged.
 *
 * Both steps do nothing, and say so, on a connection whose driver is not a SQL Server driver.
 */
final readonly class MssqlUpgrade
{
    /**
     * PDO driver names of SQL Server connections, as Yii lists them.
     */
    public const array DRIVERS = ['dblib', 'mssql', 'sqlsrv'];

    /**
     * @param Reader $reader Reader of the catalog of the connection to change.
     * @param Executor $executor Executor of the schema statements on the same connection.
     * @param Closure(string): void $output Receives one message per decision.
     */
    public function __construct(
        private Reader $reader,
        private Executor $executor,
        private Closure $output,
    ) {}

    /**
     * Returns an upgrade that reads and changes the connection of `$migration` and prints its messages as Yii
     * migrations do.
     */
    public static function forMigration(Migration $migration): self
    {
        return new self(
            new ConnectionReader(Instance::ensure($migration->db, Connection::class)),
            new MigrationExecutor($migration),
            static function (string $message): void {
                echo "    > $message\n";
            },
        );
    }

    /**
     * Returns whether `$driverName` is a SQL Server driver.
     */
    public static function isMssql(string $driverName): bool
    {
        return in_array($driverName, self::DRIVERS, true);
    }

    /**
     * Drops the legacy RBAC triggers and gives the RBAC foreign keys the actions and trust that Yii 22.0 declares.
     *
     * @param string $driverName Driver of the connection.
     * @param RbacTableNames $names Raw names of the `DbManager` tables.
     *
     * @return bool `false` when only some RBAC tables exist, which no Yii migration produces; `true` otherwise.
     */
    public function rbac(string $driverName, RbacTableNames $names): bool
    {
        if (!$this->isSqlServer($driverName)) {
            return true;
        }

        $plan = (new Inspector($this->reader))->rbac($names);
        $missing = [];

        foreach ($plan->findings as $finding) {
            if ($finding->issue === RbacIssue::MissingTable) {
                $missing[] = $finding->subject;
            } elseif ($finding->issue === RbacIssue::UnknownTrigger) {
                $this->say("kept {$finding->subject}: an INSTEAD OF trigger that the Yii migrations did not create; review it.");
            }
        }

        if (count($missing) === 4) {
            $this->say("skipped: the RBAC table '{$names->item}' does not exist; nothing to change.");

            return true;
        }

        if ($missing !== []) {
            $this->say('failed: RBAC tables not found: ' . implode(', ', $missing) . '; nothing was changed.');

            return false;
        }

        $statements = $plan->statements();

        if ($statements === []) {
            $this->say('the RBAC schema already matches Yii 22.0; nothing to change.');
        }

        foreach ($plan->findings as $finding) {
            if ($finding->statements !== []) {
                $this->say(
                    sprintf('%s: %s, required %s.', $finding->subject, $finding->observed, $finding->required),
                );
            }
        }

        foreach ($statements as $statement) {
            $this->executor->execute($statement);
        }

        return true;
    }

    /**
     * Converts the `data` column of the session table to `varbinary(max) NULL`, keeping the stored payloads.
     *
     * @param string $driverName Driver of the connection.
     * @param string $rawTable Raw name of the session table.
     *
     * @return bool `false` when the table has no `data` column or a type that cannot hold session data; `true`
     * otherwise.
     */
    public function session(string $driverName, string $rawTable): bool
    {
        if (!$this->isSqlServer($driverName)) {
            return true;
        }

        $plan = (new Inspector($this->reader))->session($rawTable);

        switch ($plan->state) {
            case SessionState::MissingTable:
                $this->say("skipped: the session table '$rawTable' does not exist; nothing to change.");

                return true;
            case SessionState::Binary:
                $this->say("{$plan->subject}.[data] is already varbinary(max) NULL; nothing to change.");

                return true;
            case SessionState::MissingColumn:
            case SessionState::Unsupported:
                $this->say("failed: {$plan->subject}: {$plan->observed} cannot be converted to varbinary(max) NULL.");

                return false;
            default:
                $this->say("converting {$plan->subject}.[data] from {$plan->observed} to varbinary(max) NULL.");

                foreach ($plan->statements as $statement) {
                    $this->executor->execute($statement);
                }

                return true;
        }
    }

    /**
     * Returns whether `$driverName` is a SQL Server driver, reporting the skip otherwise.
     */
    private function isSqlServer(string $driverName): bool
    {
        if (self::isMssql($driverName)) {
            return true;
        }

        $this->say("skipped: the connection driver is '$driverName', not SQL Server; nothing to change.");

        return false;
    }

    private function say(string $message): void
    {
        ($this->output)($message);
    }
}

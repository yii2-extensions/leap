<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use yii\leap\db\Statement;

use function in_array;
use function strtolower;

/**
 * Decides how the `data` column of a `DbSession` table becomes the `varbinary(max) NULL` column that Yii 22.0 creates,
 * and builds the statements.
 *
 * SQL Server rejects `ALTER COLUMN` from a character type to `varbinary(max)` ("Implicit conversion ... is not
 * allowed", also on an empty table), so a character column is replaced: a new `varbinary(max)` column receives the
 * UTF-8 bytes of each value, which are the bytes the PHP session handler wrote, then the old column is dropped and the
 * new one takes its name.
 */
final readonly class SessionPlan
{
    /**
     * Column of the session payload, as `DbSession` names it.
     */
    public const string COLUMN = 'data';

    /**
     * Required declaration, as Yii 22.0 creates it.
     */
    public const string REQUIRED = 'varbinary(max) NULL';

    private const array BINARY_TYPES = ['binary', 'image', 'varbinary'];

    private const array TEXT_TYPES = ['char', 'nchar', 'ntext', 'nvarchar', 'text', 'varchar'];

    /**
     * @param SessionState $state State of the column.
     * @param string $subject Table, quoted, or the raw name when the table does not exist.
     * @param string $observed Observed declaration, or the reason it is unknown.
     * @param list<Statement> $statements Statements that produce the required column, in order.
     */
    private function __construct(
        public SessionState $state,
        public string $subject,
        public string $observed,
        public array $statements,
    ) {}

    /**
     * Returns the plan for the table `$table` with the columns `$columns`; `$rawName` names the table when it does not
     * exist (`$table` is `null`).
     *
     * @param list<Column> $columns
     */
    public static function for(string $rawName, TableName|null $table, array $columns): self
    {
        if ($table === null) {
            return new self(SessionState::MissingTable, $rawName, 'table not found', []);
        }

        $subject = $table->quoted();
        $data = null;
        $names = [];

        foreach ($columns as $column) {
            $names[] = strtolower($column->name);

            // The exact name wins over a case variant, which a case-sensitive database keeps as another column.
            if ($column->name === self::COLUMN || ($data?->name !== self::COLUMN && strtolower($column->name) === self::COLUMN)) {
                $data = $column;
            }
        }

        if ($data === null) {
            return new self(SessionState::MissingColumn, $subject, "no column '" . self::COLUMN . "'", []);
        }

        $type = strtolower($data->type);
        $observed = $data->definition();
        $column = Identifier::quote($data->name);

        if ($observed === self::REQUIRED) {
            return new self(SessionState::Binary, $subject, $observed, []);
        }

        if (in_array($type, self::BINARY_TYPES, true)) {
            return new self(
                SessionState::ConvertBinary,
                $subject,
                $observed,
                [new Statement("ALTER TABLE $subject ALTER COLUMN $column VARBINARY(MAX) NULL")],
            );
        }

        if (!in_array($type, self::TEXT_TYPES, true)) {
            return new self(SessionState::Unsupported, $subject, $observed, []);
        }

        $temporary = self::temporaryName($data->name, $names);
        $quotedTemporary = Identifier::quote($temporary);

        return new self(
            SessionState::ConvertText,
            $subject,
            $observed,
            [
                new Statement("ALTER TABLE $subject ADD $quotedTemporary VARBINARY(MAX) NULL"),
                new Statement(
                    "UPDATE $subject SET $quotedTemporary = CONVERT(VARBINARY(MAX), CONVERT(VARCHAR(MAX), "
                    . "CONVERT(NVARCHAR(MAX), $column) COLLATE Latin1_General_100_CI_AS_SC_UTF8)) "
                    . "WHERE $column IS NOT NULL",
                ),
                new Statement("ALTER TABLE $subject DROP COLUMN $column"),
                new Statement(
                    "EXEC sp_rename @objname = :object, @newname = :name, @objtype = 'COLUMN'",
                    [':object' => "$subject.$quotedTemporary", ':name' => $data->name],
                ),
            ],
        );
    }

    /**
     * Returns a column name based on `$name` that none of the lowercase column names `$names` uses.
     *
     * @param list<string> $names
     */
    private static function temporaryName(string $name, array $names): string
    {
        $candidate = $name . '_binary';
        $suffix = 0;

        while (in_array(strtolower($candidate), $names, true)) {
            $candidate = $name . '_binary_' . ++$suffix;
        }

        return $candidate;
    }
}

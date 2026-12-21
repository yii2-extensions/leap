<?php

declare(strict_types=1);

namespace yii\leap\mssql;

/**
 * Represents a table as the SQL Server catalog names it: its schema and its name.
 */
final readonly class TableName
{
    public function __construct(
        public string $schema,
        public string $name,
    ) {}

    /**
     * Returns whether `$other` names the same schema and table.
     */
    public function equals(self $other): bool
    {
        return $this->schema === $other->schema && $this->name === $other->name;
    }

    /**
     * Returns the two-part quoted name, such as `[dbo].[session]`.
     */
    public function quoted(): string
    {
        return Identifier::quote($this->schema) . '.' . Identifier::quote($this->name);
    }
}

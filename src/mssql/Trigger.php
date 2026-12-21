<?php

declare(strict_types=1);

namespace yii\leap\mssql;

/**
 * Represents a DML trigger as `sys.triggers` describes it.
 */
final readonly class Trigger
{
    /**
     * @param string $schema Schema of the trigger, which is always the schema of its table.
     * @param string $name Trigger name.
     * @param bool $insteadOf Whether the trigger is an `INSTEAD OF` trigger.
     */
    public function __construct(
        public string $schema,
        public string $name,
        public bool $insteadOf,
    ) {}

    /**
     * Returns the two-part quoted name, such as `[dbo].[trigger_auth_item_child]`.
     */
    public function quoted(): string
    {
        return Identifier::quote($this->schema) . '.' . Identifier::quote($this->name);
    }
}

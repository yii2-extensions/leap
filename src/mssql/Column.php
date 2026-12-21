<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use function in_array;
use function intdiv;
use function strtolower;

/**
 * Represents a table column as `sys.columns` describes it.
 */
final readonly class Column
{
    /**
     * Types whose length `sys.columns.max_length` reports in bytes and whose declaration takes a length.
     */
    private const array SIZED_TYPES = ['binary', 'char', 'varbinary', 'varchar'];

    /**
     * Unicode types whose declared length is half of `sys.columns.max_length`.
     */
    private const array UNICODE_SIZED_TYPES = ['nchar', 'nvarchar'];

    /**
     * @param string $name Column name.
     * @param string $type Type name, such as `nvarchar` or `varbinary`.
     * @param int $maxLength Maximum length in bytes, `-1` for the `max` length.
     * @param bool $nullable Whether the column accepts `NULL`.
     */
    public function __construct(
        public string $name,
        public string $type,
        public int $maxLength,
        public bool $nullable,
    ) {}

    /**
     * Returns the column declaration, such as `nvarchar(max) NULL` or `varbinary(max) NOT NULL`.
     */
    public function definition(): string
    {
        $type = strtolower($this->type);
        $length = match (true) {
            $this->maxLength === -1 && $this->isSized($type) => '(max)',
            in_array($type, self::SIZED_TYPES, true) => "({$this->maxLength})",
            in_array($type, self::UNICODE_SIZED_TYPES, true) => '(' . intdiv($this->maxLength, 2) . ')',
            default => '',
        };

        return $type . $length . ($this->nullable ? ' NULL' : ' NOT NULL');
    }

    private function isSized(string $type): bool
    {
        return in_array($type, self::SIZED_TYPES, true) || in_array($type, self::UNICODE_SIZED_TYPES, true);
    }
}

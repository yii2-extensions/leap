<?php

declare(strict_types=1);

namespace yii\leap\db;

/**
 * Represents an SQL statement with its bound parameter values.
 */
final readonly class Statement
{
    /**
     * @param string $sql SQL text; dynamic identifiers are already quoted, dynamic values are placeholders.
     * @param array<string, string> $params Values of the named placeholders, keyed by placeholder (`:name`).
     */
    public function __construct(
        public string $sql,
        public array $params = [],
    ) {}
}

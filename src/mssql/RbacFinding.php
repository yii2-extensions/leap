<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use yii\leap\db\Statement;

/**
 * Represents one finding of an {@see RbacPlan}: a foreign key, a trigger or a missing table.
 */
final readonly class RbacFinding
{
    /**
     * @param RbacIssue $issue Kind of finding.
     * @param string $subject Quoted column of the foreign key, quoted trigger name, or raw name of the missing table.
     * @param string $observed Observed state.
     * @param string $required State that Yii 22.0 requires, or an empty string when nothing is required.
     * @param list<Statement> $statements Statements that produce the required state, in order.
     */
    public function __construct(
        public RbacIssue $issue,
        public string $subject,
        public string $observed,
        public string $required,
        public array $statements = [],
    ) {}
}

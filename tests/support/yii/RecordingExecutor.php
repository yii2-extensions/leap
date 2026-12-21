<?php

declare(strict_types=1);

namespace yii\leap\tests\support\yii;

use yii\leap\db\Executor;
use yii\leap\db\Statement;

/**
 * Records the statements that the migrations would execute.
 */
final class RecordingExecutor implements Executor
{
    /**
     * @var list<Statement>
     */
    public array $statements = [];

    public function execute(Statement $statement): void
    {
        $this->statements[] = $statement;
    }
}

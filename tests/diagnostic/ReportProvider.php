<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use yii\leap\diagnostic\Status;

/**
 * Data provider for {@see ReportTest} test cases.
 *
 * Provides results by check and status with whether they block the upgrade.
 */
final class ReportProvider
{
    /**
     * @phpstan-return array<string, array{string, Status, bool}>
     */
    public static function blocking(): array
    {
        return [
            'PHP version' => ['php', Status::Fail, true],
            'Composer platform' => ['composer-platform', Status::Fail, true],
            'database version' => ['database', Status::Fail, true],
            'database that was not verified' => ['database', Status::Warning, false],
            'PHP version that passes' => ['php', Status::Pass, false],
            'skipped platform' => ['composer-platform', Status::Skipped, false],
            'extension to raise' => ['composer-companion', Status::Fail, false],
            'missing autoload rule' => ['composer-autoload', Status::Fail, false],
            'schema that a migration changes' => ['mssql-session', Status::Fail, false],
        ];
    }
}

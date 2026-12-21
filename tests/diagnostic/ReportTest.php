<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\Report;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;

/**
 * Unit tests for {@see Report}, {@see Result} and {@see Status}.
 */
final class ReportTest extends TestCase
{
    public function testJsonHoldsTargetCountsAndResults(): void
    {
        self::assertSame(
            <<<'JSON'
            {
                "target": "22.0",
                "yii": "2.0.55",
                "counts": {
                    "pass": 1,
                    "fail": 0,
                    "warning": 0,
                    "info": 0,
                    "skipped": 1
                },
                "results": [
                    {
                        "check": "php",
                        "subject": "console",
                        "status": "pass",
                        "observed": "PHP 8.4/é",
                        "required": "PHP 8.3 or later",
                        "action": "none."
                    },
                    {
                        "check": "alias-npm",
                        "subject": "@npm",
                        "status": "skipped",
                        "observed": "",
                        "required": "",
                        "action": "no reason"
                    }
                ]
            }
            JSON,
            (new Report('22.0', '2.0.55', [self::pass('PHP 8.4/é'), Result::skipped('alias-npm', '@npm', 'no reason')]))->json(),
            'Slashes and Unicode stay readable.',
        );
    }

    public function testJsonSubstitutesInvalidUtf8(): void
    {
        $json = (new Report('22.0', '2.0.56', [Result::skipped('alias-npm', "/srv/app\xE9/node_modules", 'none')]))->json();

        self::assertStringContainsString("/srv/app\u{FFFD}/node_modules", $json, 'Invalid bytes become U+FFFD.');
    }

    public function testLinesEndWithTheSummary(): void
    {
        $report = new Report(
            '22.0',
            '2.0.55',
            [
                self::pass('PHP 8.4'),
                new Result('database', 'db', Status::Fail, 'MySQL 5.7', 'MySQL 8.0 or later', 'upgrade.'),
                new Result('a', 'b', Status::Warning, 'o', 'r', 'act.'),
                new Result('a', 'b', Status::Info, 'o', 'r', 'act.'),
                Result::skipped('mssql-rbac', 'authManager', 'not SQL Server'),
            ],
        );

        self::assertSame(
            [
                '[PASS] php console: observed PHP 8.4; required PHP 8.3 or later; none.',
                '[FAIL] database db: observed MySQL 5.7; required MySQL 8.0 or later; upgrade.',
                '[WARN] a b: observed o; required r; act.',
                '[INFO] a b: observed o; required r; act.',
                '[SKIP] mssql-rbac authManager: skipped: not SQL Server',
                'Yii 2.0.55 to 22.0: 5 checks, 1 passed, 1 failed, 1 warnings, 1 info, 1 skipped.',
            ],
            $report->lines(),
            'One line per result, then the summary.',
        );
        self::assertTrue($report->failed(), 'A failed result fails the report.');
        self::assertSame(['pass' => 1, 'fail' => 1, 'warning' => 1, 'info' => 1, 'skipped' => 1], $report->counts(), 'Counts.');
    }

    public function testReportWithoutFailureDoesNotFail(): void
    {
        self::assertFalse((new Report('22.0', '2.0.55', [self::pass('PHP 8.4')]))->failed(), 'Only failures fail.');
    }

    private static function pass(string $observed): Result
    {
        return new Result('php', 'console', Status::Pass, $observed, 'PHP 8.3 or later', 'none.');
    }
}

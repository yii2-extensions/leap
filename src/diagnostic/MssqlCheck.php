<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use yii\leap\mssql\RbacIssue;
use yii\leap\mssql\RbacPlan;
use yii\leap\mssql\SessionPlan;
use yii\leap\mssql\SessionState;

/**
 * Turns the plans that the SQL Server migrations execute into diagnostic results, so the diagnostic reports exactly
 * what the migrations change.
 */
final class MssqlCheck
{
    /**
     * Command that applies the leap migrations, as the documentation gives it.
     */
    private const string MIGRATE = 'php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations';

    /**
     * Returns one result per finding of the RBAC plan.
     *
     * @return list<Result>
     */
    public static function rbac(RbacPlan $plan): array
    {
        $results = [];
        $migration = 'after a backup, in the maintenance window of the switch, run the migration '
            . 'm261127_000002_leap_mssql_rbac_cascades (' . self::MIGRATE . ').';

        foreach ($plan->findings as $finding) {
            $results[] = match ($finding->issue) {
                RbacIssue::Ok => new Result(
                    'mssql-rbac',
                    $finding->subject,
                    Status::Pass,
                    $finding->observed,
                    $finding->required,
                    'none.',
                ),
                RbacIssue::MissingTable => new Result(
                    'mssql-rbac',
                    $finding->subject,
                    Status::Warning,
                    $finding->observed,
                    'the RBAC table',
                    'check the DbManager table configuration; the Yii RBAC migrations create the table.',
                ),
                RbacIssue::UnknownTrigger => new Result(
                    'mssql-rbac',
                    $finding->subject,
                    Status::Warning,
                    $finding->observed,
                    'no INSTEAD OF trigger',
                    'review the trigger: it intercepts the deletes and renames that DbManager runs on Yii 22.0; the '
                    . 'leap migration keeps it.',
                ),
                default => new Result(
                    'mssql-rbac',
                    $finding->subject,
                    Status::Fail,
                    $finding->observed,
                    $finding->required,
                    $migration,
                ),
            };
        }

        return $results;
    }

    /**
     * Returns the result of the session plan.
     */
    public static function session(SessionPlan $plan): Result
    {
        $subject = "{$plan->subject}.[" . SessionPlan::COLUMN . ']';

        return match ($plan->state) {
            SessionState::Binary => new Result(
                'mssql-session',
                $subject,
                Status::Pass,
                $plan->observed,
                SessionPlan::REQUIRED,
                'none.',
            ),
            SessionState::MissingTable => new Result(
                'mssql-session',
                $plan->subject,
                Status::Warning,
                $plan->observed,
                SessionPlan::REQUIRED,
                'check the sessionTable configuration; Yii 22.0 creates new session tables with the required column.',
            ),
            SessionState::MissingColumn, SessionState::Unsupported => new Result(
                'mssql-session',
                $subject,
                Status::Fail,
                $plan->observed,
                SessionPlan::REQUIRED,
                'convert the column by hand; the leap migration converts only character and binary columns.',
            ),
            default => new Result(
                'mssql-session',
                $subject,
                Status::Fail,
                $plan->observed,
                SessionPlan::REQUIRED,
                'after a backup, in the maintenance window of the switch, run the migration '
                . 'm261127_000001_leap_mssql_session_data (' . self::MIGRATE . ').',
            ),
        };
    }
}

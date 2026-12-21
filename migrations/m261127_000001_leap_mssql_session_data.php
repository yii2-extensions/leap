<?php

declare(strict_types=1);

use yii\leap\migration\MssqlSessionData;

/**
 * Converts the `DbSession` data column on SQL Server to `varbinary(max) NULL` for Yii 22.0.
 *
 * {@see MssqlSessionData} for the behavior and options.
 */
final class m261127_000001_leap_mssql_session_data extends MssqlSessionData {}

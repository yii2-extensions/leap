<?php

declare(strict_types=1);

use yii\leap\migration\MssqlRbacCascades;

/**
 * Replaces the legacy RBAC triggers on SQL Server with the foreign-key actions of Yii 22.0.
 *
 * {@see MssqlRbacCascades} for the behavior and options.
 */
final class m261127_000002_leap_mssql_rbac_cascades extends MssqlRbacCascades {}

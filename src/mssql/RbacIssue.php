<?php

declare(strict_types=1);

namespace yii\leap\mssql;

/**
 * Lists the findings about the RBAC schema against what Yii 22.0 creates on SQL Server.
 */
enum RbacIssue
{
    /**
     * A legacy `INSTEAD OF` trigger of the Yii 2.0.x RBAC migrations is still present.
     */
    case LegacyTrigger;

    /**
     * A foreign key that Yii 22.0 creates is missing.
     */
    case MissingForeignKey;

    /**
     * An RBAC table does not exist.
     */
    case MissingTable;

    /**
     * The foreign key matches Yii 22.0.
     */
    case Ok;

    /**
     * An `INSTEAD OF` trigger on the item table that the Yii migrations did not create; it is reported, not removed.
     */
    case UnknownTrigger;

    /**
     * The foreign key has the required actions but is disabled or not trusted.
     */
    case Untrusted;

    /**
     * The foreign key has other delete or update actions than Yii 22.0 declares.
     */
    case WrongActions;
}

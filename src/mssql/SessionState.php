<?php

declare(strict_types=1);

namespace yii\leap\mssql;

/**
 * Lists the states of the `DbSession` data column against the `varbinary(max) NULL` column of Yii 22.0.
 */
enum SessionState
{
    /**
     * The column is already `varbinary(max) NULL`.
     */
    case Binary;

    /**
     * The column holds binary data of another type or nullability; `ALTER COLUMN` converts it in place.
     */
    case ConvertBinary;

    /**
     * The column holds character data; SQL Server cannot convert it with `ALTER COLUMN`, so the data is copied into a
     * new binary column.
     */
    case ConvertText;

    /**
     * The table has no `data` column.
     */
    case MissingColumn;

    /**
     * The session table does not exist.
     */
    case MissingTable;

    /**
     * The column type is neither character nor binary data.
     */
    case Unsupported;
}

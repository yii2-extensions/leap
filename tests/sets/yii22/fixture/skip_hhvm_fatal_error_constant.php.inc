<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\ErrorException;

final class RedeclaredErrorException extends ErrorException
{
    public const E_HHVM_FATAL_ERROR = 1;

    public static function isHhvmFatal(int $type): bool
    {
        return $type === self::E_HHVM_FATAL_ERROR;
    }
}

final class UnrelatedErrorCodes
{
    public const E_HHVM_FATAL_ERROR = 2;
}

final class ErrorExceptionHolder
{
    public function exception(): ErrorException
    {
        return new ErrorException();
    }
}

final class SkipHhvmFatalErrorConstant
{
    public function types(ErrorExceptionHolder $holder): array
    {
        return [
            UnrelatedErrorCodes::E_HHVM_FATAL_ERROR,
            UnknownErrorCodes::E_HHVM_FATAL_ERROR,
            $holder->exception()::E_HHVM_FATAL_ERROR,
        ];
    }
}

?>

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\ErrorException;

class ApplicationErrorException extends ErrorException
{
    public static function isHhvmFatal(int $type): bool
    {
        return $type === static::E_HHVM_FATAL_ERROR;
    }
}

final class HhvmFatalErrorConstant
{
    public function types(ErrorException $exception): array
    {
        return [ErrorException::E_HHVM_FATAL_ERROR, $exception::E_HHVM_FATAL_ERROR];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\ErrorException;

class ApplicationErrorException extends ErrorException
{
    public static function isHhvmFatal(int $type): bool
    {
        return $type === 16777217;
    }
}

final class HhvmFatalErrorConstant
{
    public function types(ErrorException $exception): array
    {
        return [16777217, 16777217];
    }
}

?>

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use RuntimeException;
use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

final class InvalidParamExceptionTypeReferences
{
    private ?InvalidParamException $last = null;

    public function __construct(private InvalidParamException|RuntimeException $initial)
    {
    }

    public function run(callable $callback): string
    {
        return $this->last instanceof InvalidParamException ? 'last' : 'none';
    }

    public function remember(InvalidParamException|InvalidArgumentException|null $exception): InvalidParamException
    {
        $handler = function (InvalidParamException $exception): ?InvalidParamException {
            return $exception;
        };
        $filter = fn(InvalidParamException $exception): InvalidParamException => $exception;

        return $filter($handler($exception));
    }
}

function describe_invalid_param(InvalidParamException $exception): InvalidParamException
{
    return $exception;
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use RuntimeException;
use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

final class InvalidParamExceptionTypeReferences
{
    private ?\yii\base\InvalidArgumentException $last = null;

    public function __construct(private \yii\base\InvalidArgumentException|RuntimeException $initial)
    {
    }

    public function run(callable $callback): string
    {
        return $this->last instanceof \yii\base\InvalidArgumentException ? 'last' : 'none';
    }

    public function remember(InvalidArgumentException|null $exception): \yii\base\InvalidArgumentException
    {
        $handler = function (\yii\base\InvalidArgumentException $exception): ?\yii\base\InvalidArgumentException {
            return $exception;
        };
        $filter = fn(\yii\base\InvalidArgumentException $exception): \yii\base\InvalidArgumentException => $exception;

        return $filter($handler($exception));
    }
}

function describe_invalid_param(\yii\base\InvalidArgumentException $exception): \yii\base\InvalidArgumentException
{
    return $exception;
}

?>

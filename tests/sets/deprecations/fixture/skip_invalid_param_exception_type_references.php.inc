<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use RuntimeException;
use yii\base\InvalidParamException;

class UnrelatedRuntimeException extends RuntimeException
{
}

final class SkipInvalidParamExceptionTypeReferences
{
    public function run(callable $callback, string $exceptionClass): string
    {
        try {
            $callback();
        } catch (InvalidParamException $exception) {
            return $this->describe($exception);
        }

        $exception = new $exceptionClass('Dynamic class.');

        if ($exception instanceof InvalidParamException) {
            throw new RuntimeException('Unrelated exception.');
        }

        return InvalidParamException::class;
    }

    private function describe(InvalidParamException $exception): string
    {
        return $exception->getName();
    }
}

?>

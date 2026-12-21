<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use Countable;
use RuntimeException;
use Stringable;
use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

final class SkipInvalidParamExceptionTypeReferences
{
    private $untyped;

    private ?RuntimeException $runtime = null;

    public function run(callable $callback, object $exception, string $class): array
    {
        try {
            $callback();
        } catch (InvalidArgumentException $first) {
            return [];
        } catch (InvalidParamException $legacy) {
            return [];
        }

        return [
            InvalidParamException::class,
            'yii\base\InvalidParamException',
            $exception instanceof $class,
            $exception instanceof RuntimeException,
            get_class($exception) === InvalidParamException::class,
        ];
    }

    public function types(Countable&Stringable $value, ?RuntimeException $runtime, int|string $key): ?RuntimeException
    {
        return $runtime;
    }
}

?>

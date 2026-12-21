<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use RuntimeException;
use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

final class InvalidParamExceptionCatch
{
    public function run(callable $callback): string
    {
        try {
            $callback();
        } catch (InvalidParamException $exception) {
            return 'invalid';
        }

        try {
            $callback();
        } catch (InvalidParamException|InvalidArgumentException $exception) {
            return 'both';
        } catch (RuntimeException|InvalidParamException $exception) {
            return 'unreachable';
        }

        try {
            $callback();
        } catch (RuntimeException|InvalidParamException $exception) {
            return 'runtime';
        }

        return 'none';
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use RuntimeException;
use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

final class InvalidParamExceptionCatch
{
    public function run(callable $callback): string
    {
        try {
            $callback();
        } catch (\yii\base\InvalidArgumentException $exception) {
            return 'invalid';
        }

        try {
            $callback();
        } catch (InvalidArgumentException $exception) {
            return 'both';
        } catch (RuntimeException|InvalidParamException $exception) {
            return 'unreachable';
        }

        try {
            $callback();
        } catch (RuntimeException|\yii\base\InvalidArgumentException $exception) {
            return 'runtime';
        }

        return 'none';
    }
}

?>

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException;
use yii\base\InvalidParamException as ParamException;
use yii\base\InvalidParamException as Failure;

/**
 * Neither \Failure, $Failure nor FailureHandler uses the alias of the last import.
 */
final class InvalidParamExceptionImportInDocblock
{
    /**
     * @throws InvalidParamException if the value is negative.
     */
    public function run(int $value): void
    {
        if ($value < 0) {
            throw new InvalidParamException('Negative value.');
        }

        /** @see paramException */
        if ($value === 0) {
            throw new ParamException('Zero value.');
        }

        // A Failure in a plain comment does not resolve to a class.
        throw new Failure('Positive value.');
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException;
use yii\base\InvalidParamException as ParamException;

/**
 * Neither \Failure, $Failure nor FailureHandler uses the alias of the last import.
 */
final class InvalidParamExceptionImportInDocblock
{
    /**
     * @throws InvalidParamException if the value is negative.
     */
    public function run(int $value): void
    {
        if ($value < 0) {
            throw new \yii\base\InvalidArgumentException('Negative value.');
        }

        /** @see paramException */
        if ($value === 0) {
            throw new \yii\base\InvalidArgumentException('Zero value.');
        }

        // A Failure in a plain comment does not resolve to a class.
        throw new \yii\base\InvalidArgumentException('Positive value.');
    }
}

?>

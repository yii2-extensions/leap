<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException;

class LegacyParamException extends InvalidParamException
{
}

final class InvalidParamExceptionToInvalidArgumentException
{
    public function run(int $value): void
    {
        if ($value < 0) {
            throw new InvalidParamException('Negative value.');
        }

        if ($value === 0) {
            throw new \yii\base\InvalidParamException('Zero value.');
        }

        throw new class ('Positive value.') extends InvalidParamException {
        };
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException;

class LegacyParamException extends \yii\base\InvalidArgumentException
{
}

final class InvalidParamExceptionToInvalidArgumentException
{
    public function run(int $value): void
    {
        if ($value < 0) {
            throw new \yii\base\InvalidArgumentException('Negative value.');
        }

        if ($value === 0) {
            throw new \yii\base\InvalidArgumentException('Zero value.');
        }

        throw new class ('Positive value.') extends \yii\base\InvalidArgumentException {
        };
    }
}

?>

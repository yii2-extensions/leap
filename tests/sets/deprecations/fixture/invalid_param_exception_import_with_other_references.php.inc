<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException;

final class InvalidParamExceptionImportWithOtherReferences
{
    public function run(callable $callback): void
    {
        try {
            $callback();
        } catch (InvalidParamException $exception) {
            throw new InvalidParamException('Invalid value.', 0, $exception);
        }
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\InvalidParamException;

final class InvalidParamExceptionImportWithOtherReferences
{
    public function run(callable $callback): void
    {
        try {
            $callback();
        } catch (InvalidParamException $exception) {
            throw new \yii\base\InvalidArgumentException('Invalid value.', 0, $exception);
        }
    }
}

?>

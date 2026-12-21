<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\uptoyii22\fixture;

use Yii;
use yii\base\InvalidParamException;

final class DeprecationsAndYii22Rewrites
{
    public function run(callable $callback): void
    {
        try {
            $callback();
        } catch (InvalidParamException $exception) {
            Yii::trace($exception->getMessage(), __METHOD__);

            throw new InvalidParamException('Invalid value.', 0, $exception);
        }
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\uptoyii22\fixture;

use Yii;
use yii\base\InvalidParamException;

final class DeprecationsAndYii22Rewrites
{
    public function run(callable $callback): void
    {
        try {
            $callback();
        } catch (\yii\base\InvalidArgumentException $exception) {
            Yii::debug($exception->getMessage(), __METHOD__);

            throw new \yii\base\InvalidArgumentException('Invalid value.', 0, $exception);
        }
    }
}

?>

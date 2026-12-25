<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

if (PHP_VERSION_ID < 80300) {
    final class RepeatedClass
    {
        public function legacy(InvalidParamException|InvalidArgumentException $exception): void
        {
        }
    }
} else {
    final class RepeatedClass
    {
        public function first(InvalidParamException|InvalidArgumentException $exception): void
        {
        }

        public function second(InvalidParamException|InvalidArgumentException $exception): void
        {
        }

        public function last(InvalidParamException|InvalidArgumentException $exception): void
        {
        }
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\InvalidArgumentException;

if (PHP_VERSION_ID < 80300) {
    final class RepeatedClass
    {
        public function legacy(InvalidArgumentException $exception): void
        {
        }
    }
} else {
    final class RepeatedClass
    {
        public function first(InvalidArgumentException $exception): void
        {
        }

        public function second(InvalidArgumentException $exception): void
        {
        }

        public function last(InvalidArgumentException $exception): void
        {
        }
    }
}

?>

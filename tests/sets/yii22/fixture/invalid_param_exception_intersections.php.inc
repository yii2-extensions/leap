<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use Countable;
use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

interface Marker
{
}

final class IntersectionHandler
{
    private InvalidParamException&Marker $last;

    public function handle(InvalidParamException&Marker $exception): InvalidParamException&Marker
    {
        return $this->last = $exception;
    }

    public function both(InvalidArgumentException&InvalidParamException $exception): void
    {
    }

    public function nested((InvalidParamException&Marker)|null $exception, (Countable&Marker)|null $other): void
    {
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use Countable;
use yii\base\InvalidArgumentException;
use yii\base\InvalidParamException;

interface Marker
{
}

final class IntersectionHandler
{
    private \yii\base\InvalidArgumentException&Marker $last;

    public function handle(\yii\base\InvalidArgumentException&Marker $exception): \yii\base\InvalidArgumentException&Marker
    {
        return $this->last = $exception;
    }

    public function both(\yii\base\InvalidArgumentException $exception): void
    {
    }

    public function nested((\yii\base\InvalidArgumentException&Marker)|null $exception, (Countable&Marker)|null $other): void
    {
    }
}

?>

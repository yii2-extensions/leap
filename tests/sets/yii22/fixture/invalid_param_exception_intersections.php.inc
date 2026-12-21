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

    public function redundant((InvalidParamException&Marker)|InvalidArgumentException $exception): void
    {
    }

    public function redundantAfterRename((InvalidArgumentException&Marker)|InvalidParamException|null $exception): void
    {
    }

    public function collapsed((InvalidArgumentException&InvalidParamException)|null $exception): void
    {
    }

    public function duplicate((InvalidArgumentException&InvalidParamException)|InvalidParamException $exception): void
    {
    }

    public function unrelated((Countable&Marker)|InvalidParamException $exception): void
    {
    }

    public function equalAfterRename((InvalidParamException&Marker)|(InvalidArgumentException&Marker) $exception): void
    {
    }

    public function equalInAnotherOrder((Marker&InvalidParamException)|(InvalidArgumentException&Marker)|null $exception): void
    {
    }

    public function distinct((InvalidParamException&Marker)|(Countable&Marker) $exception): void
    {
    }

    public function equalInAnotherCase((InvalidParamException&Marker)|(\yii\base\INVALIDARGUMENTEXCEPTION&MARKER) $exception): void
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

    public function redundant(InvalidArgumentException $exception): void
    {
    }

    public function redundantAfterRename(\yii\base\InvalidArgumentException|null $exception): void
    {
    }

    public function collapsed(\yii\base\InvalidArgumentException|null $exception): void
    {
    }

    public function duplicate(\yii\base\InvalidArgumentException $exception): void
    {
    }

    public function unrelated((Countable&Marker)|\yii\base\InvalidArgumentException $exception): void
    {
    }

    public function equalAfterRename(\yii\base\InvalidArgumentException&Marker $exception): void
    {
    }

    public function equalInAnotherOrder((Marker&\yii\base\InvalidArgumentException)|null $exception): void
    {
    }

    public function distinct((\yii\base\InvalidArgumentException&Marker)|(Countable&Marker) $exception): void
    {
    }

    public function equalInAnotherCase(\yii\base\InvalidArgumentException&Marker $exception): void
    {
    }
}

?>

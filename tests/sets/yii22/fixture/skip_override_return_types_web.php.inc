<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\web\CookieCollection;
use yii\web\HeaderCollection;
use yii\web\Session;
use yii\web\SessionIterator;

final class ChainedCookieCollection extends CookieCollection
{
    public function offsetSet($name, $cookie)
    {
        return parent::offsetSet($name, $cookie);
    }

    public function offsetUnset($name)
    {
        if ($name === '') {
            return;
        }

        return $this;
    }
}

final class GeneratedHeaderCollection extends HeaderCollection
{
    public function offsetSet($name, $value)
    {
        yield $name => $value;
    }

    public function offsetUnset($name)
    {
        yield from [];
    }

    public function count()
    {
        return '0';
    }
}

final class TypedSession extends Session
{
    public function offsetUnset($offset): void
    {
    }

    public function offsetGet($offset)
    {
    }
}

final class StandaloneIterator
{
    public function rewind()
    {
    }

    public function next()
    {
    }
}

final class UnrelatedSessionIterator extends SessionIterator
{
    public function reset()
    {
    }
}

?>

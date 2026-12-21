<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use ArrayIterator;
use yii\web\CookieCollection;
use yii\web\HeaderCollection;
use yii\web\Session;
use yii\web\SessionHandler;
use yii\web\SessionIterator;

final class AuditedCookieCollection extends CookieCollection
{
    public function getIterator()
    {
        return new ArrayIterator([]);
    }

    public function count()
    {
        return 0;
    }

    public function offsetExists($name)
    {
        return parent::offsetExists($name);
    }

    public function offsetGet($name)
    {
        return null;
    }

    public function offsetSet($name, $cookie)
    {
        if ($name === '') {
            return;
        }

        parent::offsetSet($name, $cookie);
    }

    public function offsetUnset($name)
    {
    }
}

abstract class LowercaseHeaderCollection extends HeaderCollection
{
    abstract public function offsetUnset($name);

    public function offsetSet($name, $value)
    {
        $callback = static function () {
            return 1;
        };

        parent::offsetSet(strtolower((string) $name), $callback());
    }
}

final class CountedSession extends Session
{
    public function count()
    {
        return 1;
    }
}

final class ArrayHandler extends SessionHandler
{
    public function gc($max_lifetime)
    {
        return 0;
    }

    public function read($id)
    {
        return false;
    }
}

final class LoggedSessionIterator extends SessionIterator
{
    public function rewind()
    {
        parent::rewind();
    }

    public function key()
    {
        return parent::key();
    }

    public function current()
    {
        return parent::current();
    }

    public function next()
    {
        parent::next();
    }

    public function valid()
    {
        return true;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use ArrayIterator;
use yii\web\CookieCollection;
use yii\web\HeaderCollection;
use yii\web\Session;
use yii\web\SessionHandler;
use yii\web\SessionIterator;

final class AuditedCookieCollection extends CookieCollection
{
    public function getIterator(): \Traversable
    {
        return new ArrayIterator([]);
    }

    public function count(): int
    {
        return 0;
    }

    public function offsetExists($name): bool
    {
        return parent::offsetExists($name);
    }

    public function offsetGet($name): mixed
    {
        return null;
    }

    public function offsetSet($name, $cookie): void
    {
        if ($name === '') {
            return;
        }

        parent::offsetSet($name, $cookie);
    }

    public function offsetUnset($name): void
    {
    }
}

abstract class LowercaseHeaderCollection extends HeaderCollection
{
    abstract public function offsetUnset($name): void;

    public function offsetSet($name, $value): void
    {
        $callback = static function () {
            return 1;
        };

        parent::offsetSet(strtolower((string) $name), $callback());
    }
}

final class CountedSession extends Session
{
    public function count(): int
    {
        return 1;
    }
}

final class ArrayHandler extends SessionHandler
{
    public function gc($max_lifetime): int|false
    {
        return 0;
    }

    public function read($id): string|false
    {
        return false;
    }
}

final class LoggedSessionIterator extends SessionIterator
{
    public function rewind(): void
    {
        parent::rewind();
    }

    public function key(): mixed
    {
        return parent::key();
    }

    public function current(): mixed
    {
        return parent::current();
    }

    public function next(): void
    {
        parent::next();
    }

    public function valid(): bool
    {
        return true;
    }
}

?>

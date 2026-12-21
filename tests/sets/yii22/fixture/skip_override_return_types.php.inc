<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\InlineAction;
use yii\base\Model;
use yii\db\conditions\InCondition;

final class StandaloneClassName
{
    public static function className()
    {
        return 'app\Standalone';
    }
}

final class TypedClassNameModel extends Model
{
    public static function className(): string
    {
        return 'app\Typed';
    }
}

final class IntegerClassNameModel extends Model
{
    public static function className()
    {
        return 42;
    }
}

final class DocumentedClassNameModel extends Model
{
    public static function className()
    {
        return self::documented();
    }

    /**
     * @return string
     */
    private static function documented()
    {
        return 'app\Documented';
    }
}

final class FallThroughClassNameModel extends Model
{
    public static function className()
    {
        if (static::class !== '') {
            return static::class;
        }
    }
}

final class EmptyInlineAction extends InlineAction
{
    public function runWithParams($params)
    {
        if ($params === []) {
            return;
        }

        return parent::runWithParams($params);
    }
}

final class GeneratorInlineAction extends InlineAction
{
    public function runWithParams($params)
    {
        yield $params;

        return null;
    }
}

final class SilentInlineAction extends InlineAction
{
    public function runWithParams($params)
    {
    }
}

final class ParentOtherCondition extends InCondition
{
    public function getOperator()
    {
        return parent::getColumn();
    }
}

abstract class AbstractOperatorCondition extends InCondition
{
    abstract public function getOperator();
}

?>

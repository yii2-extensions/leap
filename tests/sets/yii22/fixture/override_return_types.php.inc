<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\InlineAction;
use yii\base\Model;
use yii\base\NotSupportedException;
use yii\db\conditions\InCondition;
use yii\db\conditions\InConditionBuilder;
use yii\db\mssql\PDO;

final class LiteralClassNameModel extends Model
{
    public static function className()
    {
        $callback = static function (): int {
            return 1;
        };

        if ($callback() > 1) {
            return static::class;
        }

        return 'app\models\Literal';
    }
}

final class LoggedInlineAction extends InlineAction
{
    public function runWithParams($params)
    {
        if ($params === []) {
            return null;
        }

        return parent::runWithParams($params);
    }
}

final class FixedOperatorCondition extends InCondition
{
    public function getOperator()
    {
        return 'IN';
    }

    public function getColumn()
    {
        return [];
    }

    public function getValues()
    {
        throw new NotSupportedException('Values are resolved lazily.');
    }
}

final class LoggedInConditionBuilder extends InConditionBuilder
{
    protected function buildValues($condition, $values, &$params)
    {
        return parent::buildValues($condition, $values, $params);
    }
}

final class LoggedPdo extends PDO
{
    public function beginTransaction()
    {
        return parent::beginTransaction();
    }

    public function lastInsertId($sequence = null)
    {
        return false;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\base\InlineAction;
use yii\base\Model;
use yii\base\NotSupportedException;
use yii\db\conditions\InCondition;
use yii\db\conditions\InConditionBuilder;
use yii\db\mssql\PDO;

final class LiteralClassNameModel extends Model
{
    public static function className(): string
    {
        $callback = static function (): int {
            return 1;
        };

        if ($callback() > 1) {
            return static::class;
        }

        return 'app\models\Literal';
    }
}

final class LoggedInlineAction extends InlineAction
{
    public function runWithParams($params): mixed
    {
        if ($params === []) {
            return null;
        }

        return parent::runWithParams($params);
    }
}

final class FixedOperatorCondition extends InCondition
{
    public function getOperator(): string
    {
        return 'IN';
    }

    public function getColumn(): array|string|\yii\db\ExpressionInterface
    {
        return [];
    }

    public function getValues(): array|int|string|\yii\db\ExpressionInterface
    {
        throw new NotSupportedException('Values are resolved lazily.');
    }
}

final class LoggedInConditionBuilder extends InConditionBuilder
{
    protected function buildValues($condition, $values, &$params): array
    {
        return parent::buildValues($condition, $values, $params);
    }
}

final class LoggedPdo extends PDO
{
    public function beginTransaction(): bool
    {
        return parent::beginTransaction();
    }

    public function lastInsertId($sequence = null): string|false
    {
        return false;
    }
}

?>

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\db\QueryBuilder;

class OverridingConditionQueryBuilder extends QueryBuilder
{
    public function buildInCondition($operator, $operands, &$params)
    {
        return parent::buildInCondition($operator, $operands, $params);
    }
}

final class UnrelatedConditionBuilder
{
    public function buildInCondition(string $operator, array $operands, array &$params): string
    {
        return $operator;
    }
}

final class SkipBuildConditionMethods
{
    public function run(
        QueryBuilder $builder,
        OverridingConditionQueryBuilder $overriding,
        UnrelatedConditionBuilder $unrelated,
        QueryBuilder|string $builderOrClass,
        MissingQueryBuilder $missing,
        $untyped,
        array $arguments,
    ): array {
        $params = [];

        return [
            $overriding->buildInCondition('IN', ['id', [1]], $params),
            $unrelated->buildInCondition('IN', ['id', [1]], $params),
            $builderOrClass->buildInCondition('IN', ['id', [1]], $params),
            $missing->buildInCondition('IN', ['id', [1]], $params),
            $untyped->buildInCondition('IN', ['id', [1]], $params),
            $builder->buildInCondition('IN', ['id', [1]]),
            $builder->buildInCondition('IN', ['id', [1]], $params, 'extra'),
            $builder->buildHashCondition(['id' => 1]),
            $builder->buildInCondition(operator: 'IN', operands: ['id', [1]], params: $params),
            $builder->buildInCondition('IN', ['id', [1]], ...$arguments),
            $builder->buildInCondition(...),
            $builder->buildCondition(['id' => 1], $params),
        ];
    }
}

?>

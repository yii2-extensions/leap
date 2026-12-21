<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\db\Connection;
use yii\db\QueryBuilder;

class ConditionQueryBuilder extends QueryBuilder
{
    public function buildActive(array &$params): string
    {
        return $this->buildSimpleCondition('=', ['active', 1], $params);
    }
}

final class BuildConditionMethodsToBuildCondition
{
    public function run(QueryBuilder $builder, Connection $db, array $operands, array $values, array $hash): array
    {
        $params = [];

        return [
            $builder->buildHashCondition($hash, $params),
            $builder->buildHashCondition(['id' => 1], $params),
            $builder->buildAndCondition('AND', $operands, $params),
            $builder->buildNotCondition('NOT', ['id' => 1], $params),
            $builder->buildBetweenCondition('BETWEEN', ['id', 1, 10], $params),
            $db->getQueryBuilder()->buildInCondition('IN', ['id', $values], $params),
            $builder->buildLikeCondition('LIKE', ['name', 'yii', 'escape' => false], $params),
            $builder->buildExistsCondition('EXISTS', [&$values], $params),
            $builder->buildSimpleCondition('>', [...$operands], $params),
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\db\Connection;
use yii\db\QueryBuilder;

class ConditionQueryBuilder extends QueryBuilder
{
    public function buildActive(array &$params): string
    {
        return $this->buildCondition(['=', 'active', 1], $params);
    }
}

final class BuildConditionMethodsToBuildCondition
{
    public function run(QueryBuilder $builder, Connection $db, array $operands, array $values, array $hash): array
    {
        $params = [];

        return [
            $builder->buildCondition(new \yii\db\conditions\HashCondition($hash), $params),
            $builder->buildCondition(new \yii\db\conditions\HashCondition(['id' => 1]), $params),
            $builder->buildCondition(\array_merge(['AND'], $operands), $params),
            $builder->buildCondition(\array_merge(['NOT'], ['id' => 1]), $params),
            $builder->buildCondition(['BETWEEN', 'id', 1, 10], $params),
            $db->getQueryBuilder()->buildCondition(['IN', 'id', $values], $params),
            $builder->buildCondition(\array_merge(['LIKE'], ['name', 'yii', 'escape' => false]), $params),
            $builder->buildCondition(\array_merge(['EXISTS'], [&$values]), $params),
            $builder->buildCondition(\array_merge(['>'], [...$operands]), $params),
        ];
    }
}

?>

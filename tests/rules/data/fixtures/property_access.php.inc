<?php

declare(strict_types=1);

namespace leap\fixture\property;

use stdClass;
use yii\base\View;
use yii\data\ActiveDataFilter;
use yii\db\ActiveQuery;
use yii\db\QueryBuilder;
use yii\web\Application;

class OwnView extends \yii\web\View
{
    public $cacheStack = [];
}

class MagicView extends \yii\web\View
{
    public function __get($name)
    {
        return null;
    }
}

class GetterView extends \yii\web\View
{
    public function getCacheStack(): array
    {
        return [];
    }

    public function stack(): array
    {
        return $this->cacheStack;
    }
}

final class Fetches
{
    public function run(
        View $view,
        \yii\web\View $webView,
        View|null $nullable,
        OwnView $own,
        MagicView $magic,
        GetterView $getter,
        ActiveDataFilter $filter,
        QueryBuilder $builder,
        ActiveQuery $query,
        Application $app,
        mixed $unknown,
        stdClass $plain,
    ): void {
        $reference = null;
        $read = $view->cacheStack;
        $view->cacheStack = [];
        $webView->cacheStack[] = 1;
        $webView->cacheStack[0][1] = 1;
        $webView->cacheStack .= 'a';
        $webView->cacheStack = &$reference;
        $reference = &$webView->cacheStack;
        $nullsafe = $nullable?->cacheStack;
        $element = $view->cacheStack[0];
        $own->cacheStack = [];
        $magic->cacheStack = [];
        $getter->cacheStack = [];
        $filter->conditionBuilders = [];
        $builder->conditionBuilders = [];
        $select = $query->select;
        $unknown->cacheStack = [];
        $plain->cacheStack = [];
        $view->{'cacheStack'} = [];
        $map = \Yii::$classMap;
        \Yii::$classMap['a'] = 'b';
        $baseMap = \yii\BaseYii::$classMap;
        $dynamic = $plain::$classMap;
        $app->get('view')->cacheStack = [];
    }
}

class MagicQuery extends \yii\db\Query
{
    public function __get($name)
    {
        return null;
    }
}

final class MoreFetches
{
    public function run(MagicQuery $magic, ActiveQuery $query): array
    {
        return [$magic->select, $query->select];
    }
}

final class DestructuringTargets
{
    public function run(ActiveQuery $query, array $rows): array
    {
        [$query->select] = $rows;
        list($query->select) = $rows;
        [[$query->select]] = $rows;
        ['columns' => $query->select] = $rows;
        [$query->select['id']] = $rows;
        [$first] = [$query->select];
        $copy = [$query->select];

        return [$first, $copy];
    }
}

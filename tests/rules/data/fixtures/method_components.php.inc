<?php

declare(strict_types=1);

namespace leap\fixture\component;

use stdClass;
use yii\base\Module;
use yii\caching\CacheInterface;
use yii\web\Application;

final class Components
{
    public function run(Application $app, Module $module, CacheInterface $cache, string $id): void
    {
        \Yii::$app->cache->mset(['a' => 1]);
        \Yii::$app->get('cache')->mset(['a' => 1]);
        $app->cache->mset(['a' => 1]);
        $module->get('cache')->mset(['a' => 1]);
        $app->get('db')->mset(['a' => 1]);
        $app->get($id)->mset(['a' => 1]);
        $app->get()->mset(['a' => 1]);
        $app->getCache()->mset(['a' => 1]);
        $app->request->mset(['a' => 1]);
        (new stdClass())->cache->mset(['a' => 1]);
        $cache->mset(['a' => 1]);
        $app->{'get'}('cache')->mset(['a' => 1]);
        $app->other('cache')->mset(['a' => 1]);
        $app->GET('cache')->mset(['a' => 1]);
        $app::$app->get('cache')->mset(['a' => 1]);
    }
}

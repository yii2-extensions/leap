<?php

declare(strict_types=1);

namespace leap\fixture\method;

use yii\caching\Cache;
use yii\caching\CacheInterface;
use yii\caching\FileCache;
use yii\db\Exception;
use yii\web\View;

final class OwnAliasCache extends FileCache
{
    public function mget($keys)
    {
        return parent::mget($keys);
    }
}

final class Unrelated
{
    public function mget($keys)
    {
        return [];
    }

    public static function trace($message): void {}
}

final class Calls
{
    public function run(
        FileCache $cache,
        CacheInterface $interface,
        Cache|null $nullable,
        OwnAliasCache $own,
        Unrelated $unrelated,
        mixed $unknown,
        View $view,
        Exception $exception,
    ): void {
        $cache->mget(['a']);
        $interface->mget(['a']);
        $nullable?->mget(['a']);
        $own->mget(['a']);
        $unrelated->mget(['a']);
        $unknown->mget(['a']);
        $first = $cache->mget(...);
        $cache->{'mget'}(['a']);
        \Yii::trace('message');
        Unrelated::trace('message');
        $callables = [
            [\Yii::class, 'trace'],
            'Yii::trace',
            '\yii\BaseYii::trace',
            [$cache, 'mget'],
            ['Yii', 'trace', 'extra'],
            ['class' => 'Yii', 'trace'],
            [$unrelated, 'mget'],
            'Unrelated::trace',
            'not a callable',
        ];
        $cache->multiSet(['a' => 1]);
        $cache->multiSet(['a' => 1], 0);
        $view->registerJs("$('#a').hide();");
        $view->registerJs("$('#a').hide();", View::POS_END);
        $view->registerJs("$('#a').hide();", View::POS_LOAD);
        $view->registerJs('document.title = "a";');

        if ($exception->getCode() === 23000) {
            return;
        }

        if (23000 !== $exception?->getCode()) {
            return;
        }

        if ($exception->getCode() === '23000' || $exception->getLine() === 1) {
            return;
        }
    }

    public function more(\RuntimeException $runtime, Exception $exception, int $code): void
    {
        $static = \Yii::trace(...);
        \Yii::{'trace'}('message');
        $strings = ['Yii::trace extra', 'prefix Yii::trace'];
        $checks = [
            $code === 23000,
            '23000' === 23000,
            $exception->{'getCode'}() === 23000,
            $runtime->getCode() === 23000,
        ];
        \Yii::$app->cache->mget(['a']);
        \Yii::$app->getCache()->mget(['a']);
    }
}

final class CallableComparisons
{
    public function run(\yii\db\Exception $exception): array
    {
        return [
            $exception->getCode(...) === 23000,
            23000 === $exception->getCode(...),
            $exception->getCode() !== 23000,
        ];
    }
}

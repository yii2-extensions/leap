<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;
use yii\caching\CacheInterface;
use yii\caching\Dependency;
use yii\caching\FileCache;

class OverridingAliasCache extends FileCache
{
    public function mget($keys)
    {
        return parent::mget($keys);
    }

    public function read(array $keys): array
    {
        return $this->mget($keys);
    }
}

interface AliasDeclaringCacheInterface extends CacheInterface
{
    public function mget($keys);
}

abstract class CustomCacheImplementation implements CacheInterface
{
}

final class RedisLikeConnection
{
    public function mget(string ...$keys): array
    {
        return $keys;
    }
}

final class SkipCacheAliasMethods
{
    public function run(
        $untyped,
        OverridingAliasCache $overriding,
        AliasDeclaringCacheInterface $declaring,
        CustomCacheImplementation $custom,
        RedisLikeConnection $redis,
        Dependency $dependency,
        string $yii,
        ?FileCache $nullableCache,
    ): void {
        $untyped->mget(['a']);
        $overriding->mget(['a']);
        $declaring->mget(['a']);
        $custom->mset(['a' => 1]);
        $redis->mget('a', 'b');
        $dependency->mget(['a']);
        Yii::$app->get('cache')->mget(['a']);
        Yii::$app->cache->get('a');
        Other::$app->cache->mget(['a']);
        $yii::$app->cache->mget(['a']);
        $nullableCache?->mget(['a']);
    }
}

?>

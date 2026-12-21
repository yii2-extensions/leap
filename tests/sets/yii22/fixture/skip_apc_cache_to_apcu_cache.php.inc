<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\caching\ApcCache;
use yii\caching\FileCache;

class LegacyApcCache extends ApcCache
{
}

final class SkipApcCacheClasses
{
    public const APC_CACHE = 'yii\caching\ApcCache';
}

final class SkipApcCacheToApcuCache
{
    public function config(ApcCache $cache, bool $useApcu, array $config): array
    {
        return [
            ['class' => ApcCache::class],
            ['class' => ApcCache::class, 'useApcu' => false],
            ['class' => ApcCache::class, 'useApcu' => $useApcu],
            ['class' => LegacyApcCache::class, 'useApcu' => true],
            ['class' => SkipApcCacheClasses::APC_CACHE, 'useApcu' => true],
            ['class' => $cache::class, 'useApcu' => true],
            ['class' => ApcCache::class, '__class' => ApcCache::class, 'useApcu' => true],
            ['class' => 'yii\caching\ApcuCache', 'useApcu' => false],
            ['useApcu' => true],
            new ApcCache(),
            new ApcCache($config),
            new ApcCache(['useApcu' => false]),
            new FileCache(['useApcu' => true]),
            $cache instanceof ApcCache,
        ];
    }
}

?>

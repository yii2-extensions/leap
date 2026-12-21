<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\caching\CacheInterface;
use yii\web\Application;

final class CacheAliasMethodsOnCacheInterface
{
    public function run(CacheInterface $cache, ?CacheInterface $nullableCache, Application $app): void
    {
        $cache->mget(['a', 'b']);
        $nullableCache->mset(['a' => 1]);
        $app->cache->madd(['b' => 2]);
        $app->getCache()->mget(['c']);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\caching\CacheInterface;
use yii\web\Application;

final class CacheAliasMethodsOnCacheInterface
{
    public function run(CacheInterface $cache, ?CacheInterface $nullableCache, Application $app): void
    {
        $cache->multiGet(['a', 'b']);
        $nullableCache->multiSet(['a' => 1]);
        $app->cache->multiAdd(['b' => 2]);
        $app->getCache()->multiGet(['c']);
    }
}

?>

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\caching\Cache;
use yii\caching\FileCache;

class ApplicationFileCache extends FileCache
{
    public function warmUp(array $items): array
    {
        return $this->mset($items);
    }
}

final class CacheAliasMethodsOnCacheClasses
{
    public function run(Cache $cache, FileCache $fileCache, ?Cache $nullableCache): void
    {
        $cache->mget(['a', 'b']);
        $fileCache->mset(['a' => 1], 60);
        $fileCache->madd(['b' => 2], 0, null);
        $nullableCache->mget(['a']);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\caching\Cache;
use yii\caching\FileCache;

class ApplicationFileCache extends FileCache
{
    public function warmUp(array $items): array
    {
        return $this->multiSet($items);
    }
}

final class CacheAliasMethodsOnCacheClasses
{
    public function run(Cache $cache, FileCache $fileCache, ?Cache $nullableCache): void
    {
        $cache->multiGet(['a', 'b']);
        $fileCache->multiSet(['a' => 1], 60);
        $fileCache->multiAdd(['b' => 2], 0, null);
        $nullableCache->multiGet(['a']);
    }
}

?>

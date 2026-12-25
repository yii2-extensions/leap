<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\caching\ApcCache;
use yii\caching\ApcCache as LegacyCache;
use yii\caching\{ApcCache as GroupedCache, FileCache};

final class ApcCacheImports
{
    public function config(bool $files): array
    {
        return [
            'cache' => ['class' => $files ? FileCache::class : 'yii\caching\DummyCache'],
            'schemaCache' => ['class' => ApcCache::class, 'useApcu' => true],
            'sessionCache' => ['class' => GroupedCache::class, 'useApcu' => true],
            'legacyCache' => ['class' => LegacyCache::class],
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\caching\ApcCache as LegacyCache;
use yii\caching\{FileCache};

final class ApcCacheImports
{
    public function config(bool $files): array
    {
        return [
            'cache' => ['class' => $files ? FileCache::class : 'yii\caching\DummyCache'],
            'schemaCache' => ['class' => \yii\caching\ApcuCache::class],
            'sessionCache' => ['class' => \yii\caching\ApcuCache::class],
            'legacyCache' => ['class' => LegacyCache::class],
        ];
    }
}

?>

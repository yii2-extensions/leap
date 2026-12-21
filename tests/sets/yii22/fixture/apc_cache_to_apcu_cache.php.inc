<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\caching\ApcCache;

final class ApcCacheToApcuCache
{
    public function config(): array
    {
        return [
            'components' => [
                'cache' => ['class' => ApcCache::class, 'useApcu' => true, 'keyPrefix' => 'app'],
                'sessionCache' => ['__class' => 'yii\caching\ApcCache', 'useApcu' => true],
                'schemaCache' => ['class' => '\yii\caching\ApcCache', 'useApcu' => true],
            ],
        ];
    }

    public function create(): \yii\caching\Cache
    {
        return new ApcCache(['useApcu' => true, 'keyPrefix' => 'app']);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

use yii\caching\ApcCache;

final class ApcCacheToApcuCache
{
    public function config(): array
    {
        return [
            'components' => [
                'cache' => ['class' => \yii\caching\ApcuCache::class, 'keyPrefix' => 'app'],
                'sessionCache' => ['__class' => 'yii\caching\ApcuCache'],
                'schemaCache' => ['class' => 'yii\caching\ApcuCache'],
            ],
        ];
    }

    public function create(): \yii\caching\Cache
    {
        return new \yii\caching\ApcuCache(['keyPrefix' => 'app']);
    }
}

?>

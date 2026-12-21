<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;

final class CacheAliasMethodsOnYiiAppCache
{
    public function run(): void
    {
        Yii::$app->cache->mget(['a', 'b']);
        \Yii::$app->getCache()->mset(['a' => 1]);
        \yii\BaseYii::$app->cache->madd(['b' => 2]);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;

final class CacheAliasMethodsOnYiiAppCache
{
    public function run(): void
    {
        Yii::$app->cache->multiGet(['a', 'b']);
        \Yii::$app->getCache()->multiSet(['a' => 1]);
        \yii\BaseYii::$app->cache->multiAdd(['b' => 2]);
    }
}

?>

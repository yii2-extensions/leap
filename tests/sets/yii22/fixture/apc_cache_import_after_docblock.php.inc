<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

/** @var Cache $cache */
use yii\caching\ApcCache as Cache;
use yii\caching\ApcCache;

return [
    'cache' => ['class' => Cache::class, 'useApcu' => true],
    'schemaCache' => ['class' => ApcCache::class, 'useApcu' => true],
];

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

/** @var Cache $cache */
use yii\caching\ApcCache as Cache;

return [
    'cache' => ['class' => \yii\caching\ApcuCache::class],
    'schemaCache' => ['class' => \yii\caching\ApcuCache::class],
];

?>

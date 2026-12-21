<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\caching\CacheInterface;
use yii\caching\Dependency;
use yii\caching\TagDependency;

final class DependencyGetHasChangedToIsChanged
{
    public function run(Dependency $dependency, TagDependency $tagDependency, CacheInterface $cache): bool
    {
        return $dependency->getHasChanged($cache) || $tagDependency->getHasChanged($cache);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\caching\CacheInterface;
use yii\caching\Dependency;
use yii\caching\TagDependency;

final class DependencyGetHasChangedToIsChanged
{
    public function run(Dependency $dependency, TagDependency $tagDependency, CacheInterface $cache): bool
    {
        return $dependency->isChanged($cache) || $tagDependency->isChanged($cache);
    }
}

?>

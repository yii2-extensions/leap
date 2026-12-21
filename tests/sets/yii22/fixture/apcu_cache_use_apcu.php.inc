<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

final class ApcuCacheUseApcu
{
    public function config(): array
    {
        return ['cache' => ['class' => 'yii\caching\ApcuCache', 'useApcu' => true]];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii22\fixture;

final class ApcuCacheUseApcu
{
    public function config(): array
    {
        return ['cache' => ['class' => 'yii\caching\ApcuCache']];
    }
}

?>

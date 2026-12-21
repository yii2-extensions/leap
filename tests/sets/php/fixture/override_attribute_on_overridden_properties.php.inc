<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\web\AssetBundle;

final class SiteAsset extends AssetBundle
{
    public $sourcePath = '@app/assets';
    public $css = ['site.css'];
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\web\AssetBundle;

final class SiteAsset extends AssetBundle
{
    #[\Override]
    public $sourcePath = '@app/assets';
    #[\Override]
    public $css = ['site.css'];
}

?>

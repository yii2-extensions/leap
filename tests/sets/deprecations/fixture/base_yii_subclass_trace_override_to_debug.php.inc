<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

class OverridingYii extends \yii\BaseYii
{
    public static function trace($message, $category = 'application')
    {
        parent::trace($message, $category);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

class OverridingYii extends \yii\BaseYii
{
    public static function debug($message, $category = 'application')
    {
        parent::debug($message, $category);
    }
}

?>

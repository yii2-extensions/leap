<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Component, yii\base\InvalidParamException, yii\base\Model;

final class UnusedInvalidParamExceptionImport extends Model
{
    public function component(): Component
    {
        return new Component();
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Component, yii\base\Model;

final class UnusedInvalidParamExceptionImport extends Model
{
    public function component(): Component
    {
        return new Component();
    }
}

?>

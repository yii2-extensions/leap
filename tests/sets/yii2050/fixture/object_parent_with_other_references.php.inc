<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050\fixture;

use yii\base\Object;

final class Profile extends Object
{
    public function isLegacy(mixed $value): bool
    {
        return $value instanceof Object;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050\fixture;

use yii\base\Object;

final class Profile extends \yii\base\BaseObject
{
    public function isLegacy(mixed $value): bool
    {
        return $value instanceof Object;
    }
}

?>

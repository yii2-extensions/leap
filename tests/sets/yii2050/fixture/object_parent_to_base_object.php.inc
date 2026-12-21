<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050\fixture;

use yii\base\Component;
use yii\base\Object;
use yii\base\Object as YiiObject;

final class Settings extends Object
{
}

class LegacyOptions extends YiiObject
{
}

final class Options extends \yii\base\Object
{
}

final class Plain
{
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050\fixture;

use yii\base\Component;

final class Settings extends \yii\base\BaseObject
{
}

class LegacyOptions extends \yii\base\BaseObject
{
}

final class Options extends \yii\base\BaseObject
{
}

final class Plain
{
}

?>

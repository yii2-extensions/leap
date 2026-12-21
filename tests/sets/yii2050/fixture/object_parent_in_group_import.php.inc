<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050\fixture;

use yii\base\{Component, Object};
use yii\web\{Object as WebObject, View};

final class GroupedSettings extends Object
{
}

final class GroupedComponent extends Component
{
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050\fixture;

use yii\base\{Component};
use yii\web\{Object as WebObject, View};

final class GroupedSettings extends \yii\base\BaseObject
{
}

final class GroupedComponent extends Component
{
}

?>

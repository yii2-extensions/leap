<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\stepping\upto2046\fixture;

use Yii;
use yii\log\FileTarget;

final class LogSetup
{
    public function targets(): array
    {
        Yii::trace('Configuring log targets.');

        return [['class' => FileTarget::class, 'rotateByCopy' => false]];
    }

    public function footer(): string
    {
        return Yii::powered();
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\stepping\upto2046\fixture;

use Yii;
use yii\log\FileTarget;

final class LogSetup
{
    public function targets(): array
    {
        Yii::debug('Configuring log targets.');

        return [['class' => FileTarget::class]];
    }

    public function footer(): string
    {
        return \Yii::t('yii', 'Powered by {yii}', ['yii' => '<a href="https://www.yiiframework.com/" rel="external">' . \Yii::t('yii', 'Yii Framework') . '</a>']);
    }
}

?>

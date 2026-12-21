<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\stepping\upto2045\fixture;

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

namespace yii\leap\tests\sets\stepping\upto2045\fixture;

use Yii;
use yii\log\FileTarget;

final class LogSetup
{
    public function targets(): array
    {
        Yii::debug('Configuring log targets.');

        return [['class' => FileTarget::class, 'rotateByCopy' => false]];
    }

    public function footer(): string
    {
        return Yii::powered();
    }
}

?>

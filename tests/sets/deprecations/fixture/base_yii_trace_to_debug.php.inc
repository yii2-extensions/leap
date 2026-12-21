<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\BaseYii;

final class BaseYiiTraceToDebug
{
    public function run(string $message): void
    {
        BaseYii::trace($message, __METHOD__);
        \yii\BaseYii::trace($message);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\BaseYii;

final class BaseYiiTraceToDebug
{
    public function run(string $message): void
    {
        BaseYii::debug($message, __METHOD__);
        \yii\BaseYii::debug($message);
    }
}

?>

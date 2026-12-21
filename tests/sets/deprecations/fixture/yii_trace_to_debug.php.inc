<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;

final class YiiTraceToDebug
{
    public function run(string $message): void
    {
        Yii::trace($message, __METHOD__);
        Yii::trace('Message without category.');
        \Yii::trace(['key' => 'value'], 'app\components');
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;

final class YiiTraceToDebug
{
    public function run(string $message): void
    {
        Yii::debug($message, __METHOD__);
        Yii::debug('Message without category.');
        \Yii::debug(['key' => 'value'], 'app\components');
    }
}

?>

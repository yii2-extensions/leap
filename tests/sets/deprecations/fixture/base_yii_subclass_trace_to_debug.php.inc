<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

class ApplicationYii extends \yii\BaseYii
{
    public static function logState(string $state): void
    {
        static::trace($state, __METHOD__);
        self::trace($state);
        parent::trace($state);
    }
}

final class BaseYiiSubclassTraceToDebug
{
    public function run(string $message): void
    {
        ApplicationYii::trace($message, __METHOD__);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

class ApplicationYii extends \yii\BaseYii
{
    public static function logState(string $state): void
    {
        static::debug($state, __METHOD__);
        self::debug($state);
        parent::debug($state);
    }
}

final class BaseYiiSubclassTraceToDebug
{
    public function run(string $message): void
    {
        ApplicationYii::debug($message, __METHOD__);
    }
}

?>

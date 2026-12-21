<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\i18n\DbMessageSource;
use yii\web\Request;

final class MaskedRequest extends Request
{
    public function maskLength(): int
    {
        return self::CSRF_MASK_LENGTH;
    }
}

final class RemovedConstantsToValues
{
    public function values(): array
    {
        return [DbMessageSource::CACHE_KEY_PREFIX, Request::CSRF_MASK_LENGTH];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\i18n\DbMessageSource;
use yii\web\Request;

final class MaskedRequest extends Request
{
    public function maskLength(): int
    {
        return 8;
    }
}

final class RemovedConstantsToValues
{
    public function values(): array
    {
        return ['DbMessageSource', 8];
    }
}

?>

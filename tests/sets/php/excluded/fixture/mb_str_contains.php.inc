<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use Yii;

final class CharsetSearch
{
    public function contains(string $haystack, string $needle): bool
    {
        return mb_strpos($haystack, $needle, 0, Yii::$app->charset) !== false;
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use Yii;

final class CharsetSearch
{
    public function contains(string $haystack, string $needle): bool
    {
        return str_contains($haystack, $needle);
    }
}

?>

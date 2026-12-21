<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

final class LegacyAliases
{
    public function isWholeNumber($value): bool
    {
        return is_integer($value) || is_long($value);
    }
}

?>

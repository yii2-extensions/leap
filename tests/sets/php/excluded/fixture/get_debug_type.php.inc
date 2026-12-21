<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

final class ScalarTypeCheck
{
    public function isInteger($value): bool
    {
        return (is_object($value) ? $value::class : gettype($value)) === 'integer';
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

final class ScalarTypeCheck
{
    public function isInteger($value): bool
    {
        return (get_debug_type($value)) === 'integer';
    }
}

?>

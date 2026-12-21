<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

final class ByteReader
{
    public function firstByte(string $value): int
    {
        return ord($value);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

final class ByteReader
{
    public function firstByte(string $value): int
    {
        return ord($value[0]);
    }
}

?>

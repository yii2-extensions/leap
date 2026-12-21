<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\grid\DataColumn;

final class PeakGridColumns
{
    public function columns(): array
    {
        return [
            [
                'class' => DataColumn::class,
                'attribute' => 'peak',
                'value' => fn ($row) => max($row),
            ],
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\grid\DataColumn;

final class PeakGridColumns
{
    public function columns(): array
    {
        return [
            [
                'class' => DataColumn::class,
                'attribute' => 'peak',
                'value' => max(...),
            ],
        ];
    }
}

?>

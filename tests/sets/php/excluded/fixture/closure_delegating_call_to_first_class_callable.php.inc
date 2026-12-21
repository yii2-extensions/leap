<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\grid\DataColumn;

final class TotalsGridColumns
{
    public function columns(): array
    {
        return [
            [
                'class' => DataColumn::class,
                'attribute' => 'total',
                'value' => function ($row) {
                    return array_sum($row);
                },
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

final class TotalsGridColumns
{
    public function columns(): array
    {
        return [
            [
                'class' => DataColumn::class,
                'attribute' => 'total',
                'value' => array_sum(...),
            ],
        ];
    }
}

?>

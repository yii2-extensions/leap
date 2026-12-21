<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Model;

final class CollidingUniqueForm extends Model
{
    public function rules(): array
    {
        return [
            [['a', 'b'], 'unique', 'targetAttribute' => ['a' => 'x', 'a' => 'y'], 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], 'unique', 'targetAttribute' => ['a', 0 => 'b'], 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], 'unique', 'targetAttribute' => ['a', '0' => 'b'], 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], 'unique', 'comboNotUnique' => 'Taken.', ...$this->options()],
            [['a', 'b'], 'unique', 'comboNotUnique' => $this->message(), 'targetAttribute' => ['a']],
        ];
    }

    private function message(): string
    {
        return 'Taken.';
    }

    private function options(): array
    {
        return [];
    }
}

?>

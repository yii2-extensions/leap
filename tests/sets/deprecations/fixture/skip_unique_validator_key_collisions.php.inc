<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Model;

final class CollidingUniqueForm extends Model
{
    public $label;

    public $labels = [];

    public function rules(): array
    {
        return [
            [['a', 'b'], 'unique', 'targetAttribute' => ['a' => 'x', 'a' => 'y'], 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], 'unique', 'targetAttribute' => ['a', 0 => 'b'], 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], 'unique', 'targetAttribute' => ['a', '0' => 'b'], 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], 'unique', 'comboNotUnique' => 'Taken.', ...$this->options()],
            [['a', 'b'], 'unique', 'comboNotUnique' => $this->message(), 'targetAttribute' => ['a']],
            [['a', 'b'], 'unique', 'comboNotUnique' => 'Taken.', 'targetAttribute' => ['a', 'b'], 'targetAttribute' => ['c', 'd']],
            [['a', 'b'], 'unique', 'targetAttribute' => ['a', 'b'], 'message' => 'One.', 'message' => 'Two.', 'comboNotUnique' => 'Taken.'],
            [['a', 'b'], 'unique', 'message' => 'Used.', 'comboNotUnique' => (string) $this->label],
            [['a', 'b'], 'unique', 'message' => 'Used.', 'comboNotUnique' => $this->labels['taken']],
            [['a', 'b'], 'unique', 'message' => 'Used.', 'comboNotUnique' => "Taken: {$this->label}"],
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

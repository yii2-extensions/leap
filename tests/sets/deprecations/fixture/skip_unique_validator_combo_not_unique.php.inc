<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use Yii;
use yii\base\Model;

final class SkipUniqueValidatorComboNotUnique extends Model
{
    public function rules(array $attributes, $message, string $validator): array
    {
        return [
            [['a1', 'a2'], 'unique', 'message' => null, 'comboNotUnique' => 'Taken.'],
            [['a1', 'a2'], 'unique', 'message' => $message, 'comboNotUnique' => 'Taken.'],
            [['a1', 'a2'], 'unique', 'targetAttribute' => $attributes, 'comboNotUnique' => 'Taken.'],
            [['a1', 'a2'], 'unique', 'targetAttribute' => [...$attributes], 'comboNotUnique' => 'Taken.'],
            ['a1', 'unique', 'targetAttribute' => 'a2', 'comboNotUnique' => Yii::t('app', 'Taken.')],
            [['a1', 'a2'], 'exist', 'targetAttribute' => ['a1', 'a2'], 'comboNotUnique' => 'Taken.'],
            [['a1', 'a2'], 'type' => 'unique', 'targetAttribute' => ['a1', 'a2'], 'comboNotUnique' => 'Taken.'],
            ['comboNotUnique' => 'Taken.'],
            [['a1', 'a2'], $validator, 'targetAttribute' => ['a1', 'a2'], 'comboNotUnique' => 'Taken.'],
            [['a1', 'a2'], 'unique', 'targetAttribute' => ['a1', 'a2']],
        ];
    }
}

?>

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Model;
use yii\validators\UniqueValidator;

final class UniqueValidatorComboNotUniqueToMessage extends Model
{
    public function rules(): array
    {
        return [
            [['a1', 'a2'], 'unique', 'targetAttribute' => ['a1', 'a2'], 'comboNotUnique' => 'Taken.'],
            [['a1', 'a2'], UniqueValidator::class, 'targetAttribute' => ['a1', 'a2' => 'a3'], 'comboNotUnique' => 'Taken.'],
            ['a1', 'unique', 'message' => 'Message wins.', 'comboNotUnique' => 'Ignored.'],
            ['a1', 'unique', 'targetAttribute' => 'a2', 'comboNotUnique' => 'Ignored.'],
            ['a1', 'unique', 'targetAttribute' => ['a2'], 'comboNotUnique' => 'Ignored.'],
            ['a1', 'unique', 'targetAttribute' => [], 'comboNotUnique' => 'Ignored.'],
            [['a1', 'a2'], 'yii\validators\UniqueValidator', 'comboNotUnique' => 'Ignored.'],
        ];
    }

    public function validator(): array
    {
        return [
            'class' => '\yii\validators\UniqueValidator',
            'targetAttribute' => ['a1', 'a2'],
            'comboNotUnique' => 'Taken.',
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations\fixture;

use yii\base\Model;
use yii\validators\UniqueValidator;

final class UniqueValidatorComboNotUniqueToMessage extends Model
{
    public function rules(): array
    {
        return [
            [['a1', 'a2'], 'unique', 'targetAttribute' => ['a1', 'a2'], 'message' => 'Taken.'],
            [['a1', 'a2'], UniqueValidator::class, 'targetAttribute' => ['a1', 'a2' => 'a3'], 'message' => 'Taken.'],
            ['a1', 'unique', 'message' => 'Message wins.'],
            ['a1', 'unique', 'targetAttribute' => 'a2'],
            ['a1', 'unique', 'targetAttribute' => ['a2']],
            ['a1', 'unique', 'targetAttribute' => []],
            [['a1', 'a2'], 'yii\validators\UniqueValidator'],
        ];
    }

    public function validator(): array
    {
        return [
            'class' => '\yii\validators\UniqueValidator',
            'targetAttribute' => ['a1', 'a2'],
            'message' => 'Taken.',
        ];
    }
}

?>

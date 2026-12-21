<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2036\fixture;

use yii\base\Component;
use yii\base\Model;

final class BoundStaticInlineValidators extends Model
{
    public $title;

    public function rules()
    {
        return [
            ['title', static function ($attribute): void {
                $this->addError($attribute);
            }],
            ['title', static fn($attribute) => static::class],
            ['title', static fn($attribute) => get_called_class()],
            ['title', static function ($attribute): void {
                static $calls = 0;
                ++$calls;
            }],
            ['title', function ($attribute): void {}],
            ['attributes' => 'title', static fn($attribute) => null],
            ['title', 'when' => static fn($model) => true],
            [static fn($attribute) => null],
        ];
    }

    public function scenarios()
    {
        return [['title', static fn($attribute) => null]];
    }
}

final class RulelessModel extends Model
{
    public function attributeLabels()
    {
        return ['title' => static fn() => 'Title'];
    }
}

final class StaticRulesComponent extends Component
{
    public function rules()
    {
        return [['title', static fn($attribute) => null]];
    }
}

?>

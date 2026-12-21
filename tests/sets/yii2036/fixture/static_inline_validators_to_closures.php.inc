<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2036\fixture;

use yii\base\Model;

final class StaticInlineValidators extends Model
{
    public $title;

    public $body;

    public function rules()
    {
        return [
            ['title', 'required'],
            ['title', static function ($attribute, $params, $validator, $current): void {
                if (!self::isSlug($current)) {
                    $validator->addError(null, $attribute, 'Not a slug.');
                }
            }],
            [['title', 'body'], static fn($attribute) => null, 'skipOnEmpty' => false],
        ];
    }

    private static function isSlug(mixed $value): bool
    {
        return \is_string($value);
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2036\fixture;

use yii\base\Model;

final class StaticInlineValidators extends Model
{
    public $title;

    public $body;

    public function rules()
    {
        return [
            ['title', 'required'],
            ['title', function ($attribute, $params, $validator, $current): void {
                if (!self::isSlug($current)) {
                    $validator->addError(null, $attribute, 'Not a slug.');
                }
            }],
            [['title', 'body'], fn($attribute) => null, 'skipOnEmpty' => false],
        ];
    }

    private static function isSlug(mixed $value): bool
    {
        return \is_string($value);
    }
}

?>

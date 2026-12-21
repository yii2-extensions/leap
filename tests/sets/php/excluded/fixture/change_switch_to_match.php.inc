<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\Model;

final class SubscriptionForm extends Model
{
    public $active;

    public function label(): string
    {
        switch ($this->active) {
            case true:
                return 'active';
            case false:
                return 'inactive';
            default:
                return 'unknown';
        }
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\fixture;

use yii\base\Model;

final class SubscriptionForm extends Model
{
    public $active;

    public function label(): string
    {
        return match ($this->active) {
            true => 'active',
            false => 'inactive',
            default => 'unknown',
        };
    }
}

?>

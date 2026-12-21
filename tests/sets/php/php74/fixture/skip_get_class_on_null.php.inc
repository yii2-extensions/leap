<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\php74\fixture;

use yii\base\Behavior;

final class OwnerClassBehavior extends Behavior
{
    public function ownerClass(): string
    {
        return get_class($this->owner);
    }
}

?>

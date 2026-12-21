<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050\fixture;

use yii\base\BaseObject;
use yii\base\Component;

final class Registry extends Component
{
    public function isLegacy(BaseObject $value): bool
    {
        return $value instanceof \yii\base\Object;
    }
}

?>

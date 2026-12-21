<?php

declare(strict_types=1);

namespace yii\leap\tests\removed\fixture;

use yii\leap\tests\support\stub\StubApplicationComponent;
use yii\leap\tests\support\stub\StubComponent;

final class RemovedMembersOnFrameworkSubclasses
{
    public function run(StubApplicationComponent $component): array
    {
        $component->removedProperty = 'ignored';

        return [
            ['class' => StubApplicationComponent::class, 'removedProperty' => 'ignored', 'keptProperty' => 1],
            StubComponent::REMOVED_CONSTANT,
            $component::REMOVED_CONSTANT,
            $component->removedMethod(),
        ];
    }
}

?>
-----
<?php

declare(strict_types=1);

namespace yii\leap\tests\removed\fixture;

use yii\leap\tests\support\stub\StubApplicationComponent;
use yii\leap\tests\support\stub\StubComponent;

final class RemovedMembersOnFrameworkSubclasses
{
    public function run(StubApplicationComponent $component): array
    {
        return [
            ['class' => StubApplicationComponent::class, 'keptProperty' => 1],
            \yii\leap\tests\support\stub\StubComponent::KEPT_CONSTANT,
            \yii\leap\tests\support\stub\StubComponent::KEPT_CONSTANT,
            $component->keptMethod(),
        ];
    }
}

?>

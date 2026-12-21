<?php

declare(strict_types=1);

namespace yii\leap\tests\removed\fixture;

use yii\leap\tests\support\stub\StubMagicComponent;
use yii\leap\tests\support\stub\StubOverridingComponent;
use yii\leap\tests\support\stub\StubSetterComponent;

final class SkipRemovedMembersHandledBySubclasses
{
    public function run(
        StubMagicComponent $magic,
        StubOverridingComponent $overriding,
        StubSetterComponent $setter,
    ): array {
        $magic->removedProperty = 'handled';
        $setter->removedProperty = 'handled';

        return [
            ['class' => StubMagicComponent::class, 'removedProperty' => 'handled'],
            ['class' => StubSetterComponent::class, 'removedProperty' => 'handled'],
            ['class' => StubOverridingComponent::class, 'removedProperty' => 'own'],
            StubOverridingComponent::REMOVED_CONSTANT,
            $magic->removedMethod(),
            $overriding->removedMethod(),
        ];
    }
}

?>

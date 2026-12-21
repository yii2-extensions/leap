<?php

declare(strict_types=1);

namespace leap\fixture\versions;

use yii\leap\tests\support\stub\StubApplicationComponent;
use yii\leap\tests\support\stub\StubApplicationLegacyComponent;
use yii\leap\tests\support\stub\StubComponent;
use yii\leap\tests\support\stub\StubLegacyComponent;
use yii\leap\tests\support\stub\StubMagicComponent;
use yii\leap\tests\support\stub\StubOverridingComponent;
use yii\leap\tests\support\stub\StubOverridingLegacyComponent;
use yii\leap\tests\support\stub\StubSetterComponent;

final class LegacyMagicComponent extends StubLegacyComponent
{
    public function __call(string $name, array $params): mixed
    {
        return $name;
    }

    public function __set(string $name, mixed $value): void {}
}

final class LegacySetterComponent extends StubLegacyComponent
{
    public function setRemovedProperty(mixed $value): void {}
}

final class ModernOverride extends StubComponent
{
    public function removedMethod(): string
    {
        return 'own';
    }
}

final class LegacyOverride extends StubLegacyComponent
{
    public function removedMethod(): string
    {
        return 'own';
    }
}

final class Modern
{
    public function run(
        StubApplicationComponent $component,
        StubMagicComponent $magic,
        StubOverridingComponent $overriding,
        StubSetterComponent $setter,
    ): array {
        $component->removedMethod();
        $magic->removedMethod();
        $overriding->removedMethod();
        $component->removedProperty = 1;
        $magic->removedProperty = 1;
        $overriding->removedProperty = 1;
        $setter->removedProperty = 1;

        return [
            ['class' => StubApplicationComponent::class, 'removedProperty' => 1],
            ['class' => StubMagicComponent::class, 'removedProperty' => 1],
            ['class' => StubOverridingComponent::class, 'removedProperty' => 1],
            ['class' => StubSetterComponent::class, 'removedProperty' => 1],
        ];
    }
}

final class Legacy
{
    public function run(
        StubApplicationLegacyComponent $component,
        LegacyMagicComponent $magic,
        StubOverridingLegacyComponent $overriding,
        LegacySetterComponent $setter,
    ): array {
        $component->removedMethod();
        $magic->removedMethod();
        $overriding->removedMethod();
        $component->removedProperty = 1;
        $magic->removedProperty = 1;
        $overriding->removedProperty = 1;
        $setter->removedProperty = 1;

        return [
            ['class' => StubApplicationLegacyComponent::class, 'removedProperty' => 1],
            ['class' => LegacyMagicComponent::class, 'removedProperty' => 1],
            ['class' => StubOverridingLegacyComponent::class, 'removedProperty' => 1],
            ['class' => LegacySetterComponent::class, 'removedProperty' => 1],
        ];
    }
}

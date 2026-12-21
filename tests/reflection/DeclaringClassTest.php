<?php

declare(strict_types=1);

namespace yii\leap\tests\reflection;

use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractLazyTestCase;
use yii\leap\reflection\DeclaringClass;
use yii\leap\tests\support\stub\StubApplicationComponent;
use yii\leap\tests\support\stub\StubApplicationLegacyComponent;
use yii\leap\tests\support\stub\StubApplicationPlainComponent;
use yii\leap\tests\support\stub\StubBaseObject;
use yii\leap\tests\support\stub\StubComponent;
use yii\leap\tests\support\stub\StubLegacyComponent;
use yii\leap\tests\support\stub\StubMagicComponent;
use yii\leap\tests\support\stub\StubOverridingComponent;
use yii\leap\tests\support\stub\StubOverridingLegacyComponent;
use yii\leap\tests\support\stub\StubPlainComponent;
use yii\leap\tests\support\stub\StubSetterComponent;
use yii\leap\tests\support\stub\StubUnrelated;

/**
 * Unit tests for the {@see DeclaringClass} checks of removed members, on stub hierarchies shaped like Yii 2.0.x, where
 * the framework class declares the member, and like Yii 22.0, where no class declares it.
 */
final class DeclaringClassTest extends AbstractLazyTestCase
{
    /**
     * @return array<string, array{list<class-string|null>, class-string, bool}>
     */
    public static function provideRemovedConstantCases(): array
    {
        return [
            'absent, application subclass' => [[StubApplicationComponent::class], StubComponent::class, true],
            'absent, framework class itself' => [[StubComponent::class], StubComponent::class, true],
            'absent, redeclared by subclass' => [[StubOverridingComponent::class], StubComponent::class, false],
            'declared by framework class' => [[StubApplicationLegacyComponent::class], StubLegacyComponent::class, true],
            'redeclared on Yii 2.0.x shape' => [
                [StubOverridingLegacyComponent::class],
                StubLegacyComponent::class,
                false,
            ],
            'unrelated class' => [[StubUnrelated::class], StubComponent::class, false],
            'parent of the framework class' => [[StubBaseObject::class], StubComponent::class, false],
        ];
    }

    /**
     * @return array<string, array{list<class-string|null>, class-string, bool}>
     */
    public static function provideRemovedMethodCases(): array
    {
        return [
            'absent, framework magic method' => [[StubApplicationComponent::class], StubComponent::class, true],
            'absent, magic method declared by the framework class' => [
                [StubApplicationComponent::class],
                StubBaseObject::class,
                true,
            ],
            'absent, no magic method' => [[StubApplicationPlainComponent::class], StubPlainComponent::class, true],
            'absent, application magic method' => [[StubMagicComponent::class], StubComponent::class, false],
            'absent, declared by subclass' => [[StubOverridingComponent::class], StubComponent::class, false],
            'declared by framework class' => [[StubApplicationLegacyComponent::class], StubLegacyComponent::class, true],
            'redeclared on Yii 2.0.x shape' => [
                [StubOverridingLegacyComponent::class],
                StubLegacyComponent::class,
                false,
            ],
            'nullable receiver' => [[StubApplicationComponent::class, null], StubComponent::class, true],
            'union with a disqualified class' => [
                [StubApplicationComponent::class, StubMagicComponent::class],
                StubComponent::class,
                false,
            ],
            'unrelated class' => [[StubUnrelated::class], StubComponent::class, false],
            'parent of the framework class' => [[StubBaseObject::class], StubComponent::class, false],
            'no class' => [[], StubComponent::class, false],
        ];
    }

    /**
     * @return array<string, array{list<class-string|null>, class-string, bool}>
     */
    public static function provideRemovedPropertyCases(): array
    {
        return [
            'absent, framework magic method' => [[StubApplicationComponent::class], StubComponent::class, true],
            'absent, no magic method' => [[StubApplicationPlainComponent::class], StubPlainComponent::class, true],
            'absent, application magic method' => [[StubMagicComponent::class], StubComponent::class, false],
            'absent, application setter' => [[StubSetterComponent::class], StubComponent::class, false],
            'absent, declared by subclass' => [[StubOverridingComponent::class], StubComponent::class, false],
            'declared by framework class' => [[StubApplicationLegacyComponent::class], StubLegacyComponent::class, true],
            'redeclared on Yii 2.0.x shape' => [
                [StubOverridingLegacyComponent::class],
                StubLegacyComponent::class,
                false,
            ],
            'unrelated class' => [[StubUnrelated::class], StubComponent::class, false],
            'parent of the framework class' => [[StubBaseObject::class], StubComponent::class, false],
        ];
    }

    /**
     * @param list<class-string|null> $classes
     * @param class-string $frameworkClass
     */
    #[DataProvider('provideRemovedConstantCases')]
    public function testRemovedConstantQualifies(array $classes, string $frameworkClass, bool $expected): void
    {
        self::assertSame(
            $expected,
            DeclaringClass::ofRemovedConstant($this->createType($classes), 'REMOVED_CONSTANT', $frameworkClass),
            'Qualification must match the declaring class.',
        );
    }

    /**
     * @param list<class-string|null> $classes
     * @param class-string $frameworkClass
     */
    #[DataProvider('provideRemovedMethodCases')]
    public function testRemovedMethodQualifies(array $classes, string $frameworkClass, bool $expected): void
    {
        self::assertSame(
            $expected,
            DeclaringClass::ofRemovedMethod($this->createType($classes), 'removedMethod', $frameworkClass),
            'Qualification must match the declaring class.',
        );
    }

    public function testRemovedMethodQualifiesForASingleClass(): void
    {
        $reflectionProvider = $this->make(ReflectionProvider::class);

        self::assertTrue(
            DeclaringClass::inheritsRemovedMethod(
                $reflectionProvider->getClass(StubApplicationLegacyComponent::class),
                'removedMethod',
                StubLegacyComponent::class,
            ),
            'Subclass must reach the framework declaration.',
        );
        self::assertFalse(
            DeclaringClass::inheritsRemovedMethod(
                $reflectionProvider->getClass(StubMagicComponent::class),
                'removedMethod',
                StubComponent::class,
            ),
            'Own __call() must disqualify the subclass.',
        );
    }

    /**
     * @param list<class-string|null> $classes
     * @param class-string $frameworkClass
     */
    #[DataProvider('provideRemovedPropertyCases')]
    public function testRemovedPropertyQualifies(array $classes, string $frameworkClass, bool $expected): void
    {
        self::assertSame(
            $expected,
            DeclaringClass::ofRemovedProperty($this->createType($classes), 'removedProperty', $frameworkClass),
            'Qualification must match the declaring class.',
        );
    }

    /**
     * Returns the union of the object types of `$classes`, where `null` adds `null`, or `string` without a class.
     *
     * @param list<class-string|null> $classes
     */
    private function createType(array $classes): Type
    {
        $reflectionProvider = $this->make(ReflectionProvider::class);
        $types = [];

        foreach ($classes as $class) {
            $types[] = $class === null
                ? new NullType()
                : new ObjectType($class, null, $reflectionProvider->getClass($class));
        }

        return $types === [] ? new StringType() : TypeCombinator::union(...$types);
    }
}

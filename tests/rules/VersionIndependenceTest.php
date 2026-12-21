<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\ConfigurationRule;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\MemberDeclarationRule;
use yii\leap\rules\MethodCallRule;
use yii\leap\rules\PropertyAccessRule;
use yii\leap\tests\support\DetectionRuleTestCase;
use yii\leap\tests\support\stub\StubComponent;
use yii\leap\tests\support\stub\StubLegacyComponent;

use function sprintf;

/**
 * Unit tests for the detection rules on the stub hierarchies shaped like Yii 2.0.x, where the framework class declares
 * the removed members, and like Yii 22.0, where no class declares them: the same code gives the same findings.
 *
 * @extends DetectionRuleTestCase<ConfigurationRule|MemberDeclarationRule|MethodCallRule|PropertyAccessRule>
 */
#[RunTestsInSeparateProcesses]
final class VersionIndependenceTest extends DetectionRuleTestCase
{
    /**
     * Rule under test.
     *
     * @var class-string<ConfigurationRule|MemberDeclarationRule|MethodCallRule|PropertyAccessRule>
     */
    private string $rule = MethodCallRule::class;

    /**
     * @return array<string, array{class-string<ConfigurationRule|MemberDeclarationRule|MethodCallRule|PropertyAccessRule>, list<array{int, string}>}>
     */
    public static function provideRules(): array
    {
        return [
            'method calls' => [
                MethodCallRule::class,
                [
                    [55, 'Call to %s::removedMethod()'],
                    [80, 'Call to %s::removedMethod()'],
                ],
            ],
            'property assignments' => [
                PropertyAccessRule::class,
                [
                    [58, 'Assignment to %s::$removedProperty'],
                    [83, 'Assignment to %s::$removedProperty'],
                ],
            ],
            'configurations' => [
                ConfigurationRule::class,
                [
                    [64, "Option 'removedProperty' of %s"],
                    [89, "Option 'removedProperty' of %s"],
                ],
            ],
            'declarations' => [
                MemberDeclarationRule::class,
                [
                    [33, 'Method leap\fixture\versions\ModernOverride::removedMethod()'],
                    [41, 'Method leap\fixture\versions\LegacyOverride::removedMethod()'],
                ],
            ],
        ];
    }

    /**
     * @param class-string<ConfigurationRule|MemberDeclarationRule|MethodCallRule|PropertyAccessRule> $rule
     * @param list<array{int, string}> $subjects Line and subject format of the 22.0-shaped finding, then of the
     * 2.0.x-shaped one.
     */
    #[DataProvider('provideRules')]
    public function testReportTheSameFindingsOnBothShapes(string $rule, array $subjects): void
    {
        $this->rule = $rule;
        $this->useRegistry([...self::detections(StubComponent::class), ...self::detections(StubLegacyComponent::class)]);

        $expected = [];

        foreach ($subjects as $index => [$line, $subject]) {
            $class = $index === 0 ? StubComponent::class : StubLegacyComponent::class;
            $identifier = $rule === MethodCallRule::class || $rule === MemberDeclarationRule::class
                ? 'leap.removedMethod'
                : 'leap.removedProperty';
            $expected[] = [$line, $identifier, sprintf($subject, $class) . ': removed in Yii 22.0.', 'Remove it.'];
        }

        $this->assertFindings(__DIR__ . '/data/fixtures/version_independence.php.inc', $expected);
    }

    protected function getRule(): Rule
    {
        return new ($this->rule)($this->registry(), self::createReflectionProvider());
    }

    /**
     * @return list<Detection>
     */
    private static function detections(string $class): array
    {
        return [
            new Detection(
                id: 'T01',
                class: $class,
                member: 'removedMethod',
                contexts: [Context::Call, Context::MethodDeclaration],
                release: '22.0',
                change: Change::RemovedMethod,
                message: 'removed in Yii 22.0.',
                tip: 'Remove it.',
            ),
            new Detection(
                id: 'T02',
                class: $class,
                member: 'removedProperty',
                contexts: [Context::Assign, Context::ClassConfig],
                release: '22.0',
                change: Change::RemovedProperty,
                message: 'removed in Yii 22.0.',
                tip: 'Remove it.',
            ),
        ];
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\ClassReferenceRule;
use yii\leap\rules\ConfigurationRule;
use yii\leap\rules\MemberDeclarationRule;
use yii\leap\rules\MethodCallRule;
use yii\leap\rules\ParentLinks;
use yii\leap\rules\PropertyAccessRule;
use yii\leap\rules\Registry;
use yii\leap\rules\StringLiteralRule;
use yii\leap\tests\support\DetectionRuleTestCase;

use function array_map;
use function dirname;
use function is_object;

/**
 * Unit tests for the PHPStan configuration `extension.neon` that enables the detection rules.
 */
#[RunTestsInSeparateProcesses]
final class ExtensionConfigurationTest extends PHPStanTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        return [dirname(__DIR__, 2) . '/extension.neon'];
    }

    /**
     * Keeps the global PHPStan state of the parent process, as {@see DetectionRuleTestCase::tearDownAfterClass()}.
     */
    public static function tearDownAfterClass(): void {}

    public function testRegisterTheRulesTheVisitorAndTheDefaultParameters(): void
    {
        $container = self::getContainer();

        $rules = array_map(
            static fn(mixed $rule): string => is_object($rule) ? $rule::class : '',
            $container->getServicesByTag('phpstan.rules.rule'),
        );

        foreach (
            [
                ClassReferenceRule::class,
                ConfigurationRule::class,
                MemberDeclarationRule::class,
                MethodCallRule::class,
                PropertyAccessRule::class,
                StringLiteralRule::class,
            ] as $rule
        ) {
            self::assertContains($rule, $rules, 'Every detection rule must be registered.');
        }
        self::assertContains(
            ParentLinks::class,
            array_map(
                static fn(mixed $visitor): string => is_object($visitor) ? $visitor::class : '',
                $container->getServicesByTag('phpstan.parser.richParserNodeVisitor'),
            ),
            'Parent links must run in the parser.',
        );
        self::assertNull(
            $container->getByType(Registry::class)->componentClass('cache'),
            'Registry service must assume no component class by default.',
        );
        self::assertSame(
            ['targetYii' => '2.0.56', 'currentYii' => null, 'componentClasses' => []],
            $container->getParameter('leap'),
            'Defaults: newest released Yii 2.0.x, no current version, no component assumption.',
        );
    }
}

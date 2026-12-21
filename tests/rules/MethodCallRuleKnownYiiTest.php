<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\MethodCallRule;
use yii\leap\tests\support\DetectionRuleTestCase;
use yii\leap\tests\support\FixtureClassLocator;

use function dirname;

/**
 * Unit tests for {@see MethodCallRule} in a project that declares the class `Yii`.
 *
 * @extends DetectionRuleTestCase<MethodCallRule>
 */
#[RunTestsInSeparateProcesses]
final class MethodCallRuleKnownYiiTest extends DetectionRuleTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        return [dirname(__DIR__) . '/support/detection-known-yii-test.neon'];
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        FixtureClassLocator::register(__DIR__ . '/data/yii');
    }

    public static function tearDownAfterClass(): void
    {
        FixtureClassLocator::unregister(__DIR__ . '/data/yii');
    }

    public function testResolveAKnownYiiClassThroughItsOwnDeclaration(): void
    {
        $this->useRegistry(
            [
                new Detection(
                    id: 'T01',
                    class: 'yii\BaseYii',
                    member: 'trace',
                    contexts: [Context::StaticCall],
                    release: '2.0.14',
                    change: Change::RemovedMethod,
                    message: 'removed in Yii 22.0.',
                    tip: 'Call Yii::debug().',
                ),
            ],
        );

        $this->assertFindings(
            __DIR__ . '/data/yii/known_yii.php.inc',
            [[15, 'leap.removedMethod', 'Call to yii\BaseYii::trace(): removed in Yii 22.0.', 'Call Yii::debug().']],
        );
    }

    protected function getRule(): Rule
    {
        return new MethodCallRule($this->registry(), self::createReflectionProvider());
    }
}

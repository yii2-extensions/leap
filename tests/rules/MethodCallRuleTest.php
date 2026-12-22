<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\condition\ArgumentCount;
use yii\leap\rules\condition\ArgumentIn;
use yii\leap\rules\condition\ArgumentMatches;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\MethodCallRule;
use yii\leap\tests\support\DetectionRuleTestCase;

/**
 * Unit tests for {@see MethodCallRule}.
 *
 * @extends DetectionRuleTestCase<MethodCallRule>
 */
#[RunTestsInSeparateProcesses]
final class MethodCallRuleTest extends DetectionRuleTestCase
{
    public function testReportCallablesOnlyWithAKnownMethodName(): void
    {
        $this->useRegistry(self::detections());

        $this->assertFindings(
            __DIR__ . '/data/fixtures/method_callables_dynamic.php.inc',
            [
                [15, 'leap.removedMethod', 'Callable yii\caching\Cache::mget(): alias removed in Yii 22.0.', 'Call multiGet().'],
            ],
        );
    }
    public function testReportCallsCallablesAndComparisonsOfTheFrameworkMethod(): void
    {
        $this->useRegistry(self::detections());

        $this->assertFindings(
            __DIR__ . '/data/fixtures/method_calls.php.inc',
            [
                [17, 'leap.removedMethod', 'Call to yii\caching\Cache::mget(): alias removed in Yii 22.0.', 'Call multiGet().'],
                [43, 'leap.removedMethod', 'Call to yii\caching\Cache::mget(): alias removed in Yii 22.0.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code."],
                [44, 'leap.removedMethod', 'Call to yii\caching\Cache::mget(): alias removed in Yii 22.0.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code."],
                [45, 'leap.removedMethod', 'Call to yii\caching\Cache::mget(): alias removed in Yii 22.0.', 'Call multiGet().'],
                [51, 'leap.removedMethod', 'Call to yii\BaseYii::trace(): removed in Yii 22.0.', 'Call Yii::debug().'],
                [54, 'leap.removedMethod', 'Callable yii\BaseYii::trace(): removed in Yii 22.0.', 'Call Yii::debug().'],
                [55, 'leap.removedMethod', 'Callable yii\BaseYii::trace(): removed in Yii 22.0.', 'Call Yii::debug().'],
                [56, 'leap.removedMethod', 'Callable yii\BaseYii::trace(): removed in Yii 22.0.', 'Call Yii::debug().'],
                [57, 'leap.removedMethod', 'Callable yii\caching\Cache::mget(): alias removed in Yii 22.0.', 'Call multiGet().'],
                [64, 'leap.changedBehavior', 'Call to yii\caching\Cache::multiSet(): default duration changed in Yii 2.0.44.', 'Pass 0.'],
                [66, 'leap.changedBehavior', 'Call to yii\web\View::registerJs(): no jQuery in Yii 22.0.', 'Register jQuery.'],
                [68, 'leap.changedBehavior', 'Call to yii\web\View::registerJs(): no jQuery in Yii 22.0.', 'Register jQuery.'],
                [71, 'leap.changedBehavior', 'Strict comparison of yii\db\Exception::getCode() with an integer: string code since Yii 2.0.37.', 'Compare with a string.'],
                [75, 'leap.changedBehavior', 'Strict comparison of yii\db\Exception::getCode() with an integer: string code since Yii 2.0.37.', 'Compare with a string.'],
                [95, 'leap.removedMethod', 'Call to yii\caching\Cache::mget(): alias removed in Yii 22.0.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code."],
                [96, 'leap.removedMethod', 'Call to yii\caching\Cache::mget(): alias removed in Yii 22.0.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code."],
                [107, 'leap.changedBehavior', 'Strict comparison of yii\db\Exception::getCode() with an integer: string code since Yii 2.0.37.', 'Compare with a string.'],
            ],
        );
    }

    public function testReportComponentsOnlyWithTheAssumedClassAndWithoutSetTip(): void
    {
        $this->useRegistry(
            [
                new Detection(
                    id: 'T07',
                    class: 'yii\caching\Cache',
                    member: 'mset',
                    contexts: [Context::Call],
                    release: '2.0.14',
                    change: Change::RemovedMethod,
                    message: 'alias removed in Yii 22.0.',
                    tip: 'Call multiSet().',
                    set: 'YII_2_0_14',
                ),
            ],
            componentClasses: ['cache' => 'yii\caching\Cache', 'request' => 'yii\caching\Cache'],
        );

        $this->assertFindings(
            __DIR__ . '/data/fixtures/method_components.php.inc',
            [
                [16, 'leap.removedMethod', 'Call to yii\caching\Cache::mset(): alias removed in Yii 22.0.', 'Call multiSet().'],
                [17, 'leap.removedMethod', 'Call to yii\caching\Cache::mset(): alias removed in Yii 22.0.', 'Call multiSet().'],
                [18, 'leap.removedMethod', 'Call to yii\caching\Cache::mset(): alias removed in Yii 22.0.', 'Call multiSet().'],
                [19, 'leap.removedMethod', 'Call to yii\caching\Cache::mset(): alias removed in Yii 22.0.', 'Call multiSet().'],
                [29, 'leap.removedMethod', 'Call to yii\caching\Cache::mset(): alias removed in Yii 22.0.', 'Call multiSet().'],
            ],
        );
    }

    public function testReportNothingWhenTheTargetIsBelowTheRelease(): void
    {
        $this->useRegistry(self::detections(), '2.0.13');

        $this->assertFindings(__DIR__ . '/data/fixtures/method_calls.php.inc', []);
    }

    public function testReportNothingWithoutComponentAssumption(): void
    {
        $this->useRegistry(
            [
                new Detection(
                    id: 'T07',
                    class: 'yii\caching\Cache',
                    member: 'mset',
                    contexts: [Context::Call],
                    release: '2.0.14',
                    change: Change::RemovedMethod,
                    message: 'alias removed in Yii 22.0.',
                    tip: 'Call multiSet().',
                ),
            ],
        );

        $this->assertFindings(__DIR__ . '/data/fixtures/method_components.php.inc', []);
    }

    public function testReportStaticCallsOnExpressions(): void
    {
        $this->useRegistry(self::detections());

        $this->assertFindings(
            __DIR__ . '/data/fixtures/method_calls_static_expressions.php.inc',
            [
                [16, 'leap.removedMethod', 'Call to yii\caching\Cache::mget(): alias removed in Yii 22.0.', 'Call multiGet().'],
                [17, 'leap.removedMethod', 'Call to yii\BaseYii::trace(): removed in Yii 22.0.', 'Call Yii::debug().'],
            ],
        );
    }

    public function testUseTheManualTipWhenASetConditionFails(): void
    {
        $this->useRegistry(
            [
                new Detection(
                    id: 'T08',
                    class: 'yii\caching\Cache',
                    member: 'multiSet',
                    contexts: [Context::Call],
                    release: '2.0.14',
                    change: Change::ChangedBehavior,
                    message: 'changed in Yii 2.0.44.',
                    tip: 'Pass 0.',
                    declaredBy: 'yii\caching\Cache',
                    set: 'YII_2_0_14',
                    setConditions: [new ArgumentCount(2)],
                ),
            ],
        );

        $set = "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code.";

        $this->assertFindings(
            __DIR__ . '/data/fixtures/method_calls.php.inc',
            [
                [64, 'leap.changedBehavior', 'Call to yii\caching\Cache::multiSet(): changed in Yii 2.0.44.', 'Pass 0.'],
                [65, 'leap.changedBehavior', 'Call to yii\caching\Cache::multiSet(): changed in Yii 2.0.44.', $set],
            ],
        );
    }

    protected function getRule(): Rule
    {
        return new MethodCallRule($this->registry(), self::createReflectionProvider());
    }

    /**
     * @return list<Detection>
     */
    private static function detections(): array
    {
        return [
            new Detection(
                id: 'T01',
                class: 'yii\caching\Cache',
                member: 'mget',
                contexts: [Context::Call],
                release: '2.0.14',
                change: Change::RemovedMethod,
                message: 'alias removed in Yii 22.0.',
                tip: 'Call multiGet().',
                receiver: 'yii\caching\CacheInterface',
                set: 'YII_2_0_14',
            ),
            new Detection(
                id: 'T02',
                class: 'yii\caching\Cache',
                member: 'mget',
                contexts: [Context::NullsafeCall, Context::StaticCall, Context::Callable],
                release: '2.0.14',
                change: Change::RemovedMethod,
                message: 'alias removed in Yii 22.0.',
                tip: 'Call multiGet().',
            ),
            new Detection(
                id: 'T03',
                class: 'yii\BaseYii',
                member: 'trace',
                contexts: [Context::StaticCall, Context::Callable],
                release: '2.0.14',
                change: Change::RemovedMethod,
                message: 'removed in Yii 22.0.',
                tip: 'Call Yii::debug().',
            ),
            new Detection(
                id: 'T04',
                class: 'yii\caching\Cache',
                member: 'multiSet',
                contexts: [Context::Call],
                release: '2.0.44',
                change: Change::ChangedBehavior,
                message: 'default duration changed in Yii 2.0.44.',
                tip: 'Pass 0.',
                conditions: [new ArgumentCount(1)],
                declaredBy: 'yii\caching\Cache',
            ),
            new Detection(
                id: 'T05',
                class: 'yii\web\View',
                member: 'registerJs',
                contexts: [Context::Call],
                release: '22.0',
                change: Change::ChangedBehavior,
                message: 'no jQuery in Yii 22.0.',
                tip: 'Register jQuery.',
                conditions: [new ArgumentMatches(0, '/\$\(/'), new ArgumentIn(1, [4, 5], true)],
                declaredBy: 'yii\web\View',
            ),
            new Detection(
                id: 'T06',
                class: 'yii\db\Exception',
                member: 'getCode',
                contexts: [Context::IntegerComparison],
                release: '2.0.37',
                change: Change::ChangedBehavior,
                message: 'string code since Yii 2.0.37.',
                tip: 'Compare with a string.',
                declaredBy: 'Exception',
            ),
        ];
    }
}

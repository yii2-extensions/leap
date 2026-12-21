<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\condition\ArgumentContains;
use yii\leap\rules\condition\ArgumentCount;
use yii\leap\rules\condition\ArgumentIn;
use yii\leap\rules\condition\ArgumentMatches;
use yii\leap\rules\condition\ArgumentNotArray;
use yii\leap\rules\condition\ArgumentStaticClosure;
use yii\leap\rules\condition\CallCondition;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\MethodCallRule;
use yii\leap\tests\support\DetectionRuleTestCase;

/**
 * Unit tests for the call conditions of the detection registry, checked through {@see MethodCallRule}.
 *
 * @extends DetectionRuleTestCase<MethodCallRule>
 */
#[RunTestsInSeparateProcesses]
final class CallConditionTest extends DetectionRuleTestCase
{
    public function testMatchOnlyTheArgumentsThatTheConditionsDescribe(): void
    {
        $this->useRegistry(
            [
                self::probe('count', new ArgumentCount(1), [Context::Call, Context::Callable]),
                self::probe('count', new ArgumentCount(1), message: 'also matched in Yii 2.0.14.'),
                new Detection(
                    id: 'T02',
                    class: 'leap\fixture\conditions\Probe',
                    member: 'missing',
                    contexts: [Context::Call],
                    release: '2.0.14',
                    change: Change::ChangedBehavior,
                    message: 'matched in Yii 2.0.14.',
                    tip: 'Review the call.',
                    declaredBy: 'leap\fixture\conditions\Probe',
                ),
                self::probe('in', new ArgumentIn(0, [4, 5], true)),
                self::probe('matches', new ArgumentMatches(0, '/\..*\./')),
                self::probe('contains', new ArgumentContains(1, '/\..*\./')),
                self::probe('notArray', new ArgumentNotArray(0)),
                self::probe('closure', new ArgumentStaticClosure(1)),
            ],
        );

        $this->assertFindings(
            __DIR__ . '/data/fixtures/call_conditions.php.inc',
            [
                [43, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::count(): matched in Yii 2.0.14.', 'Review the call.'],
                [43, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::count(): also matched in Yii 2.0.14.', 'Review the call.'],
                [49, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::in(): matched in Yii 2.0.14.', 'Review the call.'],
                [50, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::in(): matched in Yii 2.0.14.', 'Review the call.'],
                [51, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::in(): matched in Yii 2.0.14.', 'Review the call.'],
                [52, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::in(): matched in Yii 2.0.14.', 'Review the call.'],
                [57, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::matches(): matched in Yii 2.0.14.', 'Review the call.'],
                [64, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::contains(): matched in Yii 2.0.14.', 'Review the call.'],
                [65, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::contains(): matched in Yii 2.0.14.', 'Review the call.'],
                [71, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::notArray(): matched in Yii 2.0.14.', 'Review the call.'],
                [76, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::closure(): matched in Yii 2.0.14.', 'Review the call.'],
                [77, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::closure(): matched in Yii 2.0.14.', 'Review the call.'],
                [103, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::contains(): matched in Yii 2.0.14.', 'Review the call.'],
                [104, 'leap.changedBehavior', 'Call to leap\\fixture\\conditions\\Probe::contains(): matched in Yii 2.0.14.', 'Review the call.'],
            ],
        );
    }

    protected function getRule(): Rule
    {
        return new MethodCallRule($this->registry(), self::createReflectionProvider());
    }

    /**
     * @param non-empty-list<Context> $contexts
     */
    private static function probe(
        string $method,
        CallCondition $condition,
        array $contexts = [Context::Call],
        string $message = 'matched in Yii 2.0.14.',
    ): Detection {
        return new Detection(
            id: 'T01',
            class: 'leap\fixture\conditions\Probe',
            member: $method,
            contexts: $contexts,
            release: '2.0.14',
            change: Change::ChangedBehavior,
            message: $message,
            tip: 'Review the call.',
            conditions: [$condition],
            declaredBy: 'leap\fixture\conditions\Probe',
        );
    }
}

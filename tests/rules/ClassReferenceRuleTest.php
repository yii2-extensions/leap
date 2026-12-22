<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\ClassReferenceRule;
use yii\leap\rules\condition\OptionArrayCount;
use yii\leap\rules\condition\OptionCondition;
use yii\leap\rules\condition\OtherOption;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\tests\support\DetectionRuleTestCase;

/**
 * Unit tests for {@see ClassReferenceRule}.
 *
 * @extends DetectionRuleTestCase<ClassReferenceRule>
 */
#[RunTestsInSeparateProcesses]
final class ClassReferenceRuleTest extends DetectionRuleTestCase
{
    public function testReportEveryClassOfGroupImportsAndDnfTypes(): void
    {
        $this->useRegistry(
            [
                self::detection('T01', 'removed in Yii 2.0.54.'),
                self::detection('T02', 'also removed in Yii 2.0.54.'),
            ],
        );

        $this->assertFindings(
            __DIR__ . '/data/fixtures/class_imports.php.inc',
            [
                [7, 'leap.removedClass', 'Reference to yii\caching\XCache (use import): removed in Yii 2.0.54.', 'Use another cache.'],
                [7, 'leap.removedClass', 'Reference to yii\caching\XCache (use import): also removed in Yii 2.0.54.', 'Use another cache.'],
                [13, 'leap.removedClass', 'Reference to yii\caching\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [13, 'leap.removedClass', 'Reference to yii\caching\XCache (type declaration): also removed in Yii 2.0.54.', 'Use another cache.'],
            ],
        );
    }

    public function testReportOnlyReferencesThatMeetTheConditions(): void
    {
        $this->useRegistry(
            [
                // a class reference has no option of its own, so a condition on its items never holds.
                self::conditional('needs items.', new OptionArrayCount(0)),
                self::conditional('needs the option.', new OtherOption('useApcu', [true], true)),
            ],
        );

        $this->assertFindings(
            __DIR__ . '/data/fixtures/class_references.php.inc',
            [
                [42, 'leap.removedClass', 'Reference to yii\caching\XCache (new): needs the option.', 'Use another cache.'],
                [45, 'leap.removedClass', 'Reference to yii\caching\XCache (new): needs the option.', 'Use another cache.'],
            ],
        );
    }

    public function testReportReferencesToTheClassInEveryContext(): void
    {
        $this->useRegistry(
            [
                new Detection(
                    id: 'T01',
                    class: 'yii\caching\XCache',
                    member: '',
                    contexts: [
                        Context::Extends,
                        Context::Implements,
                        Context::Instanceof,
                        Context::Catch,
                        Context::Type,
                        Context::ClassConstant,
                        Context::StaticAccess,
                        Context::ClassString,
                        Context::Import,
                    ],
                    release: '2.0.14',
                    change: Change::RemovedClass,
                    message: 'removed in Yii 2.0.54.',
                    tip: 'Use another cache.',
                ),
                new Detection(
                    id: 'T02',
                    class: 'yii\caching\XCache',
                    member: '',
                    contexts: [Context::New, Context::ClassItem],
                    release: '2.0.14',
                    change: Change::RemovedClass,
                    message: 'removed in Yii 2.0.54.',
                    tip: 'Configure another cache.',
                    set: 'YII_22',
                    setConditions: [new OtherOption('useApcu', [true], true)],
                ),
            ],
        );

        $set = "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_22 rewrites this code.";

        $this->assertFindings(
            __DIR__ . '/data/fixtures/class_references.php.inc',
            [
                [7, 'leap.removedClass', 'Reference to yii\\caching\\XCache (use import): removed in Yii 2.0.54.', 'Use another cache.'],
                [8, 'leap.removedClass', 'Reference to yii\\caching\\XCache (use import): removed in Yii 2.0.54.', 'Use another cache.'],
                [9, 'leap.removedClass', 'Reference to yii\\caching\\XCache (use import): removed in Yii 2.0.54.', 'Use another cache.'],
                [13, 'leap.removedClass', 'Reference to yii\\caching\\XCache (extends): removed in Yii 2.0.54.', 'Use another cache.'],
                [13, 'leap.removedClass', 'Reference to yii\\caching\\XCache (implements): removed in Yii 2.0.54.', 'Use another cache.'],
                [21, 'leap.removedClass', 'Reference to yii\\caching\\XCache (extends): removed in Yii 2.0.54.', 'Use another cache.'],
                [23, 'leap.removedClass', 'Reference to yii\\caching\\XCache (implements): removed in Yii 2.0.54.', 'Use another cache.'],
                [32, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [34, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [36, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [40, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [40, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [40, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [42, 'leap.removedClass', 'Reference to yii\\caching\\XCache (new): removed in Yii 2.0.54.', $set],
                [43, 'leap.removedClass', 'Reference to yii\\caching\\XCache (new): removed in Yii 2.0.54.', 'Configure another cache.'],
                [44, 'leap.removedClass', 'Reference to yii\\caching\\XCache (new): removed in Yii 2.0.54.', 'Configure another cache.'],
                [45, 'leap.removedClass', 'Reference to yii\\caching\\XCache (new): removed in Yii 2.0.54.', $set],
                [47, 'leap.removedClass', 'Reference to yii\\caching\\XCache (extends): removed in Yii 2.0.54.', 'Use another cache.'],
                [49, 'leap.removedClass', 'Reference to yii\\caching\\XCache (instanceof): removed in Yii 2.0.54.', 'Use another cache.'],
                [54, 'leap.removedClass', 'Reference to yii\\caching\\XCache (catch): removed in Yii 2.0.54.', 'Use another cache.'],
                [57, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [57, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
                [61, 'leap.removedClass', 'Reference to yii\\caching\\XCache (::class): removed in Yii 2.0.54.', 'Use another cache.'],
                [62, 'leap.removedClass', 'Reference to yii\\caching\\XCache (static access): removed in Yii 2.0.54.', 'Use another cache.'],
                [63, 'leap.removedClass', 'Reference to yii\\caching\\XCache (static access): removed in Yii 2.0.54.', 'Use another cache.'],
                [64, 'leap.removedClass', 'Reference to yii\\caching\\XCache (static access): removed in Yii 2.0.54.', 'Use another cache.'],
                [67, 'leap.removedClass', 'Reference to yii\\caching\\XCache (class name string): removed in Yii 2.0.54.', 'Use another cache.'],
                [68, 'leap.removedClass', 'Reference to yii\\caching\\XCache (class name string): removed in Yii 2.0.54.', 'Use another cache.'],
                [70, 'leap.removedClass', 'Reference to yii\\caching\\XCache (class item): removed in Yii 2.0.54.', $set],
                [71, 'leap.removedClass', 'Reference to yii\\caching\\XCache (class item): removed in Yii 2.0.54.', 'Configure another cache.'],
                [72, 'leap.removedClass', 'Reference to yii\\caching\\XCache (class item): removed in Yii 2.0.54.', 'Configure another cache.'],
                [73, 'leap.removedClass', 'Reference to yii\\caching\\XCache (::class): removed in Yii 2.0.54.', 'Use another cache.'],
                [75, 'leap.removedClass', 'Reference to yii\\caching\\XCache (::class): removed in Yii 2.0.54.', 'Use another cache.'],
                [82, 'leap.removedClass', 'Reference to yii\\caching\\XCache (type declaration): removed in Yii 2.0.54.', 'Use another cache.'],
            ],
        );
    }

    protected function getRule(): Rule
    {
        return new ClassReferenceRule($this->registry(), self::createReflectionProvider());
    }

    private static function conditional(string $message, OptionCondition $condition): Detection
    {
        return new Detection(
            id: 'T03',
            class: 'yii\caching\XCache',
            member: '',
            contexts: [Context::New],
            release: '2.0.14',
            change: Change::RemovedClass,
            message: $message,
            tip: 'Use another cache.',
            conditions: [$condition],
        );
    }

    private static function detection(string $id, string $message): Detection
    {
        return new Detection(
            id: $id,
            class: 'yii\caching\XCache',
            member: '',
            contexts: [Context::Import, Context::Type],
            release: '2.0.14',
            change: Change::RemovedClass,
            message: $message,
            tip: 'Use another cache.',
        );
    }
}

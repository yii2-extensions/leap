<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\PropertyAccessRule;
use yii\leap\tests\support\DetectionRuleTestCase;

/**
 * Unit tests for {@see PropertyAccessRule}.
 *
 * @extends DetectionRuleTestCase<PropertyAccessRule>
 */
#[RunTestsInSeparateProcesses]
final class PropertyAccessRuleTest extends DetectionRuleTestCase
{
    public function testReportFetchesAndAssignmentsOfTheFrameworkProperty(): void
    {
        $this->useRegistry(self::detections(), componentClasses: ['view' => 'yii\web\View']);

        $set = "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code.";

        $this->assertFindings(
            __DIR__ . '/data/fixtures/property_access.php.inc',
            [
                [57, 'leap.removedProperty', 'Access to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [58, 'leap.removedProperty', 'Assignment to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [59, 'leap.removedProperty', 'Assignment to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [60, 'leap.removedProperty', 'Assignment to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [61, 'leap.removedProperty', 'Assignment to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [62, 'leap.removedProperty', 'Assignment to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [63, 'leap.removedProperty', 'Access to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [64, 'leap.removedProperty', 'Access to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [65, 'leap.removedProperty', 'Access to yii\\base\\View::$cacheStack: removed in Yii 22.0.', $set],
                [70, 'leap.removedProperty', 'Assignment to yii\\db\\QueryBuilder::$conditionBuilders: unused since Yii 2.0.14.', 'Use setExpressionBuilders().'],
                [71, 'leap.changedBehavior', 'Access to yii\\db\\Query::$select: normalized since Yii 2.0.21.', 'Read by alias.'],
                [71, 'leap.changedBehavior', 'Access to yii\\db\\ActiveQuery::$select: normalized for Active Record since Yii 2.0.21.', 'Read by alias.'],
                [95, 'leap.changedBehavior', 'Access to yii\\db\\Query::$select: normalized since Yii 2.0.21.', 'Read by alias.'],
                [95, 'leap.changedBehavior', 'Access to yii\\db\\Query::$select: normalized since Yii 2.0.21.', 'Read by alias.'],
                [95, 'leap.changedBehavior', 'Access to yii\\db\\ActiveQuery::$select: normalized for Active Record since Yii 2.0.21.', 'Read by alias.'],
                [75, 'leap.removedProperty', 'Access to yii\\BaseYii::$classMap: removed in Yii 22.0.', 'Use Composer.'],
                [76, 'leap.removedProperty', 'Assignment to yii\\BaseYii::$classMap: removed in Yii 22.0.', 'Use Composer.'],
                [77, 'leap.removedProperty', 'Access to yii\\BaseYii::$classMap: removed in Yii 22.0.', 'Use Composer.'],
                [79, 'leap.removedProperty', 'Assignment to yii\\base\\View::$cacheStack: removed in Yii 22.0.', 'Use getDynamicContents().'],
                [108, 'leap.changedBehavior', 'Access to yii\\db\\ActiveQuery::$select: normalized for Active Record since Yii 2.0.21.', 'Read by alias.'],
                [108, 'leap.changedBehavior', 'Access to yii\\db\\Query::$select: normalized since Yii 2.0.21.', 'Read by alias.'],
                [109, 'leap.changedBehavior', 'Access to yii\\db\\ActiveQuery::$select: normalized for Active Record since Yii 2.0.21.', 'Read by alias.'],
                [109, 'leap.changedBehavior', 'Access to yii\\db\\Query::$select: normalized since Yii 2.0.21.', 'Read by alias.'],
            ],
        );
    }

    protected function getRule(): Rule
    {
        return new PropertyAccessRule($this->registry(), self::createReflectionProvider());
    }

    /**
     * @return list<Detection>
     */
    private static function detections(): array
    {
        return [
            new Detection(
                id: 'T01',
                class: 'yii\base\View',
                member: 'cacheStack',
                contexts: [Context::Fetch, Context::Assign],
                release: '2.0.14',
                change: Change::RemovedProperty,
                message: 'removed in Yii 22.0.',
                tip: 'Use getDynamicContents().',
                set: 'YII_2_0_14',
            ),
            new Detection(
                id: 'T02',
                class: 'yii\db\QueryBuilder',
                member: 'conditionBuilders',
                contexts: [Context::Assign],
                release: '2.0.14',
                change: Change::RemovedProperty,
                message: 'unused since Yii 2.0.14.',
                tip: 'Use setExpressionBuilders().',
            ),
            new Detection(
                id: 'T03',
                class: 'yii\db\Query',
                member: 'select',
                contexts: [Context::Fetch],
                release: '2.0.21',
                change: Change::ChangedBehavior,
                message: 'normalized since Yii 2.0.21.',
                tip: 'Read by alias.',
                declaredBy: 'yii\db\Query',
            ),
            new Detection(
                id: 'T05',
                class: 'yii\db\ActiveQuery',
                member: 'select',
                contexts: [Context::Fetch],
                release: '2.0.21',
                change: Change::ChangedBehavior,
                message: 'normalized for Active Record since Yii 2.0.21.',
                tip: 'Read by alias.',
                declaredBy: 'yii\db\Query',
            ),
            new Detection(
                id: 'T04',
                class: 'yii\BaseYii',
                member: 'classMap',
                contexts: [Context::Fetch, Context::Assign],
                release: '22.0',
                change: Change::RemovedProperty,
                message: 'removed in Yii 22.0.',
                tip: 'Use Composer.',
            ),
        ];
    }
}

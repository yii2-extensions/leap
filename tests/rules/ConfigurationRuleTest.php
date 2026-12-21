<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\condition\ComboNotUniqueRewritable;
use yii\leap\rules\condition\ExactClass;
use yii\leap\rules\condition\OptionAbsent;
use yii\leap\rules\condition\OptionArrayCount;
use yii\leap\rules\condition\OptionConstant;
use yii\leap\rules\condition\OptionLiteral;
use yii\leap\rules\condition\OptionValue;
use yii\leap\rules\condition\OtherOption;
use yii\leap\rules\condition\OtherOptionEmpty;
use yii\leap\rules\ConfigurationRule;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\tests\support\DetectionRuleTestCase;

/**
 * Unit tests for {@see ConfigurationRule} and the option conditions of the detection registry.
 *
 * @extends DetectionRuleTestCase<ConfigurationRule>
 */
#[RunTestsInSeparateProcesses]
final class ConfigurationRuleTest extends DetectionRuleTestCase
{
    public function testReportOptionsOfConfigurationsOfTheFrameworkClass(): void
    {
        $this->useRegistry(self::detections(), componentClasses: ['security' => 'yii\base\Security']);

        $set14 = "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code.";
        $set22 = "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_22 rewrites this code.";
        $set36 = "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_36 rewrites this code.";

        $this->assertFindings(
            __DIR__ . '/data/fixtures/configurations.php.inc',
            [
                [32, 'leap.removedProperty', "Option 'passwordHashStrategy' of yii\\base\\Security: removed in Yii 22.0.", $set14],
                [33, 'leap.removedProperty', "Option 'passwordHashStrategy' of yii\\base\\Security: removed in Yii 22.0.", 'Remove the option.'],
                [39, 'leap.removedProperty', "Option 'passwordHashStrategy' of yii\\base\\Security: removed in Yii 22.0.", $set14],
                [42, 'leap.removedProperty', "Option 'passwordHashStrategy' of yii\\base\\Security: removed in Yii 22.0.", 'Remove the option.'],
                [46, 'leap.removedProperty', "Option 'commandClass' of yii\\db\\Connection: removed in Yii 22.0.", $set22],
                [47, 'leap.removedProperty', "Option 'commandClass' of yii\\db\\Connection: removed in Yii 22.0.", $set22],
                [48, 'leap.removedProperty', "Option 'commandClass' of yii\\db\\Connection: removed in Yii 22.0.", 'Use commandMap.'],
                [49, 'leap.changedBehavior', "Option 'targetAttribute' of yii\\validators\\UniqueValidator: skipped on error since Yii 2.0.46.", 'Set skipOnError.'],
                [52, 'leap.changedBehavior', "Option 'targetAttribute' of yii\\validators\\UniqueValidator: skipped on error since Yii 2.0.46.", 'Set skipOnError.'],
                [55, 'leap.removedProperty', "Option 'a' of leap\\fixture\\config\\Probe: removed in Yii 22.0.", $set22],
                [56, 'leap.removedProperty', "Option 'a' of leap\\fixture\\config\\Probe: removed in Yii 22.0.", 'Remove a.'],
                [57, 'leap.removedProperty', "Option 'a' of leap\\fixture\\config\\Probe: removed in Yii 22.0.", 'Remove a.'],
                [58, 'leap.removedProperty', "Option 'a' of leap\\fixture\\config\\Probe: removed in Yii 22.0.", $set22],
                [68, 'leap.changedBehavior', "Option 'targetAttribute' of yii\\validators\\UniqueValidator: skipped on error since Yii 2.0.46.", 'Set skipOnError.'],
                [69, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", $set14],
                [69, 'leap.changedBehavior', "Option 'targetAttribute' of yii\\validators\\UniqueValidator: skipped on error since Yii 2.0.46.", 'Set skipOnError.'],
                [70, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [71, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", $set14],
                [72, 'leap.changedBehavior', "Configuration of yii\\validators\\ExistValidator without option 'targetClass': DynamicModel since Yii 2.0.35.", 'Set targetClass.'],
                [74, 'leap.changedBehavior', "Configuration of yii\\validators\\ExistValidator without option 'targetClass': DynamicModel since Yii 2.0.35.", 'Set targetClass.'],
                [72, 'leap.changedBehavior', "Configuration of yii\\validators\\ExistValidator without option 'targetClass': nested since Yii 2.0.35.", $set36],
                [72, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [73, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [74, 'leap.changedBehavior', "Configuration of yii\\validators\\ExistValidator without option 'targetClass': nested since Yii 2.0.35.", $set36],
                [74, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [75, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [76, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [77, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [72, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [73, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [74, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [75, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [76, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [77, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [106, 'leap.removedProperty', "Option 'passwordHashStrategy' of yii\\base\\Security: removed in Yii 22.0.", $set14],
                [116, 'leap.changedBehavior', "Option 'checkExtensionByMimeType' of yii\\validators\\FileValidator: checked since Yii 2.0.56.", 'Review the option.'],
                [117, 'leap.changedBehavior', "Option 'checkExtensionByMimeType' of yii\\validators\\FileValidator: checked since Yii 2.0.56.", 'Review the option.'],
                [137, 'leap.changedBehavior', "Option 'targetAttribute' of yii\\validators\\UniqueValidator: skipped on error since Yii 2.0.46.", 'Set skipOnError.'],
                [141, 'leap.removedProperty', "Option 'passwordHashStrategy' of yii\\base\\Security: removed in Yii 22.0.", 'Remove the option.'],
                [143, 'leap.removedProperty', "Option 'commandClass' of yii\\db\\Connection: removed in Yii 22.0.", 'Use commandMap.'],
                [144, 'leap.removedProperty', "Option 'commandClass' of yii\\db\\Connection: removed in Yii 22.0.", $set22],
                [155, 'leap.changedBehavior', "Option 'checkExtensionByMimeType' of yii\\validators\\FileValidator: checked since Yii 2.0.56.", 'Review the option.'],
                [156, 'leap.changedBehavior', "Option 'checkExtensionByMimeType' of yii\\validators\\FileValidator: checked since Yii 2.0.56.", 'Review the option.'],
                [157, 'leap.changedBehavior', "Option 'checkExtensionByMimeType' of yii\\validators\\FileValidator: checked since Yii 2.0.56.", 'Review the option.'],
                [161, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [161, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [162, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: also each rule since Yii 2.0.35.", 'Review the rule.'],
                [162, 'leap.changedBehavior', "Option 'rule' of yii\\validators\\EachValidator: each rule since Yii 2.0.35.", 'Review the rule.'],
                [163, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [164, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", $set14],
                [164, 'leap.changedBehavior', "Option 'targetAttribute' of yii\\validators\\UniqueValidator: skipped on error since Yii 2.0.46.", 'Set skipOnError.'],
                [165, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [166, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", $set14],
                [167, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [168, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", $set14],
                [169, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [170, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [171, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [172, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [173, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [174, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", 'Use message.'],
                [175, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", $set14],
                [176, 'leap.removedProperty', "Option 'comboNotUnique' of yii\\validators\\UniqueValidator: removed in Yii 22.0.", $set14],
                [200, 'leap.changedBehavior', "Option 'checkExtensionByMimeType' of yii\\validators\\FileValidator: checked since Yii 2.0.56.", 'Review the option.'],
                [201, 'leap.changedBehavior', "Option 'checkExtensionByMimeType' of yii\\validators\\FileValidator: checked since Yii 2.0.56.", 'Review the option.'],
            ],
        );
    }

    protected function getRule(): Rule
    {
        return new ConfigurationRule($this->registry(), self::createReflectionProvider());
    }

    /**
     * @return list<Detection>
     */
    private static function detections(): array
    {
        return [
            new Detection(
                id: 'T01',
                class: 'yii\base\Security',
                member: 'passwordHashStrategy',
                contexts: [Context::ClassConfig, Context::NewConfig, Context::ComponentConfig],
                release: '2.0.14',
                change: Change::RemovedProperty,
                message: 'removed in Yii 22.0.',
                tip: 'Remove the option.',
                set: 'YII_2_0_14',
                setConditions: [new OptionConstant()],
            ),
            new Detection(
                id: 'T02',
                class: 'yii\db\Connection',
                member: 'commandClass',
                contexts: [Context::ClassConfig],
                release: '2.0.14',
                change: Change::RemovedProperty,
                message: 'removed in Yii 22.0.',
                tip: 'Use commandMap.',
                set: 'YII_22',
                setConditions: [new OptionValue(['yii\db\Command']), new OptionLiteral(true)],
            ),
            new Detection(
                id: 'T03',
                class: 'yii\validators\UniqueValidator',
                member: 'targetAttribute',
                contexts: [Context::ClassConfig, Context::ValidatorRule],
                release: '2.0.46',
                change: Change::ChangedBehavior,
                message: 'skipped on error since Yii 2.0.46.',
                tip: 'Set skipOnError.',
                conditions: [new OptionArrayCount(2), new OtherOption('skipOnError', [false], false)],
            ),
            new Detection(
                id: 'T04',
                class: 'yii\validators\ExistValidator',
                member: 'targetClass',
                contexts: [Context::EachRule],
                release: '2.0.35',
                change: Change::ChangedBehavior,
                message: 'DynamicModel since Yii 2.0.35.',
                tip: 'Set targetClass.',
                conditions: [new OptionAbsent()],
            ),
            new Detection(
                id: 'T07',
                class: 'yii\validators\ExistValidator',
                member: 'targetClass',
                contexts: [Context::EachRule],
                release: '2.0.35',
                change: Change::ChangedBehavior,
                message: 'nested since Yii 2.0.35.',
                tip: 'Set targetClass.',
                conditions: [new OptionAbsent()],
                set: 'YII_2_0_36',
            ),
            new Detection(
                id: 'T08',
                class: 'yii\validators\EachValidator',
                member: 'rule',
                contexts: [Context::ValidatorRule],
                release: '2.0.35',
                change: Change::ChangedBehavior,
                message: 'each rule since Yii 2.0.35.',
                tip: 'Review the rule.',
            ),
            new Detection(
                id: 'T09',
                class: 'yii\validators\EachValidator',
                member: 'rule',
                contexts: [Context::ValidatorRule],
                release: '2.0.35',
                change: Change::ChangedBehavior,
                message: 'also each rule since Yii 2.0.35.',
                tip: 'Review the rule.',
            ),
            new Detection(
                id: 'T05',
                class: 'yii\validators\UniqueValidator',
                member: 'comboNotUnique',
                contexts: [Context::ValidatorRule],
                release: '2.0.14',
                change: Change::RemovedProperty,
                message: 'removed in Yii 22.0.',
                tip: 'Use message.',
                set: 'YII_2_0_14',
                setConditions: [new ExactClass('yii\validators\UniqueValidator'), new ComboNotUniqueRewritable()],
            ),
            new Detection(
                id: 'T10',
                class: 'yii\validators\FileValidator',
                member: 'checkExtensionByMimeType',
                contexts: [Context::ValidatorRule],
                release: '2.0.56',
                change: Change::ChangedBehavior,
                message: 'checked since Yii 2.0.56.',
                tip: 'Review the option.',
                conditions: [new OptionValue([true]), new OtherOptionEmpty('extensions')],
            ),
            new Detection(
                id: 'T06',
                class: 'leap\fixture\config\Probe',
                member: 'a',
                contexts: [Context::ClassConfig, Context::NewConfig],
                release: '22.0',
                change: Change::RemovedProperty,
                message: 'removed in Yii 22.0.',
                tip: 'Remove a.',
                set: 'YII_22',
                setConditions: [new OtherOption('b', [true], true)],
            ),
        ];
    }
}

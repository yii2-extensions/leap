<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\condition\ArrayKey;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\StringLiteralRule;
use yii\leap\tests\support\DetectionRuleTestCase;

/**
 * Unit tests for {@see StringLiteralRule} and the text condition of the detection registry.
 *
 * @extends DetectionRuleTestCase<StringLiteralRule>
 */
#[RunTestsInSeparateProcesses]
final class StringLiteralRuleTest extends DetectionRuleTestCase
{
    public function testReportMatchingLiteralsAndIncludePaths(): void
    {
        $this->useRegistry(
            [
                self::text('~^@bower/~', []),
                self::text('~^@bower/jquery~', []),
                new Detection(
                    id: 'T04',
                    class: '',
                    member: '~classes\.php$~',
                    contexts: [Context::Include],
                    release: '22.0',
                    change: Change::RemovedPath,
                    message: 'conditioned in Yii 22.0.',
                    tip: 'Never reported.',
                    conditions: [new ArrayKey('path')],
                ),
                self::text('~^cubrid:~i', [new ArrayKey('dsn')]),
                new Detection(
                    id: 'T02',
                    class: '',
                    member: '~^@yii/views/createJunctionMigration\.php$~',
                    contexts: [Context::Text],
                    release: '2.0.14',
                    change: Change::RemovedPath,
                    message: 'view removed in Yii 22.0.',
                    tip: 'Use the table template.',
                    set: 'YII_2_0_14',
                    setConditions: [new ArrayKey('create_junction')],
                ),
                new Detection(
                    id: 'T03',
                    class: '',
                    member: '~(?:\{YII2_PATH\}|/yiisoft/yii2)/classes\.php$~',
                    contexts: [Context::Include],
                    release: '22.0',
                    change: Change::RemovedPath,
                    message: 'file removed in Yii 22.0.',
                    tip: 'Remove the include.',
                ),
            ],
        );

        $this->assertFindings(
            __DIR__ . '/data/fixtures/string_literals.php.inc',
            [
                [11, 'leap.removedPath', "Include of '{YII2_PATH}/classes.php': file removed in Yii 22.0.", 'Remove the include.'],
                [
                    12,
                    'leap.removedPath',
                    "Include of '{__DIR__}/../vendor/yiisoft/yii2/classes.php': file removed in Yii 22.0.",
                    'Remove the include.',
                ],
                [13, 'leap.removedPath', "Include of 'vendor/yiisoft/yii2/classes.php': file removed in Yii 22.0.", 'Remove the include.'],
                [19, 'leap.removedPath', "String '@bower/jquery/dist': removed in Yii 22.0.", 'Replace it.'],
                [19, 'leap.removedPath', "String '@bower/jquery/dist': removed in Yii 22.0.", 'Replace it.'],
                [23, 'leap.removedPath', "String 'cubrid:dbname=app': removed in Yii 22.0.", 'Replace it.'],
                [
                    27,
                    'leap.removedPath',
                    "String '@yii/views/createJunctionMigration.php': view removed in Yii 22.0.",
                    "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code.",
                ],
                [28, 'leap.removedPath', "String '@yii/views/createJunctionMigration.php': view removed in Yii 22.0.", 'Use the table template.'],
            ],
        );
    }

    protected function getRule(): Rule
    {
        return new StringLiteralRule($this->registry(), self::createReflectionProvider());
    }

    /**
     * @param list<ArrayKey> $conditions
     */
    private static function text(string $pattern, array $conditions): Detection
    {
        return new Detection(
            id: 'T01',
            class: '',
            member: $pattern,
            contexts: [Context::Text],
            release: '22.0',
            change: Change::RemovedPath,
            message: 'removed in Yii 22.0.',
            tip: 'Replace it.',
            conditions: $conditions,
        );
    }
}

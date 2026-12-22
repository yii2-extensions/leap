<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPStan\Rules\Rule;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use yii\leap\rules\Change;
use yii\leap\rules\condition\IncompatibleSignature;
use yii\leap\rules\condition\NotPublic;
use yii\leap\rules\condition\OnlyThrows;
use yii\leap\rules\condition\ParameterNotNamed;
use yii\leap\rules\condition\ParentInheritsMethod;
use yii\leap\rules\condition\WithoutParentCall;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\MemberDeclarationRule;
use yii\leap\tests\support\DetectionRuleTestCase;

/**
 * Unit tests for {@see MemberDeclarationRule} and the declaration conditions of the detection registry.
 *
 * @extends DetectionRuleTestCase<MemberDeclarationRule>
 */
#[RunTestsInSeparateProcesses]
final class MemberDeclarationRuleTest extends DetectionRuleTestCase
{
    public function testReportDeclarationsInClassesThatExtendTheFrameworkType(): void
    {
        $this->useRegistry(self::detections());

        $this->assertFindings(
            __DIR__ . '/data/fixtures/member_declarations.php.inc',
            [
                [13, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\AppSecurity::generateSalt(): affected in Yii 2.0.14.', 'Review it.'],
                [21, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\CaseSecurity::GenerateSalt(): affected in Yii 2.0.14.', 'Review it.'],
                [39, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\AppQuery::createModels(): affected in Yii 2.0.14.', 'Review it.'],
                [44, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\AppQuery::populate(): affected in Yii 2.0.14.', 'Review it.'],
                [70, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\ThrowingIdentity::getAuthKey(): affected in Yii 2.0.14.', 'Review it.'],
                [106, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\PostController::$request: added in Yii 2.0.36.', 'Rename it.'],
                [108, 'leap.changedBehavior', 'Method leap\\fixture\\declaration\\PostController::init(): changed in Yii 2.0.36.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_36 rewrites this code."],
                [116, 'leap.changedBehavior', 'Method leap\\fixture\\declaration\\RestController::init(): changed in Yii 2.0.36.', 'Call parent::init().'],
                [132, 'leap.changedBehavior', 'Method leap\\fixture\\declaration\\StaticInitController::init(): changed in Yii 2.0.36.', 'Call parent::init().'],
                [140, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\PromotedController::$request: added in Yii 2.0.36.', 'Rename it.'],
                [148, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\AppMigration::isMSSQL(): affected in Yii 2.0.14.', 'Review it.'],
                [153, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\AppMigration::buildFkClause(): affected in Yii 2.0.14.', 'Review it.'],
                [174, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\ShortMigration::buildFkClause(): affected in Yii 2.0.14.', 'Review it.'],
                [182, 'leap.changedSignature', 'Method leap\\fixture\\declaration\\AppCaptcha::getClientOptions(): public in Yii 22.0.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_22 rewrites this code."],
                [13, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\AppSecurity::generateSalt(): also affected in Yii 2.0.14.', 'Review it.'],
                [21, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\CaseSecurity::GenerateSalt(): also affected in Yii 2.0.14.', 'Review it.'],
                [106, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\PostController::$request: also added in Yii 2.0.36.', 'Rename it.'],
                [140, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\PromotedController::$request: also added in Yii 2.0.36.', 'Rename it.'],
                [216, 'leap.changedBehavior', 'Method leap\\fixture\\declaration\\InitPromotedController::init(): changed in Yii 2.0.36.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_36 rewrites this code."],
                [221, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\InitPromotedController::$request: added in Yii 2.0.36.', 'Rename it.'],
                [221, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\InitPromotedController::$request: also added in Yii 2.0.36.', 'Rename it.'],
                [229, 'leap.changedBehavior', 'Method leap\\fixture\\declaration\\LateController::init(): changed in Yii 2.0.36.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_36 rewrites this code."],
                [234, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\LateController::$request: added in Yii 2.0.36.', 'Rename it.'],
                [234, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\LateController::$request: also added in Yii 2.0.36.', 'Rename it.'],
                [239, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\ReturnThrowingIdentity::getAuthKey(): affected in Yii 2.0.14.', 'Review it.'],
                [265, 'leap.changedBehavior', 'Method leap\\fixture\\declaration\\MethodInitController::init(): changed in Yii 2.0.36.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_36 rewrites this code."],
                [198, 'leap.memberCollision', 'Property leap\\fixture\\declaration\\AppView::$isPageEnded: added in Yii 2.0.48.', "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_2_0_14 rewrites this code."],
                [286, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\VariadicMigration::isMSSQL(): affected in Yii 2.0.14.', 'Review it.'],
                [302, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\EmptyParametersMigration::buildFkClause(): affected in Yii 2.0.14.', 'Review it.'],
                [312, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\MixedOracleMigration::isOracle(): affected in Yii 2.0.14.', 'Review it.'],
                [317, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\MixedOracleMigration::getAuthManager(): affected in Yii 2.0.14.', 'Review it.'],
                [325, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\NullableOracleMigration::isOracle(): affected in Yii 2.0.14.', 'Review it.'],
                [330, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\NullableOracleMigration::getAuthManager(): affected in Yii 2.0.14.', 'Review it.'],
                [338, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\UnionOracleMigration::isOracle(): affected in Yii 2.0.14.', 'Review it.'],
                [343, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\UnionOracleMigration::getAuthManager(): affected in Yii 2.0.14.', 'Review it.'],
                [377, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\TypedSessionIterator::key(): affected in Yii 2.0.14.', 'Review it.'],
                [379, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\TypedSessionIterator::rewind(): affected in Yii 2.0.14.', 'Review it.'],
                [397, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\TypedSessionHandler::gc(): affected in Yii 2.0.14.', 'Review it.'],
                [413, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\TrueSessionHandler::gc(): affected in Yii 2.0.14.', 'Review it.'],
                [429, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\NullableSessionIterator::current(): affected in Yii 2.0.14.', 'Review it.'],
            ],
        );
    }

    public function testReportNoDeclarationOfTheDetectedTypeItself(): void
    {
        $this->useRegistry([self::method('leap\fixture\declaration\DetectedType', 'populate')]);

        $this->assertFindings(
            __DIR__ . '/data/fixtures/member_declarations_own_type.php.inc',
            [
                [14, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\DetectedTypeChild::populate(): affected in Yii 2.0.14.', 'Review it.'],
            ],
        );
    }

    public function testReportReturnTypesThatNameAClassInPlaceOfABuiltInType(): void
    {
        $this->useRegistry(self::detections());

        $this->assertFindings(
            __DIR__ . '/data/fixtures/member_declarations_class_types.php.inc',
            [
                [9, 'leap.removedMethod', 'Method leap\\fixture\\declaration\\ClassTypedMigration::isOracle(): affected in Yii 2.0.14.', 'Review it.'],
            ],
        );
    }

    protected function getRule(): Rule
    {
        return new MemberDeclarationRule($this->registry(), self::createReflectionProvider());
    }

    /**
     * @return list<Detection>
     */
    private static function detections(): array
    {
        return [
            self::method('yii\base\Security', 'generateSalt'),
            self::method('yii\base\Security', 'generateSalt', [], 'also affected in Yii 2.0.14.'),
            self::method('yii\web\IdentityInterface', 'getId'),
            self::method('yii\db\ActiveQueryTrait', 'createModels'),
            self::method('yii\web\IdentityInterface', 'getAuthKey', [new OnlyThrows()]),
            new Detection(
                id: 'T02',
                class: 'yii\base\Controller',
                member: 'init',
                contexts: [Context::MethodDeclaration],
                release: '2.0.36',
                change: Change::ChangedBehavior,
                message: 'changed in Yii 2.0.36.',
                tip: 'Call parent::init().',
                conditions: [new WithoutParentCall()],
                set: 'YII_2_0_36',
                setConditions: [new ParentInheritsMethod('yii\base\Controller'), new WithoutParentCall(true)],
            ),
            self::method('m140506_102106_rbac_init', 'isMSSQL', [new IncompatibleSignature(0)]),
            self::method('m140506_102106_rbac_init', 'buildFkClause', [new IncompatibleSignature(3)]),
            self::method('m140506_102106_rbac_init', 'isOracle', [new IncompatibleSignature(0, 'bool')]),
            self::method('m140506_102106_rbac_init', 'getAuthManager', [new IncompatibleSignature(0, '\\yii\\rbac\\DbManager')]),
            self::method('yii\web\SessionIterator', 'key', [new IncompatibleSignature(0, 'mixed')]),
            self::method('yii\web\SessionIterator', 'rewind', [new IncompatibleSignature(0, 'void')]),
            self::method('yii\web\SessionIterator', 'current', [new IncompatibleSignature(0, 'string|null')]),
            self::method('yii\web\SessionHandler', 'gc', [new IncompatibleSignature(1, 'int|false')]),
            self::method('yii\db\Query', 'populate', [new ParameterNotNamed(1, 'db')]),
            new Detection(
                id: 'T03',
                class: 'yii\captcha\Captcha',
                member: 'getClientOptions',
                contexts: [Context::MethodDeclaration],
                release: '22.0',
                change: Change::ChangedSignature,
                message: 'public in Yii 22.0.',
                tip: 'Declare it public.',
                conditions: [new NotPublic()],
                set: 'YII_22',
            ),
            new Detection(
                id: 'T04',
                class: 'yii\base\Controller',
                member: 'request',
                contexts: [Context::PropertyDeclaration],
                release: '2.0.36',
                change: Change::MemberCollision,
                message: 'added in Yii 2.0.36.',
                tip: 'Rename it.',
            ),
            new Detection(
                id: 'T06',
                class: 'yii\base\Controller',
                member: 'request',
                contexts: [Context::PropertyDeclaration],
                release: '2.0.36',
                change: Change::MemberCollision,
                message: 'also added in Yii 2.0.36.',
                tip: 'Rename it.',
            ),
            new Detection(
                id: 'T05',
                class: 'yii\web\View',
                member: 'isPageEnded',
                contexts: [Context::PropertyDeclaration],
                release: '2.0.48',
                change: Change::MemberCollision,
                message: 'added in Yii 2.0.48.',
                tip: 'Rename it.',
                set: 'YII_2_0_14',
            ),
        ];
    }

    /**
     * @param list<\yii\leap\rules\condition\DeclarationCondition> $conditions
     */
    private static function method(
        string $class,
        string $method,
        array $conditions = [],
        string $message = 'affected in Yii 2.0.14.',
    ): Detection {
        return new Detection(
            id: 'T01',
            class: $class,
            member: $method,
            contexts: [Context::MethodDeclaration],
            release: '2.0.14',
            change: Change::RemovedMethod,
            message: $message,
            tip: 'Review it.',
            conditions: $conditions,
        );
    }
}

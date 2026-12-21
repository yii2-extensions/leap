<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPUnit\Framework\TestCase;
use yii\leap\rules\condition\ComboNotUniqueRewritable;
use yii\leap\rules\condition\OptionLiteral;

/**
 * Unit tests for the option conditions on configurations without an array or without the detected option.
 */
final class OptionConditionTest extends TestCase
{
    public function testComboNotUniqueRewritableNeedsTheConfigurationAndTheOption(): void
    {
        $scope = self::createStub(Scope::class);
        $option = new ArrayItem(new String_('Taken.'), new String_('comboNotUnique'));
        $condition = new ComboNotUniqueRewritable();

        self::assertFalse($condition->matches(null, $option, 'yii\validators\UniqueValidator', $scope), 'No array.');
        self::assertFalse(
            $condition->matches(new Array_([]), null, 'yii\validators\UniqueValidator', $scope),
            'No option.',
        );
        self::assertTrue(
            $condition->matches(new Array_([$option]), $option, 'yii\validators\UniqueValidator', $scope),
            'The option alone is removed.',
        );
    }

    public function testOptionLiteralNeedsTheOption(): void
    {
        $scope = self::createStub(Scope::class);

        $string = new ArrayItem(new String_('yii\db\Command'));
        $classConstant = new ArrayItem(new ClassConstFetch(new Name('Command'), 'class'));
        $dynamicClassConstant = new ArrayItem(new ClassConstFetch(new Variable('command'), 'class'));
        $constant = new ArrayItem(new ConstFetch(new Name('false')));
        $variable = new ArrayItem(new Variable('value'));

        foreach ([true, false] as $className) {
            self::assertFalse(
                (new OptionLiteral($className))->matches(new Array_([]), null, 'yii\db\Connection', $scope),
                'No option.',
            );
            self::assertFalse(
                (new OptionLiteral($className))->matches(null, $variable, 'yii\db\Connection', $scope),
                'A variable is no literal.',
            );
        }

        $forms = [[$string, true, false], [$classConstant, true, false], [$dynamicClassConstant, false, false], [$constant, false, true]];

        foreach ($forms as [$item, $asClassName, $asBoolean]) {
            self::assertSame(
                $asClassName,
                (new OptionLiteral(true))->matches(null, $item, 'yii\db\Connection', $scope),
                'Class names: string literals and constants of named classes.',
            );
            self::assertSame(
                $asBoolean,
                (new OptionLiteral(false))->matches(null, $item, 'yii\db\Connection', $scope),
                'Booleans: constants only.',
            );
        }
    }
}

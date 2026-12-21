<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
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

        self::assertFalse((new OptionLiteral())->matches(new Array_([]), null, 'yii\db\Connection', $scope), 'No option.');
        self::assertTrue(
            (new OptionLiteral())->matches(null, new ArrayItem(new String_('yii\db\Command')), 'yii\db\Connection', $scope),
            'A string literal.',
        );
    }
}

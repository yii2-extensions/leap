<?php

declare(strict_types=1);

namespace yii\leap\tests\config;

use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PhpParser\ParserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\config\SideEffect;

/**
 * Unit tests for {@see SideEffect} on parsed expressions.
 */
final class SideEffectTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideExpressions(): array
    {
        return [
            'literal' => ['true', false],
            'string' => ["'crypt'", false],
            'class constant' => ['Foo::class', false],
            'variable' => ['$value', false],
            'property read' => ['$this->value', true],
            'static property read' => ['Foo::$value', true],
            'array offset' => ["\$a['key']", true],
            'interpolation' => ['"a {$b}"', true],
            'strict comparison' => ['$a === null', false],
            'strict inequality' => ['$a !== null', false],
            'negation' => ['!$a', false],
            'coalesce' => ['$a ?? false', false],
            'boolean operators' => ['$a && $b || $c', false],
            'float' => ['1.5', false],
            'integer' => ['2', false],
            'closure' => ['function () {}', true],
            'array of literals' => ["['a' => 1, 'b' => [2]]", false],
            'ternary' => ['$a ? 1 : 2', false],
            'concatenation' => ["'a' . \$b", true],
            'string cast' => ['(string) $a', true],
            'assignment' => ['$a = false', true],
            'compound assignment' => ['$a += 1', true],
            'reference assignment' => ['$a = &$b', true],
            'post-increment' => ['$count++', true],
            'pre-increment' => ['++$count', true],
            'post-decrement' => ['$count--', true],
            'pre-decrement' => ['--$count', true],
            'function call' => ['strlen($a)', true],
            'method call' => ['$a->run()', true],
            'nullsafe method call' => ['$a?->run()', true],
            'static call' => ['Foo::run()', true],
            'instantiation' => ['new Foo()', true],
            'clone' => ['clone $a', true],
            'include' => ["include 'a.php'", true],
            'eval' => ["eval('1;')", true],
            'exit' => ['exit(1)', true],
            'print' => ["print 'a'", true],
            'shell execution' => ['`ls`', true],
            'throw' => ['throw $e', true],
            'nested increment' => ["['a' => [\$count++]]", true],
            'nested call in a ternary' => ['$a ? run() : 2', true],
            'nested assignment' => ['[$a = 1]', true],
            'call in a closure body' => ['function () { return run(); }', true],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideGenerators(): array
    {
        return [
            'yield' => ['yield 1'],
            'yield from' => ['yield from $a'],
        ];
    }

    #[DataProvider('provideExpressions')]
    public function testDetectsStateChangesAtAnyDepth(string $code, bool $expected): void
    {
        self::assertSame($expected, SideEffect::in(self::parse("<?php $code;")), 'Whether removal changes behavior.');
    }

    #[DataProvider('provideGenerators')]
    public function testDetectsYield(string $code): void
    {
        self::assertTrue(SideEffect::in(self::parse("<?php function f() { $code; }", true)), 'Yield suspends.');
    }

    private static function parse(string $code, bool $inFunction = false): Expr
    {
        $stmts = (new ParserFactory())->createForHostVersion()->parse($code);
        $statement = $stmts[0] ?? null;

        if ($inFunction) {
            self::assertInstanceOf(Function_::class, $statement, 'Code must be a function.');

            $statement = $statement->stmts[0] ?? null;
        }

        self::assertInstanceOf(Expression::class, $statement, 'Code must be an expression statement.');

        return $statement->expr;
    }
}

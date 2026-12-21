<?php

declare(strict_types=1);

namespace yii\leap\method;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function array_shift;
use function assert;
use function str_starts_with;

/**
 * Replaces the `[$value, \PDO::PARAM_*]` parameter syntax, deprecated since Yii 2.0.14, with `yii\db\PdoValue`.
 *
 * `yii\db\Command::bindValues()` binds both forms with the same value and type on Yii 2.0.14.2 and later releases,
 * including Yii 22.0; Yii 2.0.14 and 2.0.14.1 bind only `PdoValue`. A parameter is replaced only in an array literal
 * passed by position as the parameters of `yii\db\Connection::createCommand()` or as the values of
 * `yii\db\Command::bindValues()`, on a receiver whose method resolves to that framework declaration, and only when it
 * is a list of exactly two items whose second item is a `PDO::PARAM_*` constant. Parameters built elsewhere, such as
 * in variables or query conditions, are left unchanged, and a command class configured through
 * `yii\db\Connection::$commandMap` that overrides `bindValues()` cannot be seen.
 */
final class PdoValueParameterRector extends AbstractRector implements DocumentedRuleInterface
{
    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace the deprecated [$value, PDO::PARAM_*] parameter syntax with yii\db\PdoValue',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    $command = $db->createCommand($sql, [':data' => [$data, \PDO::PARAM_LOB]]);
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    $command = $db->createCommand($sql, [':data' => new \yii\db\PdoValue($data, \PDO::PARAM_LOB)]);
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): MethodCall|null
    {
        assert($node instanceof MethodCall);

        $parameters = $this->parametersArgument($node);

        if (
            $parameters === null
            || !$parameters->value instanceof Array_
            || $parameters->name !== null
            || $parameters->unpack
        ) {
            return null;
        }

        $changed = false;

        foreach ($parameters->value->items as $item) {
            $typedValue = $item->unpack ? null : $this->typedValue($item->value);

            if ($typedValue !== null) {
                $item->value = new New_(
                    new FullyQualified('yii\db\PdoValue'),
                    [new Arg($typedValue[0]), new Arg($typedValue[1])],
                );
                $changed = true;
            }
        }

        return $changed ? $node : null;
    }

    /**
     * Returns the argument of `$call` that carries the parameters, when `$call` reaches the framework declaration of
     * `createCommand()` or `bindValues()`.
     */
    private function parametersArgument(MethodCall $call): Arg|null
    {
        $argument = null;

        if ($this->isName($call->name, 'createCommand')) {
            $argument = DeclaringClass::ofMethod($this->getType($call->var), 'createCommand', 'yii\db\Connection')
                ? $call->args[1] ?? null
                : null;
        } elseif ($this->isName($call->name, 'bindValues')) {
            $argument = DeclaringClass::ofMethod($this->getType($call->var), 'bindValues', 'yii\db\Command')
                ? $call->args[0] ?? null
                : null;
        }

        // The placeholder of a first-class callable, such as `bindValues(...)`, is not an argument.
        return $argument instanceof Arg ? $argument : null;
    }

    /**
     * Returns the value and the type of `$expr` when it is a list literal of a value and a `PDO::PARAM_*` constant, or
     * `null` otherwise.
     *
     * @return array{Expr, ClassConstFetch}|null
     */
    private function typedValue(Expr $expr): array|null
    {
        if (!$expr instanceof Array_) {
            return null;
        }

        $items = $expr->items;
        $value = array_shift($items);
        $type = array_shift($items);

        if ($value === null || $type === null || $items !== []) {
            return null;
        }

        foreach ([$value, $type] as $item) {
            if ($item->key !== null || $item->byRef || $item->unpack) {
                return null;
            }
        }

        $type = $type->value;

        return $type instanceof ClassConstFetch
            && $type->class instanceof Name
            && $this->isName($type->class, 'PDO')
            && $type->name instanceof Identifier
            && str_starts_with($type->name->toString(), 'PARAM_')
            ? [$value->value, $type]
            : null;
    }
}

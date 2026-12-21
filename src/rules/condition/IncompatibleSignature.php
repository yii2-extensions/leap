<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\UnionType;
use PHPStan\Reflection\ClassReflection;

use function count;
use function explode;
use function in_array;

/**
 * Matches method declarations that a parent method with a native return type and a minimum number of parameters
 * makes incompatible: the declaration lacks a return type, declares one that provably is not a subtype of the
 * required one, or has fewer parameters and no variadic one to receive the rest.
 */
final readonly class IncompatibleSignature implements DeclarationCondition
{
    /**
     * Type names that are not classes, in lowercase.
     */
    private const array BUILTIN = [
        'array',
        'bool',
        'callable',
        'false',
        'float',
        'int',
        'iterable',
        'mixed',
        'never',
        'null',
        'object',
        'string',
        'true',
        'void',
    ];

    /**
     * Members of the required return type.
     *
     * @var list<string>
     */
    private array $required;

    /**
     * @param int $parameters Number of parameters of the parent method.
     * @param string|null $returnType Return type of the parent method, with built-in types in lowercase, such as
     * `string`, `int|false` or a class name; with `null`, any declared return type is accepted.
     */
    public function __construct(private int $parameters, string|null $returnType = null)
    {
        $this->required = $returnType === null ? [] : explode('|', $returnType);
    }

    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        $lastParameter = $method->params[count($method->params) - 1] ?? null;

        return $method->returnType === null
            || !$this->accepts($method->returnType)
            || (count($method->params) < $this->parameters && $lastParameter?->variadic !== true);
    }

    /**
     * Returns whether the declared return type `$declared` can be a subtype of the required one.
     *
     * A class name is accepted wherever the required type names a class, because the hierarchy is not resolved here;
     * `never` is a subtype of every type, and only `void` is not a subtype of `mixed`.
     */
    private function accepts(Node $declared): bool
    {
        if ($this->required === []) {
            return true;
        }

        $members = match (true) {
            $declared instanceof NullableType => [$declared->type, new Identifier('null')],
            $declared instanceof UnionType => $declared->types,
            default => [$declared],
        };

        foreach ($members as $member) {
            $name = $member instanceof Identifier ? $member->toLowerString() : null;

            if ($name === 'never') {
                continue;
            }

            $accepted = match (true) {
                $this->required === ['mixed'] => $name !== 'void',
                $name === null => $this->requiresClass(),
                $name === 'true', $name === 'false' => in_array($name, $this->required, true)
                    || in_array('bool', $this->required, true),
                default => in_array($name, $this->required, true),
            };

            if (!$accepted) {
                return false;
            }
        }

        return true;
    }

    private function requiresClass(): bool
    {
        foreach ($this->required as $member) {
            if (!in_array($member, self::BUILTIN, true)) {
                return true;
            }
        }

        return false;
    }
}

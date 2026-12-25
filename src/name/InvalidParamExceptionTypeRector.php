<?php

declare(strict_types=1);

namespace yii\leap\name;

use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\TryCatch;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UnionType;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function assert;
use function count;
use function implode;
use function in_array;
use function property_exists;
use function sort;
use function strtolower;

/**
 * Replaces the type references to `yii\base\InvalidParamException`, which Yii 22.0 removes, with
 * `yii\base\InvalidArgumentException`.
 *
 * On Yii 2.0.x `InvalidArgumentException` extends `InvalidParamException`; on Yii 22.0 it extends
 * `\BadMethodCallException` and `InvalidParamException` no longer exists, so no object can be an instance of it. A
 * reference that matched both classes on Yii 2.0.x therefore matches exactly the `InvalidArgumentException` instances
 * on Yii 22.0. The rule rewrites `catch` clauses, `instanceof` checks and parameter, return and property types:
 *
 * - a type list or union that already names `InvalidArgumentException` drops `InvalidParamException`, because a
 *   repeated union type is a fatal error;
 * - a `catch` clause is left unchanged when an earlier clause of the same `try` already catches
 *   `InvalidArgumentException`, because the clause is unreachable on Yii 22.0 either way.
 *
 * `::class` constants, strings and PHPDoc are left unchanged: comparing class names is not equivalent to an
 * `instanceof` check. An import that nothing uses any longer is removed, see {@see UnusedImports}. `new` and `extends`
 * are handled by {@see InvalidParamExceptionRector}. Matching is by name, so it does not depend on the installed Yii
 * version.
 */
final class InvalidParamExceptionTypeRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string INVALID_ARGUMENT_EXCEPTION = 'yii\base\InvalidArgumentException';
    private const string INVALID_PARAM_EXCEPTION = 'yii\base\InvalidParamException';

    public function __construct(private readonly UnusedImports $unusedImports) {}

    public function getNodeTypes(): array
    {
        return [
            Use_::class,
            GroupUse::class,
            TryCatch::class,
            Instanceof_::class,
            Param::class,
            Property::class,
            FunctionLike::class,
        ];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace InvalidParamException type references removed in Yii 22.0 with InvalidArgumentException',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    try {
                        $model->load($data);
                    } catch (\yii\base\InvalidParamException $exception) {
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    try {
                        $model->load($data);
                    } catch (\yii\base\InvalidArgumentException $exception) {
                    }
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): Node|int|null
    {
        if ($node instanceof Use_ || $node instanceof GroupUse) {
            return $this->unusedImports->remove($node, self::INVALID_PARAM_EXCEPTION, $this->getFile()->getNewStmts());
        }

        if ($node instanceof TryCatch) {
            return $this->refactorTryCatch($node);
        }

        if ($node instanceof Instanceof_) {
            if (!$this->isName($node->class, self::INVALID_PARAM_EXCEPTION)) {
                return null;
            }

            $node->class = new FullyQualified(self::INVALID_ARGUMENT_EXCEPTION);

            return $node;
        }

        if ($node instanceof Param || $node instanceof Property) {
            $type = $this->renameType($node->type);

            if ($type === null) {
                return null;
            }

            $node->type = $type;

            return $node;
        }

        assert($node instanceof FunctionLike);

        $returnType = $this->renameType($node->getReturnType());

        if ($returnType === null) {
            return null;
        }

        // Every FunctionLike node that can declare a return type has the property; a property hook has neither.
        assert(property_exists($node, 'returnType'));

        $node->returnType = $returnType;

        return $node;
    }

    private function refactorTryCatch(TryCatch $tryCatch): TryCatch|null
    {
        $changed = false;

        foreach ($tryCatch->catches as $catch) {
            $types = $this->renameTypeList($catch->types);

            if ($types !== null) {
                $catch->types = $types;
                $changed = true;
            }

            if ($this->nodeNameResolver->isName($catch->types, self::INVALID_ARGUMENT_EXCEPTION)) {
                break;
            }
        }

        return $changed ? $tryCatch : null;
    }

    /**
     * Returns `$type` with `InvalidParamException` replaced, or removed when `InvalidArgumentException` is already a
     * member, or `null` when no member names `InvalidParamException`. An intersection left with one class, which is
     * then `InvalidArgumentException`, becomes that class.
     */
    private function renameIntersection(IntersectionType $type): IntersectionType|Name|null
    {
        $hasInvalidArgumentException = $this->nodeNameResolver->isName($type->types, self::INVALID_ARGUMENT_EXCEPTION);
        $members = [];
        $changed = false;

        foreach ($type->types as $member) {
            if (!$this->isName($member, self::INVALID_PARAM_EXCEPTION)) {
                $members[] = $member;

                continue;
            }

            $changed = true;

            if (!$hasInvalidArgumentException) {
                $members[] = new FullyQualified(self::INVALID_ARGUMENT_EXCEPTION);
            }
        }

        if (!$changed) {
            return null;
        }

        return count($members) === 1
            ? new FullyQualified(self::INVALID_ARGUMENT_EXCEPTION)
            : new IntersectionType($members);
    }

    /**
     * Returns `$type` with `InvalidParamException` replaced, or `null` when it does not name the class.
     */
    private function renameType(ComplexType|Identifier|Name|null $type): ComplexType|Name|null
    {
        if ($type instanceof Name) {
            return $this->isName($type, self::INVALID_PARAM_EXCEPTION)
                ? new FullyQualified(self::INVALID_ARGUMENT_EXCEPTION)
                : null;
        }

        if ($type instanceof NullableType) {
            $innerType = $this->renameType($type->type);

            return $innerType instanceof Name ? new NullableType($innerType) : null;
        }

        if ($type instanceof IntersectionType) {
            return $this->renameIntersection($type);
        }

        if (!$type instanceof UnionType) {
            return null;
        }

        // A union that names one of the two classes on its own has `InvalidArgumentException` as a member after the
        // rename, so an intersection that holds that class is a subset of it, which PHP rejects as redundant.
        $hasPlainMember = $this->nodeNameResolver->isName($type->types, self::INVALID_ARGUMENT_EXCEPTION)
            || $this->nodeNameResolver->isName($type->types, self::INVALID_PARAM_EXCEPTION);
        $members = [];
        $signatures = [];
        $changed = false;

        foreach ($type->types as $member) {
            if ($member instanceof IntersectionType) {
                $intersection = $this->renameIntersection($member) ?? $member;

                if (
                    $hasPlainMember
                    && (
                        !$intersection instanceof IntersectionType
                        || $this->nodeNameResolver->isName($intersection->types, self::INVALID_ARGUMENT_EXCEPTION)
                    )
                ) {
                    $changed = true;

                    continue;
                }

                if ($intersection !== $member) {
                    $member = $intersection;
                    $changed = true;
                }

                // The rename can make two intersections equal, which PHP rejects as a duplicate.
                if ($member instanceof IntersectionType) {
                    $signature = $this->signature($member);

                    if (in_array($signature, $signatures, true)) {
                        continue;
                    }

                    $signatures[] = $signature;
                }
            }

            $members[] = $member;
        }

        $types = $this->renameTypeList($members);

        if ($types === null) {
            if (!$changed) {
                return null;
            }

            $types = $members;
        }

        $only = count($types) === 1 ? $types[0] : null;

        return $only instanceof Name || $only instanceof IntersectionType ? $only : new UnionType($types);
    }

    /**
     * Returns the members of a union or `catch` type list with `InvalidParamException` replaced, or removed when
     * `InvalidArgumentException` is already a member, or `null` when no member names `InvalidParamException`.
     *
     * @template T of Identifier|IntersectionType|Name
     *
     * @param array<T> $types
     *
     * @return list<FullyQualified|T>|null
     */
    private function renameTypeList(array $types): array|null
    {
        $hasInvalidArgumentException = $this->nodeNameResolver->isName($types, self::INVALID_ARGUMENT_EXCEPTION);
        $renamed = [];
        $changed = false;

        foreach ($types as $type) {
            if (!$type instanceof Name || !$this->isName($type, self::INVALID_PARAM_EXCEPTION)) {
                $renamed[] = $type;

                continue;
            }

            $changed = true;

            if (!$hasInvalidArgumentException) {
                $renamed[] = new FullyQualified(self::INVALID_ARGUMENT_EXCEPTION);
            }
        }

        return $changed ? $renamed : null;
    }

    /**
     * Returns the lowercase member names of `$type` in alphabetical order, which identify an intersection whatever
     * the order and the letter case of its members.
     */
    private function signature(IntersectionType $type): string
    {
        $names = [];

        foreach ($type->types as $member) {
            $names[] = strtolower($this->getName($member) ?? '');
        }

        sort($names);

        return implode('&', $names);
    }
}

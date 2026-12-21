<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use yii\leap\reflection\Ancestor;
use yii\leap\rules\condition\DeclarationCondition;

use function is_string;
use function strcasecmp;
use function strtolower;

/**
 * Reports methods and properties of application classes that override, redeclare or collide with framework members
 * that a Yii release removes, changes or adds.
 *
 * Handles {@see Context::MethodDeclaration} and {@see Context::PropertyDeclaration}. A class qualifies when it extends
 * or implements the detection class, or extends a class that uses the detection trait; the detection class itself
 * does not. A class whose parent the analysis cannot load qualifies when its `extends` clause names the detection class,
 * as for the RBAC migrations, which Composer does not autoload. Interfaces are not reported.
 *
 * @implements Rule<InClassNode>
 */
final class MemberDeclarationRule extends DetectionRule implements Rule
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->getClassReflection()->isInterface()) {
            return [];
        }

        $class = $node->getClassReflection();
        $classLike = $node->getOriginalNode();
        $errors = [];

        foreach ($classLike->stmts as $statement) {
            if ($statement instanceof ClassMethod) {
                $errors = [...$errors, ...$this->method($statement, $class, $classLike)];

                foreach ($statement->params as $param) {
                    if ($param->isPromoted() && $param->var instanceof Variable && is_string($param->var->name)) {
                        $errors = [
                            ...$errors,
                            ...$this->property($param->var->name, $param->getStartLine(), $class, $classLike),
                        ];
                    }
                }
            }

            if ($statement instanceof Property) {
                foreach ($statement->props as $property) {
                    $errors = [
                        ...$errors,
                        ...$this->property($property->name->toString(), $property->getStartLine(), $class, $classLike),
                    ];
                }
            }
        }

        return $errors;
    }

    /**
     * Returns whether `$class`, declared by `$classLike`, extends or implements the framework type `$type`.
     */
    private function descends(ClassReflection $class, ClassLike $classLike, string $type): bool
    {
        if (strcasecmp($class->getName(), $type) === 0) {
            return false;
        }

        return $class->is($type)
            || Ancestor::isInherited($class, $type)
            || $classLike instanceof Class_ && $classLike->extends !== null
                && strcasecmp($classLike->extends->toString(), $type) === 0;
    }

    /**
     * Returns whether `$method` of `$class` satisfies every declaration condition of `$conditions`.
     *
     * @param list<object> $conditions
     */
    private function holds(array $conditions, ClassMethod $method, ClassReflection $class): bool
    {
        foreach ($conditions as $condition) {
            if (!$condition instanceof DeclarationCondition || !$condition->matches($method, $class)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function method(ClassMethod $method, ClassReflection $class, ClassLike $classLike): array
    {
        $errors = [];

        foreach ($this->registry->in(Context::MethodDeclaration) as $detection) {
            if (
                $method->name->toLowerString() !== strtolower($detection->member)
                || !$this->descends($class, $classLike, $detection->class)
                || !$this->holds($detection->conditions, $method, $class)
            ) {
                continue;
            }

            $errors[] = $this->registry->error(
                $detection,
                "Method {$class->getDisplayName()}::{$method->name->toString()}()",
                $method->getStartLine(),
                $this->holds($detection->setConditions, $method, $class),
            );
        }

        return $errors;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function property(string $property, int $line, ClassReflection $class, ClassLike $classLike): array
    {
        $errors = [];

        foreach ($this->registry->in(Context::PropertyDeclaration) as $detection) {
            if ($detection->member !== $property || !$this->descends($class, $classLike, $detection->class)) {
                continue;
            }

            $errors[] = $this->registry->error(
                $detection,
                "Property {$class->getDisplayName()}::\$$property",
                $line,
                true,
            );
        }

        return $errors;
    }
}

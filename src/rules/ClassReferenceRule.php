<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UnionType;
use PhpParser\Node\UseItem;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use yii\leap\config\ArrayItems;
use yii\leap\rules\condition\OptionCondition;

use function array_map;
use function in_array;
use function ltrim;
use function strcasecmp;

/**
 * Reports references to framework classes that a Yii release removes or changes.
 *
 * Handles {@see Context::New}, {@see Context::Extends}, {@see Context::Implements}, {@see Context::Instanceof},
 * {@see Context::Catch}, {@see Context::Type}, {@see Context::ClassConstant}, {@see Context::StaticAccess},
 * {@see Context::ClassString}, {@see Context::Import} and {@see Context::ClassItem}. Names are compared without regard
 * to case, as PHP resolves classes. A class item is the value of the single `class` or `__class` item of an array;
 * for it and for `new`, the option conditions of a detection read the configuration array.
 *
 * @implements Rule<Node>
 */
final class ClassReferenceRule extends DetectionRule implements Rule
{
    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        return match (true) {
            $node instanceof ClassLike => $this->declaration($node, $scope),
            $node instanceof New_ => $node->class instanceof Name
                ? $this->report(Context::New, $scope->resolveName($node->class), $node, $this->newConfig($node), $scope)
                : [],
            $node instanceof Instanceof_ => $node->class instanceof Name
                ? $this->report(Context::Instanceof, $scope->resolveName($node->class), $node, null, $scope)
                : [],
            $node instanceof Catch_ => $this->names(Context::Catch, $node->types, $scope),
            $node instanceof FunctionLike => $this->signature($node, $scope),
            $node instanceof Property => $this->names(Context::Type, $this->typeNames($node->type), $scope),
            $node instanceof ClassConstFetch => $this->classConstant($node, $scope),
            $node instanceof StaticCall || $node instanceof StaticPropertyFetch => $node->class instanceof Name
                ? $this->report(Context::StaticAccess, $scope->resolveName($node->class), $node, null, $scope)
                : [],
            $node instanceof String_ => $this->string($node, $scope),
            $node instanceof Use_ => $node->type === Use_::TYPE_NORMAL
                ? $this->names(Context::Import, array_map(static fn(UseItem $use): Name => $use->name, $node->uses), $scope)
                : [],
            $node instanceof GroupUse => $this->names(Context::Import, $this->groupNames($node), $scope),
            default => [],
        };
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function classConstant(ClassConstFetch $fetch, Scope $scope): array
    {
        if (!$fetch->class instanceof Name || !$fetch->name instanceof Identifier) {
            return [];
        }

        $class = $scope->resolveName($fetch->class);

        if ($fetch->name->toLowerString() !== 'class') {
            return $this->report(Context::StaticAccess, $class, $fetch, null, $scope);
        }

        $config = $this->classItemConfig($fetch);

        return $config === null
            ? $this->report(Context::ClassConstant, $class, $fetch, null, $scope)
            : $this->report(Context::ClassItem, $class, $fetch, $config, $scope);
    }

    /**
     * Returns the configuration array whose single class item has `$value` as value, or `null`.
     */
    private function classItemConfig(Expr $value): Array_|null
    {
        $item = ParentLinks::of($value);
        $config = $item === null ? null : ParentLinks::of($item);

        // An array has only items as children, and a class item has the key `class` or `__class`, so `$value` is
        // the value of the item.
        return $config instanceof Array_ && ArrayItems::classItem($config) === $item ? $config : null;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function declaration(ClassLike $classLike, Scope $scope): array
    {
        if ($classLike instanceof Class_) {
            return [
                ...$this->names(Context::Extends, $classLike->extends === null ? [] : [$classLike->extends], $scope),
                ...$this->names(Context::Implements, $classLike->implements, $scope),
            ];
        }

        if ($classLike instanceof Interface_) {
            return $this->names(Context::Extends, $classLike->extends, $scope);
        }

        return $classLike instanceof Enum_ ? $this->names(Context::Implements, $classLike->implements, $scope) : [];
    }

    /**
     * Returns the class names that the group import `$use` imports, located at their items.
     *
     * @return list<Name>
     */
    private function groupNames(GroupUse $use): array
    {
        $names = [];

        foreach ($use->uses as $item) {
            if (($item->type === Use_::TYPE_UNKNOWN ? $use->type : $item->type) === Use_::TYPE_NORMAL) {
                $names[] = new Name($use->prefix->toString() . '\\' . $item->name->toString(), $item->getAttributes());
            }
        }

        return $names;
    }

    /**
     * @param list<object> $conditions
     */
    private function holds(array $conditions, Array_|null $config, string $class, Scope $scope): bool
    {
        foreach ($conditions as $condition) {
            if (!$condition instanceof OptionCondition || !$condition->matches($config, null, $class, $scope)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the label of `$context` in the subject of a finding.
     */
    private function label(Context $context): string
    {
        return match ($context) {
            Context::New => 'new',
            Context::Extends => 'extends',
            Context::Implements => 'implements',
            Context::Instanceof => 'instanceof',
            Context::Catch => 'catch',
            Context::ClassConstant => '::class',
            Context::StaticAccess => 'static access',
            Context::ClassString => 'class name string',
            Context::Import => 'use import',
            Context::ClassItem => 'class item',
            default => 'type declaration',
        };
    }

    /**
     * Returns the active detections at `$context` whose class is `$class`.
     *
     * @return list<Detection>
     */
    private function matching(Context $context, string $class): array
    {
        $detections = [];

        foreach ($this->registry->in($context) as $detection) {
            if (strcasecmp($detection->class, ltrim($class, '\\')) === 0) {
                $detections[] = $detection;
            }
        }

        return $detections;
    }

    /**
     * @param array<Name> $names
     *
     * @return list<IdentifierRuleError>
     */
    private function names(Context $context, array $names, Scope $scope): array
    {
        $errors = [];

        foreach ($names as $name) {
            $errors = [...$errors, ...$this->report($context, $name->toString(), $name, null, $scope)];
        }

        return $errors;
    }

    private function newConfig(New_ $new): Array_|null
    {
        $config = $new->getArgs()[0] ?? null;

        return $config?->value instanceof Array_ ? $config->value : null;
    }

    /**
     * Returns the findings of the detections at `$context` for the class `$class`, referenced by `$node`.
     *
     * @param Array_|null $config Configuration array of a `new` expression or class item, which the option conditions
     * read.
     *
     * @return list<IdentifierRuleError>
     */
    private function report(Context $context, string $class, Node $node, Array_|null $config, Scope $scope): array
    {
        $errors = [];

        foreach ($this->matching($context, $class) as $detection) {
            if (!$this->holds($detection->conditions, $config, $detection->class, $scope)) {
                continue;
            }

            $errors[] = $this->registry->error(
                $detection,
                "Reference to $detection->class ({$this->label($context)})",
                $node->getStartLine(),
                $this->holds($detection->setConditions, $config, $detection->class, $scope),
            );
        }

        return $errors;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function signature(FunctionLike $function, Scope $scope): array
    {
        $names = $this->typeNames($function->getReturnType());

        foreach ($function->getParams() as $param) {
            $names = [...$names, ...$this->typeNames($param->type)];
        }

        return $this->names(Context::Type, $names, $scope);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function string(String_ $string, Scope $scope): array
    {
        $item = ParentLinks::of($string);

        if ($item instanceof ArrayItem && $item->key === $string) {
            return [];
        }

        $config = $this->classItemConfig($string);

        return $config === null
            ? $this->report(Context::ClassString, $string->value, $string, null, $scope)
            : $this->report(Context::ClassItem, $string->value, $string, $config, $scope);
    }

    /**
     * Returns the class names of the type declaration `$type`.
     *
     * @return list<Name>
     */
    private function typeNames(ComplexType|Identifier|Name|null $type): array
    {
        if ($type instanceof Name) {
            return in_array($type->toLowerString(), ['self', 'static', 'parent'], true) ? [] : [$type];
        }

        if ($type instanceof NullableType) {
            return $this->typeNames($type->type);
        }

        $names = [];

        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            foreach ($type->types as $member) {
                $names = [...$names, ...$this->typeNames($member)];
            }
        }

        return $names;
    }
}

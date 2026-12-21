<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use yii\leap\config\ArrayItems;
use yii\leap\rules\condition\OptionAbsent;
use yii\leap\rules\condition\OptionCondition;

use function array_shift;

/**
 * Reports options of configuration arrays that configure a framework property that a Yii release removes or changes.
 *
 * Handles {@see Context::ClassConfig} (arrays with a `class` or `__class` item), {@see Context::NewConfig} (the first
 * argument of `new Foo([...])`), {@see Context::ValidatorRule} and {@see Context::EachRule} (validator rules in
 * `rules()` of a `yii\base\Model` subclass, by built-in alias or class name), and {@see Context::ComponentConfig}. The
 * configured class must reach the framework property, as {@see Members::reachesPropertyOf()} proves.
 *
 * @implements Rule<Node>
 */
final class ConfigurationRule extends DetectionRule implements Rule
{
    /**
     * Built-in validator aliases of the validators that the registry names, as `yii\validators\Validator` declares
     * them on every supported line.
     */
    private const array VALIDATORS = [
        'each' => 'yii\validators\EachValidator',
        'exist' => 'yii\validators\ExistValidator',
        'file' => 'yii\validators\FileValidator',
        'image' => 'yii\validators\ImageValidator',
        'unique' => 'yii\validators\UniqueValidator',
    ];

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof New_) {
            $config = $node->getArgs()[0] ?? null;

            return $node->class instanceof Name && $config?->value instanceof Array_
                ? $this->report(Context::NewConfig, $config->value, $scope->resolveName($node->class), false, $scope)
                : [];
        }

        if (!$node instanceof Array_) {
            return [];
        }

        $classItem = ArrayItems::classItem($node);

        if ($classItem !== null) {
            $class = ArrayItems::className($scope->getType($classItem->value));

            return $class === null ? [] : $this->report(Context::ClassConfig, $node, $class, false, $scope);
        }

        return [...$this->component($node, $scope), ...$this->rule($node, $scope)];
    }

    /**
     * Returns the findings for `$config` as the configuration of an application component without a `class` item.
     *
     * @return list<IdentifierRuleError>
     */
    private function component(Array_ $config, Scope $scope): array
    {
        $item = ParentLinks::of($config);
        $components = $item === null ? null : ParentLinks::of($item);
        $componentsItem = $components === null ? null : ParentLinks::of($components);

        if (
            !$item instanceof ArrayItem
            || !$item->key instanceof String_
            || !$componentsItem instanceof ArrayItem
            || !$componentsItem->key instanceof String_
            || $componentsItem->key->value !== 'components'
        ) {
            return [];
        }

        $class = $this->registry->componentClass($item->key->value);

        return $class === null ? [] : $this->report(Context::ComponentConfig, $config, $class, true, $scope);
    }

    /**
     * @param list<object> $conditions
     */
    private function holds(
        array $conditions,
        Array_ $config,
        ArrayItem|null $option,
        string $class,
        Scope $scope,
    ): bool {
        foreach ($conditions as $condition) {
            if (!$condition instanceof OptionCondition || !$condition->matches($config, $option, $class, $scope)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns whether `$conditions` make a detection match configurations without its option and `$config` provably
     * lacks the option `$option`.
     *
     * @param list<object> $conditions
     */
    private function matchesAbsence(array $conditions, Array_ $config, string $option): bool
    {
        foreach ($conditions as $condition) {
            if ($condition instanceof OptionAbsent) {
                return ArrayItems::lacks($config, $option);
            }
        }

        return false;
    }

    /**
     * Returns the findings of the detections at `$context` for `$config`, which configures `$class`.
     *
     * @param bool $assumed Whether the class comes from the `leap.componentClasses` assumption.
     *
     * @return list<IdentifierRuleError>
     */
    private function report(Context $context, Array_ $config, string $class, bool $assumed, Scope $scope): array
    {
        if (!$this->reflectionProvider->hasClass($class)) {
            return [];
        }

        $classReflection = $this->reflectionProvider->getClass($class);
        $errors = [];

        foreach ($this->registry->in($context) as $detection) {
            $option = ArrayItems::item($config, $detection->member);

            if (
                !Members::reachesPropertyOf($classReflection, $detection)
                || $option === null && !$this->matchesAbsence($detection->conditions, $config, $detection->member)
                || !$this->holds($detection->conditions, $config, $option, $class, $scope)
            ) {
                continue;
            }

            $errors[] = $this->registry->error(
                $detection,
                $option === null
                    ? "Configuration of $detection->class without option '$detection->member'"
                    : "Option '$detection->member' of $detection->class",
                ($option ?? $config)->getStartLine(),
                !$assumed && $this->holds($detection->setConditions, $config, $option, $class, $scope),
            );
        }

        return $errors;
    }

    /**
     * Returns the findings for `$rule` as a validator rule of a `rules()` method, and for the validator of the
     * `rule` option of an `each` rule.
     *
     * @return list<IdentifierRuleError>
     */
    private function rule(Array_ $rule, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        $items = $rule->items;
        $attributes = array_shift($items);
        $validatorItem = array_shift($items);

        if (
            $scope->getFunctionName() !== 'rules'
            || $classReflection === null
            || !$classReflection->is('yii\base\Model')
            || $attributes?->key !== null
            || $validatorItem === null
            || $validatorItem->key !== null
        ) {
            return [];
        }

        $validator = $this->validatorClass($validatorItem, $scope);

        if ($validator === null) {
            return [];
        }

        $errors = $this->report(Context::ValidatorRule, $rule, $validator, false, $scope);
        $each = $validator === self::VALIDATORS['each'] ? ArrayItems::item($rule, 'rule') : null;

        if ($each === null || !$each->value instanceof Array_) {
            return $errors;
        }

        $nestedItems = $each->value->items;
        $nested = array_shift($nestedItems);
        $nestedValidator = $nested !== null && $nested->key === null ? $this->validatorClass($nested, $scope) : null;

        return $nestedValidator === null
            ? $errors
            : [...$errors, ...$this->report(Context::EachRule, $each->value, $nestedValidator, false, $scope)];
    }

    /**
     * Returns the validator class that `$item` names by built-in alias or class name, or `null` for another value,
     * such as the name of an inline validator method.
     */
    private function validatorClass(ArrayItem $item, Scope $scope): string|null
    {
        $name = ArrayItems::className($scope->getType($item->value));

        if ($name === null) {
            return null;
        }

        return self::VALIDATORS[$name] ?? ($this->reflectionProvider->hasClass($name) ? $name : null);
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function assert;

/**
 * Replaces the `create_junction` migration template `@yii/views/createJunctionMigration.php`, deprecated since
 * Yii 2.0.8, with `@yii/views/createTableMigration.php`, the default template of that key in
 * `yii\console\controllers\MigrateController::$generatorTemplateFiles`.
 *
 * `MigrateController` does not pass the variables that the deprecated view reads, so the replaced configuration could
 * not generate a migration on Yii 2.0.x. Only an array item with the literal key `create_junction` and the literal
 * deprecated path is replaced.
 */
final class CreateJunctionMigrationTemplateRector extends AbstractRector implements DocumentedRuleInterface
{
    public function getNodeTypes(): array
    {
        return [ArrayItem::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace the deprecated create_junction migration template with the default create table template',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    $templates = ['create_junction' => '@yii/views/createJunctionMigration.php'];
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    $templates = ['create_junction' => '@yii/views/createTableMigration.php'];
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): ArrayItem|null
    {
        assert($node instanceof ArrayItem);

        if (
            !$node->key instanceof String_
            || $node->key->value !== 'create_junction'
            || !$node->value instanceof String_
            || $node->value->value !== '@yii/views/createJunctionMigration.php'
        ) {
            return null;
        }

        $node->value = new String_('@yii/views/createTableMigration.php');

        return $node;
    }
}

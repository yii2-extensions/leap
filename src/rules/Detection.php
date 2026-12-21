<?php

declare(strict_types=1);

namespace yii\leap\rules;

use yii\leap\rules\condition\CallCondition;
use yii\leap\rules\condition\DeclarationCondition;
use yii\leap\rules\condition\OptionCondition;
use yii\leap\rules\condition\TextCondition;

use function in_array;

/**
 * Represents one entry of the detection registry `config/detections.php`: a framework symbol, the positions at which
 * the detection rules report it, and the release, change and action that the finding names.
 *
 * Each detection rule handles a fixed set of {@see Context} values and reads the entries that list one of them.
 */
final readonly class Detection
{
    /**
     * @param string $id Inventory row IDs that the entry implements, such as `D07` or `V2054-02, C03`.
     * @param string $class Framework class, interface or trait that owns the symbol; empty for text entries.
     * @param string $member Method or property name; empty for class entries; regular expression for text entries.
     * @param non-empty-list<Context> $contexts Positions at which the symbol is reported.
     * @param string $release Yii release from which the change applies, in a form that `LeapSetList::upTo()` accepts.
     * @param Change $change Kind of change, which gives the error identifier.
     * @param string $message Text after the subject of the finding, naming the release, ending with a period.
     * @param string $tip Action that resolves the finding by hand.
     * @param list<CallCondition|DeclarationCondition|OptionCondition|TextCondition> $conditions Conditions that a
     * match must satisfy to be reported.
     * @param string|null $declaredBy For a member that the installed framework declares on every supported line, the
     * class that must declare it; `null` for a member that a release removes, which may be absent.
     * @param string|null $receiver Interface that is accepted as a call receiver besides `$class` and its subclasses,
     * for alias methods that the interface does not declare.
     * @param string|null $set Name of the `LeapSetList` constant whose Rector set rewrites the match.
     * @param list<CallCondition|DeclarationCondition|OptionCondition|TextCondition> $setConditions Conditions that a
     * match must also satisfy for the set to rewrite it; otherwise the finding carries `$tip`.
     */
    public function __construct(
        public string $id,
        public string $class,
        public string $member,
        public array $contexts,
        public string $release,
        public Change $change,
        public string $message,
        public string $tip,
        public array $conditions = [],
        public string|null $declaredBy = null,
        public string|null $receiver = null,
        public string|null $set = null,
        public array $setConditions = [],
    ) {}

    /**
     * Returns whether the entry reports its symbol at `$context`.
     */
    public function reportsAt(Context $context): bool
    {
        return in_array($context, $this->contexts, true);
    }
}

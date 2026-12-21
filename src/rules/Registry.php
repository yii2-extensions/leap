<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\LineRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Rules\TipRuleError;
use yii\leap\LeapSetList;
use yii\leap\YiiVersion;

use function array_filter;
use function array_values;
use function assert;
use function in_array;
use function is_string;
use function sprintf;
use function str_replace;
use function substr;

/**
 * Provides the detections active for the Yii version that the application targets, and builds their findings.
 *
 * A detection is active when its release is lower than or equal to the target, compared as
 * {@see LeapSetList::upTo()} compares versions, so the findings for a target match the Rector sets for it.
 */
final readonly class Registry
{
    /**
     * Path of the registry data file shipped with the package.
     */
    public const string FILE = __DIR__ . '/../../config/detections.php';

    /**
     * Detections whose release the target reaches, without the one-time changes of releases the application runs.
     *
     * @var array<int, Detection>
     */
    private array $detections;

    /**
     * @param string $targetYii Yii version that the application runs or upgrades to, such as `2.0.40` or `22.0`.
     * @param array<string, string> $componentClasses Application component ids mapped to the class that the analysis
     * assumes for them where the code does not name one; findings that rely on it never suggest a Rector set, because
     * the sets make no such assumption.
     * @param list<Detection>|null $detections Detections to filter, or `null` for the registry file.
     * @param string|null $currentYii Yii version that the application runs, or `null` when unknown. Changes that
     * apply once, when the application crosses their release (see {@see Change::appliesOnce()}), are left out for
     * the releases it reaches; deprecations and removals stay, because they remain to be resolved.
     *
     * @throws \InvalidArgumentException if `$targetYii`, `$currentYii` or a release is not a version that
     * `LeapSetList::upTo()` accepts.
     */
    public function __construct(
        private string $targetYii,
        private array $componentClasses = [],
        array|null $detections = null,
        string|null $currentYii = null,
    ) {
        $reachesYii22 = YiiVersion::isYii22(YiiVersion::normalize($targetYii));

        if ($currentYii !== null) {
            YiiVersion::normalize($currentYii);
        }

        $this->detections = array_filter(
            $detections ?? self::load(),
            static fn(Detection $detection): bool => (
                YiiVersion::covers($detection->release, $targetYii)
                || $reachesYii22
            )
                && (
                    $currentYii === null
                    || !$detection->change->appliesOnce()
                    || !YiiVersion::covers($detection->release, $currentYii)
                ),
        );
    }

    /**
     * Returns the class that the analysis assumes for the application component `$id`, or `null` when none is set.
     */
    public function componentClass(string $id): string|null
    {
        return $this->componentClasses[$id] ?? null;
    }

    /**
     * Returns the finding of `$detection` for `$subject` at line `$line`.
     *
     * @param string $subject Description of the code that the finding reports, such as `Call to Foo::bar()`.
     * @param bool $rewritten Whether the Rector set of the detection rewrites the reported code; the tip then names
     * the set instead of the manual action.
     */
    public function error(
        Detection $detection,
        string $subject,
        int $line,
        bool $rewritten,
    ): IdentifierRuleError&LineRuleError&TipRuleError {
        return RuleErrorBuilder::message("$subject: $detection->message")
            ->identifier($detection->change->value)
            ->tip($rewritten && $detection->set !== null ? $this->setTip($detection->set) : $detection->tip)
            ->line($line)
            ->build();
    }

    /**
     * Returns the active detections that report at `$context`.
     *
     * @return list<Detection>
     */
    public function in(Context $context): array
    {
        return array_values(
            array_filter(
                $this->detections,
                static fn(Detection $detection): bool => $detection->reportsAt($context),
            ),
        );
    }

    /**
     * Returns every entry of the registry file, active or not.
     *
     * @return list<Detection>
     */
    public static function load(): array
    {
        /** @var list<Detection> */
        return require self::FILE;
    }

    /**
     * Returns the tip that tells to run the `upTo()` sets including the set named `$set`.
     */
    private function setTip(string $set): string
    {
        $path = LeapSetList::{$set};

        assert(is_string($path));

        if (in_array($path, LeapSetList::upTo($this->targetYii), true)) {
            return sprintf(
                "Run Rector with LeapSetList::upTo('%s'); its set LeapSetList::%s rewrites this code.",
                $this->targetYii,
                $set,
            );
        }

        $release = $set === 'YII_22' ? '22.0' : str_replace('_', '.', substr($set, 4));

        return sprintf(
            "Once the application runs Yii %s, run Rector with LeapSetList::upTo('%s'); its set LeapSetList::%s rewrites"
            . ' this code.',
            $release,
            $release,
            $set,
        );
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

/**
 * Lists the outcomes of a runtime diagnostic check.
 */
enum Status: string
{
    /**
     * The environment does not meet a requirement of the target release; the diagnostic exits with a non-zero code.
     */
    case Fail = 'fail';

    /**
     * Information that needs no change for the target release, such as an optional conversion.
     */
    case Info = 'info';

    /**
     * The environment meets the requirement.
     */
    case Pass = 'pass';

    /**
     * The check did not run: it does not apply, or there is no console configuration to load, as the result states.
     */
    case Skipped = 'skipped';

    /**
     * The environment probably needs a change or a deployment step that the diagnostic cannot decide.
     */
    case Warning = 'warning';

    /**
     * Returns the label of the text format, such as `FAIL`.
     */
    public function label(): string
    {
        return match ($this) {
            self::Fail => 'FAIL',
            self::Info => 'INFO',
            self::Pass => 'PASS',
            self::Skipped => 'SKIP',
            self::Warning => 'WARN',
        };
    }
}

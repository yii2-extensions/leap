<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use function in_array;

/**
 * Represents the outcome of one runtime diagnostic check for one subject.
 */
final readonly class Result
{
    /**
     * Checks whose failure blocks the upgrade: neither a rewrite nor a Composer change makes this environment run the
     * target.
     */
    private const array BLOCKING = ['composer-platform', 'database', 'php'];

    /**
     * @param string $check Check identifier, such as `database` or `mssql-rbac`.
     * @param string $subject What was checked, such as a component ID or a quoted table column; never a credential.
     * @param Status $status Outcome.
     * @param string $observed Observed value.
     * @param string $required Value that the target release requires.
     * @param string $action What to do, or for a skipped check, why it was skipped.
     * @param array<string, bool|string> $fix Values of the action for a tool that applies it, such as a package and its
     * constraint; empty when the check gives none.
     */
    public function __construct(
        public string $check,
        public string $subject,
        public Status $status,
        public string $observed,
        public string $required,
        public string $action,
        public array $fix = [],
    ) {}

    /**
     * Returns whether the upgrade must not start before the finding is fixed; any other finding can be fixed during or
     * after the upgrade.
     */
    public function blocking(): bool
    {
        return $this->status === Status::Fail && in_array($this->check, self::BLOCKING, true);
    }

    /**
     * Returns the result as one line of text, such as
     * `[FAIL] database db: observed MySQL 5.7.44; required MySQL 8.0 or later; Upgrade the server ...`.
     */
    public function line(): string
    {
        $head = "[{$this->status->label()}] {$this->check} {$this->subject}: ";

        if ($this->status === Status::Skipped) {
            return "{$head}skipped: {$this->action}";
        }

        return "{$head}observed {$this->observed}; required {$this->required}; {$this->action}";
    }

    /**
     * Returns a skipped result whose action is the reason `$reason`.
     */
    public static function skipped(string $check, string $subject, string $reason): self
    {
        return new self($check, $subject, Status::Skipped, '', '', $reason);
    }

    /**
     * Returns the result as a map for the JSON format; `fix` is present only when the check gives one.
     *
     * @return array{check: string, subject: string, status: string, blocking: bool, observed: string, required: string, action: string, fix?: array<string, bool|string>}
     */
    public function toArray(): array
    {
        return [
            'check' => $this->check,
            'subject' => $this->subject,
            'status' => $this->status->value,
            'blocking' => $this->blocking(),
            'observed' => $this->observed,
            'required' => $this->required,
            'action' => $this->action,
            ...($this->fix === [] ? [] : ['fix' => $this->fix]),
        ];
    }
}

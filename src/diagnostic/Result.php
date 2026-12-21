<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

/**
 * Represents the outcome of one runtime diagnostic check for one subject.
 */
final readonly class Result
{
    /**
     * @param string $check Check identifier, such as `database` or `mssql-rbac`.
     * @param string $subject What was checked, such as a component ID or a quoted table column; never a credential.
     * @param Status $status Outcome.
     * @param string $observed Observed value.
     * @param string $required Value that the target release requires.
     * @param string $action What to do, or for a skipped check, why it was skipped.
     */
    public function __construct(
        public string $check,
        public string $subject,
        public Status $status,
        public string $observed,
        public string $required,
        public string $action,
    ) {}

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
     * Returns the result as a map for the JSON format.
     *
     * @return array{check: string, subject: string, status: string, observed: string, required: string, action: string}
     */
    public function toArray(): array
    {
        return [
            'check' => $this->check,
            'subject' => $this->subject,
            'status' => $this->status->value,
            'observed' => $this->observed,
            'required' => $this->required,
            'action' => $this->action,
        ];
    }
}

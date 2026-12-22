<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use function count;
use function json_encode;
use function sprintf;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Holds the results of a runtime diagnostic run and renders them as text or JSON.
 */
final readonly class Report
{
    /**
     * @param string $target Target Yii version, as given.
     * @param string $yiiVersion Yii version the application runs.
     * @param list<Result> $results Results in check order.
     * @param bool $application Whether the checks that need the configured application ran.
     */
    public function __construct(
        public string $target,
        public string $yiiVersion,
        public array $results,
        public bool $application = true,
    ) {}

    /**
     * Returns how many results have each status, keyed by status value, in a stable order.
     *
     * @return array{pass: int, fail: int, warning: int, info: int, skipped: int}
     */
    public function counts(): array
    {
        $counts = ['pass' => 0, 'fail' => 0, 'warning' => 0, 'info' => 0, 'skipped' => 0];

        foreach ($this->results as $result) {
            $counts[$result->status->value]++;
        }

        return $counts;
    }

    /**
     * Returns whether any check failed.
     */
    public function failed(): bool
    {
        return $this->counts()['fail'] > 0;
    }

    /**
     * Returns the report as a JSON document with the target, the Yii version, whether the configured application was
     * checked, the counts and every result.
     */
    public function json(): string
    {
        $results = [];

        foreach ($this->results as $result) {
            $results[] = $result->toArray();
        }

        return json_encode(
            [
                'target' => $this->target,
                'yii' => $this->yiiVersion,
                'application' => $this->application,
                'counts' => $this->counts(),
                'results' => $results,
            ],
            JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_PRETTY_PRINT
            | JSON_THROW_ON_ERROR
            | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * Returns the report as text: one line per result, then a summary line.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $lines = [];

        foreach ($this->results as $result) {
            $lines[] = $result->line();
        }

        $counts = $this->counts();
        $lines[] = sprintf(
            'Yii %s to %s: %d checks, %d passed, %d failed, %d warnings, %d info, %d skipped.',
            $this->yiiVersion,
            $this->target,
            count($this->results),
            $counts['pass'],
            $counts['fail'],
            $counts['warning'],
            $counts['info'],
            $counts['skipped'],
        );

        return $lines;
    }
}

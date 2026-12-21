<?php

declare(strict_types=1);

namespace yii\leap\tests\support;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use yii\leap\rules\Detection;
use yii\leap\rules\Registry;

use function error_reporting;
use function usort;

use const E_ALL;

/**
 * Runs a detection rule with a registry chosen by each test and compares every finding of a data file.
 *
 * Each test class runs its tests in separate processes. The test configuration loads the package `extension.neon`, whose parser visitor links the parents that the rules
 * read, and scans the fixtures so the analysis resolves the classes they declare.
 *
 * @template TRule of Rule
 *
 * @extends RuleTestCase<TRule>
 */
abstract class DetectionRuleTestCase extends RuleTestCase
{
    /**
     * Component ids mapped to classes for the registry of the test.
     *
     * @var array<string, string>
     */
    private array $componentClasses = [];

    /**
     * Detections of the registry of the test, or `null` for the registry file.
     *
     * @var list<Detection>|null
     */
    private array|null $detections = [];

    /**
     * Target Yii version of the registry of the test.
     */
    private string $target = '22.0';

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/detection-test.neon'];
    }

    /**
     * Keeps the global PHPStan state of the parent process.
     *
     * The test classes run their tests in separate processes, but PHPUnit also calls this hook in the parent, where
     * PHPStan would install its own reflection provider and PHP version over those of the Rector container that the
     * Rector set tests share.
     */
    public static function tearDownAfterClass(): void {}

    /**
     * Asserts the line, identifier, message and tip of every finding in `$file`, ordered by line and message.
     *
     * @param list<array{int, string, string, string}> $expected
     */
    protected function assertFindings(string $file, array $expected): void
    {
        $actual = [];

        foreach ($this->gatherAnalyserErrors([$file]) as $error) {
            $actual[] = [$error->getLine() ?? 0, (string) $error->getIdentifier(), $error->getMessage(), (string) $error->getTip()];
        }

        $order = static fn(array $a, array $b): int => [$a[0], $a[2], $a[1], $a[3]] <=> [$b[0], $b[2], $b[1], $b[3]];

        usort($actual, $order);
        usort($expected, $order);

        self::assertSame($expected, $actual, 'Lines, identifiers, messages and tips must match.');
    }

    /**
     * Returns the registry of the test.
     */
    protected function registry(): Registry
    {
        return new Registry($this->target, $this->componentClasses, $this->detections);
    }

    /**
     * Reports every PHP error that a rule raises during the analysis as a test failure.
     *
     * The analysis collects only the errors that `error_reporting()` includes, and in the rule tests it starts with
     * warnings excluded, so a rule that reads a property of `null` would pass silently.
     */
    protected function setUp(): void
    {
        parent::setUp();

        error_reporting(E_ALL);
    }

    /**
     * Sets the registry that the rule of the test reads.
     *
     * @param list<Detection>|null $detections Detections, or `null` for the registry file.
     * @param array<string, string> $componentClasses
     */
    protected function useRegistry(array|null $detections, string $target = '22.0', array $componentClasses = []): void
    {
        $this->detections = $detections;
        $this->target = $target;
        $this->componentClasses = $componentClasses;
    }
}

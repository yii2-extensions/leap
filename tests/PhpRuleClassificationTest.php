<?php

declare(strict_types=1);

namespace yii\leap\tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rector\Bridge\SetRectorsResolver;
use Rector\Config\RectorConfig;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Contract\Rector\RectorInterface;
use Rector\Exception\Configuration\InvalidConfigurationException;
use Rector\Set\ValueObject\SetList;
use Rector\ValueObject\PhpVersion;
use yii\leap\LeapSetList;

use function array_diff;
use function array_intersect;
use function array_keys;
use function array_map;
use function array_merge;
use function array_unique;
use function array_values;
use function chdir;
use function dirname;
use function getcwd;
use function glob;
use function is_string;
use function ksort;
use function preg_match;
use function serialize;
use function sort;
use function sprintf;
use function str_contains;

/**
 * Unit tests for the classification of Rector's PHP rules in `config/php-rules.php` against the installed Rector, and
 * for the rules that {@see LeapSetList::PHP} registers from it.
 *
 * A Rector release that adds, removes or changes a rule of its PHP sets fails these tests until the classification is
 * reviewed.
 */
final class PhpRuleClassificationTest extends TestCase
{
    private const string CLASSIFICATION = __DIR__ . '/../config/php-rules.php';

    /**
     * @return array<string, array{PhpVersion::*}>
     */
    public static function providePhpVersions(): array
    {
        $phpVersions = [];

        foreach (array_keys(self::perVersionSets()) as $phpVersion) {
            $phpVersions[sprintf('PHP %d', $phpVersion)] = [$phpVersion];
        }

        return $phpVersions;
    }

    public static function tearDownAfterClass(): void
    {
        // Rector's own test cases restore this PHP version after each test class.
        self::targetPhpVersion(PhpVersion::PHP_10);
    }

    public function testClassifiesEveryConfiguredRuleOfRectorPhpSets(): void
    {
        $rectorEntries = [];

        foreach (self::perVersionSets() as $phpVersion => $setFile) {
            foreach (self::resolveSet($setFile, PhpVersion::PHP_10)['configured'] as $rule => $configuration) {
                $rectorEntries[] = sprintf('%s@%d', $rule, $phpVersion);
            }
        }

        $classification = self::classification();
        $classifiedEntries = [];

        foreach ([...$classification['configured'], ...$classification['excludedConfigured']] as [$rule, $phpVersion]) {
            $classifiedEntries[] = sprintf('%s@%d', $rule, $phpVersion);
        }

        sort($rectorEntries);
        sort($classifiedEntries);

        self::assertSame($rectorEntries, $classifiedEntries, 'Configured rules of each version must be classified.');
    }

    public function testClassifiesEveryRuleOfRectorPhpSets(): void
    {
        $rectorRules = self::rectorRules();
        $classifiedRules = self::classification()['rules'];

        self::assertSame(
            [],
            array_values(array_diff($rectorRules, $classifiedRules)),
            'Rules new in Rector must be classified in config/php-rules.php.',
        );
        self::assertSame(
            [],
            array_values(array_diff($classifiedRules, $rectorRules)),
            'Rules removed from Rector must be removed from config/php-rules.php.',
        );
        self::assertSame($rectorRules, $classifiedRules, "Rules must keep Rector's registration order.");
    }

    /**
     * @param PhpVersion::* $phpVersion
     */
    #[DataProvider('providePhpVersions')]
    public function testCopiesConfiguredRulesOfVersionBasedSet(int $phpVersion): void
    {
        $expected = [];

        $classification = self::classification();

        foreach ([...$classification['configured'], ...$classification['excludedEntries']] as $entry) {
            if ($entry[1] <= $phpVersion) {
                $expected[$entry[0]] = array_merge($expected[$entry[0]] ?? [], $entry[2]);
            }
        }

        self::assertEquals(
            self::sortedEntries($expected),
            self::sortedEntries(self::resolveSet(SetList::PHP_VERSION_BASED_SET, $phpVersion)['configured']),
            'Configured rules, excluded entries and their PHP versions must match the version-based set.',
        );
    }

    public function testGivesEveryExcludedAndConstrainedRuleOneReason(): void
    {
        $classification = self::classification();
        $excluded = array_keys($classification['excluded']);
        $constrained = array_keys($classification['constrained']);

        self::assertSame([], array_diff($excluded, $classification['rules']), 'Excluded rules must be classified.');
        self::assertSame(
            [],
            array_diff($constrained, $classification['rules']),
            'Constrained rules must be classified.',
        );
        self::assertSame([], array_intersect($excluded, $constrained), 'A rule must not be excluded and constrained.');

        $reasons = [
            ...$classification['excluded'],
            ...$classification['constrained'],
            ...array_map(static fn(array $entry): string => $entry[2], $classification['excludedConfigured']),
            ...array_map(static fn(array $entry): string => $entry[3], $classification['excludedEntries']),
        ];

        foreach ($reasons as $reason) {
            self::assertNotSame('', $reason, 'Reason must not be empty.');
            self::assertFalse(str_contains($reason, "\n"), 'Reason must fit on one line.');
        }
    }

    public function testRegistersNoExcludedEntry(): void
    {
        $classification = self::classification();
        $registered = self::sortedEntries(self::resolveSet(LeapSetList::PHP, PhpVersion::PHP_10)['configured']);

        foreach ($classification['excludedEntries'] as [$rule, , $entries]) {
            self::assertNotSame([], $entries, 'Exclusion must name its entries.');

            foreach (array_keys(self::sortedEntries([$rule => $entries])[$rule] ?? []) as $key) {
                self::assertArrayNotHasKey($key, $registered[$rule] ?? [], 'Set must not register an excluded entry.');
            }
        }
    }

    public function testRegistersRulesThatAreNotExcluded(): void
    {
        $classification = self::classification();
        $registered = self::resolveSet(LeapSetList::PHP, PhpVersion::PHP_10);
        $expectedConfigured = [];

        foreach ($classification['configured'] as [$rule, , $configuration]) {
            $expectedConfigured[$rule] = array_merge($expectedConfigured[$rule] ?? [], $configuration);
        }

        self::assertSame(
            array_values(array_diff($classification['rules'], array_keys($classification['excluded']))),
            $registered['rules'],
            "Set must register every rule that is not excluded, in Rector's order.",
        );
        self::assertEquals($expectedConfigured, $registered['configured'], 'Set must register every configured rule.');
    }

    public function testThrowInvalidConfigurationExceptionWhenComposerJsonIsMissing(): void
    {
        $workingDirectory = getcwd();

        self::assertIsString($workingDirectory, 'Working directory must be known.');

        chdir(__DIR__ . '/sets');

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('We could not find local "composer.json" to determine your PHP version.');

        try {
            self::resolveSet(LeapSetList::PHP, PhpVersion::PHP_10);
        } finally {
            chdir($workingDirectory);
        }
    }

    /**
     * @return array{
     *     rules: list<class-string<RectorInterface>>,
     *     constrained: array<class-string<RectorInterface>, string>,
     *     excluded: array<class-string<RectorInterface>, string>,
     *     configured: list<array{class-string<ConfigurableRectorInterface>, PhpVersion::*, array<mixed>}>,
     *     excludedConfigured: list<array{class-string<ConfigurableRectorInterface>, PhpVersion::*, string}>,
     *     excludedEntries: list<array{class-string<ConfigurableRectorInterface>, PhpVersion::*, array<mixed>, string}>,
     * }
     */
    private static function classification(): array
    {
        /**
         * @var array{
         *     rules: list<class-string<RectorInterface>>,
         *     constrained: array<class-string<RectorInterface>, string>,
         *     excluded: array<class-string<RectorInterface>, string>,
         *     configured: list<array{class-string<ConfigurableRectorInterface>, PhpVersion::*, array<mixed>}>,
         *     excludedConfigured: list<array{class-string<ConfigurableRectorInterface>, PhpVersion::*, string}>,
         *     excludedEntries: list<array{class-string<ConfigurableRectorInterface>, PhpVersion::*, array<mixed>, string}>,
         * }
         */
        return require self::CLASSIFICATION;
    }

    /**
     * Returns the per-version PHP sets of the installed Rector (deprecated, but still shipped), keyed by PHP version.
     *
     * @return array<PhpVersion::*, string>
     */
    private static function perVersionSets(): array
    {
        $setFiles = glob(dirname(SetList::PHP_VERSION_BASED_SET) . '/php[0-9][0-9].php');

        self::assertIsArray($setFiles, 'Per-version sets must be listed.');

        $sets = [];

        foreach ($setFiles as $setFile) {
            self::assertSame(1, preg_match('/php(\d)(\d)\.php$/', $setFile, $matches), 'Set must name its version.');

            /** @var PhpVersion::* $phpVersion */
            $phpVersion = (int) $matches[1] * 10000 + (int) $matches[2] * 100;
            $sets[$phpVersion] = $setFile;
        }

        self::assertNotSame([], $sets, 'Rector must ship per-version sets.');

        return $sets;
    }

    /**
     * Returns every rule class of Rector's PHP sets: the version-based set first, in its registration order, then the
     * rules that only the polyfill set or a per-version set registers.
     *
     * @return list<class-string<RectorInterface>>
     */
    private static function rectorRules(): array
    {
        $rules = self::resolveSet(SetList::PHP_VERSION_BASED_SET, PhpVersion::PHP_10)['rules'];
        // `SetList::PHP_POLYFILLS` is internal; `withPhpSets()` adds the file of the same name.
        $polyfillSet = dirname(SetList::PHP_VERSION_BASED_SET) . '/php-polyfills.php';

        self::assertFileExists($polyfillSet, 'Rector must ship the polyfill set.');

        $otherSets = [$polyfillSet, ...self::perVersionSets()];

        foreach ($otherSets as $setFile) {
            $rules = [...$rules, ...self::resolveSet($setFile, PhpVersion::PHP_10)['rules']];
        }

        return array_values(array_unique($rules));
    }

    /**
     * Loads a set into a separate Rector configuration, the way Rector's bridge for third-party tools does, with the
     * PHP version that decides which configured rules the set binds.
     *
     * @param PhpVersion::* $phpVersion
     *
     * @return array{
     *     rules: list<class-string<RectorInterface>>,
     *     configured: array<class-string<RectorInterface>, array<mixed>>,
     * }
     */
    private static function resolveSet(string $setFile, int $phpVersion): array
    {
        self::targetPhpVersion($phpVersion);

        $rules = [];
        $configured = [];

        foreach ((new SetRectorsResolver())->resolveFromFilePathIncludingConfiguration($setFile) as $entry) {
            if (is_string($entry)) {
                $rules[] = $entry;

                continue;
            }

            foreach ($entry as $rule => $configuration) {
                $configured[$rule] = $configuration;
            }
        }

        return ['rules' => $rules, 'configured' => $configured];
    }

    /**
     * Returns the entries of each configured rule keyed by their serialized form, so lists compare whatever their order
     * and maps keep their keys.
     *
     * @param array<array-key, array<mixed>> $configured
     *
     * @return array<array-key, array<string, mixed>>
     */
    private static function sortedEntries(array $configured): array
    {
        $sorted = [];

        foreach ($configured as $rule => $entries) {
            $sorted[$rule] = [];

            foreach ($entries as $key => $entry) {
                $sorted[$rule][is_string($key) ? $key : serialize($entry)] = $entry;
            }

            ksort($sorted[$rule]);
        }

        return $sorted;
    }

    /**
     * @param PhpVersion::* $phpVersion
     */
    private static function targetPhpVersion(int $phpVersion): void
    {
        (new RectorConfig())->phpVersion($phpVersion);
    }
}

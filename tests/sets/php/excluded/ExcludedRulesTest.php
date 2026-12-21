<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\excluded;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Contract\Rector\RectorInterface;
use Rector\Testing\Fixture\FixtureSplitter;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

use function array_filter;
use function array_keys;
use function array_values;
use function basename;
use function dirname;
use function file_get_contents;
use function is_file;
use function preg_replace;
use function strrchr;
use function strtolower;
use function substr;

/**
 * Unit tests for the stock rules that {@see \yii\leap\LeapSetList::PHP} excludes, driven by the `.php.inc` fixtures in
 * `fixture/`, each showing the change that a `skip_` fixture of the set keeps out of the same input.
 */
final class ExcludedRulesTest extends AbstractRectorTestCase
{
    public function provideConfigFilePath(): string
    {
        return __DIR__ . '/config.php';
    }
    /**
     * @return array<string, array{string}>
     */
    public static function provideExcludedRules(): array
    {
        /** @var array{excluded: array<class-string<RectorInterface>, string>} $classification */
        $classification = require dirname(__DIR__, 4) . '/config/php-rules.php';

        $rules = [];

        foreach (array_keys($classification['excluded']) as $rule) {
            $rules[$rule] = [$rule];
        }

        return $rules;
    }

    /**
     * @return Iterator<string, array<int, string>>
     */
    public static function provideFixtures(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__ . '/fixture');
    }

    #[DataProvider('provideExcludedRules')]
    public function testExcludedRuleHasFixture(string $rule): void
    {
        $shortName = substr((string) strrchr($rule, '\\'), 1, -6);
        $fixtureName = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $shortName));

        self::assertFileExists(__DIR__ . "/fixture/{$fixtureName}.php.inc", 'Excluded rule must have a fixture.');
    }

    #[DataProvider('provideFixtures')]
    public function testRefactorFixture(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    #[DataProvider('provideFixtures')]
    public function testSetFixtureKeepsSameInput(string $filePath): void
    {
        $setFixtureName = 'skip_' . basename($filePath);
        $setFixtures = array_values(
            array_filter(
                [
                    dirname(__DIR__) . "/fixture/{$setFixtureName}",
                    dirname(__DIR__) . "/php74/fixture/{$setFixtureName}",
                ],
                is_file(...),
            ),
        );

        $parts = FixtureSplitter::splitFixtureFileContents(self::read($filePath));

        self::assertCount(1, $setFixtures, 'Exactly one set fixture must skip the input.');
        self::assertArrayHasKey(0, $parts, 'Fixture must hold an input.');
        self::assertSame(
            $parts[0],
            self::read($setFixtures[0]),
            'Set fixture must keep the input that the excluded rules change.',
        );
    }

    private static function read(string $filePath): string
    {
        $contents = file_get_contents($filePath);

        self::assertIsString($contents, 'Fixture must be readable.');

        return $contents;
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\php\userskip;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

use function dirname;

/**
 * Unit tests for the {@see \yii\leap\LeapSetList::PHP} Rector set combined with path skips of the excluded rules, which
 * must not enable those rules elsewhere, driven by the `skip_` fixtures of `tests/sets/php/fixture/`.
 */
final class UserSkipTest extends AbstractRectorTestCase
{
    public function provideConfigFilePath(): string
    {
        return __DIR__ . '/config.php';
    }
    /**
     * @return Iterator<string, array<int, string>>
     */
    public static function provideFixtures(): Iterator
    {
        return self::yieldFilesFromDirectory(dirname(__DIR__) . '/fixture', 'skip_*.php.inc');
    }

    #[DataProvider('provideFixtures')]
    public function testRefactorFixture(string $filePath): void
    {
        $this->doTestFile($filePath);
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\deprecations;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;
use yii\leap\LeapSetList;

/**
 * Unit tests for the {@see LeapSetList::DEPRECATIONS} Rector set, driven by the `.php.inc` fixtures in `fixture/`.
 */
final class DeprecationsSetTest extends AbstractRectorTestCase
{
    public function provideConfigFilePath(): string
    {
        return LeapSetList::DEPRECATIONS;
    }

    /**
     * @return Iterator<string, array<int, string>>
     */
    public static function provideFixtures(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__ . '/fixture');
    }

    #[DataProvider('provideFixtures')]
    public function testRefactorFixture(string $filePath): void
    {
        $this->doTestFile($filePath);
    }
}

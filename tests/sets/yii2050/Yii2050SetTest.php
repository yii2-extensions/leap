<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\yii2050;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;
use yii\leap\LeapSetList;

/**
 * Unit tests for the {@see LeapSetList::YII_2_0_50} Rector set, driven by the `.php.inc` fixtures in `fixture/`.
 */
final class Yii2050SetTest extends AbstractRectorTestCase
{
    public function provideConfigFilePath(): string
    {
        return LeapSetList::YII_2_0_50;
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

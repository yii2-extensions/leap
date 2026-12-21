<?php

declare(strict_types=1);

namespace yii\leap\tests\sets\stepping\upto2046;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;
use yii\leap\LeapSetList;

/**
 * Unit tests for the sets that {@see LeapSetList::upTo()} returns for Yii 2.0.46, driven by the `.php.inc` fixtures in
 * `fixture/`.
 */
final class UpTo2046Test extends AbstractRectorTestCase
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
        return self::yieldFilesFromDirectory(__DIR__ . '/fixture');
    }

    #[DataProvider('provideFixtures')]
    public function testRefactorFixture(string $filePath): void
    {
        $this->doTestFile($filePath);
    }
}

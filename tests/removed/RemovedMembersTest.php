<?php

declare(strict_types=1);

namespace yii\leap\tests\removed;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

/**
 * Unit tests for the deprecation rules on receivers whose framework class no longer declares the deprecated member, as
 * on Yii 22.0, driven by the `.php.inc` fixtures in `fixture/` and the stub classes in `tests/support/stub/`.
 */
final class RemovedMembersTest extends AbstractRectorTestCase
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

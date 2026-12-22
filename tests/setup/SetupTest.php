<?php

declare(strict_types=1);

namespace yii\leap\tests\setup;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use yii\leap\setup\Setup;
use yii\leap\tests\support\TemporaryApplication;

use function str_replace;

/**
 * Unit tests for {@see Setup}.
 *
 * {@see SetupProvider} for test case data providers.
 */
final class SetupTest extends TestCase
{
    private string $root = '';

    /**
     * @param array<string, string> $files
     */
    #[DataProviderExternal(SetupProvider::class, 'configurations')]
    public function testFiles(array $files, string $target, string $rector, string $phpstan): void
    {
        $this->root = TemporaryApplication::create($files);

        self::assertSame(
            ['rector.php' => $rector, 'phpstan-leap.neon' => $phpstan],
            Setup::detect($this->root, "$this->root/vendor", $target)->files(),
            'Generated files.',
        );
    }

    /**
     * @param list<string> $stubs
     */
    #[DataProviderExternal(SetupProvider::class, 'stubs')]
    public function testStubs(string $code, array $stubs): void
    {
        $this->root = TemporaryApplication::create(
            [...TemporaryApplication::composer([], []), 'config/a.php' => $code, 'config/b.php' => '<?php return [];'],
        );

        self::assertSame($stubs, Setup::detect($this->root, "$this->root/vendor", '22.0')->stubs, 'Stub files.');
    }

    public function testThrowInvalidArgumentExceptionForAnUnknownTarget(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected a Yii 2.0.x or Yii 22.x version, got "3.0".');

        Setup::detect(__DIR__, __DIR__ . '/vendor', '3.0');
    }

    public function testThrowRuntimeExceptionWhenNoSourceIsFound(): void
    {
        $this->root = TemporaryApplication::create(TemporaryApplication::composer([], []));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            "No PHP source directory found in '$this->root'; write rector.php and phpstan-leap.neon by hand.",
        );

        Setup::detect($this->root, "$this->root/vendor", '22.0');
    }

    public function testThrowRuntimeExceptionWhenTheRootHasNoComposerJson(): void
    {
        $this->root = TemporaryApplication::create(['src/A.php' => '<?php']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            "'$this->root' is not the root of the application that installs leap in '$this->root/vendor'; run the command "
            . 'from the directory of its composer.json.',
        );

        Setup::detect($this->root, "$this->root/vendor", '22.0');
    }

    public function testThrowRuntimeExceptionWhenTheVendorDirectoryIsOutsideTheRoot(): void
    {
        $this->root = TemporaryApplication::create(TemporaryApplication::composer([], []));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("'$this->root' is not the root of the application");

        Setup::detect($this->root, "$this->root-other/vendor", '22.0');
    }

    public function testThrowRuntimeExceptionWhenYiiIsNotInstalled(): void
    {
        $this->root = TemporaryApplication::create(['composer.json' => '{}', 'src/A.php' => '<?php']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("'vendor/yiisoft/yii2/Yii.php' does not exist; install yiisoft/yii2 first.");

        Setup::detect($this->root, "$this->root/vendor", '22.0');
    }

    public function testWindowsSeparators(): void
    {
        $this->root = TemporaryApplication::create([...TemporaryApplication::composer([], []), 'src/A.php' => '<?php']);

        self::assertSame(
            ['src'],
            Setup::detect(str_replace('/leap-app-', '\\leap-app-', $this->root), "$this->root\\vendor", '22.0')->paths,
            'Separators are normalized.',
        );
    }

    protected function tearDown(): void
    {
        if ($this->root !== '') {
            TemporaryApplication::remove($this->root);
        }
    }
}

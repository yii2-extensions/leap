<?php

declare(strict_types=1);

namespace yii\leap\tests\setup;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use yii\leap\setup\SourceTree;
use yii\leap\tests\support\TemporaryApplication;

use function array_fill_keys;
use function chmod;
use function is_readable;
use function symlink;

/**
 * Unit tests for {@see SourceTree}.
 *
 * {@see SourceTreeProvider} for test case data providers.
 */
final class SourceTreeTest extends TestCase
{
    /**
     * @param list<string> $files
     * @param list<string> $paths
     * @param list<string> $excluded
     * @param list<string> $sources
     */
    #[DataProviderExternal(SourceTreeProvider::class, 'layouts')]
    public function testLayout(string $composer, array $files, array $paths, array $excluded, array $sources, string $vendor = 'vendor'): void
    {
        $root = TemporaryApplication::create(['composer.json' => $composer, ...array_fill_keys($files, '<?php')]);

        try {
            $tree = SourceTree::scan($root, $vendor);
        } finally {
            TemporaryApplication::remove($root);
        }

        self::assertSame($paths, $tree->paths, 'Paths.');
        self::assertSame($excluded, $tree->excluded, 'Excluded paths.');
        self::assertSame($sources, $tree->files, 'PHP files.');
    }

    public function testMissingDirectoryHasNoSources(): void
    {
        self::assertSame([], SourceTree::scan(__DIR__ . '/missing', 'vendor')->paths, 'No path.');
    }

    public function testPathsThatCannotBeReadAreLeftOut(): void
    {
        $root = TemporaryApplication::create(['src/A.php' => '<?php', 'src/B.php' => '<?php', 'src/closed/C.php' => '<?php']);
        chmod("$root/src/B.php", 0);
        chmod("$root/src/closed", 0);

        try {
            if (is_readable("$root/src/B.php")) {
                self::markTestSkipped('The platform or the user ignores file modes.');
            }

            self::assertSame(['src/A.php'], SourceTree::scan($root, 'vendor')->files, 'Readable files.');
        } finally {
            chmod("$root/src/B.php", 0o644);
            chmod("$root/src/closed", 0o755);
            TemporaryApplication::remove($root);
        }
    }

    public function testSymbolicLinksBelowASourceAreNotFollowed(): void
    {
        $root = TemporaryApplication::create(['src/A.php' => '<?php', 'src/z/B.php' => '<?php']);

        try {
            if (!@symlink("$root/src", "$root/src/loop")) {
                self::markTestSkipped('The platform does not allow symbolic links.');
            }

            self::assertSame(['src/A.php', 'src/z/B.php'], SourceTree::scan($root, 'vendor')->files, 'Each file once.');
        } finally {
            TemporaryApplication::remove($root);
        }
    }

    public function testSymbolicLinksInTheRootAreSourcesOnlyWhenDeclared(): void
    {
        $root = TemporaryApplication::create(
            [
                '.shared/B.php' => '<?php',
                'composer.json' => '{"autoload": {"psr-4": {"shared\\\\": "declared"}}}',
                'src/A.php' => '<?php',
            ],
        );

        try {
            if (!@symlink("$root/.shared", "$root/declared") || !@symlink("$root/.shared", "$root/linked")) {
                self::markTestSkipped(
                    'The platform does not allow symbolic links.',
                );
            }

            $tree = SourceTree::scan($root, 'vendor');

            self::assertSame(
                [
                    'declared',
                    'src',
                ],
                $tree->paths,
                'Paths.',
            );
            self::assertSame(
                [
                    'declared/B.php',
                    'src/A.php',
                ],
                $tree->files,
                'PHP files.',
            );
        } finally {
            TemporaryApplication::remove($root);
        }
    }
}

<?php

declare(strict_types=1);

namespace yii\leap\setup;

use InvalidArgumentException;
use RuntimeException;
use yii\leap\diagnostic\ComposerMetadata;
use yii\leap\YiiVersion;

use function array_map;
use function file_get_contents;
use function implode;
use function is_file;
use function preg_match;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function var_export;

/**
 * Builds the Rector and PHPStan configuration files of an application for a target Yii release.
 *
 * Reads the application only; the caller writes {@see files()}.
 */
final readonly class Setup
{
    /**
     * PHPStan configuration with only the leap rules, relative to the application root.
     */
    public const string PHPSTAN = 'phpstan-leap.neon';
    /**
     * Rector configuration, relative to the application root.
     */
    public const string RECTOR = 'rector.php';

    /**
     * @param string $target Target Yii version, as given.
     * @param string|null $current Installed Yii version, or `null` when it is not one that leap knows.
     * @param string $vendor Composer vendor directory, relative to the application root.
     * @param list<string> $paths Source directories and files, relative to the application root.
     * @param list<string> $excluded Directories below `$paths` that are not sources.
     * @param list<string> $stubs Files below `$paths` that redeclare a framework class for IDE autocompletion.
     */
    private function __construct(
        private string $target,
        private string|null $current,
        private string $vendor,
        public array $paths,
        public array $excluded,
        public array $stubs,
    ) {}

    /**
     * Returns the setup of the application in `$root`, whose sources are those that {@see SourceTree} describes.
     *
     * A source file is a stub when it declares `Yii`, or another class of the framework, without a parent class:
     * PHPStan would read that class instead of the framework one and miss what the application calls on it.
     *
     * @param string $root Application root.
     * @param string $vendorPath Composer vendor directory of the application.
     * @param string $target Target Yii version, as for `LeapSetList::upTo()`.
     *
     * @throws InvalidArgumentException if `$target` is not a supported Yii version.
     * @throws RuntimeException if `$root` is not the root of an application with Yii installed, or has no PHP sources.
     */
    public static function detect(string $root, string $vendorPath, string $target): self
    {
        YiiVersion::normalize($target);

        $root = str_replace('\\', '/', $root);
        $vendorPath = str_replace('\\', '/', $vendorPath);

        if (!is_file("$root/composer.json") || !str_starts_with($vendorPath, "$root/")) {
            throw new RuntimeException(
                "'$root' is not the root of the application that installs leap in '$vendorPath'; run the command from "
                . 'the directory of its composer.json.',
            );
        }

        $vendor = substr($vendorPath, strlen("$root/"));

        if (!is_file("$vendorPath/yiisoft/yii2/Yii.php")) {
            throw new RuntimeException("'$vendor/yiisoft/yii2/Yii.php' does not exist; install yiisoft/yii2 first.");
        }

        $tree = SourceTree::scan($root, $vendor);

        if ($tree->paths === []) {
            throw new RuntimeException(
                "No PHP source directory found in '$root'; write " . self::RECTOR . ' and ' . self::PHPSTAN . ' by hand.',
            );
        }

        $stubs = [];

        foreach ($tree->files as $file) {
            if (self::isStub("$root/$file", "$vendorPath/yiisoft/yii2")) {
                $stubs[] = $file;
            }
        }

        return new self($target, self::installedYii($vendorPath), $vendor, $tree->paths, $tree->excluded, $stubs);
    }

    /**
     * Returns the contents of the configuration files, keyed by name.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        return [self::RECTOR => $this->rector(), self::PHPSTAN => $this->phpstan()];
    }

    private static function installedYii(string $vendorPath): string|null
    {
        foreach (ComposerMetadata::installed($vendorPath) ?? [] as $package) {
            if ($package['name'] === 'yiisoft/yii2') {
                try {
                    YiiVersion::normalize($package['version']);
                } catch (InvalidArgumentException) {
                    return null;
                }

                return $package['version'];
            }
        }

        return null;
    }

    private static function isStub(string $file, string $framework): bool
    {
        foreach (SourceFile::parse((string) file_get_contents($file))->classes as $class => $hasParent) {
            $isFrameworkClass = $class === 'Yii'
                || (
                    str_starts_with($class, 'yii\\')
                    && is_file($framework . '/' . str_replace('\\', '/', substr($class, strlen('yii\\'))) . '.php')
                );

            if ($isFrameworkClass && !$hasParent) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns a path as a NEON scalar, quoted when it holds a character with a meaning in NEON.
     */
    private static function neon(string $path): string
    {
        return preg_match('~^[\w./-]+$~', $path) === 1 ? $path : "'" . str_replace(['%', "'"], ['%%', "''"], $path) . "'";
    }

    /**
     * @param list<string> $paths
     */
    private static function neonList(array $paths): string
    {
        return implode('', array_map(static fn(string $path): string => '        - ' . self::neon($path) . "\n", $paths));
    }

    /**
     * @param list<string> $paths
     */
    private static function phpList(array $paths): string
    {
        return implode(
            '',
            array_map(static fn(string $path): string => '            __DIR__ . ' . var_export("/$path", true) . ",\n", $paths),
        );
    }

    private function phpstan(): string
    {
        $excluded = [...$this->excluded, ...$this->stubs];

        return "includes:\n"
            . '    - ' . self::neon("$this->vendor/yii2-extensions/leap/extension.neon") . "\n\n"
            . "parameters:\n"
            . "    customRulesetUsed: true\n"
            . "    paths:\n" . self::neonList($this->paths)
            . ($excluded === [] ? '' : "    excludePaths:\n" . self::neonList($excluded))
            . "    bootstrapFiles:\n" . self::neonList(["$this->vendor/yiisoft/yii2/Yii.php"])
            . "    leap:\n"
            . "        targetYii: '$this->target'\n"
            . ($this->current === null ? '' : "        currentYii: '$this->current'\n");
    }

    private function rector(): string
    {
        $excluded = [...$this->excluded, ...$this->stubs];

        return "<?php\n\n"
            . "declare(strict_types=1);\n\n"
            . "use Rector\\Config\\RectorConfig;\n"
            . "use yii\\leap\\LeapSetList;\n\n"
            . "\$config = RectorConfig::configure()\n"
            . "    ->withPaths(\n        [\n" . self::phpList($this->paths) . "        ],\n    )\n"
            . ($excluded === [] ? '' : "    ->withSkip(\n        [\n" . self::phpList($excluded) . "        ],\n    )\n")
            . '    ->withBootstrapFiles([__DIR__ . ' . var_export("/$this->vendor/yiisoft/yii2/Yii.php", true) . "])\n"
            . "    ->withSets(LeapSetList::upTo('$this->target'));\n\n"
            . "// Parallel workers start with PHP_BINARY, which is empty when PHP is embedded in another program.\n"
            . "return PHP_BINARY === '' ? \$config->withoutParallel() : \$config;\n";
    }
}

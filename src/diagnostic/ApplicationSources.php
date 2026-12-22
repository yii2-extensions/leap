<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use Composer\Autoload\ClassLoader;
use yii\BaseYii;
use yii\leap\setup\SourceFile;
use yii\leap\setup\SourceTree;

use function array_keys;
use function array_unique;
use function explode;
use function file_get_contents;
use function in_array;
use function is_array;
use function is_file;
use function is_string;
use function ltrim;
use function realpath;
use function sort;
use function str_replace;
use function strlen;
use function substr;

/**
 * Reads what the environment check needs from the PHP sources of an application, those that {@see SourceTree} finds in
 * {@see ComposerMetadata::directory()}. It never loads an application class.
 */
final readonly class ApplicationSources
{
    /**
     * @var array<string, SourceFile> Source files, by path relative to the root.
     */
    private array $files;

    private string $root;

    private string $vendorPath;

    public function __construct(string $vendorPath)
    {
        $this->vendorPath = str_replace('\\', '/', $vendorPath);
        $this->root = ComposerMetadata::directory($this->vendorPath);
        $vendor = ltrim(substr($this->vendorPath, strlen($this->root)), '/');

        $files = [];

        foreach (SourceTree::scan($this->root, $vendor)->files as $file) {
            $files[$file] = SourceFile::parse((string) file_get_contents("$this->root/$file"));
        }

        $this->files = $files;
    }

    /**
     * Returns the namespaces whose classes only the Yii 2.0.x autoloader finds, through the path alias of the same
     * name: the directory of the namespace, as a PSR-4 rule names it, and the classes by file. Returns `null` without
     * the files that Composer generates for its autoloader.
     *
     * @param bool $assumeAliases Whether to assume an alias for every top-level directory, as the advanced template
     * defines them, because no configuration could be loaded.
     *
     * @return array<string, array{path: string, classes: non-empty-array<string, string>}>|null
     */
    public function aliasNamespaces(bool $assumeAliases): array|null
    {
        $loader = $this->composerLoader();

        if ($loader === null) {
            return null;
        }

        $loaded = $this->loadedFiles();
        $namespaces = [];

        foreach ($this->files as $file => $source) {
            if (in_array(realpath("$this->root/$file"), $loaded, true)) {
                continue;
            }

            foreach (array_keys($source->classes) as $class) {
                $alias = $this->alias(
                    str_replace('\\', '/', $class) . '.php',
                    $file,
                    $assumeAliases,
                );

                if ($alias === null || $loader->findFile($class) !== false) {
                    continue;
                }

                $namespace = str_replace('/', '\\', $alias) . '\\';
                $namespaces[$namespace]['path'] = substr($file, 0, strlen($namespace) - strlen("$class.php"));

                $namespaces[$namespace]['classes'][$file] = $class;
            }
        }

        return $namespaces;
    }

    /**
     * Returns the qualified names that the sources use, in alphabetical order.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->files as $source) {
            $names = [
                ...$names,
                ...$source->names,
            ];
        }

        $names = array_unique($names);

        sort($names);

        return $names;
    }

    /**
     * Returns the name of the alias, without `@`, through which Yii 2.0.x finds `$file` for the class path `$path`, or
     * `null` when there is none.
     */
    private function alias(string $path, string $file, bool $assumeAliases): string|null
    {
        $rootAlias = BaseYii::getRootAlias("@$path");

        if (is_string($rootAlias) && realpath(BaseYii::getAlias("@$path")) === realpath("$this->root/$file")) {
            return substr($rootAlias, 1);
        }

        return $assumeAliases && $path === $file
            ? explode('/', $path)[0]
            : null;
    }

    /**
     * @return array<string, string>
     */
    private function classMap(): array
    {
        $map = [];

        foreach ($this->rules('autoload_classmap') ?? [] as $class => $files) {
            foreach ($files as $file) {
                $map[$class] = $file;
            }
        }

        return $map;
    }

    /**
     * Returns an unregistered loader with the rules of `vendor/composer/autoload_*.php`, or `null` when Composer has
     * not generated them.
     */
    private function composerLoader(): ClassLoader|null
    {
        $psr4 = $this->rules('autoload_psr4');

        if ($psr4 === null) {
            return null;
        }

        $loader = new ClassLoader();

        foreach ($psr4 as $prefix => $directories) {
            $loader->setPsr4($prefix, $directories);
        }

        foreach ($this->rules('autoload_namespaces') ?? [] as $prefix => $directories) {
            $loader->set($prefix, $directories);
        }

        $loader->addClassMap($this->classMap());

        return $loader;
    }

    /**
     * Returns the canonical paths of the files that Composer loads with its autoloader, from the `autoload.files`
     * rules; `false` for a file that does not exist.
     *
     * @return list<false|string>
     */
    private function loadedFiles(): array
    {
        $loaded = [];

        foreach ($this->rules('autoload_files') ?? [] as $files) {
            foreach ($files as $file) {
                $loaded[] = realpath($file);
            }
        }

        return $loaded;
    }

    /**
     * Returns the rules of a file that Composer generates, or `null` when it does not exist.
     *
     * @return array<string, list<string>>|null
     */
    private function rules(string $name): array|null
    {
        $path = "$this->vendorPath/composer/$name.php";

        if (!is_file($path)) {
            return null;
        }

        $data = require $path;

        $rules = [];

        foreach (is_array($data) ? $data : [] as $key => $paths) {
            foreach (is_array($paths) ? $paths : [$paths] as $value) {
                if (is_string($key) && is_string($value)) {
                    $rules[$key][] = $value;
                }
            }
        }

        return $rules;
    }
}

<?php

declare(strict_types=1);

use yii\leap\tests\support\FixtureClassLocator;

/*
 * Loads every package class before the tests run.
 *
 * When PHPStan locates a class through autoloading, it replaces the `file` stream wrapper and then restores PHP's
 * default one, which removes the include interceptor that Infection registers to load mutated code. A package class
 * autoloaded after that point would run unmutated, so mutants in lazily loaded classes would be reported as escaped.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$sourceFiles = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(dirname(__DIR__) . '/src', FilesystemIterator::SKIP_DOTS),
);

foreach ($sourceFiles as $sourceFile) {
    if ($sourceFile instanceof SplFileInfo && $sourceFile->getExtension() === 'php') {
        require_once $sourceFile->getPathname();
    }
}

// The detection rule tests resolve the classes of their fixtures through an autoloader that PHPStan reads.
FixtureClassLocator::register(__DIR__ . '/rules/data/fixtures');

<?php

declare(strict_types=1);

namespace yii\leap\tests\setup;

/**
 * Data provider for {@see SourceTreeTest} test cases.
 *
 * Provides application layouts: `composer.json`, files, and the expected paths, excluded paths and PHP files.
 */
final class SourceTreeProvider
{
    /**
     * @phpstan-return array<string, array{0: string, 1: list<string>, 2: list<string>, 3: list<string>, 4: list<string>, 5?: string}>
     */
    public static function layouts(): array
    {
        return [
            'basic template' => [
                '{"require": {}}',
                [
                    '.git/hook.php',
                    'c3.php',
                    'assets/AppAsset.php',
                    'config/web.php',
                    'controllers/SiteController.php',
                    'docs/guide.md',
                    'node_modules/tool/index.php',
                    'runtime/cache/a.php',
                    'vendor/autoload.php',
                    'views/site/index.php',
                    'web/index.php',
                    'web/assets/x.php',
                ],
                ['assets', 'config', 'controllers', 'views'],
                [],
                ['assets/AppAsset.php', 'config/web.php', 'controllers/SiteController.php', 'views/site/index.php'],
            ],
            'src layout' => [
                '{"autoload": {"psr-4": {"app\\\\": "src/"}}, "autoload-dev": {"psr-4": {"app\\\\tests\\\\": ["tests", "missing"]}}}',
                ['config/web.php', 'public/index.php', 'src/web/Controller.php', 'src/web/User.php', 'src/A.php', 'tests/ATest.php'],
                ['config', 'src', 'tests'],
                [],
                ['config/web.php', 'src/A.php', 'src/web/Controller.php', 'src/web/User.php', 'tests/ATest.php'],
            ],
            'advanced template' => [
                '{}',
                [
                    'common/models/User.php',
                    'frontend/controllers/A.php',
                    'frontend/runtime/x.php',
                    'frontend/web/index.php',
                    'frontend/widgets/B.php',
                ],
                ['common', 'frontend'],
                ['frontend/runtime', 'frontend/web'],
                ['common/models/User.php', 'frontend/controllers/A.php', 'frontend/widgets/B.php'],
            ],
            'declared paths win over the names and join their parents' => [
                '{"autoload": {"psr-4": {"": ".", "app\\\\": "./web\\\\", "a\\\\": ["", 5, "src/a/"]}, "psr-0": {"old": "lib/old"},'
                    . ' "classmap": ["runtime/Map.php"], "files": ["functions.php", "none.php"]}}',
                ['functions.php', 'lib/old/A.php', 'other.php', 'runtime/B.php', 'runtime/Map.php', 'src/a/A.php', 'web/index.php'],
                ['functions.php', 'lib', 'runtime/Map.php', 'src', 'web'],
                [],
                ['functions.php', 'lib/old/A.php', 'runtime/Map.php', 'src/a/A.php', 'web/index.php'],
            ],
            'declared directory below a source' => [
                '{"autoload": {"psr-4": {"r\\\\": "src/runtime"}}}',
                ['src/runtime/A.php', 'src/vendor/B.php'],
                ['src'],
                ['src/vendor'],
                ['src/runtime/A.php'],
            ],
            'declared paths below excluded directories' => [
                '{"autoload": {"psr-4": {"g\\\\": "src/runtime/build/generated", "w\\\\": "src/web/widgets"}, "files": ["src/runtime/keep.php"]}}',
                [
                    'src/A.php',
                    'src/runtime/build/generated/G.php',
                    'src/runtime/build/generated/deep/H.php',
                    'src/runtime/build/other/O.php',
                    'src/runtime/cache/C.php',
                    'src/runtime/keep.php',
                    'src/runtime/log.txt',
                    'src/runtime/state.php',
                    'src/web/index.php',
                    'src/web/widgets/W.php',
                ],
                ['src'],
                ['src/runtime/build/other', 'src/runtime/cache', 'src/runtime/state.php', 'src/web/index.php'],
                [
                    'src/A.php',
                    'src/runtime/build/generated/G.php',
                    'src/runtime/build/generated/deep/H.php',
                    'src/runtime/keep.php',
                    'src/web/widgets/W.php',
                ],
            ],
            'declared path that does not exist' => [
                '{"autoload": {"psr-4": {"g\\\\": "src/runtime/generated"}}}',
                ['src/A.php', 'src/runtime/cache/C.php'],
                ['src'],
                ['src/runtime'],
                ['src/A.php'],
            ],
            'declared hidden paths' => [
                '{"autoload": {"psr-4": {"g\\\\": "src/.gen", "d\\\\": "src/.gen/deep", "h\\\\": ".hidden/src"}}}',
                ['.hidden/src/H.php', '.hidden/B.php', 'src/.gen/G.php', 'src/.gen/deep/D.php', 'src/.other/O.php', 'src/A.php'],
                ['.hidden/src', 'src', 'src/.gen'],
                [],
                ['.hidden/src/H.php', 'src/A.php', 'src/.gen/G.php', 'src/.gen/deep/D.php'],
            ],
            'declared path inside the vendor directory' => [
                '{"autoload": {"classmap": ["lib/packages/legacy"]}}',
                ['lib/A.php', 'lib/packages/legacy/L.php'],
                ['lib'],
                ['lib/packages'],
                ['lib/A.php'],
                'lib/packages',
            ],
            'vendor directory with another name' => [
                '{"autoload": {"classmap": ["lib/packages"]}}',
                ['lib/A.php', 'lib/packages/P.php', 'web/A.php'],
                ['lib', 'web'],
                ['lib/packages'],
                ['lib/A.php', 'web/A.php'],
                'lib/packages',
            ],
            'unusable composer.json' => [
                '{"autoload": "x", "autoload-dev": {"psr-4": "src"}}',
                ['src/A.php'],
                ['src'],
                [],
                ['src/A.php'],
            ],
            'broken composer.json' => ['{', ['src/A.php'], ['src'], [], ['src/A.php']],
            'no sources' => ['{}', ['index.php', 'web/index.php'], [], [], []],
        ];
    }
}

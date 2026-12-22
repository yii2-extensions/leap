<?php

declare(strict_types=1);

namespace yii\leap\tests\setup;

use yii\leap\tests\support\TemporaryApplication;

/**
 * Data provider for {@see SetupTest} test cases.
 *
 * Provides applications with the configuration files expected for them, and source files with their classification.
 */
final class SetupProvider
{
    /**
     * @phpstan-return array<string, array{array<string, string>, string, string, string}>
     */
    public static function configurations(): array
    {
        return [
            'exclusions and a known Yii version' => [
                [
                    ...TemporaryApplication::composer([], ['vendor/other' => '1.0.0', 'yiisoft/yii2' => '2.0.56']),
                    'config/__autocomplete.php' => '<?php class Yii {}',
                    'config/web.php' => '<?php return [];',
                    '2026/A.php' => '<?php',
                    'null/A.php' => '<?php',
                    "it's 100%/A.php" => '<?php',
                    'my site/A.php' => '<?php',
                    'site/runtime/x.php' => '<?php',
                    'site/A.php' => '<?php',
                ],
                '22.0',
                <<<'PHP'
                <?php

                declare(strict_types=1);

                use Rector\Config\RectorConfig;
                use yii\leap\LeapSetList;

                $config = RectorConfig::configure()
                    ->withPaths(
                        [
                            __DIR__ . '/2026',
                            __DIR__ . '/config',
                            __DIR__ . '/it\'s 100%',
                            __DIR__ . '/my site',
                            __DIR__ . '/null',
                            __DIR__ . '/site',
                        ],
                    )
                    ->withSkip(
                        [
                            __DIR__ . '/site/runtime',
                            __DIR__ . '/config/__autocomplete.php',
                        ],
                    )
                    ->withBootstrapFiles([__DIR__ . '/vendor/yiisoft/yii2/Yii.php'])
                    ->withSets(LeapSetList::upTo('22.0'));

                // Parallel workers start with PHP_BINARY, which is empty when PHP is embedded in another program.
                return PHP_BINARY === '' ? $config->withoutParallel() : $config;

                PHP,
                <<<'NEON'
                includes:
                    - 'vendor/yii2-extensions/leap/extension.neon'

                parameters:
                    customRulesetUsed: true
                    paths:
                        - '2026'
                        - 'config'
                        - 'it''s 100%%'
                        - 'my site'
                        - 'null'
                        - 'site'
                    excludePaths:
                        - 'site/runtime'
                        - 'config/__autocomplete.php'
                    bootstrapFiles:
                        - 'vendor/yiisoft/yii2/Yii.php'
                    leap:
                        targetYii: '22.0'
                        currentYii: '2.0.56'

                NEON,
            ],
            'no exclusion and an unknown Yii version' => [
                [...TemporaryApplication::composer([], ['yiisoft/yii2' => 'dev-master']), 'src/A.php' => '<?php'],
                '2.0.36',
                <<<'PHP'
                <?php

                declare(strict_types=1);

                use Rector\Config\RectorConfig;
                use yii\leap\LeapSetList;

                $config = RectorConfig::configure()
                    ->withPaths(
                        [
                            __DIR__ . '/src',
                        ],
                    )
                    ->withBootstrapFiles([__DIR__ . '/vendor/yiisoft/yii2/Yii.php'])
                    ->withSets(LeapSetList::upTo('2.0.36'));

                // Parallel workers start with PHP_BINARY, which is empty when PHP is embedded in another program.
                return PHP_BINARY === '' ? $config->withoutParallel() : $config;

                PHP,
                <<<'NEON'
                includes:
                    - 'vendor/yii2-extensions/leap/extension.neon'

                parameters:
                    customRulesetUsed: true
                    paths:
                        - 'src'
                    bootstrapFiles:
                        - 'vendor/yiisoft/yii2/Yii.php'
                    leap:
                        targetYii: '2.0.36'

                NEON,
            ],
        ];
    }

    /**
     * @phpstan-return array<string, array{string, list<string>}>
     */
    public static function stubs(): array
    {
        return [
            'Yii without a parent' => ['<?php class Yii { public static $app; }', ['config/a.php']],
            'Yii with its parent' => ['<?php class Yii extends \yii\BaseYii {}', []],
            'framework class after an application class' => [
                '<?php namespace app { class A {} } namespace yii\web { class Application {} }',
                ['config/a.php'],
            ],
            'framework class with a parent' => ['<?php namespace yii\web; class Application extends \yii\base\Application {}', []],
            'extension class' => ['<?php namespace yii\web; class Custom {}', []],
            'application class' => ['<?php namespace app; class A {}', []],
            'class with the same short name' => ['<?php namespace app\web; class Application {}', []],
        ];
    }
}

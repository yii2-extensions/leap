<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use yii\BaseYii;
use yii\leap\diagnostic\ApplicationSources;
use yii\leap\tests\support\TemporaryApplication;
use yii\leap\tests\support\yii\YiiApplication;

use function array_column;
use function array_keys;

/**
 * Tests for {@see ApplicationSources} with the aliases of a Yii 2.0.56 console application.
 */
#[RunTestsInSeparateProcesses]
final class ApplicationSourcesTest extends TestCase
{
    private const array CLASSES = [
        'config/web.php' => '<?php return [];',
        'controllers/SiteController.php' => '<?php namespace app\controllers; class SiteController {}',
        'controllers/Moved.php' => '<?php namespace app\other; class Moved {}',
        'controllers/Other.php' => '<?php namespace unknown; class Other {}',
        'models/User.php' => '<?php namespace app\models; class Helper {} class User {}',
        'shared/lib/Tool.php' => '<?php namespace my\shared; class Tool {}',
    ];

    private string $root = '';

    public function testClassesThatComposerFinds(): void
    {
        $this->create(
            [
                'vendor/composer/autoload_psr4.php' => "<?php return ['app\\\\controllers\\\\' => [dirname(__DIR__, 2) . '/controllers'], 5 => ['x'], 'y\\\\' => [5]];",
                'vendor/composer/autoload_namespaces.php' => "<?php return ['my\\\\shared' => [dirname(__DIR__, 2) . '/psr0']];",
                'vendor/composer/autoload_classmap.php' => "<?php return ['z' => 'z.php', 'app\\\\models\\\\User' => dirname(__DIR__, 2) . '/models/User.php'];",
                'psr0/my/shared/Tool.php' => '',
            ],
        );

        self::assertSame([], (new ApplicationSources("$this->root/vendor"))->aliasNamespaces(false), 'PSR-4, PSR-0 and class map.');
    }

    public function testClassesThatComposerLoads(): void
    {
        $this->create(
            [
                'vendor/composer/autoload_psr4.php' => '<?php return [];',
                'vendor/composer/autoload_files.php' => "<?php return ['a' => dirname(__DIR__) . '/../shared/lib/Tool.php', 'b' => dirname(__DIR__, 2) . '/controllers/SiteController.php'];",
            ],
        );

        self::assertSame(
            ['app\\'],
            array_keys((new ApplicationSources("$this->root/vendor"))->aliasNamespaces(false) ?? []),
            'Namespaces.',
        );
        self::assertSame(
            [['models/User.php' => 'app\models\User']],
            array_column((new ApplicationSources("$this->root/vendor"))->aliasNamespaces(false) ?? [], 'classes'),
            'Classes of the files that autoload.files does not name.',
        );
    }

    public function testClassesThatOnlyAliasesFind(): void
    {
        $this->create(['vendor/composer/autoload_psr4.php' => '<?php return [];']);

        self::assertSame(
            [
                'app\\' => [
                    'path' => '',
                    'classes' => [
                        'controllers/SiteController.php' => 'app\controllers\SiteController',
                        'models/User.php' => 'app\models\User',
                    ],
                ],
                'my\shared\\' => ['path' => 'shared/lib/', 'classes' => ['shared/lib/Tool.php' => 'my\shared\Tool']],
            ],
            (new ApplicationSources("$this->root\\vendor"))->aliasNamespaces(false),
            'Classes whose file is the one of their alias, by alias.',
        );
    }

    public function testDirectoryOutsideTheRoot(): void
    {
        $this->create(
            [
                'site/composer.json' => '{"autoload": {"classmap": ["../common"]}}',
                'site/vendor/composer/autoload_psr4.php' => '<?php return 5;',
                'common/A.php' => '<?php namespace common; class A {}',
            ],
        );
        BaseYii::setAlias('@common', "$this->root/common");

        self::assertSame(
            ['common\\' => ['path' => '../common/', 'classes' => ['../common/A.php' => 'common\A']]],
            (new ApplicationSources("$this->root/site/vendor"))->aliasNamespaces(false),
            'Relative to the root, as Composer accepts it.',
        );
    }

    public function testNames(): void
    {
        $this->create(
            [
                'views/a.php' => '<?php use yii\web\View; use yii\helpers\Html;',
                'views/b.php' => '<?php \yii\web\View::class; b\b;',
            ],
        );

        self::assertSame(
            ['app\controllers', 'app\models', 'app\other', 'b\b', 'my\shared', 'yii\helpers\Html', 'yii\web\View'],
            (new ApplicationSources("$this->root/vendor"))->names(),
            'Sorted and unique.',
        );
    }

    public function testNestedVendorDirectory(): void
    {
        $this->create(
            [
                'lib/packages/composer/installed.php' => "<?php return ['root' => ['install_path' => __DIR__ . '/../../../']];",
                'lib/packages/A.php' => '<?php c\c;',
            ],
        );

        self::assertSame(
            ['app\controllers', 'app\models', 'app\other', 'my\shared'],
            (new ApplicationSources("$this->root/lib/packages"))->names(),
            'Sources of the application, without the packages.',
        );
    }

    public function testNoGeneratedAutoloader(): void
    {
        $this->create([]);

        self::assertNull((new ApplicationSources("$this->root/vendor"))->aliasNamespaces(false), 'Unknown.');
    }

    protected function tearDown(): void
    {
        TemporaryApplication::remove($this->root);
    }

    /**
     * @param array<string, string> $files
     */
    private function create(array $files): void
    {
        $this->root = TemporaryApplication::create([...self::CLASSES, ...$files]);
        YiiApplication::create(['basePath' => $this->root, 'aliases' => ['@my/shared' => "$this->root/shared/lib"]]);
    }
}

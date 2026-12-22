<?php

declare(strict_types=1);

namespace yii\leap\tests\console;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use yii\BaseYii;
use yii\leap\console\CommandLine;
use yii\leap\console\LeapController;
use yii\leap\tests\support\TemporaryApplication;
use yii\leap\tests\support\yii\BufferedLeapController;

use function define;
use function dirname;
use function file_get_contents;
use function get_defined_constants;
use function mkdir;
use function str_replace;

use const PHP_EOL;

/**
 * Tests for {@see CommandLine} on temporary applications; `check` runs on Yii 2.0.56.
 *
 * {@see CommandLineProvider} for test case data providers.
 */
final class CommandLineTest extends TestCase
{
    private const string CONFIG = <<<'PHP'
        <?php

        return [
            'id' => 'app',
            'basePath' => dirname(__DIR__),
            'container' => [
                'definitions' => [
                    \yii\leap\console\LeapController::class => \yii\leap\tests\support\yii\BufferedLeapController::class,
                ],
            ],
            'params' => [YII_ENV, YII_DEBUG, YII_ENV_DEV],
            'controllerMap' => CONTROLLERS,
        ];
        PHP;

    private string $error = '';

    private string $output = '';

    private string $root = '';

    /**
     * @param list<string> $arguments
     * @param list<bool|string> $constants
     */
    #[RunInSeparateProcess]
    #[DataProviderExternal(CommandLineProvider::class, 'checks')]
    public function testCheck(array $arguments, int $exitCode, string $output, array $constants, string $controllers): void
    {
        $config = str_replace('CONTROLLERS', $controllers, self::CONFIG);

        self::assertSame(
            $exitCode,
            $this->execute(['config/console.php' => $config, 'other/main.php' => $config], $arguments, self::vendor()),
            'Exit code of the action.',
        );

        $controller = BaseYii::$app?->controller;

        self::assertInstanceOf(BufferedLeapController::class, $controller, 'The controller of the package runs.');
        self::assertStringContainsString($output, $controller->output, 'Report.');
        self::assertSame($constants, BaseYii::$app?->params, 'YII_ENV, YII_DEBUG and YII_ENV_DEV of the configuration.');
        self::assertSame('', $this->error, 'Error output.');
    }

    #[RunInSeparateProcess]
    public function testCheckKeepsDefinedConstantsAndControllers(): void
    {
        define('YII_ENV', 'test');
        define('YII_DEBUG', false);

        $config = str_replace('CONTROLLERS', "['leap' => 'stdClass', 'own' => 'OwnController']", self::CONFIG);
        $this->execute(['config/console.php' => $config], ['check', '2.0.56'], self::vendor());

        self::assertSame(['test', false, false], BaseYii::$app?->params, 'Constants of the environment.');
        self::assertSame(
            ['leap' => LeapController::class, 'own' => 'OwnController'],
            [
                'leap' => BaseYii::$app->controllerMap['leap'] ?? null,
                'own' => BaseYii::$app->controllerMap['own'] ?? null,
            ],
            'Only leap is replaced.',
        );
    }

    #[RunInSeparateProcess]
    public function testCheckWithAnAbsoluteConfigurationAndAProductionEnvironment(): void
    {
        $this->root = TemporaryApplication::create(['main.php' => str_replace('CONTROLLERS', '5', self::CONFIG)]);
        $command = $this->command(dirname($this->root) . '/missing', self::vendor());

        self::assertSame(0, $command->run(['check', "--config=$this->root/main.php", '--env=prod', '2.0.56']), 'No failure.');
        // read from the constants defined at run time, which static analysis cannot resolve to a literal.
        $constants = get_defined_constants(true)['user'] ?? [];

        self::assertSame('prod', $constants['YII_ENV'] ?? null, 'Environment.');
        self::assertFalse($constants['YII_DEBUG'] ?? null, 'Debug mode.');
    }

    public function testCheckWithoutConfigurationOutsideAnApplication(): void
    {
        self::assertSame(64, $this->execute(['a.txt' => ''], ['check', '22.0']), 'Usage error.');
        self::assertStringStartsWith(
            "The console configuration 'config/console.php' does not exist; name it with --config=<file>.",
            $this->error,
            'Message.',
        );
    }

    #[RunInSeparateProcess]
    public function testCheckWithoutTheDefaultConfiguration(): void
    {
        $this->root = TemporaryApplication::create(self::application());
        $command = $this->command($this->root, self::vendor());
        require_once self::vendor() . '/yiisoft/yii2/Yii.php';
        BaseYii::$container->set(LeapController::class, BufferedLeapController::class);

        self::assertSame(0, $command->run(['check', '2.0.56', '--format=json']), 'No check that ran fails.');

        $controller = BaseYii::$app?->controller;

        self::assertInstanceOf(BufferedLeapController::class, $controller, 'The controller of the package runs.');
        self::assertStringContainsString('"application": false,', $controller->output, 'The report says so.');
        self::assertStringContainsString(
            "the console configuration 'config/console.php' does not exist; name one with --config=<file>",
            $controller->output,
            'Reason of the skipped checks.',
        );
        // Yii resolves both paths with the separators of the platform.
        self::assertSame(
            $this->root,
            str_replace('\\', '/', (string) BaseYii::$app?->getBasePath()),
            'Application root.',
        );
        self::assertSame(
            str_replace('\\', '/', self::vendor()),
            str_replace('\\', '/', (string) BaseYii::$app?->getVendorPath()),
            'Vendor directory of the application.',
        );
        self::assertSame('', $this->error, 'Error output.');
    }

    public function testHelp(): void
    {
        foreach (['help', '--help', '-h'] as $command) {
            $this->output = '';

            self::assertSame(0, $this->command(__DIR__, __DIR__)->run([$command]), 'Success.');
            self::assertStringStartsWith('Usage, from the root of the application:', $this->output, 'Usage.');
            self::assertStringEndsWith("\n                           --authManager name the components to inspect.\n", $this->output, 'Last lines.');
        }
    }

    public function testInitKeepsBothExistingFiles(): void
    {
        $files = [...self::application(), 'rector.php' => 'mine', 'phpstan-leap.neon' => 'mine'];

        self::assertSame(0, $this->execute($files, ['init', '22.0']), 'Both files exist.');
        self::assertSame(
            'Kept rector.php, which exists; pass --overwrite to replace it.' . PHP_EOL
            . 'Kept phpstan-leap.neon, which exists; pass --overwrite to replace it.' . PHP_EOL,
            $this->output,
            'No sources of files that were not written.',
        );
        self::assertSame('', $this->error, 'Error output.');
        self::assertSame('mine', file_get_contents("$this->root/rector.php"), 'Contents.');
    }

    public function testInitOverwrites(): void
    {
        $files = [...self::application(), 'phpstan-leap.neon' => 'mine'];

        self::assertSame(0, $this->execute($files, ['init', '--overwrite', '22.0']), 'Success.');
        self::assertStringStartsWith(
            'Created rector.php' . PHP_EOL . 'Replaced phpstan-leap.neon' . PHP_EOL,
            $this->output,
            'What happened to each file.',
        );
        self::assertStringContainsString("targetYii: '22.0'", (string) file_get_contents("$this->root/phpstan-leap.neon"), 'Contents.');
    }

    public function testInitReportsAFileThatCannotBeWritten(): void
    {
        $this->root = TemporaryApplication::create(self::application());
        mkdir("$this->root/rector.php");

        self::assertSame(1, $this->command($this->root, "$this->root/vendor")->run(['init', '22.0', '--overwrite']), 'Failure.');
        self::assertSame("'rector.php' could not be written in '$this->root'." . PHP_EOL, $this->error, 'Name.');
        self::assertSame('', $this->output, 'Nothing written.');
    }

    public function testInitWithoutExclusions(): void
    {
        $this->execute(self::application(), ['init', '22.0']);

        self::assertStringEndsWith('Sources: src' . PHP_EOL, $this->output, 'No further line.');
    }

    public function testInitWritesTheConfiguration(): void
    {
        $files = [
            ...self::application(),
            'site/runtime/a.php' => '<?php',
            'site/web/index.php' => '<?php',
            'site/A.php' => '<?php',
            'site/Yii.php' => '<?php class Yii {}',
            'site/ide.php' => '<?php class Yii {}',
        ];

        self::assertSame(0, $this->execute($files, ['init', '22.0']), 'Success.');
        self::assertSame(
            'Created rector.php' . PHP_EOL
            . 'Created phpstan-leap.neon' . PHP_EOL
            . 'Sources: site, src' . PHP_EOL
            . 'Left out: site/runtime, site/web' . PHP_EOL
            . 'Left out, redeclares a framework class: site/Yii.php, site/ide.php' . PHP_EOL,
            $this->output,
            'Report.',
        );
        self::assertStringContainsString("upTo('22.0')", (string) file_get_contents("$this->root/rector.php"), 'Contents.');
        self::assertSame('', $this->error, 'Error output.');
    }

    public function testInitWritesTheMissingFile(): void
    {
        $files = [...self::application(), 'phpstan-leap.neon' => 'mine'];

        self::assertSame(0, $this->execute($files, ['init', '22.0']), 'Both files exist.');
        self::assertSame(
            'Created rector.php' . PHP_EOL
            . 'Kept phpstan-leap.neon, which exists; pass --overwrite to replace it.' . PHP_EOL
            . 'Sources: src' . PHP_EOL,
            $this->output,
            'What happened to each file.',
        );
        self::assertStringContainsString("upTo('22.0')", (string) file_get_contents("$this->root/rector.php"), 'New file.');
        self::assertSame('mine', file_get_contents("$this->root/phpstan-leap.neon"), 'Existing file.');
    }

    /**
     * @param list<string> $arguments
     */
    #[RunInSeparateProcess]
    #[DataProviderExternal(CommandLineProvider::class, 'usageErrors')]
    public function testUsageError(array $arguments, string $message): void
    {
        self::assertSame(64, $this->execute([...self::application(), 'five.php' => '<?php return 5;'], $arguments, self::vendor()), 'Usage error.');
        self::assertSame($message . PHP_EOL . "Run 'leap help' for the usage." . PHP_EOL, $this->error, 'Message.');
        self::assertSame('', $this->output, 'No output.');
    }

    protected function tearDown(): void
    {
        if ($this->root !== '') {
            TemporaryApplication::remove($this->root);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function application(): array
    {
        return [...TemporaryApplication::composer([], []), 'src/A.php' => '<?php'];
    }

    private function command(string $root, string $vendorPath): CommandLine
    {
        return new CommandLine(
            $root,
            $vendorPath,
            function (string $text): void {
                $this->output .= $text;
            },
            function (string $text): void {
                $this->error .= $text;
            },
        );
    }

    /**
     * @param array<string, string> $files
     * @param list<string> $arguments
     */
    private function execute(array $files, array $arguments, string|null $vendorPath = null): int
    {
        $this->root = TemporaryApplication::create($files);

        return $this->command($this->root, $vendorPath ?? "$this->root/vendor")->run($arguments);
    }

    private static function vendor(): string
    {
        return dirname(__DIR__, 2) . '/vendor';
    }
}

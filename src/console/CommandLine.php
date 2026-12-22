<?php

declare(strict_types=1);

namespace yii\leap\console;

use Closure;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use yii\console\Application;
use yii\console\ExitCode;
use yii\leap\setup\Setup;

use function array_shift;
use function class_exists;
use function count;
use function define;
use function defined;
use function file_put_contents;
use function implode;
use function in_array;
use function is_array;
use function is_file;
use function preg_match;
use function str_starts_with;

use const PHP_EOL;

/**
 * Runs `vendor/bin/leap` from the root of an application: `init` writes its Rector and PHPStan configuration, and
 * `check` runs {@see LeapController} without registering it in the `controllerMap` of the application.
 *
 * It never runs Rector, PHPStan or Composer.
 */
final readonly class CommandLine
{
    /**
     * Console configuration of an application, relative to its root.
     */
    private const string CONFIG = 'config/console.php';

    private const array USAGE = [
        'Usage, from the root of the application:',
        '',
        '  leap init <target> [--overwrite]',
        '      Writes rector.php and phpstan-leap.neon for the upgrade to the Yii version <target>, such as 22.0.',
        '      A file that exists is kept.',
        '      --overwrite          Replaces the files that exist.',
        '',
        '  leap check <target> [--config=<file>] [--env=<name>] [options of leap/check]',
        '      Checks the environment of the application against <target>, as `php yii leap/check` does.',
        '      --config=<file>      Console configuration of the application; config/console.php by default. Without',
        '                           that default file, the checks of the application components are skipped.',
        '      --env=<name>         Value of YII_ENV; dev by default. YII_DEBUG is false for prod and true otherwise.',
        '      --format=text|json   Output format; text by default. --session, --sessionTable, --sessionDb and',
        '                           --authManager name the components to inspect.',
        '',
    ];

    /**
     * @param string $root Application root.
     * @param string $vendorPath Composer vendor directory of the application.
     * @param Closure(string): mixed $output Writes to the standard output.
     * @param Closure(string): mixed $error Writes to the error output.
     */
    public function __construct(
        private string $root,
        private string $vendorPath,
        private Closure $output,
        private Closure $error,
    ) {}

    /**
     * Runs the command that `$arguments`, the arguments after the script name, describe.
     *
     * @param list<string> $arguments
     *
     * @throws Throwable if the configuration of the application fails to load.
     *
     * @return int Exit code: `64` for a usage error, `1` when `init` cannot write the configuration, and the code of
     * {@see LeapController::actionCheck()} for `check`.
     */
    public function run(array $arguments): int
    {
        $command = array_shift($arguments);

        try {
            return match ($command) {
                'check' => $this->check($arguments),
                'init' => $this->init($arguments),
                '--help', '-h', 'help' => $this->help(),
                null => throw new UsageException('Expected a command: init or check.'),
                default => throw new UsageException("Unknown command '$command': expected init or check."),
            };
        } catch (UsageException $e) {
            ($this->error)($e->getMessage() . PHP_EOL . "Run 'leap help' for the usage." . PHP_EOL);

            return ExitCode::USAGE;
        }
    }

    /**
     * Runs the console application of `--config` with the controller of the package added, passing it every other
     * argument. When the default configuration does not exist, a console application without components takes its place.
     *
     * @param list<string> $arguments
     */
    private function check(array $arguments): int
    {
        $file = self::CONFIG;
        $named = false;
        $environment = 'dev';
        $forwarded = [];

        foreach ($arguments as $argument) {
            if (preg_match('/^--(config|env)=(.+)/', $argument, $matches) !== 1) {
                $forwarded[] = $argument;
            } elseif ($matches[1] === 'config') {
                $file = $matches[2];
                $named = true;
            } else {
                $environment = $matches[2];
            }
        }

        $path = is_file("$this->root/$file") ? "$this->root/$file" : $file;
        $exists = is_file($path);

        if (!$exists && ($named || !is_file("$this->root/composer.json"))) {
            throw new UsageException(
                "The console configuration '$file' does not exist; name it with --config=<file>.",
            );
        }

        // The entry script of an application defines these constants before it loads the framework.
        if (!defined('YII_DEBUG')) {
            define('YII_DEBUG', $environment !== 'prod');
        }

        if (!defined('YII_ENV')) {
            define('YII_ENV', $environment);
        }

        if (!class_exists('Yii')) {
            require "$this->vendorPath/yiisoft/yii2/Yii.php";
        }

        $config = $exists
            ? (static fn(): mixed => require $path)()
            : ['id' => 'leap', 'basePath' => $this->root, 'vendorPath' => $this->vendorPath];

        if (!is_array($config)) {
            throw new UsageException("The console configuration '$file' does not return an array.");
        }

        $controllers = $config['controllerMap'] ?? [];

        $leap = $exists ? LeapController::class : ['class' => LeapController::class, 'missingConfiguration' => $file];

        $config['controllerMap'] = ['leap' => $leap] + (is_array($controllers) ? $controllers : []);
        $_SERVER['argv'] = ['leap', 'leap/check', ...$forwarded];

        return (new Application($config))->run();
    }

    private function help(): int
    {
        ($this->output)(implode("\n", self::USAGE));

        return ExitCode::OK;
    }

    /**
     * Writes the configuration files, keeping those that exist unless `--overwrite` is passed.
     *
     * @param list<string> $arguments
     */
    private function init(array $arguments): int
    {
        $overwrite = in_array('--overwrite', $arguments, true);

        $targets = [];

        foreach ($arguments as $argument) {
            if (!str_starts_with($argument, '-')) {
                $targets[] = $argument;
            } elseif ($argument !== '--overwrite') {
                throw new UsageException(
                    "Unknown option '$argument' of init: expected --overwrite.",
                );
            }
        }

        if (count($targets) !== 1) {
            throw new UsageException(
                'Expected one target Yii version, such as: leap init 22.0',
            );
        }

        [$target] = $targets;

        try {
            $setup = Setup::detect($this->root, $this->vendorPath, $target);

            $written = $this->write($setup->files(), $overwrite);
        } catch (InvalidArgumentException $e) {
            throw new UsageException(
                $e->getMessage(),
                previous: $e,
            );
        } catch (RuntimeException $e) {
            ($this->error)($e->getMessage() . PHP_EOL);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (!$written) {
            return ExitCode::OK;
        }

        $lines = ['Sources: ' . implode(', ', $setup->paths)];

        if ($setup->excluded !== []) {
            $lines[] = 'Left out: ' . implode(', ', $setup->excluded);
        }

        if ($setup->stubs !== []) {
            $lines[] = 'Left out, redeclares a framework class: ' . implode(', ', $setup->stubs);
        }

        ($this->output)(implode(PHP_EOL, $lines) . PHP_EOL);

        return ExitCode::OK;
    }

    /**
     * @param array<string, string> $files
     *
     * @throws RuntimeException if a file cannot be written.
     *
     * @return bool Whether a file was written.
     */
    private function write(array $files, bool $overwrite): bool
    {
        $written = false;

        foreach ($files as $name => $contents) {
            $exists = is_file("$this->root/$name");

            if ($exists && !$overwrite) {
                ($this->output)("Kept $name, which exists; pass --overwrite to replace it." . PHP_EOL);

                continue;
            }

            if (@file_put_contents("$this->root/$name", $contents) === false) {
                throw new RuntimeException(
                    "'$name' could not be written in '$this->root'."
                );
            }

            ($this->output)(($exists ? 'Replaced ' : 'Created ') . $name . PHP_EOL);

            $written = true;
        }

        return $written;
    }
}

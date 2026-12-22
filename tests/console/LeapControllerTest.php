<?php

declare(strict_types=1);

namespace yii\leap\tests\console;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use yii\base\InvalidConfigException;
use yii\BaseYii;
use yii\console\Application;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\leap\console\LeapController;
use yii\leap\tests\support\yii\BufferedLeapController;
use yii\leap\tests\support\yii\YiiApplication;
use yii\web\DbSession;

use function json_decode;

use const PHP_EOL;

/**
 * End-to-end tests for {@see LeapController} in a Yii 2.0.56 console application with an in-memory SQLite connection,
 * run through the application router as `php yii leap/check` runs it.
 */
#[RunTestsInSeparateProcesses]
final class LeapControllerTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../diagnostic/fixture';

    public function testCheckExitsWithOneWhenACheckFails(): void
    {
        [$exitCode, $controller] = self::check(['22.0']);

        self::assertSame(ExitCode::UNSPECIFIED_ERROR, $exitCode, 'The widget rejects Yii 22.0.');
        self::assertStringContainsString('[FAIL] composer-yii vendor/widget:', $controller->output, 'Failing line.');
    }

    public function testCheckIsTheDefaultAction(): void
    {
        $app = self::application();

        $exitCode = $app->runAction('leap', ['2.0.56']);

        self::assertSame(ExitCode::OK, $exitCode, 'The route without action runs the check.');
    }

    public function testCheckPrintsOneLinePerCheckAndExitsWithZero(): void
    {
        [$exitCode, $controller] = self::check(['2.0.56']);

        self::assertSame(ExitCode::OK, $exitCode, 'No failure.');
        self::assertStringStartsWith('[PASS] php console: observed PHP ', $controller->output, 'First line.');
        self::assertStringContainsString(
            '[SKIP] mssql-session session: skipped: the session column change belongs to Yii 22.0' . PHP_EOL,
            $controller->output,
            'Skipped checks are printed with the reason.',
        );
        self::assertStringEndsWith(
            'Yii 2.0.56 to 2.0.56: 18 checks, 3 passed, 0 failed, 0 warnings, 2 info, 13 skipped.' . PHP_EOL,
            $controller->output,
            'Summary line last.',
        );
        self::assertSame('', $controller->error, 'Nothing on the error stream.');
    }

    public function testInvalidFormatIsAUsageError(): void
    {
        [$exitCode, $controller] = self::check(['22.0', 'format' => 'xml']);

        self::assertSame(ExitCode::USAGE, $exitCode, 'Usage error.');
        self::assertSame("Invalid format 'xml': expected 'text' or 'json'." . PHP_EOL, $controller->error, 'Error message.');
        self::assertSame('', $controller->output, 'No report.');
    }

    public function testInvalidTargetIsAUsageError(): void
    {
        [$exitCode, $controller] = self::check(['3.0']);

        self::assertSame(ExitCode::USAGE, $exitCode, 'Usage error.');
        self::assertSame('Expected a Yii 2.0.x or Yii 22.x version, got "3.0".' . PHP_EOL, $controller->error, 'Error message.');
        self::assertSame('', $controller->output, 'No report.');
    }

    public function testJsonFormat(): void
    {
        [$exitCode, $controller] = self::check(['22.0', 'format' => 'json']);
        $report = json_decode($controller->output, true);

        self::assertSame(ExitCode::UNSPECIFIED_ERROR, $exitCode, 'Exit code does not depend on the format.');
        self::assertIsArray($report, 'One JSON document.');
        self::assertSame('22.0', $report['target'] ?? null, 'Target.');
        self::assertStringContainsString('"fail": 1,', $controller->output, 'Counts.');
    }

    public function testOptionsOfTheCheckAction(): void
    {
        $controller = new LeapController('leap', self::application());

        self::assertSame(
            ['color', 'interactive', 'help', 'silentExitOnException', 'authManager', 'format', 'session', 'sessionDb', 'sessionTable'],
            $controller->options('check'),
            'Inherited options, then the check options.',
        );
        self::assertSame(['color', 'interactive', 'help', 'silentExitOnException'], $controller->options('other'), 'Other actions.');
        self::assertSame('check', $controller->defaultAction, 'Default action.');
    }

    public function testSessionOptionsReachTheDiagnostic(): void
    {
        [, $controller] = self::check(
            ['22.0', 'sessionTable' => 'web_session', 'sessionDb' => 'sessionDb', 'session' => 'unused', 'authManager' => 'acl'],
            ['sessionDb' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:'], 'unused' => ['class' => DbSession::class]],
        );

        self::assertStringContainsString(
            "[SKIP] mssql-session web_session: skipped: the session connection uses the 'sqlite' driver, not SQL Server" . PHP_EOL,
            $controller->output,
            'The table option is used on the connection option.',
        );
        self::assertStringContainsString(
            "[SKIP] mssql-rbac acl: skipped: the application has no yii\\rbac\\DbManager component 'acl'" . PHP_EOL,
            $controller->output,
            'The DbManager option is used.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenNoApplicationIsRunning(): void
    {
        $controller = new BufferedLeapController('leap', self::application());
        BaseYii::$app = null;

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('The diagnostic runs inside a Yii application.');

        $controller->actionCheck('22.0');
    }

    /**
     * @param array<string, mixed> $components
     */
    private static function application(array $components = []): Application
    {
        return YiiApplication::create(
            [
                'vendorPath' => self::FIXTURES . '/composer1/packages',
                'controllerMap' => ['leap' => BufferedLeapController::class],
                'components' => $components,
            ],
        );
    }

    /**
     * @param array<int|string, string> $params
     * @param array<string, mixed> $components
     *
     * @return array{int, BufferedLeapController}
     */
    private static function check(array $params, array $components = []): array
    {
        $app = self::application($components);
        $controller = new BufferedLeapController('leap', $app);

        $exitCode = $controller->runAction('check', $params);

        self::assertIsInt($exitCode, 'The action returns an exit code.');

        return [$exitCode, $controller];
    }
}

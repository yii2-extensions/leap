<?php

declare(strict_types=1);

namespace yii\leap\console;

use InvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\BaseYii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\leap\diagnostic\Diagnostic;
use yii\leap\diagnostic\Options;
use yii\leap\YiiVersion;

use function implode;
use function in_array;

use const PHP_EOL;

/**
 * Checks whether the running environment of the application meets the requirements of a target Yii release.
 *
 * `vendor/bin/leap check 22.0` runs it without registration. To run it through the application's own entry script,
 * register it in the console application configuration:
 *
 * ```php
 * 'controllerMap' => [
 *     'leap' => \yii\leap\console\LeapController::class,
 * ],
 * ```
 *
 * Then run `php yii leap/check 22.0`. The command only reads: it never changes the application, its database or its
 * files. It prints one line per check (or a JSON document with `--format=json`) and exits with code `1` when a check
 * fails, `64` for an invalid target or option, and `0` otherwise, so it can gate a deployment.
 */
class LeapController extends Controller
{
    /**
     * ID of the `DbManager` component inspected on SQL Server.
     */
    public string $authManager = 'authManager';
    /**
     * @var string The action run without an action ID.
     */
    public $defaultAction = 'check';

    /**
     * Output format: `text` (one line per check) or `json`.
     */
    public string $format = 'text';

    /**
     * Console configuration that `vendor/bin/leap check` did not find, which skips the checks of the application
     * components; not an option of the command.
     */
    public string|null $missingConfiguration = null;

    /**
     * ID of the `DbSession` component inspected on SQL Server.
     */
    public string $session = 'session';

    /**
     * ID of the connection of `--sessionTable`.
     */
    public string $sessionDb = 'db';

    /**
     * Session table to inspect on `--sessionDb` instead of the `DbSession` component, for a console application that
     * does not configure the session of the web application.
     */
    public string|null $sessionTable = null;

    /**
     * Checks the running environment against the requirements of the target Yii release.
     *
     * @param string $target Target Yii version, as for `LeapSetList::upTo()`: such as `2.0.50`, `2.0.x-dev` or `22.0`.
     *
     * @return int Exit code: `0` without failures, `1` when a check fails, `64` for an invalid target or format.
     */
    public function actionCheck(string $target): int
    {
        if (!in_array($this->format, ['json', 'text'], true)) {
            $this->stderr(
                "Invalid format '{$this->format}': expected 'text' or 'json'." . PHP_EOL,
            );

            return ExitCode::USAGE;
        }

        try {
            YiiVersion::normalize($target);
        } catch (InvalidArgumentException $e) {
            $this->stderr(
                $e->getMessage() . PHP_EOL,
            );

            return ExitCode::USAGE;
        }

        $diagnostic = new Diagnostic(
            BaseYii::$app ?? throw new InvalidConfigException(
                'The diagnostic runs inside a Yii application.',
            ),
            new Options($this->session, $this->sessionTable, $this->sessionDb, $this->authManager),
            missingConfiguration: $this->missingConfiguration,
        );

        $report = $diagnostic->run($target);

        $this->stdout(
            ($this->format === 'json' ? $report->json() : implode(PHP_EOL, $report->lines())) . PHP_EOL,
        );

        return $report->failed() ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * @return array<string>
     */
    public function options($actionID): array
    {
        $options = parent::options($actionID);

        if ($actionID === 'check') {
            $options = [
                ...$options,
                'authManager',
                'format',
                'session',
                'sessionDb',
                'sessionTable',
            ];
        }

        return $options;
    }
}

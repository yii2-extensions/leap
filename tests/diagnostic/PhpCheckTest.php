<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\PhpCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;

/**
 * Unit tests for {@see PhpCheck}.
 */
final class PhpCheckTest extends TestCase
{
    public function testPlatformBelowTheFloorFails(): void
    {
        self::assertEquals(
            new Result(
                'composer-platform',
                'config.platform.php',
                Status::Fail,
                '7.4.33',
                'unset, or PHP 8.3 or later',
                'raise config.platform.php in composer.json to 8.3 or later, or remove it, before the Composer switch to '
                . 'Yii 22.0; Composer refuses the target release otherwise.',
            ),
            PhpCheck::platform('7.4.33', true, '22.0'),
            'Failure.',
        );
    }

    public function testPlatformMeetingTheFloorPasses(): void
    {
        self::assertEquals(
            new Result('composer-platform', 'config.platform.php', Status::Pass, '8.3', 'unset, or PHP 8.3 or later', 'none.'),
            PhpCheck::platform('8.3', true, '22.0'),
            'Pass.',
        );
    }

    public function testPlatformUnsetPasses(): void
    {
        self::assertEquals(
            new Result(
                'composer-platform',
                'config.platform.php',
                Status::Pass,
                'unset',
                'unset, or PHP 7.4 or later',
                'none; Composer resolves the dependencies against the PHP that runs it.',
            ),
            PhpCheck::platform(null, true, '2.0.55'),
            'Pass.',
        );
    }

    public function testPlatformWithoutComposerJsonIsSkipped(): void
    {
        self::assertEquals(
            Result::skipped('composer-platform', 'composer.json', 'no composer.json in the parent directory of the vendor path'),
            PhpCheck::platform('7.4', false, '22.0'),
            'Skipped.',
        );
    }

    public function testRunBelowTheFloorFails(): void
    {
        self::assertEquals(
            new Result(
                'php',
                'console',
                Status::Fail,
                'PHP 7.4.33',
                'PHP 8.3 or later',
                'upgrade PHP for the console and the web server to 8.3 or later before the switch to Yii 22.0.',
            ),
            PhpCheck::run('7.4.33', '22.0'),
            'Failure.',
        );
    }

    public function testRunMeetingTheFloorPasses(): void
    {
        self::assertEquals(
            new Result(
                'php',
                'console',
                Status::Pass,
                'PHP 7.3.0',
                'PHP 7.3 or later',
                'none; the web server may run another PHP version, check it as well.',
            ),
            PhpCheck::run('7.3.0', '2.0.50'),
            'Pass.',
        );
    }
}

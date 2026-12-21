<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;
use yii\leap\diagnostic\YiiCheck;

/**
 * Unit tests for {@see YiiCheck}.
 */
final class YiiCheckTest extends TestCase
{
    public function testCurrentAtOrAboveTheTargetIsInformation(): void
    {
        self::assertEquals(
            new Result(
                'yii',
                'yiisoft/yii2',
                Status::Info,
                'Yii 2.0.50',
                'a version below Yii 2.0.50',
                'the application already runs Yii 2.0.50 or later; run the diagnostic for the next target.',
            ),
            YiiCheck::run('2.0.50', '2.0.50'),
            'Information.',
        );
    }

    public function testCurrentBelowTheSupportedStartWarns(): void
    {
        $result = YiiCheck::run('2.0.12', '2.0.14');

        self::assertSame(Status::Warning, $result->status, 'Unsupported current version.');
        self::assertSame('Yii 2.0.13 or later', $result->required, 'Required starting point.');
    }

    public function testLatestReleaseBeforeYii22Passes(): void
    {
        self::assertEquals(
            new Result('yii', 'yiisoft/yii2', Status::Pass, 'Yii 2.0.56', 'a version below Yii 22.0', 'none.'),
            YiiCheck::run('2.0.56', '22.0'),
            'Pass.',
        );
    }

    public function testOlderReleaseBeforeYii22Warns(): void
    {
        self::assertEquals(
            new Result(
                'yii',
                'yiisoft/yii2',
                Status::Warning,
                'Yii 2.0.55',
                'Yii 2.0.56 before Yii 22.0',
                'update to the latest Yii 2.0.x release and apply its UPGRADE.md notes first, as the Yii 22.0 upgrade '
                . 'guide recommends.',
            ),
            YiiCheck::run('2.0.55', '22.0'),
            'Warning.',
        );
    }

    public function testStepBetween2xReleasesPasses(): void
    {
        self::assertSame(Status::Pass, YiiCheck::run('2.0.13', '2.0.36')->status, 'Any 2.0.x step.');
    }
}

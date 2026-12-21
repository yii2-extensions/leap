<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\rules\Change;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\Registry;

use function array_filter;
use function array_map;
use function array_values;

/**
 * Unit tests for {@see Registry}.
 */
final class RegistryTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function provideSetTips(): array
    {
        return [
            'release set included in the target' => [
                '2.0.30',
                'YII_2_0_14',
                "Run Rector with LeapSetList::upTo('2.0.30'); its set LeapSetList::YII_2_0_14 rewrites this code.",
            ],
            'release set above the target' => [
                '2.0.30',
                'YII_2_0_46',
                "Once the application runs Yii 2.0.46, run Rector with LeapSetList::upTo('2.0.46'); its set "
                . 'LeapSetList::YII_2_0_46 rewrites this code.',
            ],
            'Yii 22.0 set above the target' => [
                '2.0.55',
                'YII_22',
                "Once the application runs Yii 22.0, run Rector with LeapSetList::upTo('22.0'); its set "
                . 'LeapSetList::YII_22 rewrites this code.',
            ],
            'Yii 22.0 set included in the target' => [
                '22.0',
                'YII_22',
                "Run Rector with LeapSetList::upTo('22.0'); its set LeapSetList::YII_22 rewrites this code.",
            ],
        ];
    }
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function provideTargets(): array
    {
        return [
            'below every release' => ['2.0.13', []],
            'first release' => ['2.0.14', ['T14']],
            'patch release' => ['2.0.14.1', ['T14', 'T1401']],
            'between releases' => ['2.0.45', ['T14', 'T1401']],
            'development version of a release' => ['2.0.46-dev', ['T14', 'T1401']],
            'release' => ['2.0.46', ['T14', 'T1401', 'T46']],
            'branch of the 2.0.x line' => ['2.0.x-dev', ['T14', 'T1401', 'T46']],
            'Yii 22.0' => ['22.0', ['T14', 'T1401', 'T46', 'T22']],
            'Yii 22.0 branch' => ['22.0.x-dev', ['T14', 'T1401', 'T46', 'T22']],
            'Yii 22.0 pre-release' => ['22.0.0-beta1', ['T14', 'T1401', 'T46', 'T22']],
            'Yii 22.0 development version in uppercase' => ['22.0.0-DEV', ['T14', 'T1401', 'T46', 'T22']],
            'development version of a release in uppercase' => ['2.0.46-DEV', ['T14', 'T1401']],
        ];
    }

    public function testBuildTheFindingWithTheManualTipWhenTheSetDoesNotApply(): void
    {
        $registry = new Registry('22.0', [], []);
        $error = $registry->error(self::detection('T01', '2.0.14', 'YII_2_0_14'), 'Call to Foo::bar()', 12, false);

        self::assertSame('Call to Foo::bar(): changed in Yii 2.0.14.', $error->getMessage(), 'Message: subject then text.');
        self::assertSame('leap.changedBehavior', $error->getIdentifier(), 'Identifier must come from the change.');
        self::assertSame('Review the code.', $error->getTip(), 'Tip must be the manual action.');
        self::assertSame(12, $error->getLine(), 'Line must be the given one.');
    }

    public function testBuildTheFindingWithTheManualTipWithoutSet(): void
    {
        $error = (new Registry('22.0', [], []))->error(self::detection('T01', '2.0.14'), 'Call to Foo::bar()', 3, true);

        self::assertSame('Review the code.', $error->getTip(), 'Without a set, the tip must be the manual action.');
    }

    #[DataProvider('provideSetTips')]
    public function testBuildTheSetTipForTheTarget(string $target, string $set, string $tip): void
    {
        $error = (new Registry($target, [], []))->error(self::detection('T01', '2.0.14', $set), 'Use', 1, true);

        self::assertSame($tip, $error->getTip(), 'Tip must name the upTo() target that includes the set.');
    }

    public function testLeaveOutTheOneTimeChangesOfReleasesThatTheApplicationRuns(): void
    {
        $detections = [];

        foreach (Change::cases() as $change) {
            foreach (['2.0.14', '2.0.46'] as $release) {
                $detections[] = self::detection("$change->name $release", $release, change: $change);
            }
        }

        $registry = new Registry('22.0', [], $detections, '2.0.30');

        self::assertSame(
            [
                'ChangedBehavior 2.0.46',
                'ChangedSignature 2.0.46',
                'DeprecatedMember 2.0.14',
                'DeprecatedMember 2.0.46',
                'MemberCollision 2.0.46',
                'RemovedClass 2.0.14',
                'RemovedClass 2.0.46',
                'RemovedMethod 2.0.14',
                'RemovedMethod 2.0.46',
                'RemovedPath 2.0.14',
                'RemovedPath 2.0.46',
                'RemovedProperty 2.0.14',
                'RemovedProperty 2.0.46',
            ],
            array_map(static fn(Detection $detection): string => $detection->id, $registry->in(Context::Call)),
            'Only one-time changes of crossed releases may be left out.',
        );
    }

    public function testLoadEveryEntryOfTheRegistryFile(): void
    {
        $detections = Registry::load();
        $active = array_values(
            array_filter(
                $detections,
                static fn(Detection $detection): bool => $detection->reportsAt(Context::Call),
            ),
        );

        self::assertNotSame([], $detections, 'Registry file must have entries.');
        self::assertEquals($active, (new Registry('22.0'))->in(Context::Call), 'Registry must read the file by default.');
    }

    public function testMapComponentIdsToTheirAssumedClass(): void
    {
        $registry = new Registry('22.0', ['cache' => 'yii\caching\Cache'], []);

        self::assertSame('yii\caching\Cache', $registry->componentClass('cache'), 'Mapped id must resolve.');
        self::assertNull($registry->componentClass('db'), "Unmapped id must give 'null'.");
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideTargets')]
    public function testReturnTheDetectionsWhoseReleaseTheTargetReaches(string $target, array $expected): void
    {
        $registry = new Registry(
            $target,
            [],
            [
                self::detection('T14', '2.0.14'),
                self::detection('T1401', '2.0.14.1'),
                self::detection('T46', '2.0.46'),
                self::detection('T22', '22.0'),
                self::detection('TFetch', '2.0.14', contexts: [Context::Fetch]),
            ],
        );

        self::assertSame(
            $expected,
            array_map(static fn(Detection $detection): string => $detection->id, $registry->in(Context::Call)),
            'Active detections at the context must match the target.',
        );
    }

    public function testThrowInvalidArgumentExceptionForUnsupportedCurrentVersion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected a Yii 2.0.x or Yii 22.x version, got "3.0".');

        new Registry('22.0', [], [], '3.0');
    }

    public function testThrowInvalidArgumentExceptionForUnsupportedRelease(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected a Yii 2.0.x or Yii 22.x version, got "2.1".');

        new Registry('22.0', [], [self::detection('T01', '2.1')]);
    }

    public function testThrowInvalidArgumentExceptionForUnsupportedTarget(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected a Yii version from the supported starting point "2.0.13", got "2.0.12".');

        new Registry('2.0.12', [], []);
    }

    /**
     * @param non-empty-list<Context> $contexts
     */
    private static function detection(
        string $id,
        string $release,
        string|null $set = null,
        array $contexts = [Context::Call],
        Change $change = Change::ChangedBehavior,
    ): Detection {
        return new Detection(
            id: $id,
            class: 'Foo',
            member: 'bar',
            contexts: $contexts,
            release: $release,
            change: $change,
            message: "changed in Yii $release.",
            tip: 'Review the code.',
            set: $set,
        );
    }
}

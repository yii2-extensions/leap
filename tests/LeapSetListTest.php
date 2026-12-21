<?php

declare(strict_types=1);

namespace yii\leap\tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use yii\leap\LeapSetList;

use function sprintf;

/**
 * Unit tests for {@see LeapSetList} set paths and the version-addressed stacking of {@see LeapSetList::upTo()}.
 */
final class LeapSetListTest extends TestCase
{
    private const array ALL_RELEASE_SETS = [
        LeapSetList::YII_2_0_14,
        LeapSetList::YII_2_0_36,
        LeapSetList::YII_2_0_44,
        LeapSetList::YII_2_0_46,
        LeapSetList::YII_2_0_49,
        LeapSetList::YII_2_0_50,
    ];

    /**
     * @return array<string, array{mixed}>
     */
    public static function provideSetConstants(): array
    {
        $sets = [];

        foreach ((new ReflectionClass(LeapSetList::class))->getReflectionConstants() as $constant) {
            if ($constant->isPublic()) {
                $sets[$constant->getName()] = [$constant->getValue()];
            }
        }

        return $sets;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideUninterpretableVersions(): array
    {
        return [
            'branch name' => ['dev-master'],
            'wildcard without dev suffix' => ['2.0.x'],
            'five numeric parts' => ['2.0.14.1.2'],
            'patch suffix' => ['2.0.14-p1'],
            'suffix without separator' => ['2.0.14RC1'],
            'leading text' => ['yii-2.0.14'],
            'trailing text' => ['2.0.14-dev2'],
            'leading text before a branch' => ['yii-2.0.x-dev'],
            'trailing text after a branch' => ['2.0.x-devel'],
            'empty string' => [''],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideUnsupportedLineVersions(): array
    {
        return [
            'Yii 2.1' => ['2.1'],
            'Yii 2.2.0' => ['2.2.0'],
            'Yii 2.x branch' => ['2.x-dev'],
            'Yii 3.0 pre-release' => ['3.0.0-alpha1'],
            'Yii 21.9' => ['21.9'],
            'Yii 23.0' => ['23.0'],
            'Yii 23.0 development' => ['23.0.0-dev'],
        ];
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function provideVersions(): array
    {
        $all = self::ALL_RELEASE_SETS;
        $upTo2036 = [LeapSetList::YII_2_0_14, LeapSetList::YII_2_0_36];
        $upTo2046 = [...$upTo2036, LeapSetList::YII_2_0_44, LeapSetList::YII_2_0_46];

        return [
            'starting point' => ['2.0.13', []],
            'starting point patch release' => ['2.0.13.3', []],
            'development version of the first step' => ['2.0.14-dev', []],
            'release candidate of the first step' => ['2.0.14-RC1', []],
            'release candidate in lowercase' => ['2.0.14-rc1', []],
            'development version in uppercase' => ['2.0.46-DEV', [...$upTo2036, LeapSetList::YII_2_0_44]],
            'Yii 22.0 development version in uppercase' => ['22.0.0-DEV', [...$all, LeapSetList::YII_22]],
            'Yii 22.0 beta in uppercase' => ['22.0.0-BETA1', [...$all, LeapSetList::YII_22]],
            'first step' => ['2.0.14', [LeapSetList::YII_2_0_14]],
            'first step with four parts' => ['2.0.14.0', [LeapSetList::YII_2_0_14]],
            'first step patch release' => ['2.0.14.1', [LeapSetList::YII_2_0_14]],
            'release before a set' => ['2.0.35', [LeapSetList::YII_2_0_14]],
            'release with a set' => ['2.0.36', $upTo2036],
            'patch release without a set' => ['2.0.39.3', $upTo2036],
            'release without a set' => ['2.0.40', $upTo2036],
            'release before the rotation change' => ['2.0.45', [...$upTo2036, LeapSetList::YII_2_0_44]],
            'release of the rotation change' => ['2.0.46', $upTo2046],
            'leading v' => ['v2.0.46', $upTo2046],
            'leading uppercase V' => ['V2.0.46', $upTo2046],
            'security backport' => ['2.0.49.4', [...$upTo2046, LeapSetList::YII_2_0_49]],
            'newest released' => ['2.0.56', $all],
            'unreleased development version' => ['2.0.57-dev', $all],
            'Yii 2.0 branch' => ['2.0.x-dev', $all],
            'Yii 2.0 branch with an uppercase wildcard' => ['2.0.X-dev', $all],
            'Yii 2.0 branch with an asterisk' => ['2.0.*-dev', $all],
            'Yii 22.0' => ['22.0', [...$all, LeapSetList::YII_22]],
            'Yii 22 major version' => ['22', [...$all, LeapSetList::YII_22]],
            'Yii 22.0 branch' => ['22.0.x-dev', [...$all, LeapSetList::YII_22]],
            'Yii 22.0 pre-release' => ['22.0.0-beta1', [...$all, LeapSetList::YII_22]],
            'Yii 22.x branch' => ['22.x-dev', [...$all, LeapSetList::YII_22]],
            'later Yii 22.x release' => ['22.5.1', [...$all, LeapSetList::YII_22]],
        ];
    }

    #[DataProvider('provideSetConstants')]
    public function testSetConstantResolvesToLoadableConfigFile(mixed $setFile): void
    {
        self::assertIsString($setFile, 'Set constant must hold a file path.');
        self::assertFileExists($setFile, 'Set file must exist.');
        self::assertIsCallable(require $setFile, 'Set file must return a Rector configuration callable.');
    }

    public function testThrowInvalidArgumentExceptionForDevelopmentVersionOfStartingPoint(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected a Yii version from the supported starting point "2.0.13", got "2.0.13-dev".');

        LeapSetList::upTo('2.0.13-dev');
    }

    #[DataProvider('provideUninterpretableVersions')]
    public function testThrowInvalidArgumentExceptionForUninterpretableVersion(string $version): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Expected a Yii version such as "2.0.36", "2.0.14.1", "2.0.x-dev" or "22.0", got "%s".',
                $version,
            ),
        );

        LeapSetList::upTo($version);
    }

    #[DataProvider('provideUnsupportedLineVersions')]
    public function testThrowInvalidArgumentExceptionForUnsupportedLine(string $version): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('Expected a Yii 2.0.x or Yii 22.x version, got "%s".', $version));

        LeapSetList::upTo($version);
    }

    public function testThrowInvalidArgumentExceptionForVersionBelowStartingPoint(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected a Yii version from the supported starting point "2.0.13", got "2.0.12".');

        LeapSetList::upTo('2.0.12');
    }

    /**
     * @param list<string> $expectedSets
     */
    #[DataProvider('provideVersions')]
    public function testUpToReturnsReleaseSetsInAscendingOrder(string $version, array $expectedSets): void
    {
        self::assertSame($expectedSets, LeapSetList::upTo($version), 'Sets must match the version, in order.');
    }
}

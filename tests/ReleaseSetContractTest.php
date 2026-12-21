<?php

declare(strict_types=1);

namespace yii\leap\tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rector\Bridge\SetRectorsResolver;
use Rector\Contract\Rector\RectorInterface;
use Rector\Renaming\Rector\MethodCall\RenameMethodRector;
use Rector\Renaming\ValueObject\MethodCallRename;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use ReflectionClass;
use yii\leap\config\CreateJunctionMigrationTemplateRector;
use yii\leap\config\IgnoredProperty;
use yii\leap\config\MessageExtractTranslatorRector;
use yii\leap\config\RemoveIgnoredPropertyRector;
use yii\leap\config\RemoveStaticInlineValidatorRector;
use yii\leap\config\UniqueValidatorComboNotUniqueRector;
use yii\leap\constant\InlineRemovedClassConstantRector;
use yii\leap\constant\RemovedClassConstant;
use yii\leap\constant\ReplaceInheritedClassConstantRector;
use yii\leap\LeapSetList;
use yii\leap\method\AddForwardedParameterRector;
use yii\leap\method\AddParentInitCallRector;
use yii\leap\method\AliasMethodRename;
use yii\leap\method\BuildConditionRector;
use yii\leap\method\ClassNameToClassConstantRector;
use yii\leap\method\ForwardedParameter;
use yii\leap\method\InlinePoweredRector;
use yii\leap\method\IsOldMssqlRector;
use yii\leap\method\PdoValueParameterRector;
use yii\leap\method\RenameAliasMethodRector;
use yii\leap\method\UserGetAuthManagerRector;
use yii\leap\name\InvalidParamExceptionRector;
use yii\leap\name\ObjectToBaseObjectRector;

use function array_keys;
use function array_merge;
use function glob;
use function is_string;
use function ksort;
use function realpath;
use function serialize;
use function sort;
use function str_starts_with;

/**
 * Unit tests for the rules and configuration entries that the Yii 2.0.x release sets of {@see LeapSetList} register,
 * and for {@see LeapSetList::DEPRECATIONS} as their stack.
 *
 * {@see releaseSets()} is the expected registration of every release set.
 */
final class ReleaseSetContractTest extends TestCase
{
    /**
     * @return array<string, array{string, list<class-string<RectorInterface>>, array<class-string<RectorInterface>, list<object>>}>
     */
    public static function provideReleaseSets(): array
    {
        $data = [];

        foreach (self::releaseSets() as $name => $releaseSet) {
            $data[$name] = [$releaseSet['set'], $releaseSet['rules'], $releaseSet['configured']];
        }

        return $data;
    }

    public function testDeprecationsKeepsRegistrationOfPreviousPhasesAndAddsReleaseRewrites(): void
    {
        $previous = self::previousDeprecations();
        $added = self::rewritesAddedWithReleaseSets();
        $expectedRules = [...$previous['rules'], ...$added['rules']];
        $expectedConfigured = $previous['configured'];

        foreach ($added['configured'] as $rule => $entries) {
            $expectedConfigured[$rule] = [...$expectedConfigured[$rule] ?? [], ...$entries];
        }

        $registered = self::resolveSet(LeapSetList::DEPRECATIONS);
        $registeredRules = $registered['rules'];

        sort($expectedRules);
        sort($registeredRules);

        self::assertSame($expectedRules, $registeredRules, 'Stack must register the same rules plus the new ones.');
        self::assertEquals(
            self::sortedByKey($expectedConfigured),
            self::sortedByKey($registered['configured']),
            'Stack must register the same entries, in order, plus the new ones.',
        );
    }

    public function testDeprecationsRegistersEveryReleaseSet(): void
    {
        $expectedRules = [];
        $expectedConfigured = [];

        foreach (self::releaseSets() as $releaseSet) {
            $expectedRules = [...$expectedRules, ...$releaseSet['rules']];

            foreach ($releaseSet['configured'] as $rule => $entries) {
                $expectedConfigured[$rule] = [...$expectedConfigured[$rule] ?? [], ...$entries];
            }
        }

        $registered = self::resolveSet(LeapSetList::DEPRECATIONS);

        self::assertSame($expectedRules, $registered['rules'], 'Stack must register the rules of every release set.');
        self::assertEquals(
            self::sortedByKey($expectedConfigured),
            self::sortedByKey($registered['configured']),
            'Stack must merge the entries of every release set in release order.',
        );
    }

    public function testEveryReleaseSetFileHasConstantAndStacksUpToNewestRelease(): void
    {
        $files = glob(__DIR__ . '/../config/sets/yii-2.0.*.php');

        self::assertIsArray($files, 'Release set files must be listed.');

        $files = self::realPaths($files);
        $constants = [];

        foreach ((new ReflectionClass(LeapSetList::class))->getReflectionConstants() as $constant) {
            $value = $constant->getValue();

            if ($constant->isPublic() && str_starts_with($constant->getName(), 'YII_2_0_') && is_string($value)) {
                $constants[] = $value;
            }
        }

        $releaseSets = [];

        foreach (self::releaseSets() as $releaseSet) {
            $releaseSets[] = $releaseSet['set'];
        }

        self::assertSame($files, self::realPaths($constants), 'Every release set file must have a constant.');
        self::assertSame($files, self::realPaths(LeapSetList::upTo('2.0.56')), 'Stack must reach every release set.');
        self::assertSame($releaseSets, LeapSetList::upTo('2.0.56'), 'Expectations must cover every release set.');
        self::assertSame(
            LeapSetList::upTo('2.0.x-dev'),
            LeapSetList::upTo('2.0.56'),
            'No release set may belong to an unreleased version.',
        );
    }

    public function testNoRuleOrEntryBelongsToTwoReleaseSets(): void
    {
        $owners = [];

        foreach (self::releaseSets() as $name => $releaseSet) {
            foreach ($releaseSet['rules'] as $rule) {
                self::assertArrayNotHasKey($rule, $owners, 'A rule must belong to one release set.');

                $owners[$rule] = $name;
            }

            foreach ($releaseSet['configured'] as $rule => $entries) {
                foreach ($entries as $entry) {
                    $key = $rule . ' ' . serialize($entry);

                    self::assertArrayNotHasKey($key, $owners, 'An entry must belong to one release set.');

                    $owners[$key] = $name;
                }
            }
        }
    }

    /**
     * @param list<class-string<RectorInterface>> $expectedRules
     * @param array<class-string<RectorInterface>, list<object>> $expectedConfigured
     */
    #[DataProvider('provideReleaseSets')]
    public function testReleaseSetRegistersExpectedRulesAndEntries(
        string $set,
        array $expectedRules,
        array $expectedConfigured,
    ): void {
        $registered = self::resolveSet($set);

        self::assertSame($expectedRules, $registered['rules'], 'Rules must match, in registration order.');
        self::assertEquals($expectedConfigured, $registered['configured'], 'Entries must match, in order.');
        self::assertSame(
            array_keys($expectedConfigured),
            array_keys($registered['configured']),
            'Configured rules must match, in registration order.',
        );
    }

    /**
     * Returns what {@see LeapSetList::DEPRECATIONS} registered before the release sets, recorded from the set file
     * that listed its rules directly.
     *
     * @return array{
     *     rules: list<class-string<RectorInterface>>,
     *     configured: array<class-string<RectorInterface>, list<object>>,
     * }
     */
    private static function previousDeprecations(): array
    {
        return [
            'rules' => [
                ClassNameToClassConstantRector::class,
                InvalidParamExceptionRector::class,
                BuildConditionRector::class,
                IsOldMssqlRector::class,
                UniqueValidatorComboNotUniqueRector::class,
                CreateJunctionMigrationTemplateRector::class,
                UserGetAuthManagerRector::class,
                InlinePoweredRector::class,
            ],
            'configured' => [
                RenameMethodRector::class => [
                    new MethodCallRename('yii\BaseYii', 'trace', 'debug'),
                    new MethodCallRename('Yii', 'trace', 'debug'),
                ],
                RemoveIgnoredPropertyRector::class => [
                    new IgnoredProperty('yii\base\Security', 'passwordHashStrategy'),
                    new IgnoredProperty('yii\log\FileTarget', 'rotateByCopy'),
                ],
                RenameAliasMethodRector::class => [
                    new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'mget', 'multiGet'),
                    new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'mset', 'multiSet'),
                    new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'madd', 'multiAdd'),
                    new AliasMethodRename('yii\caching\Dependency', 'yii\caching\Dependency', 'getHasChanged', 'isChanged'),
                ],
                ReplaceInheritedClassConstantRector::class => [
                    new RenameClassAndConstFetch('yii\console\Controller', 'EXIT_CODE_NORMAL', 'yii\console\ExitCode', 'OK'),
                    new RenameClassAndConstFetch(
                        'yii\console\Controller',
                        'EXIT_CODE_ERROR',
                        'yii\console\ExitCode',
                        'UNSPECIFIED_ERROR',
                    ),
                ],
                InlineRemovedClassConstantRector::class => [
                    new RemovedClassConstant('yii\i18n\DbMessageSource', 'CACHE_KEY_PREFIX', 'DbMessageSource'),
                    new RemovedClassConstant('yii\web\Request', 'CSRF_MASK_LENGTH', 8),
                ],
            ],
        ];
    }

    /**
     * @param array<string> $paths
     *
     * @return list<string|false>
     */
    private static function realPaths(array $paths): array
    {
        $realPaths = [];

        foreach ($paths as $path) {
            $realPaths[] = realpath($path);
        }

        sort($realPaths);

        return $realPaths;
    }

    /**
     * Returns the expected registration of each release set, in release order.
     *
     * @return array<string, array{
     *     set: string,
     *     rules: list<class-string<RectorInterface>>,
     *     configured: array<class-string<RectorInterface>, list<object>>,
     * }>
     */
    private static function releaseSets(): array
    {
        return [
            'YII_2_0_14' => [
                'set' => LeapSetList::YII_2_0_14,
                'rules' => [
                    ClassNameToClassConstantRector::class,
                    InvalidParamExceptionRector::class,
                    BuildConditionRector::class,
                    IsOldMssqlRector::class,
                    UniqueValidatorComboNotUniqueRector::class,
                    CreateJunctionMigrationTemplateRector::class,
                    UserGetAuthManagerRector::class,
                    PdoValueParameterRector::class,
                ],
                'configured' => [
                    RenameMethodRector::class => [
                        new MethodCallRename('yii\BaseYii', 'trace', 'debug'),
                        new MethodCallRename('Yii', 'trace', 'debug'),
                    ],
                    RemoveIgnoredPropertyRector::class => [
                        new IgnoredProperty('yii\base\Security', 'passwordHashStrategy'),
                    ],
                    RenameAliasMethodRector::class => [
                        new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'mget', 'multiGet'),
                        new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'mset', 'multiSet'),
                        new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'madd', 'multiAdd'),
                        new AliasMethodRename(
                            'yii\caching\Dependency',
                            'yii\caching\Dependency',
                            'getHasChanged',
                            'isChanged',
                        ),
                    ],
                    ReplaceInheritedClassConstantRector::class => [
                        new RenameClassAndConstFetch(
                            'yii\console\Controller',
                            'EXIT_CODE_NORMAL',
                            'yii\console\ExitCode',
                            'OK',
                        ),
                        new RenameClassAndConstFetch(
                            'yii\console\Controller',
                            'EXIT_CODE_ERROR',
                            'yii\console\ExitCode',
                            'UNSPECIFIED_ERROR',
                        ),
                        new RenameClassAndConstFetch(
                            'yii\validators\IpValidator',
                            'IPV4_ADDRESS_LENGTH',
                            'yii\helpers\IpHelper',
                            'IPV4_ADDRESS_LENGTH',
                        ),
                        new RenameClassAndConstFetch(
                            'yii\validators\IpValidator',
                            'IPV6_ADDRESS_LENGTH',
                            'yii\helpers\IpHelper',
                            'IPV6_ADDRESS_LENGTH',
                        ),
                    ],
                    InlineRemovedClassConstantRector::class => [
                        new RemovedClassConstant('yii\i18n\DbMessageSource', 'CACHE_KEY_PREFIX', 'DbMessageSource'),
                        new RemovedClassConstant('yii\web\Request', 'CSRF_MASK_LENGTH', 8),
                    ],
                ],
            ],
            'YII_2_0_36' => [
                'set' => LeapSetList::YII_2_0_36,
                'rules' => [RemoveStaticInlineValidatorRector::class, AddParentInitCallRector::class],
                'configured' => [],
            ],
            'YII_2_0_44' => [
                'set' => LeapSetList::YII_2_0_44,
                'rules' => [MessageExtractTranslatorRector::class],
                'configured' => [],
            ],
            'YII_2_0_46' => [
                'set' => LeapSetList::YII_2_0_46,
                'rules' => [InlinePoweredRector::class],
                'configured' => [
                    RemoveIgnoredPropertyRector::class => [new IgnoredProperty('yii\log\FileTarget', 'rotateByCopy')],
                ],
            ],
            'YII_2_0_49' => [
                'set' => LeapSetList::YII_2_0_49,
                'rules' => [],
                'configured' => [
                    AddForwardedParameterRector::class => [
                        new ForwardedParameter('yii\console\Controller', 'select', 2, 'default'),
                        new ForwardedParameter('yii\helpers\BaseConsole', 'select', 2, 'default'),
                    ],
                ],
            ],
            'YII_2_0_50' => [
                'set' => LeapSetList::YII_2_0_50,
                'rules' => [ObjectToBaseObjectRector::class],
                'configured' => [],
            ],
        ];
    }

    /**
     * Loads `$setFile` into a separate Rector configuration, the way Rector's bridge for third-party tools does.
     *
     * @return array{
     *     rules: list<class-string<RectorInterface>>,
     *     configured: array<class-string<RectorInterface>, array<mixed>>,
     * }
     */
    private static function resolveSet(string $setFile): array
    {
        $rules = [];
        $configured = [];

        foreach ((new SetRectorsResolver())->resolveFromFilePathIncludingConfiguration($setFile) as $entry) {
            if (is_string($entry)) {
                $rules[] = $entry;

                continue;
            }

            $configured = array_merge($configured, $entry);
        }

        return ['rules' => $rules, 'configured' => $configured];
    }

    /**
     * Returns the rewrites that the release sets added to {@see LeapSetList::DEPRECATIONS}.
     *
     * @return array{
     *     rules: list<class-string<RectorInterface>>,
     *     configured: array<class-string<RectorInterface>, list<object>>,
     * }
     */
    private static function rewritesAddedWithReleaseSets(): array
    {
        return [
            'rules' => [
                PdoValueParameterRector::class,
                RemoveStaticInlineValidatorRector::class,
                AddParentInitCallRector::class,
                MessageExtractTranslatorRector::class,
                ObjectToBaseObjectRector::class,
            ],
            'configured' => [
                ReplaceInheritedClassConstantRector::class => [
                    new RenameClassAndConstFetch(
                        'yii\validators\IpValidator',
                        'IPV4_ADDRESS_LENGTH',
                        'yii\helpers\IpHelper',
                        'IPV4_ADDRESS_LENGTH',
                    ),
                    new RenameClassAndConstFetch(
                        'yii\validators\IpValidator',
                        'IPV6_ADDRESS_LENGTH',
                        'yii\helpers\IpHelper',
                        'IPV6_ADDRESS_LENGTH',
                    ),
                ],
                AddForwardedParameterRector::class => [
                    new ForwardedParameter('yii\console\Controller', 'select', 2, 'default'),
                    new ForwardedParameter('yii\helpers\BaseConsole', 'select', 2, 'default'),
                ],
            ],
        ];
    }

    /**
     * @param array<string, array<mixed>> $configured
     *
     * @return array<string, array<mixed>>
     */
    private static function sortedByKey(array $configured): array
    {
        ksort($configured);

        return $configured;
    }
}

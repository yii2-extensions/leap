<?php

declare(strict_types=1);

namespace yii\leap\tests;

use InvalidArgumentException;
use PHPStan\Type\MixedType;
use PHPStan\Type\StringType;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Contract\Rector\RectorInterface;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\Testing\PHPUnit\AbstractLazyTestCase;
use Rector\TypeDeclaration\ValueObject\AddReturnTypeDeclaration;
use stdClass;
use yii\leap\config\ApcCacheToApcuCacheRector;
use yii\leap\config\CreateJunctionMigrationTemplateRector;
use yii\leap\config\IgnoredProperty;
use yii\leap\config\MessageExtractTranslatorRector;
use yii\leap\config\ObsoleteProperty;
use yii\leap\config\RemoveIgnoredPropertyRector;
use yii\leap\config\RemoveObsoletePropertyRector;
use yii\leap\config\RemoveStaticInlineValidatorRector;
use yii\leap\config\UniqueValidatorComboNotUniqueRector;
use yii\leap\constant\InlineRemovedClassConstantRector;
use yii\leap\constant\RemovedClassConstant;
use yii\leap\constant\ReplaceInheritedClassConstantRector;
use yii\leap\method\AddForwardedParameterRector;
use yii\leap\method\AddOverrideReturnTypeRector;
use yii\leap\method\AddParentInitCallRector;
use yii\leap\method\AliasMethodRename;
use yii\leap\method\BuildConditionRector;
use yii\leap\method\ClassNameToClassConstantRector;
use yii\leap\method\ForwardedParameter;
use yii\leap\method\InlinePoweredRector;
use yii\leap\method\IsOldMssqlRector;
use yii\leap\method\MakeOverridePublicRector;
use yii\leap\method\PdoValueParameterRector;
use yii\leap\method\PublicMethod;
use yii\leap\method\RenameAliasMethodRector;
use yii\leap\method\UserGetAuthManagerRector;
use yii\leap\name\InvalidParamExceptionRector;
use yii\leap\name\InvalidParamExceptionTypeRector;
use yii\leap\name\ObjectToBaseObjectRector;

use function sprintf;

/**
 * Unit tests for the rule definitions and configuration validation of the package Rector rules.
 */
final class RuleContractTest extends AbstractLazyTestCase
{
    /**
     * @return array<string, array{class-string<ConfigurableRectorInterface&RectorInterface>, class-string}>
     */
    public static function provideConfigurableRules(): array
    {
        return [
            'AddForwardedParameterRector' => [AddForwardedParameterRector::class, ForwardedParameter::class],
            'AddOverrideReturnTypeRector' => [AddOverrideReturnTypeRector::class, AddReturnTypeDeclaration::class],
            'InlineRemovedClassConstantRector' => [
                InlineRemovedClassConstantRector::class,
                RemovedClassConstant::class,
            ],
            'MakeOverridePublicRector' => [MakeOverridePublicRector::class, PublicMethod::class],
            'RemoveIgnoredPropertyRector' => [RemoveIgnoredPropertyRector::class, IgnoredProperty::class],
            'RemoveObsoletePropertyRector' => [RemoveObsoletePropertyRector::class, ObsoleteProperty::class],
            'RenameAliasMethodRector' => [RenameAliasMethodRector::class, AliasMethodRename::class],
            'ReplaceInheritedClassConstantRector' => [
                ReplaceInheritedClassConstantRector::class,
                RenameClassAndConstFetch::class,
            ],
        ];
    }

    /**
     * @return array<string, array{class-string<DocumentedRuleInterface&RectorInterface>}>
     */
    public static function provideRules(): array
    {
        $rules = [
            AddForwardedParameterRector::class,
            AddOverrideReturnTypeRector::class,
            AddParentInitCallRector::class,
            ApcCacheToApcuCacheRector::class,
            BuildConditionRector::class,
            ClassNameToClassConstantRector::class,
            CreateJunctionMigrationTemplateRector::class,
            InlinePoweredRector::class,
            InlineRemovedClassConstantRector::class,
            InvalidParamExceptionRector::class,
            InvalidParamExceptionTypeRector::class,
            IsOldMssqlRector::class,
            MakeOverridePublicRector::class,
            MessageExtractTranslatorRector::class,
            ObjectToBaseObjectRector::class,
            PdoValueParameterRector::class,
            RemoveIgnoredPropertyRector::class,
            RemoveObsoletePropertyRector::class,
            RemoveStaticInlineValidatorRector::class,
            RenameAliasMethodRector::class,
            ReplaceInheritedClassConstantRector::class,
            UniqueValidatorComboNotUniqueRector::class,
            UserGetAuthManagerRector::class,
        ];

        $data = [];

        foreach ($rules as $rule) {
            $data[$rule] = [$rule];
        }

        return $data;
    }

    /**
     * Entries that the configured code samples show, each copied from the set file that ships it.
     *
     * @return array<string, array{class-string<DocumentedRuleInterface&RectorInterface>, object}>
     */
    public static function provideSampleEntries(): array
    {
        return [
            'AddForwardedParameterRector' => [
                AddForwardedParameterRector::class,
                new ForwardedParameter('yii\db\ActiveRecord', 'populateRecord', 2, 'db'),
            ],
            'AddOverrideReturnTypeRector' => [
                AddOverrideReturnTypeRector::class,
                new AddReturnTypeDeclaration('yii\base\BaseObject', 'className', new StringType()),
            ],
            'InlineRemovedClassConstantRector' => [
                InlineRemovedClassConstantRector::class,
                new RemovedClassConstant('yii\web\Request', 'CSRF_MASK_LENGTH', 8),
            ],
            'MakeOverridePublicRector' => [
                MakeOverridePublicRector::class,
                new PublicMethod('yii\captcha\Captcha', 'getClientOptions'),
            ],
            'RemoveObsoletePropertyRector' => [
                RemoveObsoletePropertyRector::class,
                new ObsoleteProperty('yii\db\Connection', 'commandClass', 'yii\db\Command'),
            ],
        ];
    }

    /**
     * @param class-string<DocumentedRuleInterface&RectorInterface> $rule
     */
    #[DataProvider('provideSampleEntries')]
    public function testConfiguredCodeSampleShowsShippedEntry(string $rule, object $shippedEntry): void
    {
        $codeSamples = $this->make($rule)->getRuleDefinition()->getCodeSamples();

        foreach ($codeSamples as $codeSample) {
            self::assertInstanceOf(ConfiguredCodeSample::class, $codeSample, 'Sample must carry configuration.');
            self::assertEquals([$shippedEntry], $codeSample->getConfiguration(), 'Sample must show the set entry.');
        }
    }

    /**
     * @param class-string<DocumentedRuleInterface&RectorInterface> $rule
     */
    #[DataProvider('provideRules')]
    public function testRuleDefinitionHasTransformingCodeSample(string $rule): void
    {
        $ruleDefinition = $this->make($rule)->getRuleDefinition();
        $codeSamples = $ruleDefinition->getCodeSamples();

        self::assertNotSame('', $ruleDefinition->getDescription(), 'Description must not be empty.');
        self::assertCount(1, $codeSamples, 'Definition must provide one code sample.');

        foreach ($codeSamples as $codeSample) {
            self::assertNotSame(
                $codeSample->getBadCode(),
                $codeSample->getGoodCode(),
                'Sample must show a transformation.',
            );

            if ($codeSample instanceof ConfiguredCodeSample) {
                self::assertNotSame([], $codeSample->getConfiguration(), 'Configured sample must carry configuration.');
            }
        }
    }

    public function testThrowInvalidArgumentExceptionForReturnTypeWithoutNativeDeclaration(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected a type with a native return type declaration, got "mixed".');

        $this->make(AddOverrideReturnTypeRector::class)->configure(
            [new AddReturnTypeDeclaration('yii\base\InlineAction', 'runWithParams', new MixedType())],
        );
    }

    /**
     * @param class-string<ConfigurableRectorInterface&RectorInterface> $rule
     * @param class-string $entryClass
     */
    #[DataProvider('provideConfigurableRules')]
    public function testThrowInvalidArgumentExceptionForUnexpectedConfigurationEntry(
        string $rule,
        string $entryClass,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            sprintf('Expected "%s" configuration entries, got "%s".', $entryClass, stdClass::class),
        );

        $this->make($rule)->configure([new stdClass()]);
    }
}

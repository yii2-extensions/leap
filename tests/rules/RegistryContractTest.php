<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\LeapSetList;
use yii\leap\rules\ClassReferenceRule;
use yii\leap\rules\condition\CallCondition;
use yii\leap\rules\condition\DeclarationCondition;
use yii\leap\rules\condition\OptionCondition;
use yii\leap\rules\condition\TextCondition;
use yii\leap\rules\ConfigurationRule;
use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\rules\MemberDeclarationRule;
use yii\leap\rules\MethodCallRule;
use yii\leap\rules\PropertyAccessRule;
use yii\leap\rules\Registry;
use yii\leap\rules\StringLiteralRule;
use yii\leap\tests\support\DetectionTable;
use yii\leap\YiiVersion;

use function array_map;
use function array_unique;
use function count;
use function defined;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function getenv;
use function preg_match;
use function serialize;
use function sprintf;
use function strlen;
use function strpos;
use function strtolower;
use function substr;
use function substr_replace;

/**
 * Contract tests for the registry file `config/detections.php` and the list of detected changes in
 * `docs/configuration.md`.
 *
 * Run with `UPDATE_DOCS=1` to rewrite that list from the registry.
 */
final class RegistryContractTest extends TestCase
{
    /**
     * Marker that closes the generated list in the guide.
     */
    private const string DOCS_END = '<!-- detections:end -->';
    /**
     * Marker that opens the generated list in the guide.
     */
    private const string DOCS_START = "<!-- detections:start -->\n\n";

    /**
     * Rule that handles each context, and the condition interface it reads.
     */
    private const array RULES = [
        Context::Call->value => [MethodCallRule::class, CallCondition::class],
        Context::NullsafeCall->value => [MethodCallRule::class, CallCondition::class],
        Context::StaticCall->value => [MethodCallRule::class, CallCondition::class],
        Context::Callable->value => [MethodCallRule::class, null],
        Context::IntegerComparison->value => [MethodCallRule::class, CallCondition::class],
        Context::Fetch->value => [PropertyAccessRule::class, null],
        Context::Assign->value => [PropertyAccessRule::class, null],
        Context::MethodDeclaration->value => [MemberDeclarationRule::class, DeclarationCondition::class],
        Context::PropertyDeclaration->value => [MemberDeclarationRule::class, null],
        Context::ClassConfig->value => [ConfigurationRule::class, OptionCondition::class],
        Context::NewConfig->value => [ConfigurationRule::class, OptionCondition::class],
        Context::ValidatorRule->value => [ConfigurationRule::class, OptionCondition::class],
        Context::EachRule->value => [ConfigurationRule::class, OptionCondition::class],
        Context::ComponentConfig->value => [ConfigurationRule::class, OptionCondition::class],
        Context::New->value => [ClassReferenceRule::class, OptionCondition::class],
        Context::Extends->value => [ClassReferenceRule::class, null],
        Context::Implements->value => [ClassReferenceRule::class, null],
        Context::Instanceof->value => [ClassReferenceRule::class, null],
        Context::Catch->value => [ClassReferenceRule::class, null],
        Context::Type->value => [ClassReferenceRule::class, null],
        Context::ClassConstant->value => [ClassReferenceRule::class, null],
        Context::StaticAccess->value => [ClassReferenceRule::class, null],
        Context::ClassString->value => [ClassReferenceRule::class, null],
        Context::Import->value => [ClassReferenceRule::class, null],
        Context::ClassItem->value => [ClassReferenceRule::class, OptionCondition::class],
        Context::Text->value => [StringLiteralRule::class, TextCondition::class],
        Context::Include->value => [StringLiteralRule::class, null],
    ];

    /**
     * @return array<string, array{Detection}>
     */
    public static function provideDetections(): array
    {
        $cases = [];

        foreach (Registry::load() as $index => $detection) {
            $cases["#$index $detection->id $detection->class $detection->member"] = [$detection];
        }

        return $cases;
    }

    public function testEntriesAreUnique(): void
    {
        $keys = [];

        foreach (Registry::load() as $detection) {
            foreach ($detection->contexts as $context) {
                $keys[] = sprintf(
                    '%s|%s|%s|%s',
                    strtolower($detection->class),
                    strtolower($detection->member),
                    $context->value,
                    serialize($detection->conditions),
                );
            }
        }

        self::assertSame(array_unique($keys), $keys, 'No symbol may be reported twice at a context.');
    }

    #[DataProvider('provideDetections')]
    public function testEntryIsWellFormed(Detection $detection): void
    {
        self::assertMatchesRegularExpression(
            '/^(?:(?:D|A|C|F|H|M|N|P|R|X)\d\d[a-z]?|AR\d\d|S9\.\d\d[a-z]?|V20\d\d\-[BC]?\d\d)'
            . '(?:, (?:(?:D|A|C|F|H|M|N|P|R|X)\d\d[a-z]?|AR\d\d|S9\.\d\d[a-z]?|V20\d\d\-[BC]?\d\d))*$/',
            $detection->id,
            'Id must list inventory rows.',
        );
        self::assertMatchesRegularExpression(
            '/^\d+\.\d+\.\d+\.\d+$/',
            YiiVersion::normalize($detection->release),
            'Release must be a release that upTo() accepts.',
        );
        self::assertMatchesRegularExpression('/Yii \d+\.\d+/', $detection->message, 'Message must name a release.');
        self::assertStringEndsWith('.', $detection->message, 'Message must end with a period.');
        self::assertStringEndsWith('.', $detection->tip, 'Tip must end with a period.');
        self::assertStringNotContainsString("\u{2014}", $detection->message . $detection->tip, 'No em dashes.');
        self::assertCount(
            count($detection->contexts),
            array_unique(array_map(static fn(Context $context): string => $context->value, $detection->contexts)),
            'Contexts must be unique.',
        );

        foreach ($detection->contexts as $context) {
            self::assertSame(
                self::kind($detection->contexts[0]),
                self::kind($context),
                'Every context must report the same kind of symbol.',
            );

            $interface = self::RULES[$context->value][1];

            foreach ([...$detection->conditions, ...$detection->setConditions] as $condition) {
                self::assertNotNull($interface, 'Context must not have conditions.');
                self::assertConditionFits($interface, $condition);
            }
        }

        $this->assertSymbol($detection, self::kind($detection->contexts[0]));

        if ($detection->set === null) {
            self::assertSame([], $detection->setConditions, 'Set conditions need a set.');
        } else {
            self::assertTrue(defined(LeapSetList::class . '::' . $detection->set), 'Set must be a LeapSetList constant.');
            self::assertContains(
                LeapSetList::{$detection->set},
                LeapSetList::upTo('22.0'),
                'Set must be one of the release or Yii 22.0 sets.',
            );
        }
    }

    public function testGuideListsEveryDetection(): void
    {
        $file = dirname(__DIR__, 2) . '/docs/configuration.md';
        $guide = (string) file_get_contents($file);
        $start = strpos($guide, self::DOCS_START);
        $end = strpos($guide, self::DOCS_END);

        self::assertIsInt($start, 'Guide must contain the start marker.');
        self::assertIsInt($end, 'Guide must contain the end marker.');

        $offset = $start + strlen(self::DOCS_START);
        $table = DetectionTable::render(Registry::load());

        if (getenv('UPDATE_DOCS') === '1') {
            $guide = substr_replace($guide, $table, $offset, $end - $offset);
            $end = $offset + strlen($table);
            file_put_contents($file, $guide);
        }

        self::assertSame($table, substr($guide, $offset, $end - $offset), 'Run with UPDATE_DOCS=1 to regenerate.');
    }

    /**
     * Asserts that `$condition` implements `$interface`, the condition interface of a context.
     *
     * @param class-string $interface
     */
    private static function assertConditionFits(string $interface, object $condition): void
    {
        self::assertInstanceOf($interface, $condition, 'Condition must fit the rule of the context.');
    }

    /**
     * Asserts that the class and member of `$detection` fit the kind of symbol it reports.
     */
    private function assertSymbol(Detection $detection, string $kind): void
    {
        if ($kind === 'text') {
            self::assertSame('', $detection->class, 'Text entries name no class.');
            self::assertNotFalse(@preg_match($detection->member, ''), 'Member must be a regular expression.');

            return;
        }

        self::assertMatchesRegularExpression('/^[A-Za-z_][\w\\\\]*$/', $detection->class, 'Class must be a name.');

        if ($kind === 'class') {
            self::assertSame('', $detection->member, 'Class entries name no member.');
            self::assertNull($detection->declaredBy, 'Class entries declare no member.');
            self::assertNull($detection->receiver, 'Class entries have no receiver.');

            return;
        }

        self::assertMatchesRegularExpression('/^[A-Za-z_]\w*$/', $detection->member, 'Member must be a name.');

        if ($detection->receiver !== null) {
            self::assertTrue(
                $kind === 'method' && $detection->declaredBy === null,
                'A receiver is only for removed methods.',
            );
        }

        if ($detection->declaredBy !== null) {
            self::assertMatchesRegularExpression(
                '/^[A-Za-z_][\w\\\\]*$/',
                $detection->declaredBy,
                'Declaring class must be a name.',
            );
        }
    }

    /**
     * Returns the kind of symbol that a detection reports at `$context`.
     */
    private static function kind(Context $context): string
    {
        return match ($context) {
            Context::Call,
            Context::NullsafeCall,
            Context::StaticCall,
            Context::Callable,
            Context::IntegerComparison,
            Context::MethodDeclaration => 'method',
            Context::Fetch,
            Context::Assign,
            Context::PropertyDeclaration,
            Context::ClassConfig,
            Context::NewConfig,
            Context::ValidatorRule,
            Context::EachRule,
            Context::ComponentConfig => 'property',
            Context::Text, Context::Include => 'text',
            default => 'class',
        };
    }
}

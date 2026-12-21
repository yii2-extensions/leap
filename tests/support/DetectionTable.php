<?php

declare(strict_types=1);

namespace yii\leap\tests\support;

use yii\leap\rules\Context;
use yii\leap\rules\Detection;
use yii\leap\YiiVersion;

use function array_map;
use function array_unique;
use function array_values;
use function implode;
use function in_array;
use function max;
use function str_pad;
use function str_repeat;
use function str_replace;
use function strlen;
use function strnatcmp;
use function usort;
use function version_compare;

/**
 * Renders the list of detected changes that `docs/configuration.md` shows, grouped by release, from the registry.
 */
final class DetectionTable
{
    /**
     * Contexts at which a detection reports a method.
     */
    private const array METHOD_CONTEXTS = [
        Context::Call,
        Context::NullsafeCall,
        Context::StaticCall,
        Context::Callable,
        Context::IntegerComparison,
        Context::MethodDeclaration,
    ];

    /**
     * Contexts at which a detection reports a property.
     */
    private const array PROPERTY_CONTEXTS = [
        Context::Fetch,
        Context::Assign,
        Context::PropertyDeclaration,
        Context::ClassConfig,
        Context::NewConfig,
        Context::ValidatorRule,
        Context::EachRule,
        Context::ComponentConfig,
    ];

    /**
     * Returns one Markdown table per release, under a heading, with one row per inventory ids, symbol and set.
     *
     * @param list<Detection> $detections
     */
    public static function render(array $detections): string
    {
        $rows = [];

        foreach ($detections as $detection) {
            $symbol = self::symbol($detection);
            $set = $detection->set === null ? 'none' : "`$detection->set`";
            $key = "$detection->release|$detection->id|$symbol|$set";
            $rows[$key] ??= [$detection->release, $symbol, $detection->change->value, [], $set, $detection->id];
            $rows[$key][3] = [
                ...$rows[$key][3],
                ...array_map(static fn(Context $context): string => $context->value, $detection->contexts),
            ];
        }

        $rows = array_values($rows);

        usort(
            $rows,
            static fn(array $a, array $b): int => [
                version_compare(YiiVersion::normalize($a[0]), YiiVersion::normalize($b[0])),
                strnatcmp($a[1], $b[1]),
                strnatcmp($a[4], $b[4]),
                strnatcmp($a[3][0], $b[3][0]),
            ] <=> [0, 0, 0, 0],
        );

        $tables = [];

        foreach ($rows as [$release, $symbol, $identifier, $contexts, $set, $id]) {
            $tables[$release][] = [
                $symbol,
                implode(', ', array_values(array_unique($contexts))),
                "`$identifier`",
                $set,
                $id,
            ];
        }

        $sections = [];

        foreach ($tables as $release => $table) {
            $sections[] = "#### Yii $release\n\n" . self::table(
                ['Symbol', 'Reported at', 'Identifier', 'Rewritten by', 'Inventory'],
                $table,
            );
        }

        return implode("\n", $sections) . "\n";
    }

    private static function symbol(Detection $detection): string
    {
        $context = $detection->contexts[0];

        if (in_array($context, self::METHOD_CONTEXTS, true)) {
            return "`$detection->class::$detection->member()`";
        }

        if (in_array($context, self::PROPERTY_CONTEXTS, true)) {
            return "`$detection->class::\$$detection->member`";
        }

        return $detection->class === ''
            ? '`' . str_replace('|', '\|', $detection->member) . '`'
            : "`$detection->class`";
    }

    /**
     * Returns a Markdown table with the columns padded as Prettier formats them.
     *
     * @param list<string> $header
     * @param list<list<string>> $rows
     */
    private static function table(array $header, array $rows): string
    {
        $widths = array_map(\strlen(...), $header);

        foreach ($rows as $row) {
            foreach ($row as $column => $cell) {
                $widths[$column] = max($widths[$column] ?? 0, strlen($cell));
            }
        }

        $line = static fn(array $cells): string => '| ' . implode(
            ' | ',
            array_map(
                str_pad(...),
                $cells,
                $widths,
            ),
        ) . " |\n";

        $table = $line($header) . $line(array_map(static fn(int $width): string => str_repeat('-', $width), $widths));

        foreach ($rows as $row) {
            $table .= $line($row);
        }

        return $table;
    }
}

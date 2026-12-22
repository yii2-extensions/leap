<?php

declare(strict_types=1);

namespace yii\leap\setup;

use PhpToken;

use function array_filter;
use function array_values;
use function in_array;
use function ltrim;

use const T_CLASS;
use const T_COMMENT;
use const T_DOC_COMMENT;
use const T_ENUM;
use const T_EXTENDS;
use const T_INTERFACE;
use const T_NAME_FULLY_QUALIFIED;
use const T_NAME_QUALIFIED;
use const T_NAMESPACE;
use const T_NS_SEPARATOR;
use const T_STRING;
use const T_TRAIT;
use const T_WHITESPACE;

/**
 * Lists the classes that a PHP file declares and the qualified names it uses, read from its tokens without running it.
 */
final readonly class SourceFile
{
    /**
     * @param array<string, bool> $classes Whether each declared class, interface, trait or enum has an `extends`
     * clause, keyed by its fully qualified name.
     * @param list<string> $names Qualified names without the leading backslash, those of a group import with its
     * prefix; class names in strings are not resolved.
     */
    private function __construct(public array $classes, public array $names) {}

    /**
     * Returns the declarations and names of the PHP code `$code`.
     */
    public static function parse(string $code): self
    {
        $tokens = array_values(
            array_filter(
                PhpToken::tokenize($code),
                static fn(PhpToken $token): bool => !$token->is([T_COMMENT, T_DOC_COMMENT, T_WHITESPACE]),
            ),
        );
        $classes = [];
        $names = [];
        $namespace = '';
        $prefix = '';
        $previous = '';

        foreach ($tokens as $index => $token) {
            $next = $tokens[$index + 1] ?? null;

            if ($token->is([T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED])) {
                $names[] = $prefix . ltrim($token->text, '\\');
            } elseif ($token->is(T_NS_SEPARATOR)) {
                // A separator is a token of its own only between the prefix and the braces of a group import.
                $prefix = ltrim($previous, '\\') . '\\';
            } elseif ($token->text === '}') {
                $prefix = '';
            } elseif ($prefix !== '' && $token->is(T_STRING) && in_array($previous, ['{', ','], true)) {
                $names[] = $prefix . $token->text;
            } elseif ($token->is(T_NAMESPACE)) {
                $namespace = $next?->is([T_NAME_QUALIFIED, T_STRING]) === true ? "$next->text\\" : '';
            } elseif ($token->is([T_CLASS, T_ENUM, T_INTERFACE, T_TRAIT]) && $next?->is(T_STRING) === true) {
                $classes[$namespace . $next->text] = ($tokens[$index + 2] ?? null)?->is(T_EXTENDS) === true;
            }

            $previous = $token->text;
        }

        return new self($classes, $names);
    }
}

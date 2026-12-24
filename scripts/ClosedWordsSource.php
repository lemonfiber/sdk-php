<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_values;
use function count;
use function implode;
use function is_array;
use function is_string;
use function sprintf;

/**
 * The PHP source of the class listing every closed set of words the contract defines, after the header every generated file opens with.
 *
 * A closed set is a definition that is one of a list of strings: an `enum` of
 * strings, or a `oneOf` or `anyOf` each of whose branches is one string `const`.
 */
final readonly class ClosedWordsSource
{
    public function __construct(private SchemaTypes $types) {}

    /**
     * The words a definition may hold, or nothing where it is not a closed set of strings.
     *
     * @param  array<mixed, mixed>  $schema
     * @return list<string>|null
     */
    public static function wordsOf(array $schema): ?array
    {
        $enum = $schema['enum'] ?? null;
        $branches = $schema['oneOf'] ?? $schema['anyOf'] ?? null;
        $listed = [];

        if (is_array($enum)) {
            $listed = array_values($enum);
        } elseif (is_array($branches)) {
            $listed = array_map(self::constOf(...), array_values($branches));
        }

        $words = array_values(array_filter($listed, is_string(...)));

        if ($words === [] || count($words) !== count($listed)) {
            return null;
        }

        return $words;
    }

    /**
     * @param  array<string, array<mixed, mixed>>  $named  every definition the plan names, by name
     */
    public function written(array $named): string
    {
        $entries = '';

        foreach ($named as $name => $schema) {
            $words = self::wordsOf($schema);

            if ($words !== null) {
                $entries .= sprintf("        %s => [%s],\n", $this->types->quoted($name), implode(', ', array_map($this->types->quoted(...), $words)));
            }
        }

        $written = '[]';

        if ($entries !== '') {
            $written = "[\n" . $entries . '    ]';
        }

        return sprintf(
            <<<'PHP'

                /**
                 * Every closed set of words the contract defines, by the type alias naming it, in the contract's order.
                 *
                 * A word an answer carries that its set here lacks is one this client was not generated with, and is
                 * handed on as {@see \Lemonfiber\Sdk\UnrecognisedWord}.
                 */
                final class ClosedWords
                {
                    public const array LISTED = %s;
                }

                PHP,
            $written,
        );
    }

    /**
     * The `const` a branch is, or nothing where it is no `const`.
     */
    private static function constOf(mixed $branch): mixed
    {
        if (! is_array($branch) || ! array_key_exists('const', $branch)) {
            return null;
        }

        return $branch['const'];
    }
}

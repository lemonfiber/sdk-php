<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Events;

use function preg_replace_callback;

/**
 * Bytes read as UTF-8 the way the HTML standard's decoder reads them: each
 * maximal sequence that is not UTF-8 becomes one U+FFFD.
 *
 * @internal
 */
final readonly class Utf8
{
    private const string REPLACEMENT = "\u{FFFD}";

    /**
     * A run of whole characters, kept; or else the longest start of a character
     * that the bytes after it do not finish, or one byte that starts none, each
     * read as one replacement.
     */
    private const string READ = '/((?:[\x00-\x7F]'
        . '|[\xC2-\xDF][\x80-\xBF]'
        . '|\xE0[\xA0-\xBF][\x80-\xBF]'
        . '|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}'
        . '|\xED[\x80-\x9F][\x80-\xBF]'
        . '|\xF0[\x90-\xBF][\x80-\xBF]{2}'
        . '|[\xF1-\xF3][\x80-\xBF]{3}'
        . '|\xF4[\x80-\x8F][\x80-\xBF]{2}'
        . ')++)'
        . '|\xE0[\xA0-\xBF]'
        . '|[\xE1-\xEC\xEE\xEF][\x80-\xBF]'
        . '|\xED[\x80-\x9F]'
        . '|\xF0[\x90-\xBF][\x80-\xBF]?+'
        . '|[\xF1-\xF3][\x80-\xBF]{1,2}+'
        . '|\xF4[\x80-\x8F][\x80-\xBF]?+'
        . '|[\x80-\xFF]/';

    public static function decoded(string $bytes): string
    {
        return (string) preg_replace_callback(
            self::READ,
            static fn(array $read): string => $read[1] ?? self::REPLACEMENT,
            $bytes,
        );
    }
}

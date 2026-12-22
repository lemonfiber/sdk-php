<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Events\Utf8;

it('keeps text that is UTF-8 as it is', function (string $text): void {
    expect(Utf8::decoded($text))->toBe($text);
})->with([
    'nothing' => [''],
    'ascii' => ["a\n\0\x7F"],
    'two bytes, lowest and highest' => ["\u{80}\u{7FF}"],
    'three bytes, lowest and highest' => ["\u{800}\u{FFFF}"],
    'three bytes beside the surrogates' => ["\u{D7FF}\u{E000}"],
    'four bytes, lowest and highest' => ["\u{10000}\u{10FFFF}"],
    'the replacement character itself' => ["\u{FFFD}"],
]);

it('reads each longest piece that is not UTF-8 as one replacement character', function (string $bytes, string $text): void {
    expect(Utf8::decoded($bytes))->toBe($text);
})->with([
    'a byte that starts nothing' => ["a\xFFb", "a\u{FFFD}b"],
    'a lone continuation byte' => ["\x80", "\u{FFFD}"],
    'an overlong two-byte lead' => ["\xC0\xAF", "\u{FFFD}\u{FFFD}"],
    'a two-byte start cut short' => ["\xC3a", "\u{FFFD}a"],
    'a three-byte start cut short' => ["\xE2\x82a", "\u{FFFD}a"],
    'a three-byte start cut short at the end' => ["\xE2\x82", "\u{FFFD}"],
    'an overlong three-byte form' => ["\xE0\x80\x80", "\u{FFFD}\u{FFFD}\u{FFFD}"],
    'a surrogate' => ["\xED\xA0\x80", "\u{FFFD}\u{FFFD}\u{FFFD}"],
    'a four-byte start cut short' => ["\xF0\x9F\x98", "\u{FFFD}"],
    'a four-byte start cut short before text' => ["\xF0\x90\x80X", "\u{FFFD}X"],
    'an overlong four-byte form' => ["\xF0\x80\x80\x80", "\u{FFFD}\u{FFFD}\u{FFFD}\u{FFFD}"],
    'past the last code point' => ["\xF4\x90\x80\x80", "\u{FFFD}\u{FFFD}\u{FFFD}\u{FFFD}"],
    'a lead past four bytes' => ["\xF5\x80", "\u{FFFD}\u{FFFD}"],
    'whole characters on either side' => ["\u{E9}\xFF\u{10000}", "\u{E9}\u{FFFD}\u{10000}"],
]);

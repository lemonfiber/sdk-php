<?php

declare(strict_types=1);

use Lemonfiber\Sdk\UnrecognisedWord;

const LISTED_WORDS = ['released', 'let-go', 'quiet'];

it('answers a listed word as the listed word itself', function (string $word): void {
    expect(UnrecognisedWord::among(LISTED_WORDS, $word))->toBe($word);
})->with(LISTED_WORDS);

it('answers a word the list lacks as unrecognised, holding it exactly as it arrived', function (string $word): void {
    $among = UnrecognisedWord::among(LISTED_WORDS, $word);

    expect($among)->toBeInstanceOf(UnrecognisedWord::class)
        ->and($among)->toEqual(new UnrecognisedWord($word));
})->with(['paused', 'Released', 'released ', '', "quiet\n", 'ausgelaufen ✓']);

/**
 * A value as a caller holds it before it looks: of no type it knows yet.
 */
function heldUnlooked(UnrecognisedWord $held): mixed
{
    return $held;
}

it('is never a word the list holds, holding one of its words included', function (): void {
    $held = heldUnlooked(new UnrecognisedWord('released'));

    expect($held === 'released')->toBeFalse()
        ->and(in_array($held, LISTED_WORDS, true))->toBeFalse()
        ->and(match ($held) {
            'released', 'let-go', 'quiet' => 'listed',
            default => 'a word this client has none for',
        })->toBe('a word this client has none for');
});

it('prints the word it holds without loss', function (): void {
    $held = new UnrecognisedWord("a newer word, ✓\twith a tab");

    expect($held->word)->toBe("a newer word, ✓\twith a tab")
        ->and(json_encode($held, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE))->toBe('{"word":"a newer word, ✓\twith a tab"}');
});

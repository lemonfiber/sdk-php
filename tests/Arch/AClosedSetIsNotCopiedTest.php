<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Generated\ClosedWords;

/**
 * Every closed set of words the generated types name, by the type naming it.
 *
 * A closed set is a `@phpstan-type` that is a union of quoted words, such as a
 * state, an outcome, or the tag that picks a variant.
 *
 * @return array<string, list<string>>
 */
function closedSetsGenerated(): array
{
    $sets = [];

    foreach (glob(dirname(__DIR__, 2) . '/src/Generated/*.php') ?: [] as $file) {
        preg_match_all("~@phpstan-type (\\w+) ((?:'[^']*'\\|)*'[^']*')\\s*$~m", (string) file_get_contents($file), $types, PREG_SET_ORDER);

        foreach ($types as [, $name, $union]) {
            preg_match_all("~'([^']*)'~", $union, $words);
            $sets[$name] = $words[1];
        }
    }

    return $sets;
}

/**
 * Every string literal each hand-written source file holds, by the file.
 *
 * @return array<string, array<string, true>>
 */
function literalsWritten(): array
{
    $root = dirname(__DIR__, 2);
    $written = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $path = (string) $file;

        if (! str_ends_with($path, '.php') || str_starts_with($path, $root . '/src/Generated/')) {
            continue;
        }

        $literals = [];

        foreach (token_get_all((string) file_get_contents($path)) as $token) {
            if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING) {
                $literals[substr($token[1], 1, -1)] = true;
            }
        }

        $written[substr($path, strlen($root) + 1)] = $literals;
    }

    return $written;
}

it('reads closed sets from the generated types and literals from the written source', function (): void {
    expect(closedSetsGenerated())->toHaveKey('JobEnding')
        ->and(literalsWritten())->toHaveKey('src/JobStanding.php');
});

it('holds no written copy of a closed set the generated types name', function (): void {
    $copies = [];

    foreach (literalsWritten() as $file => $literals) {
        foreach (closedSetsGenerated() as $set => $words) {
            if (count($words) > 1 && array_all($words, static fn(string $word): bool => isset($literals[$word]))) {
                $copies[] = $file . ' writes out every word of ' . $set;
            }
        }
    }

    // A written copy is a list a word the contract adds falls outside, under an
    // api_version this client speaks. A word this client was not generated with
    // is handed on as it arrived, so a written reader checks a value's type and
    // never its word.
    expect($copies)->toBe([]);
});

it('lists at run time every closed set the generated types name, word for word', function (): void {
    expect(ClosedWords::LISTED)->toEqual(closedSetsGenerated());
});

it('reads a closed set only to hand on a word it lacks as unrecognised', function (): void {
    $root = dirname(__DIR__, 2);
    $reads = [];

    foreach (array_keys(literalsWritten()) as $file) {
        $source = (string) file_get_contents($root . '/' . $file);
        $read = substr_count($source, 'ClosedWords::LISTED');
        $handedOn = substr_count($source, 'UnrecognisedWord::among(ClosedWords::LISTED[');

        if ($read !== $handedOn) {
            $reads[] = $file . ' reads ClosedWords::LISTED ' . $read . ' times, ' . $handedOn . ' of them through UnrecognisedWord::among';
        }
    }

    expect($reads)->toBe([])
        ->and(substr_count((string) file_get_contents($root . '/src/JobStanding.php'), 'UnrecognisedWord::among(ClosedWords::LISTED['))->toBe(1);
});

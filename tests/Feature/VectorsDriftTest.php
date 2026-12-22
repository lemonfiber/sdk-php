<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Tests\Support\Archive;

/**
 * The comparison CI makes between the vendored vectors and Lunarlight's, shown
 * agreeing, differing and refusing, and the copy it takes.
 */
const VECTORS_DRIFT = __DIR__ . '/../../scripts/vectors_drift.py';

const A_COMMIT = 'c0461419e49b7c99b2a6c4ca29c5d4f3cd245a31';

/**
 * Two cases, by path in Lunarlight's tree.
 *
 * @return array<string, string>
 */
function twoCases(): array
{
    return [
        'vectors/sse/parse/lines/lf.json' => '{"case": "parse/lines/lf"}',
        'vectors/sse/parse/id/resumed.json' => '{"case": "parse/id/resumed"}',
        'vectors/sse/write/plain.json' => '{"case": "write/plain"}',
    ];
}

/**
 * A tree holding `$files` and `vectors/VERSION` naming `$commit`.
 *
 * @param  array<string, string>  $files  by path in the tree
 */
function vectorsTree(array $files, string $commit = A_COMMIT): string
{
    $tree = sys_get_temp_dir() . '/vectors-drift-' . bin2hex(random_bytes(6));

    foreach ([...$files, 'vectors/VERSION' => $commit . "\n"] as $path => $contents) {
        if (! is_dir(dirname($tree . '/' . $path))) {
            mkdir(dirname($tree . '/' . $path), 0o777, true);
        }

        file_put_contents($tree . '/' . $path, $contents);
    }

    return $tree;
}

/**
 * The vendored copy of `twoCases()`: every file below `vectors/sse/parse/`.
 *
 * @return array<string, string>
 */
function twoCasesVendored(): array
{
    return array_filter(twoCases(), static fn(string $path): bool => str_starts_with($path, 'vectors/sse/parse/'), ARRAY_FILTER_USE_KEY);
}

/**
 * How the script exited and everything it said, asked `$action` in `$tree`
 * against `$archive`.
 *
 * @return array{int, string}
 */
function driftAsked(string $tree, string $archive, string $action): array
{
    file_put_contents($tree . '/lunarlight.tar.gz', $archive);

    $said = [];
    $code = 0;
    exec(sprintf(
        'cd %s && python3 -I %s %s --archive 2>&1',
        escapeshellarg($tree),
        escapeshellarg((string) realpath(VECTORS_DRIFT)),
        $action,
    ), $said, $code);

    return [$code, implode("\n", $said)];
}

function removeVectorsTree(string $tree): void
{
    exec('rm -rf ' . escapeshellarg($tree));
}

it('agrees where the copy is the commit\'s, file for file and byte for byte', function (): void {
    $tree = vectorsTree(twoCasesVendored());

    [$code, $said] = driftAsked($tree, Archive::of(twoCases()), 'check');

    expect($code)->toBe(0)
        ->and($said)->toBe('the 2 files of vectors/sse/parse/ are Lunarlight\'s at ' . A_COMMIT);

    removeVectorsTree($tree);
});

it('names each file that differs, is missing, or is not Lunarlight\'s', function (array $vendored, string $named): void {
    /** @var array<string, string> $vendored */
    $tree = vectorsTree($vendored);

    [$code, $said] = driftAsked($tree, Archive::of(twoCases()), 'check');

    expect($code)->toBe(1)
        ->and($said)->toContain('the vendored vectors are not Lunarlight\'s at ' . A_COMMIT)
        ->and($said)->toContain($named)
        ->and($said)->toContain('python3 scripts/vectors_drift.py take ' . A_COMMIT);

    removeVectorsTree($tree);
})->with([
    'a byte changed' => [[...twoCasesVendored(), 'vectors/sse/parse/lines/lf.json' => '{"case": "parse/lines/lf"} '], 'vectors/sse/parse/lines/lf.json differs'],
    'a case dropped' => [array_diff_key(twoCasesVendored(), ['vectors/sse/parse/id/resumed.json' => true]), 'vectors/sse/parse/id/resumed.json is missing'],
    'a case added' => [[...twoCasesVendored(), 'vectors/sse/parse/id/mine.json' => '{}'], 'vectors/sse/parse/id/mine.json is not in Lunarlight\'s'],
]);

it('stops, rather than agreeing or differing, where a copy cannot be read', function (string $archive, string $commit, bool $vendored, string $named): void {
    $tree = vectorsTree(match ($vendored) {
        true => twoCasesVendored(),
        false => [],
    }, $commit);

    [$code, $said] = driftAsked($tree, $archive, 'check');

    expect($code)->toBe(2)
        ->and($said)->toContain($named);

    removeVectorsTree($tree);
})->with([
    'not an archive' => ['<html>', A_COMMIT, true, 'is not an archive this can read'],
    'no vectors in it' => [Archive::of(['README.md' => '#']), A_COMMIT, true, 'the archive holds nothing under vectors/sse/parse/'],
    'a revision that is no full commit' => [Archive::of(twoCases()), 'c0461419', true, "'c0461419' is not a full commit hash"],
    'no copy to compare' => [Archive::of(twoCases()), A_COMMIT, false, 'there is no vectors/sse/parse/ to compare'],
]);

it('takes the commit\'s copy in place of the one there, and records the commit', function (): void {
    $tree = vectorsTree(['vectors/sse/parse/id/mine.json' => '{}'], str_repeat('0', 40));

    [$code, $said] = driftAsked($tree, Archive::of(twoCases()), 'take ' . A_COMMIT);

    expect($code)->toBe(0)
        ->and($said)->toBe('took 2 files of vectors/sse/parse/ at ' . A_COMMIT)
        ->and(file_get_contents($tree . '/vectors/VERSION'))->toBe(A_COMMIT . "\n")
        ->and(file_exists($tree . '/vectors/sse/parse/id/mine.json'))->toBeFalse()
        ->and(file_exists($tree . '/vectors/sse/write/plain.json'))->toBeFalse()
        ->and(file_get_contents($tree . '/vectors/sse/parse/lines/lf.json'))->toBe('{"case": "parse/lines/lf"}');

    [$again] = driftAsked($tree, Archive::of(twoCases()), 'check');

    expect($again)->toBe(0);

    removeVectorsTree($tree);
});

it('takes nothing but a full commit', function (): void {
    $tree = vectorsTree(twoCasesVendored());

    [$code, $said] = driftAsked($tree, Archive::of(twoCases()), 'take main');

    expect($code)->toBe(2)
        ->and($said)->toContain("'main' is not a full commit hash")
        ->and(file_get_contents($tree . '/vectors/VERSION'))->toBe(A_COMMIT . "\n");

    removeVectorsTree($tree);
});

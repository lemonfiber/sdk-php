<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Events\ServerEvent;
use Lemonfiber\Sdk\Events\SseParser;
use Lemonfiber\Sdk\Events\StreamLimits;
use Lemonfiber\Sdk\Exception\IdUnsendable;
use Lemonfiber\Sdk\Exception\StreamLimitPassed;

/**
 * Lunarlight's event-stream parse cases, vendored at the commit `vectors/VERSION` names.
 */
const VECTORS = __DIR__ . '/../../vectors/sse/parse';

/**
 * How many cases that commit holds.
 */
const VECTOR_CASES = 94;

/**
 * The longest stream fed cut in every way there is.
 */
const EVERY_WAY = 12;

/**
 * Every case, by its name below `vectors/sse/`.
 *
 * @return array<string, array{string, array{component: string, case: string, input: array{stream?: string, stream_base64?: string, limits?: array{line: int, event: int, held: int}, last_event_id?: string, retry?: int}, expect: array<string, mixed>}}>
 */
function vectorCases(): array
{
    $cases = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(VECTORS, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        /** @var SplFileInfo $file */
        /** @var array{component: string, case: string, input: array{stream?: string, stream_base64?: string, limits?: array{line: int, event: int, held: int}, last_event_id?: string, retry?: int}, expect: array<string, mixed>} $vector */
        $vector = json_decode((string) file_get_contents($file->getPathname()), true, flags: JSON_THROW_ON_ERROR);
        $named = 'parse/' . substr($file->getPathname(), strlen(VECTORS) + 1, -strlen('.json'));

        $cases[$named] = [$named, $vector];
    }

    ksort($cases);

    return $cases;
}

/**
 * The answer to a stream fed in `$chunks`, in the vectors' shape.
 *
 * @param  array{stream?: string, stream_base64?: string, limits?: array{line: int, event: int, held: int}, last_event_id?: string, retry?: int}  $input
 * @param  list<string>  $chunks
 * @return array<string, mixed>
 */
function answerTo(array $input, array $chunks): array
{
    $limits = new StreamLimits();

    if (array_key_exists('limits', $input)) {
        $limits = new StreamLimits($input['limits']['line'], $input['limits']['event'], $input['limits']['held']);
    }

    try {
        $parser = new SseParser(
            $input['last_event_id'] ?? null,
            $limits,
            $input['retry'] ?? null,
        );
    } catch (IdUnsendable $refused) {
        return ['error' => $refused->kind];
    }

    $events = [];

    try {
        foreach ($chunks as $chunk) {
            array_push($events, ...$parser->feed($chunk));
        }
    } catch (StreamLimitPassed $refused) {
        return ['error' => $refused->kind];
    }

    return ['ok' => [
        'events' => array_map(static fn(ServerEvent $event): array => [
            'name' => $event->kind,
            'data' => $event->data,
            'id' => $event->id,
        ], $events),
        'last_event_id' => $parser->lastEventId(),
        'retry' => $parser->retry(),
    ]];
}

/**
 * `$bytes` cut at each of `$places`.
 *
 * @param  list<int>  $places
 * @return list<string>
 */
function cutAt(string $bytes, array $places): array
{
    $chunks = [];
    $start = 0;

    foreach ([...$places, strlen($bytes)] as $place) {
        $chunks[] = substr($bytes, $start, $place - $start);
        $start = $place;
    }

    return $chunks;
}

/**
 * Every split the vectors ask for: whole, a byte at a time, cut in two at every
 * byte, and, for a stream of at most twelve bytes, cut in every way there is.
 *
 * @return array<string, list<string>>
 */
function splitsOf(string $bytes): array
{
    $length = strlen($bytes);
    $splits = ['whole' => [$bytes], 'a byte at a time' => str_split($bytes)];

    for ($place = 0; $place <= $length; $place++) {
        $splits['cut at ' . $place] = cutAt($bytes, [$place]);
    }

    if ($length <= EVERY_WAY) {
        for ($chosen = 0; $chosen < 1 << max($length - 1, 0); $chosen++) {
            $places = array_values(array_filter(range(1, max($length - 1, 1)), static fn(int $place): bool => ($chosen & (1 << ($place - 1))) !== 0));
            $splits['cut at ' . implode(',', $places) . ' of every way'] = cutAt($bytes, $places);
        }
    }

    return $splits;
}

it('holds every case of the commit it names, and none twice', function (): void {
    expect(vectorCases())->toHaveCount(VECTOR_CASES)
        ->and(trim((string) file_get_contents(VECTORS . '/../../VERSION')))->toMatch('/^[0-9a-f]{40}$/');
});

it('answers each case as Lunarlight does, however the stream is cut', function (string $named, array $vector): void {
    /** @var array{component: string, case: string, input: array{stream?: string, stream_base64?: string, limits?: array{line: int, event: int, held: int}, last_event_id?: string, retry?: int}, expect: array<string, mixed>} $vector */
    expect($vector)->toHaveKeys(['component', 'case', 'input', 'expect'])->toHaveCount(4)
        ->and($vector['component'])->toBe('sse')
        ->and($vector['case'])->toBe($named);

    $input = $vector['input'];
    $bytes = $input['stream'] ?? false;

    if (array_key_exists('stream_base64', $input)) {
        $bytes = base64_decode($input['stream_base64'], true);
    }

    if (! is_string($bytes)) {
        throw new UnexpectedValueException($named . ' holds no stream that can be read');
    }

    foreach (splitsOf($bytes) as $split => $chunks) {
        expect(answerTo($input, $chunks))->toBe($vector['expect'], $split);
    }
})->with(vectorCases());

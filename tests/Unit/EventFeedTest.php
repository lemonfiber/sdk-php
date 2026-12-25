<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\EnvelopeReader;
use Lemonfiber\Sdk\Events\EventFeed;
use Lemonfiber\Sdk\Events\EventStream;
use Lemonfiber\Sdk\Events\HeldValues;
use Lemonfiber\Sdk\Events\SseParser;
use Lemonfiber\Sdk\Events\StreamLimits;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Exception\StreamInterrupted;
use Lemonfiber\Sdk\Exception\StreamLimitPassed;
use Lemonfiber\Sdk\Tests\Support\FakeClock;
use Lemonfiber\Sdk\Tests\Support\FakeEventSource;
use Lemonfiber\Sdk\Tests\Support\FakePause;
use Lemonfiber\Sdk\Time\Duration;

/**
 * @param  array<string, mixed>  $data
 */
function sseEnvelope(string $kind, array $data, ?string $id = null): string
{
    $payload = json_encode(['api_version' => 1, 'kind' => $kind, 'data' => $data], JSON_THROW_ON_ERROR);
    $line = match ($id) {
        null => '',
        default => 'id: ' . $id . "\n",
    };

    return $line . 'event: ' . $kind . "\n" . 'data: ' . $payload . "\n\n";
}

/**
 * @param  list<list<string>>  $connections
 * @return array{0: EventFeed, 1: FakeEventSource, 2: FakePause}
 */
function feedOver(array $connections, int $reconnectLimit, ?Duration $firstWait = null, ?Duration $longestWait = null): array
{
    $source = new FakeEventSource($connections);
    $pause = new FakePause();

    $feed = new EventFeed(
        new EventStream($source, new FakeClock([0.0]), Duration::ofSeconds(60)),
        new EnvelopeReader(),
        new HeldValues(),
        $reconnectLimit,
        null,
        $pause,
        $firstWait,
        $longestWait,
    );

    return [$feed, $source, $pause];
}

/**
 * @return array{0: list<Envelope<mixed>>, 1: ?Throwable}
 */
function collect(EventFeed $feed): array
{
    $seen = [];
    $thrown = null;

    try {
        foreach ($feed->follow() as $envelope) {
            $seen[] = $envelope;
        }
    } catch (Throwable $caught) {
        $thrown = $caught;
    }

    return [$seen, $thrown];
}

it('hands out an envelope for every event', function (): void {
    [$feed] = feedOver([[sseEnvelope('status', ['health' => 'healthy'])]], 0);

    [$seen, $thrown] = collect($feed);

    expect($seen)->toHaveCount(1)
        ->and($seen[0]->kind)->toBe('status')
        ->and($seen[0]->data)->toBe(['health' => 'healthy'])
        ->and($thrown)->toBeInstanceOf(StreamInterrupted::class);
});

it('marks everything held before a break as out of date', function (): void {
    [$feed] = feedOver([
        [sseEnvelope('status', ['health' => 'healthy'])],
        [],
    ], 1);

    [$seen] = collect($feed);

    expect($seen)->toHaveCount(1)
        ->and($feed->held()->get('status')?->isStale())->toBeTrue()
        ->and($feed->held()->get('status')?->envelope->data)->toBe(['health' => 'healthy']);
});

it('holds a value gathered after a break as current', function (): void {
    [$feed] = feedOver([
        [sseEnvelope('status', ['health' => 'healthy'])],
        [sseEnvelope('status', ['health' => 'degraded'])],
        [],
    ], 2);

    collect($feed);

    expect($feed->held()->get('status')?->isStale())->toBeTrue();
});

it('holds a value as current while the connection stands', function (): void {
    [$feed] = feedOver([[sseEnvelope('status', ['health' => 'healthy'])]], 0);

    $found = null;

    foreach ($feed->follow() as $envelope) {
        $found = $feed->held()->get($envelope->kind);

        break;
    }

    expect($found?->isStale())->toBeFalse();
});

it('reopens a broken connection up to the limit it was given', function (): void {
    [$feed] = feedOver([
        [sseEnvelope('status', ['n' => 1])],
        [sseEnvelope('status', ['n' => 2])],
        [sseEnvelope('status', ['n' => 3])],
        [],
    ], 1);

    [$seen, $thrown] = collect($feed);

    expect($seen)->toHaveCount(3)
        ->and($thrown)->toBeInstanceOf(StreamInterrupted::class)
        ->and($thrown?->getMessage())->toContain('reopened 1 times');
});

it('gives up at once when it was told to allow no reopening', function (): void {
    [$feed] = feedOver([[], [sseEnvelope('status', ['n' => 1])]], 0);

    [$seen, $thrown] = collect($feed);

    expect($seen)->toBe([])
        ->and($thrown)->toBeInstanceOf(StreamInterrupted::class);
});

it('counts no break before the first one happens', function (): void {
    [$feed] = feedOver([[], [sseEnvelope('status', ['n' => 1])], []], 1);

    [$seen] = collect($feed);

    expect($seen)->toHaveCount(1);
});

it('asks to resume from the last event it saw', function (): void {
    [$feed, $source] = feedOver([
        [sseEnvelope('status', ['n' => 1], '11')],
        [sseEnvelope('status', ['n' => 2])],
        [],
    ], 2);

    collect($feed);

    expect($source->resumedFrom())->toBe([null, '11', '11', '11']);
});

it('refuses an event speaking another version rather than handing it on', function (): void {
    $body = json_encode(['api_version' => 9, 'kind' => 'status', 'data' => []], JSON_THROW_ON_ERROR);
    [$feed] = feedOver([['event: status' . "\n" . 'data: ' . $body . "\n\n"]], 5);

    [$seen, $thrown] = collect($feed);

    expect($seen)->toBe([])
        ->and($thrown)->toBeInstanceOf(ApiVersionMismatch::class);
});

it('refuses a limit below zero', function (): void {
    expect(fn(): array => feedOver([[]], -1))
        ->toThrow(ConfigurationProblem::class, '-1 was given');
});

it('resumes from the last id a header carries, not one it cannot', function (): void {
    [$feed, $source] = feedOver([
        [sseEnvelope('status', ['n' => 1], '11') . sseEnvelope('status', ['n' => 2], 'café')],
        [],
    ], 1);

    [$seen] = collect($feed);

    expect($seen)->toHaveCount(2)
        ->and($source->resumedFrom())->toBe([null, '11']);
});

it('resumes with no id once the stream sets it to nothing', function (): void {
    [$feed, $source] = feedOver([
        [sseEnvelope('status', ['n' => 1], '11') . "id\n\n"],
        [],
    ], 1);

    collect($feed);

    expect($source->resumedFrom())->toBe([null, null]);
});

it('opens from the id it was handed', function (): void {
    $source = new FakeEventSource([[]]);
    $feed = new EventFeed(
        new EventStream($source, new FakeClock([0.0]), Duration::ofSeconds(60)),
        new EnvelopeReader(),
        new HeldValues(),
        0,
        '41',
        new FakePause(),
    );

    collect($feed);

    expect($source->resumedFrom())->toBe(['41']);
});

it('stops at a stream past its limits rather than reopening it', function (): void {
    $source = new FakeEventSource([
        [sseEnvelope('status', ['n' => 1]) . 'data: ' . str_repeat('1', 200) . "\n"],
        [sseEnvelope('status', ['n' => 2])],
    ]);
    $feed = new EventFeed(
        new EventStream($source, new FakeClock([0.0]), Duration::ofSeconds(60), new StreamLimits(line: 200)),
        new EnvelopeReader(),
        new HeldValues(),
        5,
        null,
        new FakePause(),
    );

    [$seen, $thrown] = collect($feed);

    expect($seen)->toHaveCount(1)
        ->and($thrown)->toBeInstanceOf(StreamLimitPassed::class)
        ->and($source->resumedFrom())->toBe([null]);
});

it('reads each reopened connection afresh, with nothing left of the one that broke', function (): void {
    [$feed] = feedOver([
        [sseEnvelope('status', ['n' => 1], '11') . "event: other\ndata: unfinished"],
        [sseEnvelope('status', ['n' => 2])],
        [],
    ], 2);

    [$seen, $thrown] = collect($feed);

    expect(array_map(static fn(Envelope $envelope): mixed => $envelope->data, $seen))->toBe([['n' => 1], ['n' => 2]])
        ->and($seen[1]->kind)->toBe('status')
        ->and($thrown)->toBeInstanceOf(StreamInterrupted::class);
});

it('waits a second before reopening, doubling the wait for each break in a row up to thirty seconds', function (): void {
    [$feed, , $pause] = feedOver(array_fill(0, 8, []), 7);

    collect($feed);

    expect($pause->waited())->toBe([1000, 2000, 4000, 8000, 16_000, 30_000, 30_000])
        ->and(EventFeed::FIRST_WAIT_MILLISECONDS)->toBe(1000)
        ->and(EventFeed::LONGEST_WAIT_MILLISECONDS)->toBe(30_000);
});

it('starts its wait from the first wait it was handed, and holds it to the longest', function (): void {
    [$short, , $shortPause] = feedOver([[], [], []], 2, Duration::ofMilliseconds(5));
    [$long, , $longPause] = feedOver([[], []], 1, Duration::ofSeconds(60));

    collect($short);
    collect($long);

    expect($shortPause->waited())->toBe([5, 10])
        ->and($longPause->waited())->toBe([30_000]);
});

it('waits from the first wait again once an event arrives', function (): void {
    [$feed, , $pause] = feedOver([[], [sseEnvelope('status', ['n' => 1])], [], []], 2);

    collect($feed);

    expect($pause->waited())->toBe([1000, 1000, 2000]);
});

it('waits the reconnection time the stream asked for where it is longer than its own', function (): void {
    [$feed, , $pause] = feedOver([["retry: 2500\n"], [], ["retry: 10\n"], []], 3);

    collect($feed);

    expect($pause->waited())->toBe([2500, 2500, 4000]);
});

it('waits nothing before giving up', function (): void {
    [$feed, , $pause] = feedOver([[]], 0);

    collect($feed);

    expect($pause->waited())->toBe([]);
});

it('waits no longer than its longest wait, whatever reconnection time the stream asked for', function (): void {
    [$feed, , $pause] = feedOver([['retry: ' . SseParser::MOST_RETRY . "\n"], []], 2);

    collect($feed);

    expect($pause->waited())->toBe([30_000, 30_000]);
});

it('waits the reconnection time the stream asked for, or its own, up to the longest wait it was handed', function (): void {
    [$feed, , $pause] = feedOver([["retry: 7000\n"], [], [], []], 3, Duration::ofMilliseconds(3000), Duration::ofSeconds(8));

    collect($feed);

    expect($pause->waited())->toBe([7000, 7000, 8000]);
});

it('holds its own wait to the longest wait it was handed', function (): void {
    [$feed, , $pause] = feedOver([[], [], []], 2, Duration::ofSeconds(10), Duration::ofSeconds(4));

    collect($feed);

    expect($pause->waited())->toBe([4000, 4000]);
});

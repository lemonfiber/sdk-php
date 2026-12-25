<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Client;
use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Events\StreamLimits;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\StreamInterrupted;
use Lemonfiber\Sdk\Exception\StreamLimitPassed;
use Lemonfiber\Sdk\Http\ReadRequest;
use Lemonfiber\Sdk\Http\ReleaseRequest;
use Lemonfiber\Sdk\JobStanding;
use Lemonfiber\Sdk\Time\Duration;
use Lemonfiber\Sdk\UnrecognisedWord;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * A client whose every request of this class is answered with this.
 *
 * @param  class-string  $request
 */
function aClientAnsweringEach(string $request, MockResponse $answer): Client
{
    return Client::onPort(9000, 'a-run-token', aWait())->withMockClient(new MockClient([$request => $answer]));
}

it('takes a release answered below 400 for where the work stands, and one at 400 for a refusal', function (): void {
    $named = static fn(int $status): MockResponse => MockResponse::make(
        '{"api_version":1,"kind":"ended","data":{"job":"k3n9v2xq","action":"repair","ended":"released"}}',
        $status,
        ['Content-Type' => 'application/json'],
    );
    $standing = aClientAnsweringEach(ReleaseRequest::class, $named(399))->letGoOf('k3n9v2xq');
    $refused = aClientAnsweringEach(ReleaseRequest::class, $named(400));

    expect($standing->answering(static fn(): string => 'still going', static fn(Envelope $outcome): string => 'finished', static fn(string|UnrecognisedWord $why): string|UnrecognisedWord => $why))
        ->toBe('released')
        ->and(static fn(): JobStanding => $refused->letGoOf('k3n9v2xq'))->toThrow(RequestFailed::class);
});

it('reopens live updates five times before it gives up, where it is told no other number', function (): void {
    $client = aClientAnsweringEach(ReadRequest::class, MockResponse::make('', 200, ['Content-Type' => 'text/event-stream']));

    expect(static function () use ($client): void {
        foreach ($client->events(Duration::ofSeconds(15), firstWait: Duration::ofMilliseconds(1))->follow() as $ignored) {
        }
    })->toThrow(StreamInterrupted::class, 'reopened 5 times');
});

it('opens live updates from the event id it was handed', function (): void {
    $mock = new MockClient([ReadRequest::class => MockResponse::make('', 200, ['Content-Type' => 'text/event-stream'])]);
    $client = Client::onPort(9000, 'a-run-token', aWait())->withMockClient($mock);

    expect(static function () use ($client): void {
        foreach ($client->events(Duration::ofSeconds(15), reconnectLimit: 0, lastEventId: '41')->follow() as $ignored) {
        }
    })->toThrow(StreamInterrupted::class)
        ->and($mock->getLastPendingRequest()?->headers()->get(Api::RESUME_HEADER))->toBe('41');
});

it('reads live updates within the limits it was handed', function (): void {
    $client = aClientAnsweringEach(ReadRequest::class, MockResponse::make("data: 12345\n\n", 200, ['Content-Type' => 'text/event-stream']));

    expect(static function () use ($client): void {
        foreach ($client->events(Duration::ofSeconds(15), limits: new StreamLimits(event: 4))->follow() as $ignored) {
        }
    })->toThrow(StreamLimitPassed::class, 'larger than 4 bytes');
});

it('waits before it reopens live updates, from the first wait it was handed up to the longest', function (): void {
    $client = aClientAnsweringEach(ReadRequest::class, MockResponse::make('', 200, ['Content-Type' => 'text/event-stream']));
    $started = hrtime(true);

    expect(static function () use ($client): void {
        foreach ($client->events(Duration::ofSeconds(15), reconnectLimit: 2, firstWait: Duration::ofSeconds(60), longestWait: Duration::ofMilliseconds(100))->follow() as $ignored) {
        }
    })->toThrow(StreamInterrupted::class, 'reopened 2 times')
        ->and(hrtime(true) - $started)->toBeGreaterThanOrEqual(200_000_000)
        ->and(hrtime(true) - $started)->toBeLessThan(10_000_000_000);
});

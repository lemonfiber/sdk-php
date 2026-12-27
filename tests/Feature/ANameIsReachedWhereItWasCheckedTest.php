<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\NetworkException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Http\BaseUrl;
use Lemonfiber\Sdk\Http\Call;
use Lemonfiber\Sdk\Http\LemonfiberConnector;
use Lemonfiber\Sdk\Http\NamedPeer;
use Lemonfiber\Sdk\Http\ReadRequest;
use Lemonfiber\Sdk\Http\RunToken;
use Lemonfiber\Sdk\Http\StreamingEventSource;
use Lemonfiber\Sdk\Tests\Support\AnsweringListener;
use Lemonfiber\Sdk\Tests\Support\FakeClock;
use Lemonfiber\Sdk\Tests\Support\Resolving;
use Lemonfiber\Sdk\Time\Duration;
use Lemonfiber\Sdk\Time\SystemClock;
use Saloon\Http\Senders\GuzzleSender;

// A name that resolves to nothing outside these tests, so a request that asks
// the system for it reaches no peer at all.

const A_STACKS_NAME = 'stack.invalid';

const A_TOKEN_FOR_THE_NAME = 'the-named-stacks-token';

const THAT_TOKEN_AS_SENT = 'X-Lemonfiber-Token: the-named-stacks-token';

/**
 * A connector for the name, on that port, resolved once to these addresses.
 *
 * @param  list<string>  $addresses
 */
function namedConnector(string $scheme, int $port, array $addresses): LemonfiberConnector
{
    return new LemonfiberConnector(
        BaseUrl::fromString(sprintf('%s://%s:%d', $scheme, A_STACKS_NAME, $port), new Resolving($addresses)),
        aWait(),
        RunToken::fromString(A_TOKEN_FOR_THE_NAME),
        new SystemClock(),
        aMoment(),
    );
}

/**
 * A call with that long left of its wait.
 */
function aCall(Duration $wait): Call
{
    return Call::on(ReadRequest::envelope('/api/status'), $wait, new SystemClock());
}

/**
 * The named peer, trusting the certificate that listener presents and no other.
 */
function trusting(AnsweringListener $listener): NamedPeer
{
    return new NamedPeer(new GuzzleSender()->getFactoryCollection(), ['cafile' => $listener->certificate()]);
}

function askingTheName(AnsweringListener $listener, string $method = 'GET', string $body = ''): PsrRequest
{
    return new PsrRequest($method, sprintf('https://%s:%d/api/status?lines=5', A_STACKS_NAME, $listener->port), ['X-Lemonfiber-Token' => A_TOKEN_FOR_THE_NAME, 'Content-Type' => 'application/json'], $body);
}

/**
 * What a call raised, where it raised anything.
 *
 * @param  Closure(): mixed  $ask
 */
function raisedBy(Closure $ask): ?Throwable
{
    try {
        $ask();
    } catch (Throwable $raised) {
        return $raised;
    }

    return null;
}

/**
 * Run with a proxy named in the environment, and put back what was there before.
 */
function withAProxyAt(string $address, Closure $ask): mixed
{
    $before = getenv('http_proxy');
    putenv('http_proxy=' . $address);

    try {
        return $ask();
    } finally {
        putenv(match ($before) {
            false => 'http_proxy',
            default => 'http_proxy=' . $before,
        });
    }
}

it('asks for the stack by its name at the address the name was checked at, and resolves it no more', function (string $listensAt, string $resolvedTo): void {
    $stack = AnsweringListener::plain($listensAt);

    $answer = namedConnector('http', $stack->port, [$resolvedTo])->send(ReadRequest::envelope('/api/status'));

    expect($answer->status())->toBe(200)
        ->and($stack->heard())->toContain(sprintf('Host: %s:%d', A_STACKS_NAME, $stack->port))
        ->and($stack->heard())->toContain(THAT_TOKEN_AS_SENT);
})->with([
    'over the fourth version' => ['127.0.0.1', '127.0.0.1'],
    'over the sixth version' => ['[::1]', '::1'],
]);

it('opens live updates at the address the name was checked at', function (): void {
    $stack = AnsweringListener::plain('127.0.0.1', 200, '-', "data: one\n\n");
    $source = new StreamingEventSource(namedConnector('http', $stack->port, ['127.0.0.1']), aWait());

    expect(implode('', iterator_to_array($source->open(null), false)))->toBe("data: one\n\n")
        ->and($stack->heard())->toContain(sprintf('Host: %s:%d', A_STACKS_NAME, $stack->port));
});

it('tries the next address the name was checked at where one takes no connection', function (): void {
    $stack = AnsweringListener::plain();

    $answer = namedConnector('http', $stack->port, ['::1', '127.0.0.1'])->send(ReadRequest::envelope('/api/status'));

    expect($answer->status())->toBe(200);
});

it('says nothing answered where no address the name was checked at takes a connection, the last one tried last', function (string $scheme, string $transport): void {
    $connector = namedConnector($scheme, aPortNothingListensOn(), ['127.0.0.1', '::1']);

    $raised = raisedBy(static fn(): mixed => $connector->send(ReadRequest::envelope('/api/status')));

    if (! $raised instanceof Unreachable) {
        throw new RuntimeException('something answered');
    }

    expect($raised->reason())->toContain('::1')
        ->and($raised->reason())->toContain($transport);
})->with([
    'in the clear, over the transport every request takes' => ['http', 'cURL'],
    'encrypted, over the one that holds a peer to the name' => ['https', 'fopen('],
]);

it('asks no second address where the first took the request and hung up on it', function (): void {
    $stack = AnsweringListener::hangingUp();
    $connector = namedConnector('http', $stack->port, ['127.0.0.1', '127.0.0.1', '::1']);

    raisedBy(static fn(): mixed => $connector->sendAsync(ReadRequest::envelope('/api/status'))->wait());

    expect(substr_count($stack->heard(), 'HTTP/1.1'))->toBe(1);
});

it('hands a request for this machine to no proxy the environment names', function (bool $byName): void {
    $stack = AnsweringListener::plain();
    $proxy = AnsweringListener::plain();
    $connector = new LemonfiberConnector(BaseUrl::onPort($stack->port), aWait(), RunToken::fromString(A_TOKEN_FOR_THE_NAME));

    if ($byName) {
        $connector = namedConnector('http', $stack->port, ['127.0.0.1']);
    }

    withAProxyAt($proxy->address(), static fn(): mixed => $connector->send(ReadRequest::envelope('/api/status')));

    expect($proxy->heard())->toBe('')
        ->and($stack->heard())->toContain('X-Lemonfiber-Token');
})->with([
    'by name' => [true],
    'by address' => [false],
]);

it('writes nothing to an encrypted peer whose certificate the platform does not trust for the name', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME);
    $connector = namedConnector('https', $stack->port, ['127.0.0.1']);

    expect(raisedBy(static fn(): mixed => $connector->send(ReadRequest::envelope('/api/status'))))->toBeInstanceOf(Unreachable::class)
        ->and($stack->heard())->toBe('');
});

it('writes nothing to an encrypted peer trusted for another name', function (): void {
    $stack = AnsweringListener::named('elsewhere.invalid');

    expect(raisedBy(static fn(): mixed => trusting($stack)->answer(askingTheName($stack), '127.0.0.1', aCall(aWait()), false)))
        ->toBeInstanceOf(ConnectException::class)
        ->and($stack->heard())->toBe('');
});

it('reads an encrypted peer at the address, trusted for the name', function (bool $streamed): void {
    $stack = AnsweringListener::named(A_STACKS_NAME, 400, '-', str_repeat('x', 20_000));

    $answer = trusting($stack)->answer(askingTheName($stack, 'POST', '{"a":1}'), '127.0.0.1', aCall(aWait()), $streamed);

    expect($answer->getStatusCode())->toBe(400)
        ->and($answer->getHeaderLine('Content-Type'))->toBe('application/json')
        ->and($answer->getBody()->isSeekable())->toBe(! $streamed)
        ->and($answer->getBody()->getContents())->toBe(str_repeat('x', 20_000))
        ->and($stack->heard())->toContain('POST /api/status?lines=5 HTTP/1.1')
        ->and($stack->heard())->toContain(sprintf('Host: %s:%d', A_STACKS_NAME, $stack->port))
        ->and($stack->heard())->toContain(THAT_TOKEN_AS_SENT)
        ->and($stack->heard())->toContain('Content-Length: 7');
})->with(['read whole' => [false], 'streamed' => [true]]);

it('follows no redirect an encrypted peer answers', function (): void {
    $elsewhere = AnsweringListener::plain();
    $stack = AnsweringListener::named(A_STACKS_NAME, 302, $elsewhere->address());

    $answer = trusting($stack)->answer(askingTheName($stack), '127.0.0.1', aCall(aWait()), false);

    expect($answer->getStatusCode())->toBe(302)
        ->and($answer->getHeaderLine('Location'))->toBe($elsewhere->address())
        ->and($elsewhere->heard())->toBe('');
});

it('says an encrypted peer that never answered ran the wait out', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME, 0);

    expect(raisedBy(static fn(): mixed => trusting($stack)->answer(askingTheName($stack), '127.0.0.1', aCall(Duration::ofMilliseconds(400)), false)))
        ->toBeInstanceOf(NetworkTimeoutException::class);
});

it('says an encrypted peer that hung up answered nothing, with the wait not over', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME, 1);

    $raised = raisedBy(static fn(): mixed => trusting($stack)->answer(askingTheName($stack), '127.0.0.1', aCall(aWait()), false));

    expect($raised)->toBeInstanceOf(NetworkException::class)
        ->and($raised)->not->toBeInstanceOf(ConnectException::class)
        ->and($raised)->not->toBeInstanceOf(NetworkTimeoutException::class);
});

it('tells a wait that ran out from a peer that hung up by how much of the wait is left', function (float $clock, string $raised): void {
    $stack = AnsweringListener::named(A_STACKS_NAME, 1);
    $call = Call::on(ReadRequest::envelope('/api/status'), Duration::ofSeconds(20), new FakeClock([0.0, 0.0, $clock]));

    $thrown = raisedBy(static fn(): mixed => trusting($stack)->answer(askingTheName($stack), '127.0.0.1', $call, false));

    if (! $thrown instanceof Throwable) {
        throw new RuntimeException('the peer answered');
    }

    expect($thrown::class)->toBe($raised);
})->with([
    'as much as the timer may be early' => [19.984375, NetworkTimeoutException::class],
    'half a second' => [19.5, NetworkException::class],
]);

it('reads an encrypted answer with half a second of the wait left', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME);
    $call = Call::on(ReadRequest::envelope('/api/status'), Duration::ofSeconds(20), new FakeClock([0.0, 0.0, 19.5]));

    expect((string) trusting($stack)->answer(askingTheName($stack), '127.0.0.1', $call, false)->getBody())->toBe(AnsweringListener::AN_ENVELOPE);
});

it('stops reading an encrypted answer once the wait is over', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME, 2, '-', '10');

    $raised = raisedBy(static fn(): mixed => trusting($stack)->answer(askingTheName($stack), '127.0.0.1', aCall(Duration::ofMilliseconds(400)), false));

    expect($raised)->toBeInstanceOf(NetworkTimeoutException::class)
        ->and($raised?->getMessage())->toBe('The wait ran out while the answer was being read.');
});

it('gives each read of an encrypted answer only what is left of the wait', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME, 2, '-', '10');
    $call = Call::on(ReadRequest::envelope('/api/status'), Duration::ofSeconds(20), new FakeClock([0.0, 0.0, 0.0, 19.9, 20.0]));
    $clock = new SystemClock();
    $began = $clock->elapsedSeconds();

    $raised = raisedBy(static fn(): mixed => trusting($stack)->answer(askingTheName($stack), '127.0.0.1', $call, false));

    expect($raised)->toBeInstanceOf(NetworkTimeoutException::class)
        ->and($clock->elapsedSeconds() - $began)->toBeLessThan(15.0);
});

it('asks an encrypted peer within the wait, for its name, over no older protocol than the transport speaks', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME);
    $call = Call::on(ReadRequest::envelope('/api/status'), Duration::ofSeconds(20), new FakeClock([0.0, 4.0]));

    $handle = trusting($stack)->answer(askingTheName($stack), '127.0.0.1', $call, true)->getBody()->detach();

    if (! is_resource($handle)) {
        throw new RuntimeException('the answer was not streamed');
    }

    expect(stream_context_get_options($handle))->toMatchArray([
        'ssl' => ['peer_name' => A_STACKS_NAME, 'min_proto_version' => STREAM_CRYPTO_PROTO_TLSv1_2, 'cafile' => $stack->certificate()],
    ])->toHaveKey('http.timeout', 16.0);
});

it('puts back whatever handled warnings before', function (): void {
    $stack = AnsweringListener::named(A_STACKS_NAME);
    /** @var ArrayObject<int, string> $heard */
    $heard = new ArrayObject();
    set_error_handler(static function (int $level, string $message) use ($heard): bool {
        $heard->append($message);

        return true;
    });

    try {
        trusting($stack)->answer(askingTheName($stack), '127.0.0.1', aCall(aWait()), false);
        error_clear_last();
        raisedBy(static fn(): mixed => new NamedPeer(new GuzzleSender()->getFactoryCollection())->answer(askingTheName($stack), '127.0.0.1', aCall(aWait()), false));
        $reported = error_get_last();
        trigger_error('one of ours');
    } finally {
        restore_error_handler();
    }

    expect($heard->getArrayCopy())->toBe(['one of ours'])
        ->and($reported)->toBeNull();
});

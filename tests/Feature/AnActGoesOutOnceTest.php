<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Client;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Generated\RestartAction;
use Lemonfiber\Sdk\Tests\Support\AnsweringListener;

// An act the stack read and left unanswered may have been carried out, so nothing
// beneath the client sends it a second time, whatever connection was open before it.

/** How long until a peer in a process of its own has written down what it heard, in microseconds. */
const WRITTEN_DOWN_WITHIN_MICROSECONDS = 300_000;

/** How many requests of that method a peer was sent. */
function howOftenSent(AnsweringListener $peer, string $method): int
{
    usleep(WRITTEN_DOWN_WITHIN_MICROSECONDS);

    return (int) preg_match_all(sprintf('/^%s /m', $method), $peer->heard());
}

/** A client of a peer that answers its first request alone, that request made. */
function aClientAnsweredOnce(AnsweringListener $peer, bool $encrypted): Client
{
    $client = match ($encrypted) {
        true => aPinnedClient($peer->address(), 'a-run-token', $peer->digest),
        false => aClientAt($peer->address(), 'a-run-token'),
    };
    $client->read('/api/status');

    return $client;
}

dataset('acts', [
    'an action' => ['POST', static fn(Client $client): mixed => $client->act(new RestartAction())],
    'a removal' => ['DELETE', static fn(Client $client): mixed => $client->letGoOf('j')],
]);

it('sends an act once where the stack read it and answered nothing', function (string $method, Closure $act, bool $encrypted): void {
    $peer = AnsweringListener::answeringOnce($encrypted);
    $client = aClientAnsweredOnce($peer, $encrypted);

    expect(static fn(): mixed => $act($client))->toThrow(Unreachable::class)
        ->and(howOftenSent($peer, $method))->toBe(1);
})->with('acts')->with(['plain' => [false], 'held to its certificate' => [true]]);

it('sends no act to a peer presenting another certificate than the pinned one', function (string $method, Closure $act): void {
    $peer = AnsweringListener::encrypted();
    $client = aPinnedClient($peer->address(), 'a-run-token', str_repeat('0', 64));

    expect(static fn(): mixed => $act($client))->toThrow(CertificateWasRefused::class)
        ->and(howOftenSent($peer, $method))->toBe(0);
})->with('acts');

it('sends a read over the connection the read before it opened', function (): void {
    $peer = AnsweringListener::answeringOnce();
    $client = aClientAnsweredOnce($peer, false);

    expect(static fn(): mixed => $client->read('/api/status'))->toThrow(Unreachable::class);

    usleep(WRITTEN_DOWN_WITHIN_MICROSECONDS);
    preg_match_all('/^Came-From: (.+)$/m', $peer->heard(), $cameFrom);

    expect($cameFrom[1][1])->toBe($cameFrom[1][0]);
});

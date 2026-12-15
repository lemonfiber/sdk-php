<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Exception\Missing;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Generated\SignedOutEnvelope;
use Lemonfiber\Sdk\Http\SignOutRequest;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;

it('ends the session it presents at the session door, and reads whether one was ended', function (bool $ended): void {
    [$client, $mock] = aClientAnswering(SignOutRequest::class, MockResponse::make(['api_version' => 1, 'kind' => 'signed-out', 'data' => ['ended' => $ended]]));

    $answer = SignedOutEnvelope::in($client->signOut());
    $pending = $mock->getLastPendingRequest();

    expect($answer->data['ended'])->toBe($ended)
        ->and((string) $pending?->getUri())->toBe('http://127.0.0.1:9000/api/session')
        ->and($pending?->getMethod())->toBe(Method::DELETE)
        ->and($pending?->headers()->get(Api::TOKEN_HEADER))->toBe('a-run-token');
})->with([true, false]);

it('raises the stack\'s refusal, and sends a sign-out once', function (): void {
    [$client, $mock] = aClientAnswering(SignOutRequest::class, MockResponse::make(['api_version' => 1, 'kind' => 'error', 'data' => ['code' => 'AUTH-1', 'summary' => 'Not admitted.', 'meaning' => 'Nothing admits this.', 'severity' => 'error', 'state' => 'actionable', 'remedies' => []]], 404));

    expect(fn() => $client->signOut())->toThrow(Missing::class);
    $mock->assertSentCount(1);
});

it('sends a sign-out nothing answered only once', function (): void {
    [$client, $mock] = aClientAnswering(SignOutRequest::class, MockResponse::make('', 503));

    expect(fn() => $client->signOut())->toThrow(RequestFailed::class);
    $mock->assertSentCount(1);
});

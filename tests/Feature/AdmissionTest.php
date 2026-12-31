<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Admission;
use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Exception\PasswordWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\TooManyAttempts;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\RefusalCode;
use Lemonfiber\Sdk\Http\AdmissionRequest;
use Lemonfiber\Sdk\Http\CodeFinishRequest;
use Lemonfiber\Sdk\WaitingCode;
use Saloon\Contracts\Body\BodyRepository;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

const A_PASSWORD = 'the-operators-password';

const A_PINNED_ADDRESS = 'https://192.168.1.42';

const A_CERTIFICATE_DIGEST = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

/**
 * A door that answers with what a test says, on this machine's own port.
 *
 * @return array{0: Admission, 1: MockClient}
 */
function doorAnswering(MockResponse $answer): array
{
    $mock = new MockClient([AdmissionRequest::class => $answer]);
    $door = Admission::onPort(9000, aWait())->withMockClient($mock);

    return [$door, $mock];
}

/**
 * The sentence a door's refusal carries.
 *
 * A named function rather than an accumulating array, so each call answers
 * about one door and the analyser can see there is always a string — a list
 * built in a loop is a list whose second entry might not be there.
 */
function whatWasSaidBy(Admission $door): string
{
    try {
        $door->open(A_PASSWORD);
    } catch (PasswordWasRefused|TooManyAttempts $problem) {
        return $problem->getMessage();
    }

    return 'nothing was raised at all';
}

/**
 * The answer a machine gives somebody who got the password right.
 *
 * The ending is written the way lemonfiber writes every instant: whole seconds
 * since the epoch. A fixture that invents a shape the stack does not send is a
 * test that passes against a client which could not read a real answer.
 */
function admits(): MockResponse
{
    return MockResponse::make(
        '{"api_version":1,"kind":"admission","data":{"token":"a-session","until":1789380000}}',
    );
}

it('exchanges a password for a session', function (): void {
    [$door] = doorAnswering(admits());

    $admitted = $door->open(A_PASSWORD);

    expect($admitted->token)->toBe('a-session')
        ->and($admitted->untilEpochSeconds)->toBe(1789380000);
});

it('carries the member a session is for', function (): void {
    // The subject, and the reason it is on the session rather than worked out
    // from a later read: what a caller may draw turns on whose session this is,
    // and a caller that had to ask a second endpoint to find out would be
    // holding an answer that could disagree with the one it signed in with.
    [$door] = doorAnswering(MockResponse::make(
        '{"api_version":1,"kind":"admission","data":{"member":"a7f3","token":"a-session","until":1789380000}}',
    ));

    expect($door->open(A_PASSWORD)->member)->toBe('a7f3');
});

it('hands on every field the contract gives the answer, by a password and by a code alike', function (): void {
    $said = ['member' => 'a7f3', 'name' => 'Ana', 'token' => 'a-session', 'until' => 1789380000];
    $listed = json_decode((string) file_get_contents(__DIR__ . '/../../contract/web-api/defs/Admitted.json'), true, flags: JSON_THROW_ON_ERROR);
    $body = json_encode(['api_version' => 1, 'kind' => 'admission', 'data' => $said], JSON_THROW_ON_ERROR);

    $fields = [];

    if (is_array($listed) && is_array($listed['properties'] ?? null)) {
        $fields = array_keys($listed['properties']);
    }

    expect($fields)->toEqualCanonicalizing(array_keys($said));

    $answer = MockResponse::make($body);
    $door = Admission::onPort(9000, aWait())
        ->withMockClient(new MockClient([AdmissionRequest::class => $answer, CodeFinishRequest::class => $answer]));

    foreach ([$door->open(A_PASSWORD), $door->finishByCode(WaitingCode::of('a-handle'))] as $admitted) {
        expect(get_object_vars($admitted))->toEqualCanonicalizing([
            'token' => 'a-session',
            'untilEpochSeconds' => 1789380000,
            'member' => 'a7f3',
            'name' => 'Ana',
        ])->and(get_object_vars($admitted))->toHaveCount(count($said));
    }
});

it('reads a body with no member as the operator', function (): void {
    // Absent is the operator, and that is the whole of the discriminator. A
    // second field naming which kind of person this is could disagree with this
    // one, and the day they disagreed a caller would have to choose which to
    // believe.
    [$door] = doorAnswering(admits());

    expect($door->open(A_PASSWORD)->member)->toBeNull();
});

it('reads a member that arrived as null as the operator', function (): void {
    // The field is optional on the wire and nullable in the schema, so a body
    // may leave it out or send it empty. Both mean the same thing, and reading
    // them differently would make the operator's session depend on which of two
    // ways a stack chose to say nothing.
    [$door] = doorAnswering(MockResponse::make(
        '{"api_version":1,"kind":"admission","data":{"member":null,"token":"a-session","until":1789380000}}',
    ));

    expect($door->open(A_PASSWORD)->member)->toBeNull();
});

it('sends the password in the body, to the one endpoint, and never in the address', function (): void {
    // A password in a query string is written to every proxy log between here
    // and the machine. The endpoint is the client's rather than a caller's for
    // the same reason: somewhere to send a password is not a caller's choice.
    [$door, $mock] = doorAnswering(admits());

    $door->open(A_PASSWORD);

    $pending = $mock->getLastPendingRequest();
    $address = (string) $pending?->getUri();
    $body = $pending?->body();

    expect($address)->toBe('http://127.0.0.1:9000' . Admission::ENDPOINT)
        ->and($address)->not->toContain(A_PASSWORD)
        ->and(match (true) {
            $body instanceof BodyRepository => $body->all(),
            default => [],
        })
        ->toBe(['password' => A_PASSWORD]);
});

it('sends a member\'s name beside the password, in the body, to the one endpoint', function (): void {
    [$door, $mock] = doorAnswering(MockResponse::make(
        '{"api_version":1,"kind":"admission","data":{"member":"a7f3","token":"a-session","until":1789380000}}',
    ));

    $admitted = $door->openAs('ada', A_PASSWORD);

    $pending = $mock->getLastPendingRequest();
    $address = (string) $pending?->getUri();
    $body = $pending?->body();

    expect($admitted->member)->toBe('a7f3')
        ->and($address)->toBe('http://127.0.0.1:9000' . Admission::ENDPOINT)
        ->and($address)->not->toContain('ada')
        ->and(match (true) {
            $body instanceof BodyRepository => $body->all(),
            default => [],
        })
        ->toBe(['name' => 'ada', 'password' => A_PASSWORD]);
});

it('tells a name and password the stack did not recognise apart from every other refusal', function (): void {
    [$door] = doorAnswering(MockResponse::make('{"error":"nope"}', 401));

    expect(fn(): mixed => $door->openAs('ada', A_PASSWORD))->toThrow(PasswordWasRefused::class);
});

it('carries no token, because this is the door that opens without one', function (): void {
    // The one route on the surface that answers a request carrying no token —
    // a caller with a password and nothing else is exactly who it is for. An
    // empty header is not the same thing: it is a token that fails comparison.
    [$door, $mock] = doorAnswering(admits());

    $door->open(A_PASSWORD);

    expect($mock->getLastPendingRequest()?->headers()->get(Api::TOKEN_HEADER))->toBeNull();
});

it('tells a wrong password apart from every other refusal', function (): void {
    // The surface answers 401 here and 403 everywhere else, and the difference
    // is the reason to have two: 403 means nothing you could send would help,
    // which is true of a missing token and false of a wrong password. A client
    // that flattened them would leave a caller unable to tell whether offering
    // a login is worth anything.
    [$door] = doorAnswering(MockResponse::make('{"error":"nope"}', 401));

    expect(fn(): mixed => $door->open(A_PASSWORD))->toThrow(PasswordWasRefused::class);
});

it('tells a door that has stopped listening apart from a wrong password', function (): void {
    // The opposite remedy: a wrong password is answered by trying another, and
    // this is answered by waiting — and by not trying another, since another
    // attempt is what extends the wait.
    [$door] = doorAnswering(MockResponse::make('{"error":"too many"}', 429, ['Retry-After' => '45']));

    try {
        $door->open(A_PASSWORD);
    } catch (TooManyAttempts $waiting) {
        expect($waiting->seconds())->toBe(45);

        return;
    }

    expect(false)->toBeTrue('The door answered 429 and nothing was raised.');
});

it('declines to guess a wait the answer did not name', function (): void {
    // A made-up countdown is worse than none: it ends while the door is still
    // shut, and the operator tries again at the one moment that extends it.
    [$door] = doorAnswering(MockResponse::make('{"error":"too many"}', 429));

    try {
        $door->open(A_PASSWORD);
    } catch (TooManyAttempts $waiting) {
        expect($waiting->seconds())->toBeNull();

        return;
    }

    expect(false)->toBeTrue('The door answered 429 and nothing was raised.');
});

it('says what happened, so a refusal is readable where it is caught', function (): void {
    // The constructor is what carries the sentence, and a refusal that reached
    // a log empty would be one nobody could act on. Asserted as the shape of
    // the sentence rather than word for word: pinning the wording would make
    // every improvement to it a failing test.
    [$refused] = doorAnswering(MockResponse::make('{"error":"nope"}', 401));
    [$waiting] = doorAnswering(MockResponse::make('{"error":"too many"}', 429, ['Retry-After' => '45']));
    [$silent] = doorAnswering(MockResponse::make('{"error":"too many"}', 429));

    foreach ([$refused, $waiting, $silent] as $door) {
        expect(whatWasSaidBy($door))->toContain('Nothing was opened');
    }

    expect(whatWasSaidBy($waiting))->toContain('45');
});

it('declines to guess a wait it cannot read as a count', function (): void {
    // `Retry-After` may carry an HTTP-date rather than seconds. Reading one
    // wrong is a countdown that ends while the door is still shut, so a header
    // this cannot read as a count takes the same road as an absent one.
    [$door] = doorAnswering(
        MockResponse::make('{"error":"too many"}', 429, ['Retry-After' => 'Sun, 14 Sep 2026 10:00:00 GMT']),
    );

    try {
        $door->open(A_PASSWORD);
    } catch (TooManyAttempts $waiting) {
        expect($waiting->seconds())->toBeNull();

        return;
    }

    expect(false)->toBeTrue('The door answered 429 and nothing was raised.');
});

it('reports any other refusal as the request having failed', function (): void {
    [$door] = doorAnswering(MockResponse::make('{"error":"gone"}', 500));

    expect(fn(): mixed => $door->open(A_PASSWORD))->toThrow(RequestFailed::class);
});

it('holds a stack reached over the network to its certificate', function (): void {
    // The one request carrying the operator's password is the last one that
    // should reach a machine whose identity nothing established, so there is no
    // unpinned counterpart to this.
    $door = Admission::at(A_PINNED_ADDRESS, A_CERTIFICATE_DIGEST, aWait());

    expect($door->baseUrl()->toString())->toBe(A_PINNED_ADDRESS)
        ->and($door->baseUrl()->pin()?->toString())->toBe(A_CERTIFICATE_DIGEST);
});

it('refuses a pinned address that is not encrypted', function (): void {
    expect(fn(): mixed => Admission::at('http://192.168.1.42', A_CERTIFICATE_DIGEST, aWait()))
        ->toThrow(ConfigurationProblem::class);
});

it('refuses an answer whose ending is not a count of seconds', function (): void {
    // Rather than admitting with a guessed one. Either direction of guess is
    // worse than the refusal, and neither is something a caller could find out
    // about: a moment already past throws away a session the stack just opened,
    // and a far-future one leaves an application believing in a session long
    // after the stack has stopped honouring it.
    [$door] = doorAnswering(MockResponse::make(
        '{"api_version":1,"kind":"admission","data":{"token":"a-session","until":"whenever"}}',
    ));

    expect(fn(): mixed => $door->open(A_PASSWORD))->toThrow(UnreadableResponse::class);
});

/**
 * A refusal the stack answers with, carrying its code.
 */
function refusedUnder(string $code, int $status): MockResponse
{
    return MockResponse::make(sprintf(
        '{"api_version":1,"kind":"error","data":{"code":"%s","summary":"Refused.","meaning":"m","severity":"error","state":"actionable","remedies":[]}}',
        $code,
    ), $status);
}

/**
 * What a claim was refused with.
 */
function whatTheClaimMet(Admission $door): ?RequestFailed
{
    try {
        $door->claimAs('ada', 'a-password-of-twelve', 'a-claim-token');
    } catch (RequestFailed $refused) {
        return $refused;
    }

    return null;
}

it('claims an invitation with the name, the chosen password and the claim, in the body, to the one endpoint', function (): void {
    [$door, $mock] = doorAnswering(MockResponse::make(
        '{"api_version":1,"kind":"admission","data":{"member":"a7f3","token":"a-session","until":1789380000}}',
    ));

    $admitted = $door->claimAs('ada', 'a-password-of-twelve', 'a-claim-token');

    $pending = $mock->getLastPendingRequest();
    $address = (string) $pending?->getUri();
    $body = $pending?->body();

    expect($admitted->member)->toBe('a7f3')
        ->and($address)->toBe('http://127.0.0.1:9000' . Admission::ENDPOINT)
        ->and($address)->not->toContain('a-claim-token')
        ->and(match (true) {
            $body instanceof BodyRepository => $body->all(),
            default => [],
        })
        ->toBe(['name' => 'ada', 'password' => 'a-password-of-twelve', 'claim' => 'a-claim-token']);
});

it('reads an invitation that is not open from the code it was refused under, never as a wrong password', function (): void {
    [$door] = doorAnswering(refusedUnder('ADMIT-13', 401));

    $met = whatTheClaimMet($door);

    expect($met)->not->toBeInstanceOf(PasswordWasRefused::class)
        ->and($met?->code())->toBe(RefusalCode::NotOpen)
        ->and($met?->status())->toBe(401);
});

it('reads a chosen password under the minimum from the code it was refused under', function (): void {
    [$door] = doorAnswering(refusedUnder('ADMIT-14', 400));

    expect(whatTheClaimMet($door)?->code())->toBe(RefusalCode::ShortChoice);
});

it('reads a media server that could not be asked about a claim from the code it was refused under', function (): void {
    [$door] = doorAnswering(refusedUnder('ADMIT-7', 403));

    expect(whatTheClaimMet($door)?->code())->toBe(RefusalCode::Unconfirmed);
});

it('holds a claim to the sign-in limits', function (): void {
    [$door] = doorAnswering(MockResponse::make('{"error":"too many"}', 429, ['Retry-After' => '45']));

    expect(whatTheClaimMet($door))->toBeInstanceOf(TooManyAttempts::class);
});

it('still reads a refused sign-in with a name as a wrong password', function (): void {
    [$door] = doorAnswering(refusedUnder('ADMIT-8', 401));

    expect(fn(): mixed => $door->openAs('ada', A_PASSWORD))->toThrow(PasswordWasRefused::class);
});

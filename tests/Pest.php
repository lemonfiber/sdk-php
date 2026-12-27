<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Client;
use Lemonfiber\Sdk\Http\BaseUrl;
use Lemonfiber\Sdk\Http\CertificatePin;
use Lemonfiber\Sdk\Http\LemonfiberConnector;
use Lemonfiber\Sdk\Http\RunToken;
use Lemonfiber\Sdk\Tests\Support\GeneratedRefusals;
use Lemonfiber\Sdk\Time\Duration;
use Lemonfiber\Sdk\Time\SystemClock;
use Lemonfiber\Sdk\UnrecognisedWord;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Repositories\Body\JsonBodyRepository;

/**
 * A code the generated refusal list names in every process the suite runs in, a parallel worker's or a mutant's
 * included: loaded here, before any test file can load the committed list.
 */
const A_CODE_THE_LIST_NAMES = 'FIXTURE-1';

GeneratedRefusals::loadWith(A_CODE_THE_LIST_NAMES, [
    'name' => 'LISTED_FOR_THESE_TESTS',
    'status' => 403,
    'description' => 'Raised by nothing; listed so these tests have a code the list names.',
]);

const A_RUN_TOKEN = 'a-run-token';

/**
 * A client on the loopback port whose requests these mocks answer.
 *
 * @param  array<class-string, MockResponse>  $answers
 * @return array{0: Client, 1: MockClient}
 */
function clientAnswering(array $answers): array
{
    $mock = new MockClient($answers);
    $client = Client::onPort(9000, A_RUN_TOKEN, aWait())->withMockClient($mock);

    return [$client, $mock];
}

/**
 * A wait long enough that no test's call runs out of it, so only a test about the wait meets one.
 */
function aWait(): Duration
{
    return Duration::ofSeconds(5);
}

/**
 * A pause short enough that a test sees a read asked again without waiting for it.
 */
function aMoment(): Duration
{
    return Duration::ofMilliseconds(1);
}

/**
 * A client on this port, as `Client::onPort()` builds one, pausing only a moment before a read is asked again.
 */
function aClientOnPort(int $port, string $token): Client
{
    return new Client(new LemonfiberConnector(BaseUrl::onPort($port), aWait(), RunToken::fromString($token), new SystemClock(), aMoment()));
}

/**
 * A client at this address, as `Client::at()` builds one, pausing only a moment before a read is asked again.
 */
function aClientAt(string $address, string $token): Client
{
    return new Client(new LemonfiberConnector(BaseUrl::fromString($address), aWait(), RunToken::fromString($token), new SystemClock(), aMoment()));
}

/**
 * A client held to this pin, as `Client::pinnedAt()` builds one, pausing only a moment before a read is asked again.
 */
function aPinnedClient(string $address, string $token, string $certificateDigest): Client
{
    return new Client(new LemonfiberConnector(
        BaseUrl::pinned($address, CertificatePin::fromSha256($certificateDigest)),
        aWait(),
        RunToken::fromString($token),
        new SystemClock(),
        aMoment(),
    ));
}

/**
 * A client whose request of that class is answered with `$answer`, and the mock answering it.
 *
 * @return array{0: Client, 1: MockClient}
 */
function aClientAnswering(string $request, MockResponse $answer): array
{
    $mock = new MockClient([$request => $answer]);

    return [Client::onPort(9000, 'a-run-token', aWait())->withMockClient($mock), $mock];
}

/**
 * The body the last request carried, decoded.
 *
 * @return array<mixed>
 */
function theBodySent(MockClient $mock): array
{
    $body = $mock->getLastPendingRequest()?->body();
    $text = '';

    if ($body instanceof JsonBodyRepository) {
        $text = (string) $body;
    }

    $sent = json_decode($text, true, flags: JSON_THROW_ON_ERROR);

    if (! is_array($sent)) {
        return [];
    }

    return $sent;
}

/**
 * An answer carrying the envelope of that kind, its payload empty.
 */
function anEnvelopeOf(string $kind): MockResponse
{
    return MockResponse::make(['api_version' => 1, 'kind' => $kind, 'data' => []]);
}

/**
 * A reason work ended as a test shows it: the listed word, or the word it has none for.
 */
function reasonShown(string|UnrecognisedWord $why): string
{
    if ($why instanceof UnrecognisedWord) {
        return 'a word it has none for, ' . $why->word;
    }

    return $why;
}

/**
 * A port on this machine that nothing is listening on.
 *
 * Taken from the system and let go of again, so the connection is refused at
 * once rather than waited on.
 */
function aPortNothingListensOn(): int
{
    $server = stream_socket_server('tcp://127.0.0.1:0');

    if ($server === false) {
        throw new RuntimeException('no port could be taken to let go of');
    }

    $name = (string) stream_socket_get_name($server, false);
    fclose($server);

    return (int) substr($name, (int) strrpos($name, ':') + 1);
}

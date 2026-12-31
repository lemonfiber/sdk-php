<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Admission;
use Lemonfiber\Sdk\Admitted;
use Lemonfiber\Sdk\Client;
use Lemonfiber\Sdk\CodeIssued;
use Lemonfiber\Sdk\Concealed;
use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\DeviceAttestation;
use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\RestartAction;
use Lemonfiber\Sdk\Http\ActRequest;
use Lemonfiber\Sdk\Http\AdmissionRequest;
use Lemonfiber\Sdk\Http\CodeFinishRequest;
use Lemonfiber\Sdk\Http\DeviceKeyRequest;
use Lemonfiber\Sdk\Http\IdempotencyKey;
use Lemonfiber\Sdk\Http\MintKeyRequest;
use Lemonfiber\Sdk\Http\PushEndpointRequest;
use Lemonfiber\Sdk\Http\RunToken;
use Lemonfiber\Sdk\KeyMint;
use Lemonfiber\Sdk\MintProof;
use Lemonfiber\Sdk\PushEndpointRegistering;
use Lemonfiber\Sdk\Tests\Support\Printing;
use Lemonfiber\Sdk\WaitingCode;
use Psr\Http\Message\RequestInterface;
use Saloon\Contracts\Body\HasBody;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Saloon\Http\Response;

const WHAT_NO_DUMP_SHOWS = 'what-no-dump-shows';

/** The names a parameter carrying a secret goes by. */
const NAMES_A_SECRET_GOES_BY = ['password', 'token', 'claim', 'challenge', 'signature', 'handle', 'auth'];

/** What travels to or from a stack, whose headers carry the run token and whose body may carry a password. */
const WHAT_CARRIES_A_SECRET = [PendingRequest::class, RequestInterface::class, Response::class];

/**
 * The parameters of the package's own classes that carry a secret, each with whether a trace leaves it out.
 *
 * @return array<string, bool>
 */
function everyParameterCarryingASecret(): array
{
    $source = dirname(__DIR__, 2) . '/src/';
    $found = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (! $file instanceof SplFileInfo) {
            continue;
        }

        $named = substr($file->getPathname(), strlen($source), -4);
        $class = 'Lemonfiber\Sdk\\' . str_replace('/', '\\', $named);

        if (str_starts_with($named, 'Generated/') || ! class_exists($class)) {
            continue;
        }

        foreach (new ReflectionClass($class)->getMethods() as $method) {
            if ($method->getFileName() !== $file->getPathname()) {
                continue;
            }

            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();
                $typed = '';

                if ($type instanceof ReflectionNamedType) {
                    $typed = $type->getName();
                }

                if (in_array($typed, WHAT_CARRIES_A_SECRET, true) || ($typed === 'string' && in_array($parameter->getName(), NAMES_A_SECRET_GOES_BY, true))) {
                    $found[$class . '::' . $method->getName() . '($' . $parameter->getName() . ')'] = $parameter->getAttributes(SensitiveParameter::class) !== [];
                }
            }
        }
    }

    return $found;
}

it('shows no secret where what holds it is dumped or lands in a trace', function (Closure $holding): void {
    expect(Printing::revealing(WHAT_NO_DUMP_SHOWS, Printing::dumped($holding())))->toBe([]);
})->with([
    'a session' => [static fn(): object => Admitted::of(WHAT_NO_DUMP_SHOWS, 1789380000, 'ana')],
    'a code issued' => [static fn(): object => new CodeIssued(WHAT_NO_DUMP_SHOWS, 'https://plex.tv/link', 1789380000, WaitingCode::of(WHAT_NO_DUMP_SHOWS))],
    'an offer of a password' => [static fn(): object => new AdmissionRequest(WHAT_NO_DUMP_SHOWS, 'ana')],
    'a claim' => [static fn(): object => new AdmissionRequest(WHAT_NO_DUMP_SHOWS, 'ana', WHAT_NO_DUMP_SHOWS)],
    'a run token' => [static fn(): object => RunToken::fromString(WHAT_NO_DUMP_SHOWS)],
    'a client' => [static fn(): object => Client::onPort(9000, WHAT_NO_DUMP_SHOWS, aWait())],
    'a proof' => [static fn(): object => MintProof::password(WHAT_NO_DUMP_SHOWS)],
    'a push endpoint' => [static fn(): object => PushEndpointRegistering::of('pixel', 'https://push.example/' . WHAT_NO_DUMP_SHOWS, WHAT_NO_DUMP_SHOWS, WHAT_NO_DUMP_SHOWS)],
]);

it('shows no secret where a request is dumped once its body was made', function (Closure $made): void {
    $request = $made();

    expect(match (true) {
        $request instanceof HasBody => json_encode($request->body()->all()),
        default => '',
    })->toContain(WHAT_NO_DUMP_SHOWS)
        ->and(Printing::revealing(WHAT_NO_DUMP_SHOWS, Printing::dumped($request)))->toBe([]);
})->with([
    'a claim' => [static fn(): object => new AdmissionRequest(WHAT_NO_DUMP_SHOWS, 'ana', WHAT_NO_DUMP_SHOWS)],
    'finishing by a code' => [static fn(): object => new CodeFinishRequest(WaitingCode::of(WHAT_NO_DUMP_SHOWS))],
    'registering a device' => [static fn(): object => DeviceKeyRequest::registering('pixel', 'key', DeviceAttestation::ios('object'), WHAT_NO_DUMP_SHOWS)],
    'minting a key' => [static fn(): object => new MintKeyRequest(KeyMint::of('home', 'read', 'other'), MintProof::password(WHAT_NO_DUMP_SHOWS))],
]);

it('says the rest of what it holds where it is dumped', function (): void {
    $waiting = WaitingCode::of('a-handle');
    $mint = KeyMint::of('home', 'read', 'other');
    $proof = MintProof::password('a password');
    $action = new RestartAction();
    $attempt = IdempotencyKey::fromString('one');

    expect(Admitted::of('a-session', 1789380000, 'ana', 'Ana')->__debugInfo())
        ->toBe(['token' => Concealed::HIDDEN, 'untilEpochSeconds' => 1789380000, 'member' => 'ana', 'name' => 'Ana'])
        ->and(new CodeIssued('ABCD', 'https://plex.tv/link', 1789380000, $waiting)->__debugInfo())
        ->toBe(['code' => Concealed::HIDDEN, 'approveAt' => 'https://plex.tv/link', 'lapsesAtEpochSeconds' => 1789380000, 'waiting' => $waiting])
        ->and(new AdmissionRequest('a password', 'ana', 'a-claim')->__debugInfo())
        ->toBe(['password' => Concealed::HIDDEN, 'name' => 'ana', 'claim' => Concealed::HIDDEN])
        ->and(new AdmissionRequest('a password')->__debugInfo())
        ->toBe(['password' => Concealed::HIDDEN, 'name' => null, 'claim' => null])
        ->and(new CodeFinishRequest($waiting)->__debugInfo())->toBe(['waiting' => $waiting])
        ->and(new MintKeyRequest($mint, $proof)->__debugInfo())->toBe(['mint' => $mint, 'proof' => $proof])
        ->and(new ActRequest($action, $attempt)->__debugInfo())->toBe(['action' => $action, 'attempt' => $attempt]);
});

it('hands out what it hides as it did', function (): void {
    $issued = new CodeIssued(WHAT_NO_DUMP_SHOWS, 'https://plex.tv/link', 1789380000, WaitingCode::of('a-handle'));
    $claim = new AdmissionRequest(WHAT_NO_DUMP_SHOWS, 'ana', 'a-claim');

    expect(Admitted::of(WHAT_NO_DUMP_SHOWS, 1789380000)->token)->toBe(WHAT_NO_DUMP_SHOWS)
        ->and($issued->code)->toBe(WHAT_NO_DUMP_SHOWS)
        ->and($claim->body()->all())->toBe(['name' => 'ana', 'password' => WHAT_NO_DUMP_SHOWS, 'claim' => 'a-claim']);
});

it('leaves every secret a parameter carries out of a trace', function (): void {
    $carrying = everyParameterCarryingASecret();

    expect($carrying)->toHaveKeys([
        Admitted::class . '::of($token)',
        Admitted::class . '::__construct($token)',
        AdmissionRequest::class . '::__construct($password)',
        AdmissionRequest::class . '::__construct($claim)',
        ActRequest::class . '::createDtoFromResponse($response)',
    ])->and(array_keys($carrying, false, true))->toBe([])
        ->and(new ReflectionParameter([CodeIssued::class, '__construct'], 'code')->getAttributes(SensitiveParameter::class))->toHaveCount(1);
});

it('shows no secret in the trace of what it throws', function (Closure $call, string $problem): void {
    $thrown = Printing::thrownBy($call);

    expect($thrown::class)->toBe($problem)
        ->and($thrown->getMessage())->not->toContain(WHAT_NO_DUMP_SHOWS)
        ->and($thrown->getTraceAsString())->not->toContain(substr(WHAT_NO_DUMP_SHOWS, 0, 15))
        ->and(Printing::framesOf($thrown))->not->toContain(WHAT_NO_DUMP_SHOWS);
})->with([
    'a session whose ending cannot be read' => [
        static fn(): object => Admitted::of(WHAT_NO_DUMP_SHOWS, 'soon'),
        UnreadableResponse::class,
    ],
    'a run token that cannot travel' => [
        static fn(): object => Client::at('http://127.0.0.1:9000', WHAT_NO_DUMP_SHOWS . "\n", aWait()),
        ConfigurationProblem::class,
    ],
    'a challenge that cannot be signed' => [
        static fn(): string => KeyMint::of('home', 'read', 'other')->signedText(WHAT_NO_DUMP_SHOWS . "\n"),
        ConfigurationProblem::class,
    ],
    'a claim nothing answered' => [
        static fn(): object => Admission::onPort(9000, aWait())
            ->withMockClient(new MockClient([AdmissionRequest::class => MockResponse::make()->throw(
                static fn(PendingRequest $sent): Throwable => new FatalRequestException(new RuntimeException('Connection refused'), $sent),
            )]))
            ->claimAs('ana', WHAT_NO_DUMP_SHOWS, WHAT_NO_DUMP_SHOWS),
        Unreachable::class,
    ],
    'a mint whose answer cannot be read' => [
        static fn(): object => aClientAnswering(MintKeyRequest::class, MockResponse::make('not json'))[0]
            ->keys()->mint(KeyMint::of('home', 'read', 'other'), MintProof::password(WHAT_NO_DUMP_SHOWS)),
        UnreadableResponse::class,
    ],
    'a device key whose answer cannot be read' => [
        static fn(): object => aClientAnswering(DeviceKeyRequest::class, MockResponse::make('not json'))[0]
            ->keys()->registerDevice('pixel', 'key', DeviceAttestation::ios('object'), WHAT_NO_DUMP_SHOWS),
        UnreadableResponse::class,
    ],
    'a push endpoint whose answer cannot be read' => [
        static fn(): object => aClientAnswering(PushEndpointRequest::class, MockResponse::make('not json'))[0]
            ->pushEndpoints()->register(PushEndpointRegistering::of('pixel', 'https://push.example/' . WHAT_NO_DUMP_SHOWS, 'key', 'auth')),
        UnreadableResponse::class,
    ],
    'a read whose answer cannot be read, by the run token it was asked with' => [
        static fn(): object => aClientOnPort(9000, WHAT_NO_DUMP_SHOWS)
            ->withMockClient(new MockClient([MockResponse::make('not json')]))
            ->read(Api::DEVICE_KEYS_ENDPOINT),
        UnreadableResponse::class,
    ],
    'an action whose answer cannot be read, by the run token it was asked with' => [
        static fn(): object => aClientOnPort(9000, WHAT_NO_DUMP_SHOWS)
            ->withMockClient(new MockClient([ActRequest::class => MockResponse::make('not json')]))
            ->act(new RestartAction()),
        UnreadableResponse::class,
    ],
]);

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk;

use function is_numeric;

use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Exception\PasswordWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\TooManyAttempts;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Http\AdmissionRequest;
use Lemonfiber\Sdk\Http\BaseUrl;
use Lemonfiber\Sdk\Http\CertificatePin;
use Lemonfiber\Sdk\Http\CodeAskRequest;
use Lemonfiber\Sdk\Http\CodeFinishRequest;
use Lemonfiber\Sdk\Http\LemonfiberConnector;
use Lemonfiber\Sdk\Time\Duration;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * The door: a password exchanged, once, for a session.
 *
 * A type of its own rather than a method on {@see Client}, because it is not
 * one. Every other call on this surface carries a token and this is what
 * produces one, so a client that could also knock would be a client holding a
 * password. Verifying a password is deliberately expensive, and one re-sent on
 * every request is one with more chances to leak — so it is exchanged once, and
 * the type that does the exchanging is not the type that lives afterwards.
 *
 * Its shape follows the server's: `/api/session` is the only route that answers
 * a request carrying no token, and the three ways it can answer are three
 * different things to whoever is holding the phone.
 *
 * | answer | what it means | what it raises |
 * |---|---|---|
 * | `200` | admitted | nothing; a {@see Admitted} comes back |
 * | `401` | that is not the password | {@see PasswordWasRefused} |
 * | `429` | too many wrong ones, wait | {@see TooManyAttempts} |
 *
 * The first two are the distinction the surface goes out of its way to make —
 * every other refusal there answers `403`, which means *nothing you could send
 * would help*. Flattening them into one failure would leave a caller unable to
 * tell whether offering a login is worth anything, which is the whole reason
 * the server answers two codes.
 */
final readonly class Admission
{
    /**
     * Where a password is exchanged for a session.
     *
     * Written here rather than taken from a caller, for the reason
     * {@see Contract\Api::EVENTS_ENDPOINT} is: a caller that
     * may choose where to send a password is a caller that may send it
     * somewhere else.
     */
    public const string ENDPOINT = '/api/session';

    /** Where a member signs in by a code an outside service approves. */
    public const string CODE_ENDPOINT = '/api/session/code';

    /** What the answer says, in its own header, when it will listen again. */
    private const string RETRY_AFTER = 'Retry-After';

    private const int NOT_THE_PASSWORD = 401;

    private function __construct(private LemonfiberConnector $connector) {}

    /**
     * The door of a stack reached over the network, held to its certificate.
     *
     * Pinned, and there is no unpinned counterpart on purpose: this is the one
     * request that carries the operator's password, so it is the last request
     * that should ever reach a machine whose identity nothing established.
     *
     * The offer waits at most `$wait` for its answer.
     *
     * @throws ConfigurationProblem
     */
    public static function at(string $address, string $certificateDigest, Duration $wait): self
    {
        return new self(
            new LemonfiberConnector(BaseUrl::pinned($address, CertificatePin::fromSha256($certificateDigest)), $wait),
        );
    }

    /**
     * The door of the machine this process is running on.
     *
     * No pin, because there is nothing between here and a loopback port for a
     * pin to protect against — which is the same argument
     * {@see BaseUrl::onPort()} already makes, and why it refuses one.
     *
     * @throws ConfigurationProblem
     */
    public static function onPort(int $port, Duration $wait): self
    {
        return new self(new LemonfiberConnector(BaseUrl::onPort($port), $wait));
    }

    /**
     * Offer a password, and come away with a session or with a reason.
     *
     * @throws ApiVersionMismatch
     * @throws PasswordWasRefused
     * @throws RequestFailed
     * @throws TooManyAttempts
     * @throws Unreachable
     * @throws UnreadableResponse
     */
    public function open(#[SensitiveParameter] string $password): Admitted
    {
        return $this->offered(new AdmissionRequest($password));
    }

    /**
     * Offer a household member's name and password, and come away with a session or with a reason.
     *
     * The stack tries the machine's own password first, and a refusal does not say
     * which of the two it did not recognise.
     *
     * @throws ApiVersionMismatch
     * @throws PasswordWasRefused
     * @throws RequestFailed
     * @throws TooManyAttempts
     * @throws Unreachable
     * @throws UnreadableResponse
     */
    public function openAs(string $name, #[SensitiveParameter] string $password): Admitted
    {
        return $this->offered(new AdmissionRequest($password, $name));
    }

    /**
     * Claim an invitation: set the password the person chose on the account the invitation names, and come away with their session or with a reason.
     *
     * An invitation that is not open is refused under `ADMIT-13` and a chosen
     * password under the minimum under `ADMIT-14`, each read from the
     * refusal's code; neither is a wrong password.
     *
     * @throws ApiVersionMismatch
     * @throws RequestFailed
     * @throws TooManyAttempts
     * @throws Unreachable
     * @throws UnreadableResponse
     */
    public function claimAs(string $name, #[SensitiveParameter] string $password, #[SensitiveParameter] string $claim): Admitted
    {
        return $this->offered(new AdmissionRequest($password, $name, $claim));
    }

    /**
     * Ask for a code a member approves at the service that holds the household's accounts.
     *
     * A household that holds its own accounts refuses under `ADMIT-17`, and a
     * source that asked for too many codes is answered as {@see TooManyAttempts}.
     *
     * @throws ApiVersionMismatch
     * @throws RequestFailed
     * @throws TooManyAttempts
     * @throws Unreachable
     * @throws UnreadableResponse
     */
    public function askForACode(): CodeIssued
    {
        $request = new CodeAskRequest();

        return $request->createDtoFromResponse($this->sent($request));
    }

    /**
     * Finish the sign-in the code under `$waiting` began: the member's session once it was approved, or that it still waits.
     *
     * A handle that is unknown, lapsed or spent is refused under `ADMIT-15`,
     * which is never a wrong password.
     *
     * @throws ApiVersionMismatch
     * @throws RequestFailed
     * @throws TooManyAttempts
     * @throws Unreachable
     * @throws UnreadableResponse
     */
    public function finishByCode(#[SensitiveParameter] WaitingCode $waiting): Admitted|CodeStillWaiting
    {
        $request = new CodeFinishRequest($waiting);

        return $request->createDtoFromResponse($this->sent($request));
    }

    /**
     * Where this door is, and the certificate it holds that address to.
     */
    public function baseUrl(): BaseUrl
    {
        return $this->connector->baseUrl();
    }

    /**
     * Answer the door from the mock, so no password reaches a stack at all.
     */
    public function withMockClient(MockClient $mock): self
    {
        $this->connector->withMockClient($mock);

        return $this;
    }

    /**
     * Send what was offered at the door, and read what came back.
     *
     * @throws ApiVersionMismatch
     * @throws PasswordWasRefused
     * @throws RequestFailed
     * @throws TooManyAttempts
     * @throws Unreachable
     * @throws UnreadableResponse
     */
    private function offered(#[SensitiveParameter] AdmissionRequest $offer): Admitted
    {
        $response = $this->connector->send($offer);

        if ($response->status() === self::NOT_THE_PASSWORD && ! $offer->claims()) {
            throw PasswordWasRefused::atTheDoor();
        }

        return $offer->createDtoFromResponse($this->answered($response, self::ENDPOINT));
    }

    /**
     * Send a request to sign in by a code, and hand back what came back where nothing refused it.
     *
     * @throws RequestFailed
     * @throws TooManyAttempts
     * @throws Unreachable
     */
    private function sent(#[SensitiveParameter] CodeAskRequest|CodeFinishRequest $request): Response
    {
        return $this->answered($this->connector->send($request), self::CODE_ENDPOINT);
    }

    /**
     * What came back, or the refusal it carries.
     *
     * @throws RequestFailed
     * @throws TooManyAttempts
     */
    private function answered(#[SensitiveParameter] Response $response, string $endpoint): Response
    {
        if ($response->failed()) {
            /** @var array<mixed>|string|null $said */
            $said = $response->header(self::RETRY_AFTER);

            throw RequestFailed::from($endpoint, $response->status(), $response->body(), $this->waitOf($said));
        }

        return $response;
    }

    /**
     * The seconds the answer said to wait, or none where it named no wait.
     *
     * `Retry-After` may also carry a date rather than a count of seconds, and
     * this reads only the count — a date read wrong is a countdown that ends
     * before the door opens, which is worse than saying nothing. The server
     * sends seconds.
     *
     * A header may arrive repeated, which the client hands over as a list. That
     * is not a wait this can read either, and it takes the same road as an
     * absent one: {@see TooManyAttempts::seconds()} is null, which says the door
     * is shut and declines to guess for how long.
     *
     * @param  array<mixed>|string|null  $said
     */
    private function waitOf(array|string|null $said): ?int
    {
        // No guard beside this: `is_numeric()` is already false for null and for
        // a list, so one would be a branch that cannot be told from its absence.
        if (is_numeric($said)) {
            return (int) $said;
        }

        return null;
    }
}

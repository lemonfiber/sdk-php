<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Http;

use Lemonfiber\Sdk\Admission;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\EnvelopeReader;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use SensitiveParameter;

/**
 * Ending the session a client presents, as the request that asks for it.
 *
 * Sent once, as an action is: this client does not send it again on its own where nothing answered.
 *
 * @implements ReadsItsAnswer<Envelope<mixed>>
 */
final class SignOutRequest extends Request implements ReadsItsAnswer
{
    #[Override]
    protected Method $method = Method::DELETE;

    public function resolveEndpoint(): string
    {
        return Admission::ENDPOINT;
    }

    /**
     * @return Envelope<mixed>
     */
    #[Override]
    public function createDtoFromResponse(#[SensitiveParameter] Response $response): Envelope
    {
        return new EnvelopeReader()->read($response->body());
    }
}

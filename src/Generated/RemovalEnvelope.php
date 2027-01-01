<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\Payload;
use Lemonfiber\Sdk\Exception\UnexpectedKind;

/**
 * The `removal` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type TakenOut from Shapes
 * @phpstan-type HouseholdRemoval array{'asks-through-the-request-service': bool, confirmed: bool, findings: list<string>, name: string, offer: string, 'own-account'?: string|null, rehearsed: bool, requests: int, revoked: Revoked, 'taken-out': TakenOut, 'watch-history': string}
 * @phpstan-type Revoked 'everywhere'|'media-server-only'|'nothing'
 * @phpstan-type Data HouseholdRemoval
 */
final class RemovalEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Removal;

    /**
     * The same envelope with its payload typed by its kind.
     *
     * @param  Envelope<mixed>  $envelope
     * @return Envelope<Data>
     *
     * @throws UnexpectedKind
     */
    public static function in(Envelope $envelope): Envelope
    {
        /** @var Data $data */
        $data = Payload::under(self::KIND, $envelope);

        return new Envelope($envelope->apiVersion, $envelope->kind, $data, $envelope->host, $envelope->job);
    }
}

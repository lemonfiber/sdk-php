<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\Concealed;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\Payload;
use Lemonfiber\Sdk\Exception\UnexpectedKind;

/**
 * The `invitation` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Policy from Shapes
 * @phpstan-import-type Unrated from Shapes
 * @phpstan-type Invitation array{address: string, applied?: InvitationApplied|null, caution?: string|null, code?: Concealed<string>|null, decline?: Concealed<string>|null, encrypted?: bool|null, hours: int, join?: Concealed<string>|null, link?: Concealed<string>|null, link_until?: Instant|null, linked: Linked, name: string, rehearsed: bool, signed_out: list<ResetSignedOut>, standing: InvitationStanding, suspended: list<string>, unjoinable?: string|null, with_code: bool, withdrawn: list<string>}
 * @phpstan-type InvitationApplied array{asking?: Policy|null, filtering: string, libraries: list<string>, limit?: string|null, requesting: Linked, unrated: Unrated}
 * @phpstan-type InvitationStanding 'made'|'waiting'|'joined'|'reset'
 * @phpstan-type Linked 'made'|'not-yet'|'not-tried'
 * @phpstan-type ResetSignedOut array{how: SignedOutHow, place: SignedOutOf, said: string}
 * @phpstan-type SignedOutHow 'signed-out'|'still-signed-in'|'not-known'
 * @phpstan-type SignedOutOf 'media-server'|'lemonfiber'|'request-service'
 * @phpstan-type Data Invitation
 */
final class InvitationEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Invitation;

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

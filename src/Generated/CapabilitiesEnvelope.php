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
 * The `capabilities` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type MemberAct from Shapes
 * @phpstan-import-type Obstacle from Shapes
 * @phpstan-type Capabilities array{capabilities: array<string, CapabilityState>, scope: CredentialScope, stack?: string|null, stalled?: list<StalledAct>}
 * @phpstan-type CapabilityState 'available'|'unconfigured'|'unpermitted'
 * @phpstan-type CredentialScope 'operator'|'read'|'act'|'member'
 * @phpstan-type StalledAct array{act: MemberAct, obstacle: Obstacle}
 * @phpstan-type Data Capabilities
 */
final class CapabilitiesEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Capabilities;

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

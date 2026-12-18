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
 * The `credentials` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type CredentialGranted from Shapes
 * @phpstan-import-type ValueOrigin from Shapes
 * @phpstan-type CredentialGiven array{agreement: string, given: bool, grant: CredentialGranted, restarts: list<string>, unrestarted?: string|null}
 * @phpstan-type CredentialHeld array{advisory?: string|null, consumers: list<string>, fingerprint?: string|null, from: ValueOrigin, location: string, name: string, origin: Origin, setting: string, state: CredentialState}
 * @phpstan-type CredentialReach array{reach: 'updated'}|array{detail: string, reach: 'pending'}|array{detail: string, reach: 'failed'}
 * @phpstan-type CredentialRevoked array{agreement: string, ended: bool, grant: CredentialGranted, held: bool, restarts: list<string>, rotate: string, unrestarted?: string|null}
 * @phpstan-type CredentialState 'absent'|'active'|'stale'|'invalid'|'rotating'|'superseded'
 * @phpstan-type Inventory array{granted?: CredentialGiven|null, grants: list<CredentialGranted>, held: list<CredentialHeld>, protection: Protection, rehearsed: bool, revealed?: Revealed|null, revoked?: CredentialRevoked|null, rotated?: Rotation|null}
 * @phpstan-type Origin 'operator'|'service'|'lemonfiber'
 * @phpstan-type Propagation array{consumer: string, reach: CredentialReach}
 * @phpstan-type Protection array{against: list<string>, not_against: list<string>, summary: string}
 * @phpstan-type Revealed array{name: string, value?: string|null, warning: string}
 * @phpstan-type Rotation array{consumers: list<Propagation>, credential: string, offer?: string|null, settled: Settled}
 * @phpstan-type Settled array{observed: string, settled: 'replaced'}|array{detail: string, settled: 'refused'}|array{detail: string, settled: 'unproven'}|array{detail: string, settled: 'replaced-unproven'}|array{afterwards: list<string>, detail: string, location: string, settled: 'rehearsed'}|array{known: list<string>, settled: 'unknown'}|array{detail: string, settled: 'elsewhere'}
 * @phpstan-type Data Inventory
 */
final class CredentialsEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Credentials;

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

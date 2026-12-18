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
 * The `seed` envelope, shaped as the contract describes it.
 *
 * @phpstan-type Assessment 'assessed'|'unassessable'
 * @phpstan-type SeedReport array{assessment: Assessment, rehearsed: bool, wirings: list<Wiring>}
 * @phpstan-type SeedSeverity array{severity: 'informational'}|array{breakage: string, remediation: string, severity: 'warning'}
 * @phpstan-type SeedState array{state: 'wired'}|array{service: string, state: 'restarted'}|array{state: 'already-wired'}|array{state: 'drifted'}|array{path: string, state: 'kept'}|array{state: 'stale'}|array{ours: string, state: 'conflicted', yours?: string|null}|array{state: 'adopted'}|array{state: 'unmanaged'}|array{ours?: string|null, state: 'would-wire', yours?: string|null}|array{state: 'would-adopt'}|array{state: 'taken-back'}|array{state: 'would-take-back'}|array{reason: string, state: 'observed'}|array{reason: string, state: 'unmatched'}|array{credential: string, cure: string, state: 'not-granted'}|array{reason: string, state: 'skipped'}|array{detail: string, state: 'failed'}|array{reason: string, state: 'refused'}
 * @phpstan-type Wiring array{connection: string, severity: SeedSeverity, state: SeedState}
 * @phpstan-type Data SeedReport
 */
final class SeedEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Seed;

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

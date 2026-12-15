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
 * The `announce` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type CredentialTaken from Shapes
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Proof from Shapes
 * @phpstan-type AnnounceChannel array{last_line?: Instant|null, name: string, network: string, state: AnnounceChannelState, tracker: string}
 * @phpstan-type AnnounceChannelState 'connected'|'disconnected'
 * @phpstan-type AnnounceDestination array{credential: CredentialTaken, name: string}
 * @phpstan-type AnnounceReport array{channels: list<AnnounceChannel>, destinations: list<AnnounceDestination>, filters: list<FilterRead>, held: list<HeldMatch>, proof: Proof, rehearsed: bool, reloaded?: Reloaded|null, replayed?: Replayed|null, state: AnnounceState, unparsed: int, watcher: string}
 * @phpstan-type AnnounceState 'unproven'|'ready'|'watching'|'holding'|'degraded'|'disconnected'
 * @phpstan-type AnnounceUncaught array{filter: string, why: string}
 * @phpstan-type FilterRead array{cap?: GrabCap|null, capped: bool, destination: string, enabled: bool, grabs: int, last_matched?: Instant|null, name: string, silent: bool}
 * @phpstan-type GrabCap array{grabs: int, window: int}
 * @phpstan-type HeldBecause array{state: 'capped'}|array{destination: string, state: 'unanswered', why: string}
 * @phpstan-type HeldMatch array{because: HeldBecause, filter: string, release: string}
 * @phpstan-type Reloaded array{filters: int, state: 'loaded'}|array{state: 'unanswered', why: string}
 * @phpstan-type Replayed array{filter: string, state: 'caught'}|array{filters: list<AnnounceUncaught>, state: 'uncaught'}|array{state: 'unparsed'}|array{state: 'unsupported', why: string}|array{state: 'unanswered', why: string}
 * @phpstan-type Data AnnounceReport
 */
final class AnnounceEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Announce;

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

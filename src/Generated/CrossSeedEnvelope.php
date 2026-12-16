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
 * The `cross-seed` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type CredentialTaken from Shapes
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Proof from Shapes
 * @phpstan-type ClientStanding array{state: 'accepted'}|array{state: 'halted', why: string}
 * @phpstan-type CrossSeedIndexer array{answered: IndexerAnswered, name: string}
 * @phpstan-type CrossSeedLink 'hardlink'|'symlink'
 * @phpstan-type CrossSeedMatch array{decision: MatchDecision, tracker: string}
 * @phpstan-type CrossSeedPass array{dry_run: bool, ended?: Instant|null, indexers: list<CrossSeedIndexer>, started: Instant}
 * @phpstan-type CrossSeedReport array{client: ClientStanding, indexers: list<IndexerCredential>, items: list<MatchedItem>, pass?: CrossSeedPass|null, proof: Proof, rehearsed: bool, searched?: Searched|null, state: CrossSeedState, tool: string}
 * @phpstan-type CrossSeedState 'unproven'|'ready'|'searching'|'seeding'|'degraded'|'no-match'
 * @phpstan-type IndexerAnswered array{state: 'answered'}|array{state: 'failed', why: string}
 * @phpstan-type IndexerCredential array{credential: CredentialTaken, name: string}
 * @phpstan-type MatchDecision array{kind: CrossSeedLink, link: string, state: 'added'}|array{state: 'would-add'}|array{difference: string, state: 'near-miss'}|array{missing: list<string>, state: 'partial'}|array{state: 'skipped', why: string}|array{link: string, source: string, state: 'refused'}
 * @phpstan-type MatchedItem array{item: string, matches: list<CrossSeedMatch>}
 * @phpstan-type Searched array{state: 'started'}|array{state: 'busy'}|array{state: 'unanswered', why: string}
 * @phpstan-type Data CrossSeedReport
 */
final class CrossSeedEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::CrossSeed;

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

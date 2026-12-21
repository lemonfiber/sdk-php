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
 * The `cleanup` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type CuratorId from Shapes
 * @phpstan-import-type EpisodeNumbers from Shapes
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type MediaKind from Shapes
 * @phpstan-import-type Proof from Shapes
 * @phpstan-type Cleaned 'removed'|'kept'|'already-gone'
 * @phpstan-type CleanedFile array{came_to: Cleaned, curator: string, path: string, title: string, why?: string|null}
 * @phpstan-type CleanupApplied array{at: Instant, files: list<CleanedFile>, plan: string}
 * @phpstan-type CleanupCandidate array{episodes: list<EpisodeNumbers>, evidence: CleanupEvidence, file: CleanupFile, rule: CleanupRule}
 * @phpstan-type CleanupEvidence array{finished: int, last_played: Instant}
 * @phpstan-type CleanupFile array{id: CuratorId, path: string, size: int}
 * @phpstan-type CleanupPlan array{drawn: Instant, id: string, reclaims: int, titles: list<CleanupTitle>}
 * @phpstan-type CleanupReport array{applied?: CleanupApplied|null, idle_days: int, nothing_matches: bool, plan?: CleanupPlan|null, proof: Proof, refused?: string|null, rehearsed: bool, state: CleanupState}
 * @phpstan-type CleanupRule 'played-and-idle'
 * @phpstan-type CleanupState 'unconfigured'|'idle'|'dry-run'|'awaiting-confirmation'|'cleaning'|'degraded'|'held'
 * @phpstan-type CleanupTitle array{candidates: list<CleanupCandidate>, curator: string, id: CuratorId, kind: MediaKind, title: string}
 * @phpstan-type Data CleanupReport
 */
final class CleanupEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Cleanup;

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

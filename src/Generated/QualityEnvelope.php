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
 * The `quality` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Disposition from Shapes
 * @phpstan-import-type MusicChoice from Shapes
 * @phpstan-import-type Proof from Shapes
 * @phpstan-import-type StackEdit from Shapes
 * @phpstan-type FormatContribution array{format: string, score: int}
 * @phpstan-type LimitChange array{from: int, limit: ProfileLimit, profile: string, to: int}
 * @phpstan-type PresetChoice array{means: string, needs_transcoding_here: bool, preset: string, resolution: string, scope: string, size_per_hour: string, transcoding: string}
 * @phpstan-type ProfileLimit 'minimum'|'cutoff'
 * @phpstan-type QualityOffered array{formats: list<string>, media_types: list<string>, presets: list<string>}
 * @phpstan-type QualityReport array{changes?: string|null, choices: list<PresetChoice>, customised: bool, disposition: Disposition, explained?: ScoreExplained|null, music?: MusicChoice|null, offered: QualityOffered, overwritten?: StackEdit|null, rehearsed: bool, sync?: list<QualitySync>}
 * @phpstan-type QualitySync array{applied?: SyncApplied|null, curator: string, diff: SyncDiff, differences: list<string>, media_type: string, proof: Proof, state: SyncState}
 * @phpstan-type ScoreChange array{format: string, from?: int|null, profile: string, to: int}
 * @phpstan-type ScoreExplained array{curator?: string|null, cutoff?: int|null, formats: list<FormatContribution>, media_type: string, minimum?: int|null, profile?: string|null, release: string, standing: ScoreStanding, total: int, why?: string|null}
 * @phpstan-type ScoreStanding 'below-minimum'|'taken'|'at-cutoff'|'unprofiled'|'unknown'
 * @phpstan-type SyncApplied array{outcome: 'written'}|array{outcome: 'rehearsed'}|array{outcome: 'unchanged'}|array{outcome: 'kept', path: string}|array{outcome: 'refused', why: string}
 * @phpstan-type SyncDiff array{formats_created: list<string>, formats_removed: list<string>, limits_changed?: list<LimitChange>, profiles_created: list<string>, scores_changed: list<ScoreChange>}
 * @phpstan-type SyncState 'unconfigured'|'in-sync'|'drift'|'previewed'|'waiting'|'failed'|'unreached'|'conflict'|'source-unavailable'
 * @phpstan-type Data QualityReport
 */
final class QualityEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Quality;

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

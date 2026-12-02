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
 * @phpstan-import-type StackEdit from Shapes
 * @phpstan-type PresetChoice array{means: string, needs_transcoding_here: bool, preset: string, resolution: string, scope: string, size_per_hour: string, transcoding: string}
 * @phpstan-type Proof array{against: string, checked?: int|null, state: ProofState, why?: string|null}
 * @phpstan-type ProofState 'working'|'unproven'|'unknown'
 * @phpstan-type QualityOffered array{formats: list<string>, media_types: list<string>, presets: list<string>}
 * @phpstan-type QualityReport array{changes?: string|null, choices: list<PresetChoice>, customised: bool, disposition: Disposition, music?: MusicChoice|null, offered: QualityOffered, overwritten?: StackEdit|null, rehearsed: bool, sync?: list<QualitySync>}
 * @phpstan-type QualitySync array{curator: string, diff: SyncDiff, differences: list<string>, media_type: string, proof: Proof, state: SyncState}
 * @phpstan-type ScoreChange array{format: string, from?: int|null, profile: string, to: int}
 * @phpstan-type SyncDiff array{formats_created: list<string>, formats_removed: list<string>, profiles_created: list<string>, scores_changed: list<ScoreChange>}
 * @phpstan-type SyncState 'unconfigured'|'in-sync'|'drift'|'previewed'|'waiting'|'failed'|'conflict'|'source-unavailable'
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

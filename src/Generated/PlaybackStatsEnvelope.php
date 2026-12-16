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
 * The `playback-stats` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Proof from Shapes
 * @phpstan-type PlaybackBackfill array{asked: bool, done: bool, horizon?: Instant|null, reached?: Instant|null, reporting: PlaybackReporting}
 * @phpstan-type PlaybackDay array{day: string, plays: int, seconds: int}
 * @phpstan-type PlaybackReporting 'kept'|'not-kept'|'unasked'
 * @phpstan-type PlaybackState 'unconfigured'|'verifying'|'ingesting'|'backfilled'|'forward-only'|'degraded'
 * @phpstan-type PlaybackStatsReport array{backfill: PlaybackBackfill, days: list<PlaybackDay>, hosted: bool, keep_days: int, last_heard?: Instant|null, proof: Proof, rehearsed: bool, stale: bool, state: PlaybackState}
 * @phpstan-type Data PlaybackStatsReport
 */
final class PlaybackStatsEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::PlaybackStats;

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

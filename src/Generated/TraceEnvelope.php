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
 * The `trace` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Stage from Shapes
 * @phpstan-type Coverage array{have: int, seasons: list<SeasonCoverage>, unmonitored: int, wanted: int}
 * @phpstan-type Part array{number: int, season: int, stage: Stage, title: string}
 * @phpstan-type Searchable array{covers: string, spends: string}
 * @phpstan-type SeasonCoverage array{have: int, outstanding: list<Part>, season: int, unmonitored: int, wanted: int}
 * @phpstan-type TraceConfidence 'certain'|'uncertain'
 * @phpstan-type TraceMoment array{at?: Instant|null, outcome: TraceOutcome}
 * @phpstan-type TraceOutcome 'grabbed'|'download-failed'|'imported'|'removed'
 * @phpstan-type TraceReport array{confidence: TraceConfidence, coverage?: Coverage|null, findings: list<string>, furthest: Stage, history: list<TraceMoment>, item: string, matched: bool, searchable?: Searchable|null, stages: list<TraceStage>, stall?: string|null, untraced?: list<string>}
 * @phpstan-type TraceStage array{at?: Instant|null, service: string, stage: Stage}
 * @phpstan-type Data TraceReport
 */
final class TraceEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Trace;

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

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
 * The `subtitles` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Proof from Shapes
 * @phpstan-type EpisodeNumbers array{number: int, season: int}
 * @phpstan-type FetchOutcome array{placed: list<SubtitlePlacement>, state: 'fetched', unfound: list<UnfoundSubtitle>}|array{state: 'rehearsed'}|array{state: 'unanswered', why: string}
 * @phpstan-type ItemFetched array{item: SubtitledItem, outcome: FetchOutcome}
 * @phpstan-type MediaKind 'tv'|'movies'
 * @phpstan-type MissingSubtitles array{item: SubtitledItem, languages: list<string>}
 * @phpstan-type SubtitlePlacement array{file: string, language: string, provider: string}
 * @phpstan-type SubtitleProviderRead array{account: bool, in_use: bool, name: string, paid: bool, state: SubtitleProviderState}
 * @phpstan-type SubtitleProviderState 'working'|array{'rate-limited': array{until: Instant}}|array{unavailable: array{why: string}}|array{refused: array{why: string}}|'off'
 * @phpstan-type SubtitledItem array{episode?: EpisodeNumbers|null, id: int, which: MediaKind}
 * @phpstan-type SubtitlesReport array{fetched?: list<ItemFetched>, finder?: string|null, languages: list<string>, missing: list<MissingSubtitles>, proof: Proof, providers: list<SubtitleProviderRead>, rehearsed: bool, state: SubtitlesState}
 * @phpstan-type SubtitlesState 'unconfigured'|'no-profile'|'unproven'|'ready'|'fetching'|'complete'|'degraded'
 * @phpstan-type UnfoundSubtitle array{language: string, why: string}
 * @phpstan-type Data SubtitlesReport
 */
final class SubtitlesEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Subtitles;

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

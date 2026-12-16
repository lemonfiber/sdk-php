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
 * The `viewing-history` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type EpisodeNumbers from Shapes
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Medium from Shapes
 * @phpstan-type Completion array{state: 'finished'}|array{percent: int, state: 'partly'}|array{state: 'unknown'}
 * @phpstan-type HistoryState 'kept'|'off'|'hidden'
 * @phpstan-type ViewingHistoryReport array{begins?: Instant|null, plays: list<WatchedPlay>, rehearsed: bool, state: HistoryState}
 * @phpstan-type WatchedPlay array{completion: Completion, episode?: EpisodeNumbers|null, medium: Medium, series?: string|null, title: string, watched: Instant}
 * @phpstan-type Data ViewingHistoryReport
 */
final class ViewingHistoryEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::ViewingHistory;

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

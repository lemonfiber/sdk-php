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
 * The `watch` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Unstopped from Shapes
 * @phpstan-type SupervisionReport array{forms: list<string>, outside: list<Unguarded>, reason: string, rehearsed: bool, services: list<string>, stopped: bool, unstopped: list<Unstopped>, would?: Vigil|null}
 * @phpstan-type Unguarded array{command: list<string>, service: string}
 * @phpstan-type Vigil array{command: list<string>, every: int, root: string}
 * @phpstan-type Data SupervisionReport
 */
final class WatchEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Watch;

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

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
 * The `reset` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type StackEdit from Shapes
 * @phpstan-import-type StackMoveTaken from Shapes
 * @phpstan-import-type Unsettled from Shapes
 * @phpstan-import-type Unstopped from Shapes
 * @phpstan-import-type Wiring from Shapes
 * @phpstan-type ResetReport array{confirmed: bool, guards?: list<StackMoveTaken>, not_put_back?: list<Wiring>, offer: string, rehearsed: bool, reverted: list<StackEdit>, reverted_connections: list<string>, unsettled?: list<Unsettled>, unstopped?: list<Unstopped>, watched?: string|null}
 * @phpstan-type Data ResetReport
 */
final class ResetEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Reset;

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

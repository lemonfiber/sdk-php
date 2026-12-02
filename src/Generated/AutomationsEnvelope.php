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
 * The `automations` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Proof from Shapes
 * @phpstan-type Automation array{kind: AutomationKind, name: string, proof: Proof}
 * @phpstan-type AutomationKind 'cross-seed'|'announce'|'quality-sync'|'cleanup'|'playback-stats'|'metrics'
 * @phpstan-type AutomationsReport array{automations: list<Automation>}
 * @phpstan-type Data AutomationsReport
 */
final class AutomationsEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Automations;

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

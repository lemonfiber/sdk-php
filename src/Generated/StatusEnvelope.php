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
 * The `status` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Condition from Shapes
 * @phpstan-import-type Filtered from Shapes
 * @phpstan-import-type PluginMark from Shapes
 * @phpstan-import-type PluginNonconforming from Shapes
 * @phpstan-import-type ScheduledService from Shapes
 * @phpstan-import-type Service from Shapes
 * @phpstan-import-type ServiceState from Shapes
 * @phpstan-import-type Volume from Shapes
 * @phpstan-import-type Waiting from Shapes
 * @phpstan-type Awaiting 'downloads'|'images'
 * @phpstan-type Disturbances array{fetching: TakesAway, restarting: TakesAway, starting: TakesAway, stopping: TakesAway, stopping_after_downloads: TakesAway, switching: TakesAway}
 * @phpstan-type StatusReport array{active_forms: list<string>, condition: Condition, disturbs: Disturbances, filtered: list<Filtered>, forms: list<string>, low?: list<Volume>, marked: list<PluginMark>, nonconforming?: list<PluginNonconforming>, scheduled: list<ScheduledService>, services: list<Service>, undeclared: list<Undeclared>, waiting: list<Waiting>}
 * @phpstan-type TakesAway array{bound: 'bounded', seconds: int}|array{bound: 'open-ended', until: Awaiting}
 * @phpstan-type Undeclared array{describes: string, id: string, state: ServiceState}
 * @phpstan-type Data StatusReport
 */
final class StatusEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Status;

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

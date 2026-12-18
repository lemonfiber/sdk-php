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
 * The `metrics` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type Proof from Shapes
 * @phpstan-type MetricsDashboardStanding array{address?: string|null, drifted: bool, empty?: list<string>, name: string, title: string}
 * @phpstan-type MetricsRenderer array{drifted?: list<string>, service: string}
 * @phpstan-type MetricsReport array{bytes: int, dashboards: list<MetricsDashboardStanding>, hosted: bool, keep_days: int, projected_bytes: int, proof: Proof, rehearsed: bool, renderer?: MetricsRenderer|null, state: MetricsState, targets: list<MetricsTarget>, unaddressed?: string|null}
 * @phpstan-type MetricsState 'unconfigured'|'healthy'|'partial'|'stale'|'unconfigured-store'
 * @phpstan-type MetricsTarget array{dropped: int, last_scrape?: Instant|null, missing?: list<string>, service: string, state: TargetState, why?: string|null}
 * @phpstan-type TargetState 'up'|'down'|'unmonitored'
 * @phpstan-type Data MetricsReport
 */
final class MetricsEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Metrics;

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

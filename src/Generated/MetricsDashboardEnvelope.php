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
 * The `metrics-dashboard` envelope, shaped as the contract describes it.
 *
 * @phpstan-type MetricsDashboard array{name: string, panels: list<MetricsPanel>, range: int, step: int, title: string}
 * @phpstan-type MetricsPanel array{query: string, series: list<MetricsSeries>, title: string, why?: string|null}
 * @phpstan-type MetricsPoint array{at: int, value: float}
 * @phpstan-type MetricsSeries array{labels: array<string, string>, points: list<MetricsPoint>}
 * @phpstan-type Data MetricsDashboard
 */
final class MetricsDashboardEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::MetricsDashboard;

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

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Contract;

/**
 * The reads about the automations the stack runs beside it: which run and how each stands, and
 * each one's own report.
 *
 * Held on an interface {@see MachineReads} extends, so every one is `Api::…_ENDPOINT` to a
 * caller, as every path this client holds is, and `MachineReads::…_ENDPOINT` as well. The
 * reads about the household and who gets in are {@see HouseholdReads}.
 */
interface AutomationReads
{
    /**
     * The endpoint answering with each automation the stack runs, as the `automations`
     * envelope ({@see \Lemonfiber\Sdk\Generated\AutomationsEnvelope}): its kind, the service
     * id it runs under, and its proof: whether it is working, unproven or unknown, when it last
     * ran, what it ran against and why it is not working. It is answered to the operator and
     * to a `read` or `act` key, and refused to a member, a key scoped to one and a client that
     * proves no credential. It takes nothing.
     */
    public const string AUTOMATIONS_ENDPOINT = '/api/automations';

    /**
     * The endpoint answering with cross-seeding, as the `cross-seed` envelope
     * ({@see \Lemonfiber\Sdk\Generated\CrossSeedEnvelope}): the automation's state and its
     * proof, the last pass or the one running with each indexer it asked, each local item it
     * matched with what became of each match, and whether the torrent client's credential is
     * accepted. It is answered to the operator and to a key whose scope reaches it, refused to a
     * member and a key scoped to one, and refused as an automation not run where the stack does
     * not run it. It takes nothing.
     */
    public const string CROSS_SEED_ENDPOINT = '/api/cross-seed';

    /**
     * The endpoint answering with announce-driven grabbing, as the `announce` envelope
     * ({@see \Lemonfiber\Sdk\Generated\AnnounceEnvelope}): the automation's state and its
     * proof, each channel and when it last delivered a line, each filter's grabs against its cap
     * and whether it has gone silent, each match held and why, and how many lines were recorded
     * unparsed. It is answered to the operator and to a key whose scope reaches it, refused to a
     * member and a key scoped to one, and refused as an automation not run where the stack does
     * not run it. It takes nothing.
     */
    public const string ANNOUNCE_ENDPOINT = '/api/announce';

    /**
     * The endpoint answering with playback statistics ({@see \Lemonfiber\Sdk\Generated\PlaybackStatsEnvelope}):
     * the recorder's state and proof, the backfill, the days kept and each day's totals, naming no
     * member and no title. It takes nothing, is refused to a member and a key scoped to one, and
     * says it is unconfigured where no media server reports playback.
     */
    public const string PLAYBACK_STATS_ENDPOINT = '/api/playback-stats';

    /**
     * The endpoint answering with the metrics pipeline ({@see \Lemonfiber\Sdk\Generated\MetricsEnvelope}):
     * its state, whether the scraper is hosted, each target up, down or unmonitored with the series
     * it misses, and the days kept, the bytes held and the projected size. It takes nothing and is
     * refused to a member and a key scoped to one.
     */
    public const string METRICS_ENDPOINT = '/api/metrics';

    /**
     * The endpoint answering with one metrics dashboard, as the `metrics-dashboard` envelope
     * ({@see \Lemonfiber\Sdk\Generated\MetricsDashboardEnvelope}): each of its panels with each
     * series over `range`, in whole seconds from 300 to the days kept, 86400 where none is given,
     * at most 500 points a series. The dashboard's name, one the `metrics` envelope lists, is the
     * last segment, and {@see Api::dashboard()} composes it on; a name no dashboard has is refused
     * with `METRICS.NO_SUCH_DASHBOARD`. It is refused to a member and a key scoped to one.
     */
    public const string METRICS_DASHBOARDS_ENDPOINT = '/api/metrics/dashboards';

    /**
     * The endpoint answering with library cleanup ({@see \Lemonfiber\Sdk\Generated\CleanupEnvelope}):
     * its state and proof, the idle days, the plan last drawn with its id and each candidate's file,
     * size, rule and evidence naming nobody, and what the last apply removed, kept or found already
     * gone. It takes nothing and is refused to a member and a key scoped to one.
     */
    public const string CLEANUP_ENDPOINT = '/api/cleanup';
}

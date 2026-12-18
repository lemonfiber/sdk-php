<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Generated\Contract;

it('speaks the version the contract the types came from describes', function (): void {
    // Stated once. A client naming its own version number is a client that can
    // be wrong about which types it holds.
    expect(Api::VERSION)->toBe(Contract::API_VERSION);
});

it('names every endpoint it knows, because the contract names none', function (): void {
    // The vendored contract carries envelope kinds and no endpoints,
    // by design — so a path is knowledge this client holds on its callers'
    // behalf. A caller spelling one is a caller that breaks silently the day
    // lemonfiber moves it, which is the whole reason these are here.
    //
    // Asserted as literals deliberately: this is the one file where the wire's
    // own spelling lives, so the test's job is to notice a change rather than
    // to restate a derivation.
    expect(Api::EVENTS_ENDPOINT)->toBe('/api/events')
        ->and(Api::LOGS_ENDPOINT)->toBe('/api/logs')
        ->and(Api::CHECKS_ENDPOINT)->toBe('/api/checks')
        ->and(Api::ACTIONS_ENDPOINT)->toBe('/api/actions')
        ->and(Api::JOBS_ENDPOINT)->toBe('/api/jobs');
});

it('names the reads it holds a path for, and holds no path it has no caller for', function (): void {
    // Literals for the reason the endpoints above are literals, and each
    // written out rather than looped over a list: a loop would assert the list
    // against itself and pass whatever the list said.
    //
    // How many there are is deliberately not said. A count in a comment is a
    // number nothing computes, and the next read added is what makes it wrong.
    expect(Api::VERSION_ENDPOINT)->toBe('/api/version')
        ->and(Api::FORMS_ENDPOINT)->toBe('/api/forms')
        ->and(Api::STATUS_ENDPOINT)->toBe('/api/status')
        ->and(Api::SERVICES_ENDPOINT)->toBe('/api/services')
        ->and(Api::STORAGE_ENDPOINT)->toBe('/api/storage')
        ->and(Api::REQUESTS_ENDPOINT)->toBe('/api/requests')
        ->and(Api::HELD_ENDPOINT)->toBe('/api/held')
        ->and(Api::WATCHING_ENDPOINT)->toBe('/api/watching')
        ->and(Api::WATCHED_ENDPOINT)->toBe('/api/watched')
        ->and(Api::CHANNELS_ENDPOINT)->toBe('/api/channels')
        ->and(Api::GUIDE_ENDPOINT)->toBe('/api/guide')
        ->and(Api::PLAYING_ENDPOINT)->toBe('/api/playing')
        ->and(Api::CONFIG_ENDPOINT)->toBe('/api/config')
        ->and(Api::QUALITY_ENDPOINT)->toBe('/api/quality')
        ->and(Api::TRACE_ENDPOINT)->toBe('/api/trace')
        ->and(Api::STUCK_ENDPOINT)->toBe('/api/stuck')
        ->and(Api::UPDATE_ENDPOINT)->toBe('/api/update')
        ->and(Api::ALERTS_ENDPOINT)->toBe('/api/alerts')
        ->and(Api::BANDWIDTH_ENDPOINT)->toBe('/api/bandwidth')
        ->and(Api::SPACE_ENDPOINT)->toBe('/api/space')
        ->and(Api::STORED_ENDPOINT)->toBe('/api/stored')
        ->and(Api::OUTBOUND_ENDPOINT)->toBe('/api/outbound')
        ->and(Api::CATALOGUE_ENDPOINT)->toBe('/api/catalogue')
        ->and(Api::PROVENANCE_ENDPOINT)->toBe('/api/provenance')
        ->and(Api::CLIENTS_ENDPOINT)->toBe('/api/clients')
        ->and(Api::CREDENTIALS_ENDPOINT)->toBe('/api/credentials')
        ->and(Api::HISTORY_ENDPOINT)->toBe('/api/history')
        ->and(Api::HOSTING_ENDPOINT)->toBe('/api/hosting')
        ->and(Api::MIGRATION_ENDPOINT)->toBe('/api/migration')
        ->and(Api::SETTLED_ENDPOINT)->toBe('/api/settled')
        ->and(Api::IN_FLIGHT_ENDPOINT)->toBe('/api/in-flight')
        ->and(Api::SERVED_ENDPOINT)->toBe('/api/served')
        ->and(Api::FRONT_DOOR_ENDPOINT)->toBe('/api/front-door')
        ->and(Api::NEWS_ENDPOINT)->toBe('/api/news')
        ->and(Api::EXPLAIN_ENDPOINT)->toBe('/api/explain')
        ->and(Api::BACKUPS_ENDPOINT)->toBe('/api/backups')
        ->and(Api::BUNDLE_ENDPOINT)->toBe('/api/bundle')
        ->and(Api::POSTER_ENDPOINT)->toBe('/api/held/{id}/poster')
        ->and(Api::BACKDROP_ENDPOINT)->toBe('/api/held/{id}/backdrop')
        ->and(Api::ASKABLE_ENDPOINT)->toBe('/api/askable')
        ->and(Api::ASKABLE_KINDS_ENDPOINT)->toBe('/api/askable/kinds')
        ->and(Api::ASKABLE_POSTER_ENDPOINT)->toBe('/api/askable/{id}/poster')
        ->and(Api::REQUEST_POSTER_ENDPOINT)->toBe('/api/requests/{reference}/poster')
        ->and(Api::UNINSTALL_ENDPOINT)->toBe('/api/uninstall')
        ->and(Api::PLUGINS_ENDPOINT)->toBe('/api/plugins')
        ->and(Api::PLUGIN_CATALOGUE_ENDPOINT)->toBe('/api/plugins/catalogue')
        ->and(Api::WIRING_ENDPOINT)->toBe('/api/wiring')
        ->and(Api::SETTINGS_ENDPOINT)->toBe('/api/settings')
        ->and(Api::BOOT_ENDPOINT)->toBe('/api/boot')
        ->and(Api::WALKTHROUGH_OFFER_ENDPOINT)->toBe('/api/walkthrough/offer')
        ->and(Api::WATCHER_ENDPOINT)->toBe('/api/watcher')
        ->and(Api::COPYING_ENDPOINT)->toBe('/api/copying')
        ->and(Api::AUTOMATIONS_ENDPOINT)->toBe('/api/automations')
        ->and(Api::CROSS_SEED_ENDPOINT)->toBe('/api/cross-seed')
        ->and(Api::ANNOUNCE_ENDPOINT)->toBe('/api/announce')
        ->and(Api::PLAYBACK_STATS_ENDPOINT)->toBe('/api/playback-stats')
        ->and(Api::METRICS_ENDPOINT)->toBe('/api/metrics')
        ->and(Api::CLEANUP_ENDPOINT)->toBe('/api/cleanup')
        ->and(Api::METRICS_DASHBOARDS_ENDPOINT)->toBe('/api/metrics/dashboards')
        ->and(Api::SUBTITLES_ENDPOINT)->toBe('/api/subtitles')
        ->and(Api::SUBTITLE_LANGUAGES_ENDPOINT)->toBe('/api/subtitles/languages')
        ->and(Api::QUEUE_ENDPOINT)->toBe('/api/queue')
        ->and(Api::STACK_ENDPOINT)->toBe('/api/stack')
        ->and(Api::NOTIFY_ENDPOINT)->toBe('/api/notify')
        ->and(Api::NOTIFY_MINE_ENDPOINT)->toBe('/api/notify/mine')
        ->and(Api::CAPABILITIES_ENDPOINT)->toBe('/api/capabilities')
        ->and(Api::KEYS_ENDPOINT)->toBe('/api/keys')
        ->and(Api::SETUP_ENDPOINT)->toBe('/api/setup');
});

it('composes the path one action is asked for under', function (): void {
    // An action is a name under one path rather than an endpoint of its own,
    // so the join lives here and a caller never writes either half. Two names
    // rather than one: a join that dropped the name, or put it in front of the
    // path, would answer the first correctly by accident.
    expect(Api::action('repair'))->toBe('/api/actions/repair')
        ->and(Api::action('undo'))->toBe('/api/actions/undo');
});

it('composes the path one piece of running work is asked about under', function (): void {
    // A name lemonfiber answered with is only an answer if it can be redeemed,
    // and where to redeem it is this client's to know. Two names again, since
    // a join that dropped the name would answer the first one by accident.
    expect(Api::job('k3n9v2xq'))->toBe('/api/jobs/k3n9v2xq')
        ->and(Api::job('b7p1'))->toBe('/api/jobs/b7p1');
});

it('holds a name a caller hands over to the one path segment its route names it by', function (string $name, string $segment): void {
    expect(Api::job($name))->toBe('/api/jobs/' . $segment)
        ->and(Api::forgotten($name))->toBe('/api/jobs/' . $segment . '/forget')
        ->and(Api::key($name))->toBe('/api/keys/' . $segment)
        ->and(Api::deviceKey($name))->toBe('/api/device-keys/' . $segment)
        ->and(Api::deviceKeyChallenge($name))->toBe('/api/device-keys/' . $segment . '/challenge')
        ->and(Api::pushEndpoint($name))->toBe('/api/push-endpoints/' . $segment)
        ->and(Api::bundle($name))->toBe('/api/bundle/' . $segment)
        ->and(Api::action($name))->toBe('/api/actions/' . $segment);
})->with([
    'a slash' => ['a/b', 'a%2Fb'],
    'a dot segment inside it' => ['../keys', '..%2Fkeys'],
    'a percent' => ['50%', '50%25'],
    'a question mark' => ['a?b=c', 'a%3Fb%3Dc'],
    'a hash' => ['a#b', 'a%23b'],
]);

it('composes the path one support bundle is asked for under', function (): void {
    // A bundle is a name under one path rather than an endpoint of its own, so
    // the join lives here for the reason the two above it do. Two names again,
    // since a join that dropped the name would answer the first by accident.
    expect(Api::bundle('t4m8'))->toBe('/api/bundle/t4m8')
        ->and(Api::bundle('w2qr'))->toBe('/api/bundle/w2qr');
});

it('composes the path one title on a shelf is read under', function (): void {
    // Two ids again, since a join that dropped the id would answer the first by
    // accident.
    expect(Api::title('4f2a9c'))->toBe('/api/held/4f2a9c')
        ->and(Api::title('81'))->toBe('/api/held/81');
});

it('keeps a title id to the one segment it names', function (): void {
    // An id carrying a separator would otherwise reach a different read.
    expect(Api::title('../keys'))->toBe('/api/held/..%2Fkeys')
        ->and(Api::title('a b?c'))->toBe('/api/held/a%20b%3Fc');
});

it('keeps a device key\'s name to the one segment it names', function (): void {
    expect(Api::deviceKey('../keys'))->toBe(Api::DEVICE_KEYS_ENDPOINT . '/..%2Fkeys')
        ->and(Api::deviceKey('a b?c'))->toBe(Api::DEVICE_KEYS_ENDPOINT . '/a%20b%3Fc');
});

it('keeps a push endpoint\'s name to the one segment it names', function (): void {
    expect(Api::PUSH_ENDPOINTS_ENDPOINT)->toBe('/api/push-endpoints')
        ->and(Api::pushEndpoint('../keys'))->toBe('/api/push-endpoints/..%2Fkeys')
        ->and(Api::pushEndpoint('a b?c'))->toBe('/api/push-endpoints/a%20b%3Fc');
});

it('composes the paths the pictures of a title are read under', function (): void {
    expect(Api::poster('4f2a9c'))->toBe('/api/held/4f2a9c/poster')
        ->and(Api::poster('81'))->toBe('/api/held/81/poster')
        ->and(Api::backdrop('4f2a9c'))->toBe('/api/held/4f2a9c/backdrop')
        ->and(Api::backdrop('../keys'))->toBe('/api/held/..%2Fkeys/backdrop');
});

it('composes the path a metrics dashboard is read under', function (): void {
    expect(Api::dashboard('stack'))->toBe('/api/metrics/dashboards/stack')
        ->and(Api::dashboard('sonarr'))->toBe('/api/metrics/dashboards/sonarr')
        ->and(Api::dashboard('../keys'))->toBe('/api/metrics/dashboards/..%2Fkeys');
});

it('composes the path the poster of a title a search offered is read under', function (): void {
    expect(Api::askablePoster('438631'))->toBe('/api/askable/438631/poster')
        ->and(Api::askablePoster('tmdb-1'))->toBe('/api/askable/tmdb-1/poster')
        ->and(Api::askablePoster('../keys'))->toBe('/api/askable/..%2Fkeys/poster');
});

it('composes the path the cover of an ask the core keeps is read under', function (): void {
    expect(Api::requestPoster('music-3'))->toBe('/api/requests/music-3/poster')
        ->and(Api::requestPoster('books-12'))->toBe('/api/requests/books-12/poster')
        ->and(Api::requestPoster('../keys'))->toBe('/api/requests/..%2Fkeys/poster');
});

it('keeps the two media types apart', function (): void {
    // A stream read as JSON is a request that hangs until it times out.
    expect(Api::EVENT_STREAM_MEDIA_TYPE)->not->toBe(Api::JSON_MEDIA_TYPE);
});

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Contract;

use Lemonfiber\Sdk\Generated\Contract;

use function rawurlencode;
use function str_replace;

/**
 * The wire contract this client speaks.
 *
 * Every read lemonfiber serves has a path here, held as a constant rather than
 * spelled by a caller: the contract carries envelope kinds and no endpoints, so
 * a path is knowledge this client keeps on its callers' behalf, and a caller
 * spelling one breaks silently the day lemonfiber moves it. The reads are
 * written on {@see MachineReads}, the {@see AutomationReads} it extends, and
 * {@see HouseholdReads}, which this class implements, so each is `Api::…_ENDPOINT`
 * all the same.
 * `scripts/the_doors_this_client_names.py` holds them to the contract page in
 * both directions, a read named there being unreachable without one.
 *
 * **Reading is all of them do.** Where a read has a change beside it — choosing
 * an alert preset, declaring a bandwidth limit, agreeing to what the disk
 * account offered, putting a journalled change back, installing a hosted
 * command, acting on what a migration survey found — the change is an action
 * and goes through {@see self::action()}. That is the line between what a
 * browser may repeat and what it may not.
 */
final class Api implements HouseholdReads, MachineReads
{
    /**
     * The `api_version` integer this client speaks.
     *
     * Taken from the contract the types were generated from, so the wire
     * version is stated once.
     */
    public const int VERSION = Contract::API_VERSION;

    /**
     * The header every request carries the per-run token in.
     */
    public const string TOKEN_HEADER = 'X-Lemonfiber-Token';

    /**
     * The header a resumed stream names its last seen event in.
     */
    public const string RESUME_HEADER = 'Last-Event-ID';

    /**
     * The header an action names the single attempt it is part of in.
     *
     * A later attempt carries a fresh one. The stack does not read it, so an
     * action is sent once whatever key it carries.
     *
     * The name the HTTP working group's draft gives it, rather than an
     * `X-Lemonfiber-` name of the sort {@see self::TOKEN_HEADER} is. That
     * prefix belongs to what this surface invented, and a retry key is none of
     * its invention: anything sitting in front of a stack already reads this
     * spelling and would never see a private one.
     */
    public const string IDEMPOTENCY_HEADER = 'Idempotency-Key';

    /**
     * The endpoint serving live updates.
     */
    public const string EVENTS_ENDPOINT = '/api/events';

    /**
     * The endpoint every action is asked for through.
     *
     * One path for the whole of what this surface can be told to do: the name of the action is the
     * last segment of it, and no action has an endpoint of its own. {@see self::action()} beside it
     * is what keeps a caller from spelling either half.
     */
    public const string ACTIONS_ENDPOINT = '/api/actions';

    /**
     * The endpoint work already begun is asked about through.
     *
     * The name of the work is the last segment, as an action's name is the last segment of
     * {@see self::ACTIONS_ENDPOINT} — and for the same reason it is named here. A name lemonfiber
     * answered with is only an answer if it can be redeemed, and a caller that had to spell where
     * is a caller holding a word with nothing to do with it.
     */
    public const string JOBS_ENDPOINT = '/api/jobs';

    /**
     * The endpoint the operator's device keys are listed at, as the `device-keys` envelope
     * ({@see \Lemonfiber\Sdk\Generated\DeviceKeysEnvelope}) through {@see \Lemonfiber\Sdk\Client::read()},
     * and registered at.
     *
     * An operator session's alone: a household member and a key are refused here.
     */
    public const string DEVICE_KEYS_ENDPOINT = '/api/device-keys';

    /**
     * The endpoint the phones asking to be woken are listed at, as the `push-endpoints` envelope
     * ({@see \Lemonfiber\Sdk\Generated\PushEndpointsEnvelope}) through
     * {@see \Lemonfiber\Sdk\Client::read()}, and registered at.
     *
     * Every one to the operator, and a member session's own to that member; a key is refused here.
     */
    public const string PUSH_ENDPOINTS_ENDPOINT = '/api/push-endpoints';

    /**
     * The media type live updates arrive as.
     */
    public const string EVENT_STREAM_MEDIA_TYPE = 'text/event-stream';

    /**
     * The media type every other answer arrives as.
     */
    public const string JSON_MEDIA_TYPE = 'application/json';

    /**
     * The place in a path template a device key's name is filled in at.
     */
    private const string NAME = '{name}';

    /**
     * Where the device key of that name is revoked.
     */
    private const string DEVICE_KEY = self::DEVICE_KEYS_ENDPOINT . '/' . self::NAME;

    /**
     * Where a challenge for the device key of that name is asked for.
     */
    private const string DEVICE_KEY_CHALLENGE = self::DEVICE_KEY . '/challenge';

    /**
     * The place in a path template the title's id is filled in at.
     */
    private const string ID = '{id}';

    /**
     * The place in a path template a kept ask's reference is filled in at.
     */
    private const string REFERENCE = '{reference}';

    /**
     * Where the action of that name is asked for.
     *
     * Composed from the name rather than written out per action, so there is one place the path is
     * spelled and one place it moves. The names come from the contract's list of actions, each of
     * which is a generated {@see \Lemonfiber\Sdk\ActionRequest} asking here under its own name.
     */
    public static function action(string $name): string
    {
        return self::ACTIONS_ENDPOINT . '/' . rawurlencode($name);
    }

    /**
     * Where the work of that name is asked about, and released.
     *
     * One path for both, since asking what became of a name and letting it go are one question and
     * one answer: releasing ends the work and reports where it now stands, which is what asking
     * would have said. The method separates them. The name is encoded as one segment.
     */
    public static function job(string $name): string
    {
        return self::JOBS_ENDPOINT . '/' . rawurlencode($name);
    }

    /**
     * Where the name of that work is let go of with the work left running.
     */
    public static function forgotten(string $name): string
    {
        return self::job($name) . '/forget';
    }

    /**
     * Where the integration key of that name is revoked.
     *
     * Composed from the name the keys read lists it under, encoded so a name is always one segment
     * of the path.
     */
    public static function key(string $name): string
    {
        return self::KEYS_ENDPOINT . '/' . rawurlencode($name);
    }

    /**
     * Where the push endpoint of that name is removed, the name encoded as one segment.
     */
    public static function pushEndpoint(string $name): string
    {
        return self::PUSH_ENDPOINTS_ENDPOINT . '/' . rawurlencode($name);
    }

    /**
     * Where the device key of that name is revoked, the name encoded as one segment.
     */
    public static function deviceKey(string $name): string
    {
        return self::filledIn(self::DEVICE_KEY, self::NAME, $name);
    }

    /**
     * Where a challenge for the device key of that name is asked for, the name encoded as one
     * segment.
     */
    public static function deviceKeyChallenge(string $name): string
    {
        return self::filledIn(self::DEVICE_KEY_CHALLENGE, self::NAME, $name);
    }

    /**
     * Where the support bundle of that name is asked for.
     *
     * Composed from the name for the reason {@see self::action()} is: one place
     * the path is spelled and one place it moves. A name the server answered
     * with is only an answer if it can be redeemed, and a caller that had to
     * spell where is a caller holding a word with nothing to do with it.
     */
    public static function bundle(string $name): string
    {
        return self::BUNDLE_ENDPOINT . '/' . rawurlencode($name);
    }

    /**
     * Where one title on a member's shelf is read.
     *
     * Composed from the id the shelf lists it under, for the reason
     * {@see self::action()} is. The id is encoded as one path segment, so
     * whatever it holds names a title and never another path.
     */
    public static function title(string $id): string
    {
        return self::HELD_ENDPOINT . '/' . rawurlencode($id);
    }

    /**
     * Where a title's poster is read, the id filled in as {@see self::title()} composes it.
     */
    public static function poster(string $id): string
    {
        return self::filledIn(self::POSTER_ENDPOINT, self::ID, $id);
    }

    /**
     * Where a title's backdrop is read, the id filled in as {@see self::title()} composes it.
     */
    public static function backdrop(string $id): string
    {
        return self::filledIn(self::BACKDROP_ENDPOINT, self::ID, $id);
    }

    /**
     * Where the poster of a title a search page offered is read, the id filled in as
     * {@see self::title()} composes it.
     */
    public static function askablePoster(string $id): string
    {
        return self::filledIn(self::ASKABLE_POSTER_ENDPOINT, self::ID, $id);
    }

    /**
     * Where the cover of an ask the core keeps is read, the reference encoded as one segment.
     */
    public static function requestPoster(string $reference): string
    {
        return self::filledIn(self::REQUEST_POSTER_ENDPOINT, self::REFERENCE, $reference);
    }

    /**
     * Where the metrics dashboard of that name is read, the name encoded as one segment.
     */
    public static function dashboard(string $name): string
    {
        return self::METRICS_DASHBOARDS_ENDPOINT . '/' . rawurlencode($name);
    }

    private static function filledIn(string $template, string $placeholder, string $value): string
    {
        return str_replace($placeholder, rawurlencode($value), $template);
    }
}

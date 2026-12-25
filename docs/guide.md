# Using the PHP client

This guide covers everything `lemonfiber/sdk-php` does. The
[README](../README.md) has the install steps and a first call.

## Connecting

Every client is built with the longest a call may wait. There is no default.

### On the same machine

`lemonfiber ui` prints a token for each run. Give the client the port and that
token:

```php
use Lemonfiber\Sdk\Client;
use Lemonfiber\Sdk\Time\Duration;

$client = Client::onPort(9000, $token, Duration::ofSeconds(10));
```

`Client::at('http://localhost:9000', $token, $wait)` does the same from an
address. It refuses any address that is not on this machine.

### From another machine

Over the network the client must be given the stack's certificate fingerprint,
and the address must be `https`:

```php
$client = Client::pinnedAt('https://nas.local:9000', $token, $fingerprint, Duration::ofSeconds(10));
```

`$fingerprint` is the SHA-256 digest of the stack's certificate, 64 hexadecimal
characters. `lemonfiber ui --lan --tls --port 9000` prints it when it starts (`--lan`
needs a password set first, with `--set-password`). The
connection is refused during the TLS handshake if the stack presents any other
certificate, before anything is written. There is no way to turn the check off.

The token for a remote client is a session or an integration key, not the
per-run token. To exchange a password for a session:

```php
use Lemonfiber\Sdk\Admission;

$admitted = Admission::at('https://nas.local:9000', $fingerprint, Duration::ofSeconds(10))
    ->open($password);              // the operator's password
// ->openAs('ada', $password)       // or a household member's name and password

$admitted->token;               // what the client carries from here on
$admitted->untilEpochSeconds;   // when the session ends
$admitted->member;              // the member's name, or null for the operator
```

A wrong password raises `PasswordWasRefused`, and too many of them
`TooManyAttempts`. `Admission::onPort($port, $wait)` is the same door on this
machine.

A client signs out by ending the session it carries:

```php
use Lemonfiber\Sdk\Generated\SignedOutEnvelope;

SignedOutEnvelope::in($client->signOut())->data['ended'];   // whether a session was ended
```

`ended` says whether a session the stack held was ended. The request is sent
once.

A household whose accounts an outside service keeps, such as plex.tv, signs a
member in by a code that service approves instead:

```php
$issued = $door->askForACode();   // CodeIssued
$issued->code;                    // what the member approves: shown to them, it finishes nothing alone
$issued->approveAt;               // where they approve it: show it as a link and a QR code
$issued->lapsesAtEpochSeconds;    // when the code lapses
$issued->waiting;                 // the WaitingCode that finishes it: keep it in memory only

$finished = $door->finishByCode($issued->waiting);   // Admitted, or CodeStillWaiting
```

The handle opens a member's session, so a `WaitingCode` prints as hidden in a
dump, an export, JSON and a trace, and refuses to be serialised; `reveal()` hands
it to the one request that finishes the sign-in.

Asking again while the code waits answers `CodeStillWaiting`, and the member's
`Admitted` session once it was approved. A handle the door no longer waits on is
refused under `ADMIT-15`, never as a wrong password. Too many codes asked for
raises `TooManyAttempts`, and a household that signs in with a password
refuses the ask under `ADMIT-17`.

The token travels in the `X-Lemonfiber-Token` header and never in an address. A
request only ever goes to the scheme, host and port the client was built for: a
redirect is not followed, and raises `Unreachable`.

## Reading

`Api` holds a constant for the path of every read lemonfiber serves:

```php
use Lemonfiber\Sdk\Contract\Api;

$status = $client->read(Api::STATUS_ENDPOINT);
$status->kind;   // 'status'
$status->data;   // the payload

$client->read(Api::REQUESTS_ENDPOINT, ['member' => 'ada']);
```

Every envelope also carries `host`: the machine the answer is about, where it is
not the one lemonfiber runs on, and null where it is. An event said by work an
accepting reply named carries that name as `job`, so a line on the stream is tied
to the work you started; it is null on anything no job said.

Each read is documented where it is declared, with the parameters it takes and the
kind it answers with: the machine's reads in
[`MachineReads`](../src/Contract/MachineReads.php) and the household's in
[`HouseholdReads`](../src/Contract/HouseholdReads.php). A read refuses a
parameter it does not know rather than dropping it, because a dropped filter
answers a wider question than the one you asked. A list value sends the parameter
once for each item.

## Typed payloads

There is one generated class per kind. It checks the kind and gives the payload
the type the contract describes, so static analysis can check how you use it:

```php
use Lemonfiber\Sdk\Generated\StatusEnvelope;

$status = StatusEnvelope::in($client->read(Api::STATUS_ENDPOINT));

$status->data['condition'];      // 'inactive' | 'degraded' | 'partial' | 'active'
$status->data['active_forms'];   // list<string>
```

`StatusEnvelope::in()` raises `UnexpectedKind` for an envelope of any other kind.
`Generated\Kind` lists every kind.

A value the contract marks secret, such as a key's or a session's token, arrives as
a `Concealed`, in an envelope of any type and wherever its payload holds one. It
prints as hidden in a dump, an export, JSON and a trace, and refuses to be
serialised; `reveal()` hands it to the one place that uses it. A marked value that
is null or absent stays so. An action's argument the contract marks is taken as
itself or as a `Concealed`, and the action holds it concealed until it is sent.

```php
$secret->reveal();                // the value itself
Concealed::revealed($value);      // the same, of a value that may or may not be concealed
```

A few classes of this package hold a secret as plain text: `Admitted` its token,
`CodeIssued` its code, and what carries a password, a claim, a run token, a proof or
a push endpoint to the stack. `var_dump()`, `print_r()` and an exception's trace show
it as hidden or leave it out. `var_export()` still shows it in all of them,
`serialize()` in all but `CodeIssued`, which refuses to be serialised, and
`json_encode()` in `Admitted` and `CodeIssued`, so keep these objects out of a log, a
cache and a session store.

`Generated\Secrets` holds where each kind's payload holds one. It is empty where the
vendored contract marks none.

## Acting

Each action lemonfiber offers is a class of its own, generated from the
contract's list of actions: `Generated\RestartAction` for `restart`,
`Generated\StopSeedingAction` for `stop-seeding`. Its constructor takes the
action's arguments by name, with the type and default the contract gives each, so
an argument the action does not take, or a value of the wrong type, fails before
anything is sent:

```php
use Lemonfiber\Sdk\Generated\RestartAction;

$client->act(new RestartAction(forms: ['tv'], services: ['sonarr']));
```

An argument the contract gives several plain types, such as an id that is text or a
whole number, takes any of them and is sent as the one it was given.

An action that can be rehearsed has `rehearsed()`, which asks what it would do
and does none of it:

```php
$client->act(new RestartAction(forms: ['tv'])->rehearsed());
```

`consent()` names the arguments that carry the operator's yes to what an action
would cost, such as `confirm`. An action is sent once and never retried, because
a second sending would be a second change.

`Generated\KeyCallableAction` has a case for each action the contract lets an
integration key call, in the contract's order. `disturbs()` says whether calling it
disturbs the running system and `rehearsal()` whether it takes `dry_run`;
`KeyCallableAction::of()` is null for an action a key may not call.

`Generated\HouseholdWords` holds what a member's surface may not show, as the
contract publishes it: `NAMES`, `TERMS`, `SIZES` and `MARKS` are lists of words,
`DECLARED` maps each name lemonfiber gives its own things to what it names, and
`EXAMPLES` holds texts each with what in it a member may not be shown. A surface
drawing a member's screens holds its words to these lists, so they are written once.

### Repairs

`repair` has a method of its own, because the offer and the agreement are the same
request read twice:

```php
use Lemonfiber\Sdk\Repair;

$offer = $client->repair(Repair::offer());   // says what each repair would do; does nothing
$client->repair(Repair::agreedTo($agreement, 'vpn.killswitch'));   // carries out that one
```

`$agreement` is the `agreement` field of the `repair` envelope the offer came back
with. lemonfiber looks again before it acts and refuses an agreement whose offer
has changed since. `Repair::agreedInAdvance()` is standing consent, the
command line's `--yes`.

### Work that outlives the request

An action that reaches the services answers with the name of a job rather than
its outcome. Ask what became of it with `whatBecameOf()`, stop it with
`letGoOf()`, and let its name go while the work runs on with `forget()`. All
three answer with a `JobStanding`. After `forget()` the name is `NoSuchJob`, as
a name another credential started is:

```php
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\UnrecognisedWord;

$client->whatBecameOf($job)->answering(
    stillRunning: fn() => 'ask again in a moment',
    finished: fn(Envelope $outcome) => $outcome,
    ended: fn(string|UnrecognisedWord $why) => match ($why) {
        'released' => 'its name was released',
        'let-go' => 'nobody asked about it for a while',
        'quiet' => 'the services stopped saying anything',
        default => "it stopped for a reason this app has no word for: {$why->word}",
    },
);
```

Pass the three arms by name. The ended arm is given why the work ended:
`released` (its name was let go of), `let-go` (nothing asked about it for a whole
lease) or `quiet` (the services it followed stopped saying anything). A stack
newer than this client may give a reason it has no word for; that reason arrives
as an `UnrecognisedWord`, whose `word` is the reason exactly as it came, so type the
arm `string|UnrecognisedWord` and give it a default. An `UnrecognisedWord` is never equal
to a listed word, `==` included. A job name only lives as long as the lemonfiber run that made
it; asking about one that run never made raises `NoSuchJob`. A job that stopped
on a problem raises `RequestFailed` with lemonfiber's own sentence.

## Integration keys and device keys

`keys()->mint()` mints an integration key, proved by the operator's password given
again or by a device key's signature:

```php
use Lemonfiber\Sdk\KeyMint;
use Lemonfiber\Sdk\MintProof;

$mint = KeyMint::of('den', 'read', 'home-assistant');
$client->keys()->mint($mint, MintProof::password($password));
```

`keys()->revoke($name)` revokes an integration key by its name.

A phone registers a key pair it holds in hardware once, with the platform's
attestation and the password, then proves each mint with a signature over a
challenge the stack issued for it:

```php
use Lemonfiber\Sdk\DeviceAttestation;
use Lemonfiber\Sdk\Generated\DeviceChallengeEnvelope;

$client->keys()->registerDevice('pixel', $publicKeyDer, DeviceAttestation::android($chainDer), $password);

$challenge = DeviceChallengeEnvelope::in($client->keys()->deviceChallenge('pixel'))->data['challenge'];
$signature = $phone->sign($mint->signedText($challenge));   // ECDSA P-256 over SHA-256, in DER
$client->keys()->mint($mint, MintProof::device('pixel', $challenge, $signature));
```

`DeviceAttestation::ios($object)` carries an App Attest attestation instead, made
with the SHA-256 of the public key's DER as its client data hash. A challenge is
good for one mint from the same token within a minute. `read(Api::DEVICE_KEYS_ENDPOINT)`
lists the device keys, and `keys()->revokeDevice()` revokes one; the keys it proved
stay, each naming it as `proved_by` in the keys listing. Every refusal carries a
`DEVICE-` code of its own.

## Push endpoints

A phone that cannot hold the stream while it is closed registers the UnifiedPush
endpoint its distributor gave, with the WebPush key pair it made for that stack.
The stack then sends it a message on every alert's onset and resolution, saying
only that it has something to say, and the phone reads the stream to learn what:

```php
use Lemonfiber\Sdk\PushEndpointRegistering;

$client->pushEndpoints()->register(PushEndpointRegistering::of('pixel', $endpoint, $p256dh, $auth));
$client->pushEndpoints()->remove('pixel');
```

`$p256dh` is the public key as an uncompressed P-256 point and `$auth` the
secret, both as bytes; the client sends them in base64url. A registration answers
with the `push-endpoint` envelope and a removal with the `push-endpoints` listing,
each already typed by its kind. `read(Api::PUSH_ENDPOINTS_ENDPOINT)` lists them.
An endpoint's address lets whoever holds it wake the phone, so once registered it
is never answered again: the registration and every listed endpoint carry its
`host` and a `fingerprint`, the first sixteen hexadecimal digits of the SHA-256
of the whole address, instead.

`keys()->revoke()`, `keys()->revokeDevice()` and `pushEndpoints()->remove()`
each take `dryRun: true` to rehearse: nothing is removed, and the answer is the
listing as it would then stand, its `rehearsed` true.
The operator keeps every one, and a member session its own alone. A key of any
scope is refused with `ADMIT-12`, and what is wrong with an endpoint itself
carries a `PUSH-` code of its own.

## Logs

`/api/logs` answers with one `log` envelope per line, so it has a method of its
own. Ask for one service and a number of lines; there is no default:

```php
use Lemonfiber\Sdk\Logs;

$window = $client->logs(Logs::ofService('sonarr', 200));

$window->count();            // how many lines came back
$window->reachedTheBound();  // true when as many came back as were asked for

foreach ($window->lines() as $line) {
    echo $line->data['line'], PHP_EOL;
}
```

Nothing in the answer says how much was left out. `reachedTheBound()` only
compares what you asked for with what arrived. To keep reading new lines, follow
the event stream instead.

## Support bundles

```php
$file = $client->bundle($name);   // the name lemonfiber wrote the bundle under

$file->bytes();         // the file, as delivered
$file->contentType();   // 'application/gzip'
```

## Pictures

Pictures are answered as bytes rather than an envelope, through
`$client->pictures()`. A title's poster and backdrop are read as the member, by
the id the shelf lists the title under:

```php
$poster = $client->pictures()->poster($id, ['member' => 'ada']);
$backdrop = $client->pictures()->backdrop($id, ['member' => 'ada']);

$poster->bytes();       // the image, as delivered
$poster->mediaType();   // 'image/webp'
```

The client accepts only `image/jpeg`, `image/png`, `image/webp`, `image/gif` and
`image/avif`, at most 2 MiB, and raises `UnreadableResponse` for anything else.
It reads no further than one byte past the limit, and none of an answer that
states a longer length. A
title outside the member's limits raises `Missing` with `PLAY-2`, and a title
with no picture of that kind raises `Missing` with `PLAY-9`.

## Searching and asking

A member searches for titles the house does not hold yet with
`Api::ASKABLE_ENDPOINT`, a page at a time, and asks for one with the `ask`
action, rehearsed first:

```php
$page = AskableEnvelope::in($client->read(Api::ASKABLE_ENDPOINT, ['term' => 'dune', 'member' => 'ada']));

$client->act(new AskAction(id: $id, kind: 'movies', name: 'ada')->rehearsed());
$client->act(new AskAction(id: $id, kind: 'movies', name: 'ada'), $idempotencyKey);
```

A found title's poster is read through the core, never from the catalogue:

```php
$poster = $client->pictures()->askablePoster($id, ['kind' => 'movies', 'member' => 'ada']);
```

It is bounded as a shelf picture is. A title outside the member's limits raises
`Missing` with `WISH-3`, and one with no poster raises `Missing` with `WISH-13`.

The cover of an ask for music or books the core keeps is read by the reference
the household list names the ask with, after the search that found it is gone:

```php
$cover = $client->pictures()->requestPoster('music-3', ['member' => 'ada']);
```

A member's own session reads only the covers of their own asks. A reference no
kept ask goes by, or one another member made, raises `Missing` with `WISH-3`.

## Live updates

```php
$feed = $client->events(heartbeat: Duration::ofSeconds(15));

foreach ($feed->follow() as $envelope) {
    $held = $feed->held()->get('status');
    $held?->isStale();   // true once the connection broke, until the stream carries it again
}
```

The server sends a heartbeat every 15 seconds. Silence for twice the heartbeat
counts as a broken connection, and one missed beat does not. A broken connection
is reopened, up to five times in a row (`reconnectLimit`), from the last event id
the stream set that a `Last-Event-ID` header can carry. Before each reopening the
feed waits the reconnection time the stream asked for with `retry`, or its own
wait where that is longer: `firstWait`, one second by default, doubled after each
break in a row. No wait is longer than `longestWait`, thirty seconds by default,
whatever `retry` the stream asked for. Values gathered before the break are marked
stale rather than shown as current.

The stream is read as the HTML standard reads an event stream, and held to
Lunarlight's event-stream vectors, vendored under `vectors/` at the commit
`vectors/VERSION` names. An event with no id of its own carries the last one set;
a byte order mark opening the stream is dropped; bytes that are not UTF-8 read as
U+FFFD; `retry` sets the reconnection time.

```php
$feed = $client->events(
    heartbeat: Duration::ofSeconds(15),
    limits: new StreamLimits(line: 1_048_576, event: 1_048_576, held: 2_097_152),
    lastEventId: '41',   // resume after an event an earlier run saw
    firstWait: Duration::ofMilliseconds(500),
    longestWait: Duration::ofSeconds(10),
);
```

`StreamLimits` holds the stream to at most `line` bytes in one line, `event`
bytes in one event's data and `held` bytes at once; by default 16 MiB, 16 MiB and
32 MiB. A stream past one raises `StreamLimitPassed`, and is not reopened. An id
to resume from that a `Last-Event-ID` header cannot carry, such as one past ASCII
or with a space at either end, raises `IdUnsendable` before anything is opened.

A caller reading the stream itself uses `SseParser`: `feed()` takes bytes as they
arrive and hands back each event finished, `lastEventId()` and `retry()` give
what the next connection resumes from, and `reconnecting()` makes its reader.

## Errors

Every exception this client raises implements `Exception\Problem`. The ones you
will handle most:

```php
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\Unreachable;

try {
    $client->read(Api::STATUS_ENDPOINT);
} catch (RequestFailed $refused) {
    $refused->status();   // lemonfiber answered, and said no
    $refused->code();     // why, as a RefusalCode, or null
    $refused->said();     // lemonfiber's sentence, for a person
} catch (Unreachable $silence) {
    $silence->endpoint(); // '/api/status'
    $silence->why();      // a WhyNothingAnswered
}
```

| Exception               | Meaning                                                                                                                   |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| `RequestFailed`         | lemonfiber answered and refused. The connection and address are fine                                                      |
| `Unreachable`           | Nothing answered: the stack is stopped or out of reach, the connection was refused or broke, or the wait ran out          |
| `CertificateWasRefused` | Something answered at a pinned address with a different certificate. `presented()` and `pinned()` give both digests       |
| `ConfigurationProblem`  | An address, port, token or fingerprint you passed cannot be used. Nothing was sent                                        |
| `ApiVersionMismatch`    | The answer is in an `api_version` this package does not speak; the message names both                                     |
| `UnreadableResponse`    | What arrived was not a lemonfiber envelope                                                                                |
| `UnexpectedKind`        | A typed envelope class was handed another kind                                                                            |
| `NoSuchJob`             | The job name was not made by this run of lemonfiber                                                                       |
| `PasswordWasRefused`    | `Admission` was given a wrong password                                                                                    |
| `TooManyAttempts`       | Too many wrong passwords lately                                                                                           |
| `StreamInterrupted`     | The event stream broke and could not be reopened                                                                          |
| `StreamLimitPassed`     | The event stream passed one of its `StreamLimits`. `kind` is `line_too_long`, `event_too_large` or `held_too_much`        |
| `IdUnsendable`          | An event id to resume from cannot be sent back in a `Last-Event-ID` header. `kind` is `id_unsendable`                     |

`Unreachable::why()` says how the request met nothing, so each case can get its
own remedy: `NameNotFound`, `Refused` (something at the address turned the
connection away), `NoRoute` (what an address a machine has moved away from looks
like), `TimedOut` or `Other`. `reason()` is the connection's own words, with every
address cut back to its scheme, host, port and path.

`Unreachable` does not prove a request went unheard. An action whose answer was
lost on the way back may have been applied, so read the stack's state before
acting again.

A read is retried up to twice when nothing answered or a gateway could not reach
the stack, within the one wait the client was built with.

### Refusal families

Every refusal is one of `RequestFailed`'s families, so you can catch the one you
have a remedy for and let the rest go to a `catch (RequestFailed)`:

| Family | Answered with | What it says |
| --- | --- | --- |
| `NotAdmitted` | `401` or `403`, with the credential's own code, a code this package does not know, or no sentence | The credential was not admitted: use the token the run printed, sign in again, or use a key the operator minted |
| `Declined` | `401` or `403`, with any other code | The credential works, and this request is not one it may make |
| `Misasked` | `400` | The request was not one lemonfiber can act on as asked |
| `Missing` | `404` | What the request named is not there |
| `Busy` | `409` | Other work holds what this needs, or the stack is already as asked |
| `TooManyAttempts` | `429` | The door has stopped answering for a while; `seconds()` is the wait it named, or null |
| `Failed` | anything else | The command ran and stopped on a problem |

`AnswerUnusable` covers `ApiVersionMismatch`, `UnreadableResponse` and
`UnexpectedKind`: something answered, and not with an envelope this client reads
as the one asked for.

### Refusal codes

Decide what a refusal means from `code()`, never from `said()`: the sentence is
for people and may be reworded, and one HTTP status covers several refusals with
different remedies. `Generated\RefusalCode` has a case for each code the contract
lists, with the status it is answered with (`status()`). A code this package does
not know, as a newer lemonfiber may send, gives a null `code()`; read the refusal
by `status()` alone. `refusal()` gives the whole problem document: code,
severity, summary, meaning, remedies and detail. The codes are listed in
[every error by code](https://lemonfiber.app/docs/fixing/every-error-by-code).

## Testing without a stack

Give the client or the door a Saloon `MockClient`, and nothing reaches the
network:

```php
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

$mock = new MockClient([
    MockResponse::make(
        ['api_version' => 1, 'kind' => 'status', 'data' => ['active_forms' => ['library'], 'condition' => 'active']],
        200,
        ['Content-Type' => 'application/json'],
    ),
]);

$client = Client::onPort(9000, 'a-token', Duration::ofSeconds(10))->withMockClient($mock);
```

## Two version numbers

Package versions follow semver. The wire has `api_version`, a whole
number that only goes up; `Api::VERSION` is the one this package speaks, and many
package versions can speak the same one. See
[two version numbers](https://lemonfiber.app/docs/api/two-version-numbers).

## Where the types come from

Everything under `src/Generated/` is generated from the contract lemonfiber
builds from the Rust types that produce its answers, vendored under `contract/`.
Nothing there is edited by hand. `contract/VERSION` names the lemonfiber commit
the copy came from.

A revision of lemonfiber holds the contract in one of two layouts: the directory
`contract/web-api/`, an index with a file per kind and a file per definition and
each `$ref` a path to a definition's file, or the single file
`contract/web-api.contract.json`. It is vendored in the layout the revision
holds, and the same content in either generates the same files.

| Command                                     | Network | What it does                                                                                                    |
| ------------------------------------------- | ------- | --------------------------------------------------------------------------------------------------------------- |
| `composer contract:sync -- <tag-or-commit>` | yes     | Vendors the contract at that revision of lemonfiber into `contract/`, replacing the copy there in either layout |
| `composer contract:generate`                | no      | Rewrites `src/Generated/` from the vendored copy                                                                |
| `composer contract:check`                   | no      | Regenerates and fails on any difference                                                                         |

Each shape the contract defines is named once, as a PHPStan type alias. A shape
one kind carries is an alias on that kind's envelope class; one several kinds carry
is an alias on `Generated\Shapes`. Code reading a payload imports the alias it
needs with `@phpstan-import-type`. A reference inside a cycle of definitions is
`mixed`, since an alias may not be defined through itself.

A shape that is one of a list of words, a closed set, is also listed at run time
in `Generated\ClosedWords::LISTED`, under the same name as its alias. Hand a word
an answer carries to `UnrecognisedWord::among(ClosedWords::LISTED['<Alias>'], $word)`
and it comes back as the listed word, or as an `UnrecognisedWord` holding it where
this client was generated without it.

Generation refuses a contract whose `api_version` this package does not speak, a
`$ref` that resolves to no definition the contract carries, a definition named
like a generated class, and a definition two kinds carry as two different shapes.
It refuses a list where a schema belongs, such as a property that is `[{...}]`.
It refuses a secret mark that is no boolean, or that is anywhere but on a property
of an object a payload holds or on an action's argument as a whole.
It names what it refused, a `$ref` with the file it is in, and writes nothing.

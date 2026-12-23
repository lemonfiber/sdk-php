<?php

declare(strict_types=1);

// This package with the types a tree generated in place of its own, reading an
// answer of each kind a hand-written reader takes a marked value from, and
// holding an action that takes one. Started as:
//
//   marked-contract.php <tree> <secret>
//
// It writes what each read hands on, and every way of printing what it holds
// that shows the secret, as one JSON object.

use Lemonfiber\Sdk\Admission;
use Lemonfiber\Sdk\CodeStillWaiting;
use Lemonfiber\Sdk\Concealed;
use Lemonfiber\Sdk\Envelope\EnvelopeReader;
use Lemonfiber\Sdk\Generated\ConfigSetAction;
use Lemonfiber\Sdk\Generated\MintedKeyEnvelope;
use Lemonfiber\Sdk\Generated\PluginInstallAction;
use Lemonfiber\Sdk\Http\AdmissionRequest;
use Lemonfiber\Sdk\Http\CodeAskRequest;
use Lemonfiber\Sdk\Http\CodeFinishRequest;
use Lemonfiber\Sdk\Tests\Support\Printing;
use Lemonfiber\Sdk\Time\Duration;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

$given = $_SERVER['argv'] ?? null;

if (! is_array($given) || ! is_string($given[1] ?? null) || ! is_string($given[2] ?? null)) {
    throw new RuntimeException('started without the tree and the secret it reads');
}

[, $tree, $secret] = $given;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

spl_autoload_register(static function (string $class) use ($tree): void {
    $file = sprintf('%s/src/Generated/%s.php', $tree, substr((string) strrchr($class, '\\'), 1));

    if (str_starts_with($class, 'Lemonfiber\\Sdk\\Generated\\') && is_file($file)) {
        require $file;
    }
}, prepend: true);

$admission = sprintf('{"api_version":1,"kind":"admission","data":{"token":"%s","until":1789380000}}', $secret);
$waiting = sprintf('{"api_version":1,"kind":"sign-in-code","data":{"code":"%1$s","approve_at":"https://plex.tv/link","waiting":"%1$s","lapses_at":1789380000}}', $secret);
$minted = sprintf('{"api_version":1,"kind":"minted-key","data":{"name":"mcp","scope":"read","purpose":"mcp","secret":"%s"}}', $secret);

$door = Admission::onPort(9000, Duration::ofSeconds(5));
$admitted = $door->withMockClient(new MockClient([AdmissionRequest::class => MockResponse::make($admission)]))->open('p');
$issued = $door->withMockClient(new MockClient([CodeAskRequest::class => MockResponse::make($waiting)]))->askForACode();
$approved = $door->withMockClient(new MockClient([CodeFinishRequest::class => MockResponse::make($admission)]))->finishByCode($issued->waiting);
$unapproved = $door->withMockClient(new MockClient([CodeFinishRequest::class => MockResponse::make($waiting)]))->finishByCode($issued->waiting);

$key = MintedKeyEnvelope::in(new EnvelopeReader()->read($minted));
$plain = new ConfigSetAction(key: 'k', value: $secret);
$concealed = new ReflectionClass(ConfigSetAction::class)->newInstanceArgs(['key' => 'k', 'value' => Concealed::of($secret)]);
$listed = new PluginInstallAction(inputs: [$secret]);
$shown = [];

foreach (['minted' => $key, 'plain' => $plain, 'concealed' => $concealed, 'listed' => $listed, 'rehearsed' => $plain->rehearsed()] as $name => $holding) {
    foreach (Printing::everyWay($holding) as $how => $printed) {
        if ($printed === '' || str_contains($printed, $secret)) {
            $shown[] = $name . ' by ' . $how;
        }
    }
}

echo json_encode([
    'admitted' => $admitted->token,
    'issued' => [$issued->code, $issued->waiting->reveal()],
    'approved' => match (true) {
        $approved instanceof CodeStillWaiting => null,
        default => $approved->token,
    },
    'unapproved' => match (true) {
        $unapproved instanceof CodeStillWaiting => $unapproved->waiting->reveal(),
        default => null,
    },
    'minted' => Concealed::revealed($key->data['secret']),
    'sent' => [$plain->payload()['value'], $concealed->payload()['value'], $listed->payload()['inputs'], new ConfigSetAction()->payload()['value']],
    'printed' => $shown,
], JSON_THROW_ON_ERROR);

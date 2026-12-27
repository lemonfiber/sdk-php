<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Http\BaseUrl;
use Lemonfiber\Sdk\Http\CertificatePin;
use Lemonfiber\Sdk\Http\HostResolver;
use Lemonfiber\Sdk\Tests\Support\Resolving;

it('builds an address from a port on this machine', function (): void {
    expect(BaseUrl::onPort(7777)->toString())->toBe('http://127.0.0.1:7777');
});

it('accepts the lowest and the highest port', function (): void {
    expect(BaseUrl::onPort(1)->toString())->toBe('http://127.0.0.1:1')
        ->and(BaseUrl::onPort(65535)->toString())->toBe('http://127.0.0.1:65535');
});

it('refuses a port below the lowest', function (): void {
    expect(fn(): BaseUrl => BaseUrl::onPort(0))
        ->toThrow(ConfigurationProblem::class, '0 falls outside that range');
});

it('refuses a port above the highest', function (): void {
    expect(fn(): BaseUrl => BaseUrl::onPort(65536))
        ->toThrow(ConfigurationProblem::class, '65536 falls outside that range');
});

it('accepts a written out loopback address', function (string $given, string $expected): void {
    expect(BaseUrl::fromString($given)->toString())->toBe($expected);
})->with([
    'plain' => ['http://127.0.0.1:9000', 'http://127.0.0.1:9000'],
    'no port' => ['http://127.0.0.1', 'http://127.0.0.1'],
    'anywhere in the loopback range' => ['http://127.4.5.6:80', 'http://127.4.5.6:80'],
    'over tls' => ['https://127.0.0.1:9000', 'https://127.0.0.1:9000'],
    'with a path' => ['http://127.0.0.1:9000/lemonfiber', 'http://127.0.0.1:9000/lemonfiber'],
    'trailing slash trimmed' => ['http://127.0.0.1:9000/', 'http://127.0.0.1:9000'],
    'the sixth version of loopback' => ['http://[::1]:9000', 'http://[::1]:9000'],
]);

it('refuses an address on another machine', function (string $given, string $host): void {
    expect(fn(): BaseUrl => BaseUrl::fromString($given, resolvingTo(['198.51.100.34'])))
        ->toThrow(ConfigurationProblem::class, 'The address "' . $host . '" points somewhere else');
})->with([
    'a public name' => ['http://example.com:9000', 'example.com'],
    'a private address' => ['http://192.168.1.10:9000', '192.168.1.10'],
    'every interface' => ['http://0.0.0.0:9000', '0.0.0.0'],
    'a near miss' => ['http://127.example.com:9000', '127.example.com'],
    'the sixth version of every interface' => ['http://[::]:9000', '[::]'],
    'loopback mapped into the sixth version' => ['http://[::ffff:127.0.0.1]:9000', '[::ffff:127.0.0.1]'],
]);

it('refuses a scheme it does not speak', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('ftp://127.0.0.1:9000'))
        ->toThrow(ConfigurationProblem::class, 'This one starts with "ftp"');
});

it('refuses an address with no scheme at all', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('127.0.0.1:9000'))
        ->toThrow(ConfigurationProblem::class, 'has to start with http or https');
});

it('names the missing scheme as nothing at all', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('//127.0.0.1:9000'))
        ->toThrow(ConfigurationProblem::class, 'This one starts with ""');
});

it('names the missing host as nothing at all', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('http:'))
        ->toThrow(ConfigurationProblem::class, 'The address "" points somewhere else');
});

it('refuses an address it cannot read', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('http://:9000'))
        ->toThrow(ConfigurationProblem::class, 'could not be read');
});

it('refuses an address carrying anything beyond a host, a port and a path', function (string $given): void {
    expect(fn(): BaseUrl => BaseUrl::fromString($given))
        ->toThrow(ConfigurationProblem::class, 'may carry a host, a port and a path, and nothing else');
})->with([
    'sign-in details' => ['http://operator:secret@127.0.0.1:9000'],
    'a user only' => ['http://operator@127.0.0.1:9000'],
    'a query' => ['http://127.0.0.1:9000?token=secret'],
    'a fragment' => ['http://127.0.0.1:9000#secret'],
]);

// A name that resolves to loopback is a loopback address. Refusing the word
// rejects what an operator types; resolving before connecting is the guard.

/**
 * @param list<string> $addresses
 */
function resolvingTo(array $addresses): HostResolver
{
    return new Resolving($addresses);
}

it('accepts a name that resolves to loopback', function (string $host, array $to): void {
    /** @var list<string> $to */
    expect(BaseUrl::fromString('http://' . $host . ':7777', resolvingTo($to))->toString())
        ->toBe('http://' . $host . ':7777');
})->with([
    'localhost on IPv4' => ['localhost', ['127.0.0.1']],
    'a name on the alternate loopback' => ['lemonfiber.local', ['127.0.0.53']],
    'several, all loopback' => ['localhost', ['127.0.0.1', '127.0.0.2']],
]);

it('refuses a name that resolves anywhere but loopback', function (array $to): void {
    /** @var list<string> $to */
    expect(fn(): BaseUrl => BaseUrl::fromString('http://elsewhere.test:7777', resolvingTo($to)))
        ->toThrow(ConfigurationProblem::class);
})->with([
    'off the machine' => [['198.51.100.34']],
    'one of several is off the machine' => [['127.0.0.1', '198.51.100.34']],
]);

it('refuses a name that resolves to nothing', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('http://nowhere.test:7777', resolvingTo([])))
        ->toThrow(ConfigurationProblem::class);
});

it('refuses a literal address that is not loopback without resolving it', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('http://198.51.100.34:7777', resolvingTo(['127.0.0.1'])))
        ->toThrow(ConfigurationProblem::class);
});


it('accepts localhost through the machine\'s own resolver', function (): void {
    expect(BaseUrl::fromString('http://localhost:7777')->toString())
        ->toBe('http://localhost:7777');
});

function aPin(): CertificatePin
{
    return CertificatePin::fromSha256('86b25c676b761e9a398081373fec783c2bec970baa255370838aebb5c687841e');
}

it('carries no pin for an address on this machine', function (): void {
    expect(BaseUrl::onPort(9000)->pin())->toBeNull()
        ->and(BaseUrl::fromString('http://127.0.0.1:9000')->pin())->toBeNull();
});

it('accepts an address off this machine when a pin vouches for it', function (string $given, string $expected): void {
    $address = BaseUrl::pinned($given, aPin());

    expect($address->toString())->toBe($expected)
        ->and($address->pin())->not->toBeNull();
})->with([
    'a private address' => ['https://192.168.1.42:9000', 'https://192.168.1.42:9000'],
    'a name' => ['https://stack.local:9000', 'https://stack.local:9000'],
    'a public address' => ['https://198.51.100.34:9000', 'https://198.51.100.34:9000'],
    'no port' => ['https://192.168.1.42', 'https://192.168.1.42'],
    'with a path' => ['https://192.168.1.42:9000/lemonfiber', 'https://192.168.1.42:9000/lemonfiber'],
    'trailing slash trimmed' => ['https://192.168.1.42:9000/', 'https://192.168.1.42:9000'],
    'on this machine anyway' => ['https://127.0.0.1:9000', 'https://127.0.0.1:9000'],
]);

it('holds the pin it was given', function (): void {
    expect(BaseUrl::pinned('https://192.168.1.42:9000', aPin())->pin()?->toString())
        ->toBe('86b25c676b761e9a398081373fec783c2bec970baa255370838aebb5c687841e');
});

// A pin is compared against a certificate, and an unencrypted address presents none,
// so accepting one here would hold the address to nothing.
it('refuses a pinned address that is not encrypted', function (): void {
    expect(fn(): BaseUrl => BaseUrl::pinned('http://192.168.1.42:9000', aPin()))
        ->toThrow(ConfigurationProblem::class, 'never sets one up');
});

it('refuses a pinned address it cannot read or does not speak', function (string $given, string $says): void {
    expect(fn(): BaseUrl => BaseUrl::pinned($given, aPin()))
        ->toThrow(ConfigurationProblem::class, $says);
})->with([
    'unreadable' => ['https://:9000', 'could not be read'],
    'a scheme it does not speak' => ['ftp://192.168.1.42:9000', 'This one starts with "ftp"'],
    'sign-in details' => ['https://operator:secret@192.168.1.42:9000', 'may carry a host, a port and a path'],
    'a query' => ['https://192.168.1.42:9000?token=secret', 'may carry a host, a port and a path'],
]);

// The address off this machine and the pin that permits it arrive together or not at
// all. There is no order of arguments that reaches one without the other.
it('refuses an address off this machine when no pin vouches for it', function (): void {
    expect(fn(): BaseUrl => BaseUrl::fromString('https://192.168.1.42:9000', resolvingTo(['192.168.1.42'])))
        ->toThrow(ConfigurationProblem::class, 'The address "192.168.1.42" points somewhere else');
});

it('names the host and port a connection is made to, writing out the port a scheme leaves unsaid', function (BaseUrl $address, string $authority): void {
    expect($address->authority())->toBe($authority);
})->with([
    'a port on this machine' => [fn(): BaseUrl => BaseUrl::onPort(9000), '127.0.0.1:9000'],
    'a written out port' => [fn(): BaseUrl => BaseUrl::fromString('http://127.0.0.1:8080/lemonfiber'), '127.0.0.1:8080'],
    'unencrypted, with no port' => [fn(): BaseUrl => BaseUrl::fromString('http://127.0.0.1'), '127.0.0.1:80'],
    'encrypted, with no port' => [fn(): BaseUrl => BaseUrl::pinned('https://192.168.1.42', aPin()), '192.168.1.42:443'],
    'encrypted, with a port' => [fn(): BaseUrl => BaseUrl::pinned('https://192.168.1.42:8443', aPin()), '192.168.1.42:8443'],
]);

it('knows an address on its own scheme, host and port for its own', function (BaseUrl $base, string $address): void {
    expect($base->isOriginOf($address))->toBeTrue();
})->with([
    'the same address' => [BaseUrl::onPort(9000), 'http://127.0.0.1:9000/api/status'],
    'written out' => [BaseUrl::fromString('http://127.0.0.1:9000'), 'http://127.0.0.1:9000/api/status?lines=5'],
    'the port its scheme names, left unsaid' => [BaseUrl::fromString('http://127.0.0.1'), 'http://127.0.0.1:80/api/status'],
    'the port its scheme names, said' => [BaseUrl::fromString('https://127.0.0.1:443'), 'https://127.0.0.1/api/status'],
    'a host in another case' => [BaseUrl::pinned('https://Stack.Example:8443', CertificatePin::fromSha256(str_repeat('a', 64))), 'https://stack.example:8443/api/status'],
    'the sixth version of loopback' => [BaseUrl::fromString('http://[::1]:9000'), 'http://[::1]:9000/api/status'],
]);

it('knows an address anywhere else for somewhere else', function (BaseUrl $base, string $address): void {
    expect($base->isOriginOf($address))->toBeFalse();
})->with([
    'another port' => [BaseUrl::onPort(9000), 'http://127.0.0.1:9001/api/status'],
    'another host' => [BaseUrl::onPort(9000), 'http://[::1]:9000/api/status'],
    'another scheme' => [BaseUrl::onPort(9000), 'https://127.0.0.1:9000/api/status'],
    'another scheme, its port unsaid' => [BaseUrl::fromString('http://127.0.0.1'), 'https://127.0.0.1/api/status'],
    'another host, pinned' => [BaseUrl::pinned('https://192.168.1.42:8443', CertificatePin::fromSha256(str_repeat('a', 64))), 'https://192.168.1.43:8443/api/status'],
    'an address that cannot be read' => [BaseUrl::onPort(9000), 'http:///api/status'],
]);

it('reaches a name at each address it resolved to when it was given, once and in order', function (): void {
    $address = BaseUrl::fromString('http://localhost:7777', resolvingTo(['::1', '127.0.0.1', '::1', '127.0.0.2']));

    expect($address->reachedAt())->toBe(['[::1]', '127.0.0.1', '127.0.0.2']);
});

it('reaches an address that is written out, or held to a pin, where it is written', function (BaseUrl $address): void {
    expect($address->reachedAt())->toBe([]);
})->with([
    'a port on this machine' => [fn(): BaseUrl => BaseUrl::onPort(9000)],
    'a loopback address' => [fn(): BaseUrl => BaseUrl::fromString('http://127.0.0.1:9000', resolvingTo(['127.0.0.2']))],
    'the sixth version of loopback' => [fn(): BaseUrl => BaseUrl::fromString('http://[::1]:9000', resolvingTo(['127.0.0.2']))],
    'a pinned name' => [fn(): BaseUrl => BaseUrl::pinned('https://stack.local:9000', aPin())],
]);

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Http;

use function array_all;
use function array_intersect;
use function array_keys;
use function array_map;
use function array_unique;
use function array_values;
use function filter_var;
use function inet_pton;

use Lemonfiber\Sdk\Exception\ConfigurationProblem;

use function parse_url;
use function rtrim;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strtolower;
use function trim;

/**
 * An address on the machine lemonfiber runs on, or one a certificate pin vouches for.
 */
final readonly class BaseUrl
{
    private const int LOWEST_PORT = 1;

    private const int HIGHEST_PORT = 65535;

    private const string IPV4_LOOPBACK_PREFIX = '127.';

    private const string IPV6_LOOPBACK = '::1';

    private const string ENCRYPTED_SCHEME = 'https';

    /** The port an encrypted address names by naming none. */
    private const int ENCRYPTED_PORT = 443;

    /** The port an unencrypted address names by naming none. */
    private const int PLAIN_PORT = 80;

    /**
     * @var list<string>
     */
    private const array FORBIDDEN_PARTS = ['user', 'pass', 'query', 'fragment'];

    /**
     * @param  list<string>  $reached
     */
    private function __construct(
        private string $value,
        private ?CertificatePin $pin,
        private string $authority,
        private string $origin,
        private array $reached,
    ) {}

    /**
     * @throws ConfigurationProblem
     */
    public static function onPort(int $port): self
    {
        if ($port < self::LOWEST_PORT || $port > self::HIGHEST_PORT) {
            throw ConfigurationProblem::portOutOfRange($port);
        }

        return new self('http://127.0.0.1:' . $port, null, '127.0.0.1:' . $port, 'http://127.0.0.1:' . $port, []);
    }

    /**
     * An address on this machine, which needs no pin and accepts none.
     *
     * A name is resolved here and nowhere later: it is accepted where every
     * address it resolves to is loopback, and is reached at those addresses.
     *
     * @throws ConfigurationProblem
     */
    public static function fromString(string $address, ?HostResolver $resolver = null): self
    {
        $parts = self::partsOf($address);

        $host = self::hostIn($parts);
        $bare = trim($host, '[]');
        $literal = filter_var($bare, FILTER_VALIDATE_IP) !== false;
        $reached = [];

        if (! $literal) {
            $reached = array_values(array_unique(($resolver ?? new SystemHostResolver())->addressesFor($bare)));
        }

        if (! self::isOnThisMachine($literal, $bare, $reached)) {
            throw ConfigurationProblem::addressIsNotOnThisMachine($host);
        }

        return new self(
            self::assemble($parts),
            null,
            self::authorityOf($parts),
            self::originOf($parts),
            array_map(self::asAHost(...), $reached),
        );
    }

    /**
     * An address anywhere, held to the one certificate the pin names.
     *
     * @throws ConfigurationProblem
     */
    public static function pinned(string $address, CertificatePin $pin): self
    {
        $parts = self::partsOf($address);
        $scheme = self::schemeIn($parts);

        if ($scheme !== self::ENCRYPTED_SCHEME) {
            throw ConfigurationProblem::pinnedAddressIsNotEncrypted($scheme);
        }

        return new self(self::assemble($parts), $pin, self::authorityOf($parts), self::originOf($parts), []);
    }

    /**
     * The address as a string.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * The host and port a connection to this address is made to, the port
     * written out where the address leaves it to its scheme.
     */
    public function authority(): string
    {
        return $this->authority;
    }

    /**
     * The addresses a name on this machine is reached at, in the order they are
     * tried, each written as a URL writes a host.
     *
     * They are the ones the name resolved to when it was given, so a name that
     * resolves elsewhere later is reached nowhere new. A written out address and
     * any address held to a pin are reached as they are written, and answer none.
     *
     * @return list<string>
     */
    public function reachedAt(): array
    {
        return $this->reached;
    }

    /**
     * Whether an address names the same scheme, host and port as this one.
     *
     * A port left to its scheme is the port that scheme names, and a host is
     * compared without regard to case. An address that cannot be read names
     * nothing, and so is not this one.
     */
    public function isOriginOf(string $address): bool
    {
        $parts = parse_url($address);

        return $parts !== false && self::originOf($parts) === $this->origin;
    }

    /**
     * The certificate this address is held to, where it is held to one.
     */
    public function pin(): ?CertificatePin
    {
        return $this->pin;
    }

    /**
     * @return array{scheme?: string, host?: string, port?: int, user?: string, pass?: string, path?: string, query?: string, fragment?: string}
     *
     * @throws ConfigurationProblem
     */
    private static function partsOf(string $address): array
    {
        $parts = parse_url($address);

        if ($parts === false) {
            throw ConfigurationProblem::unreadableAddress($address);
        }

        $scheme = self::schemeIn($parts);

        if ($scheme !== 'http' && $scheme !== self::ENCRYPTED_SCHEME) {
            throw ConfigurationProblem::unsupportedScheme($scheme);
        }

        if (array_intersect(self::FORBIDDEN_PARTS, array_keys($parts)) !== []) {
            throw ConfigurationProblem::addressCarriesExtras();
        }

        return $parts;
    }

    /**
     * @param  array{scheme?: string, host?: string, port?: int, user?: string, pass?: string, path?: string, query?: string, fragment?: string}  $parts
     */
    private static function hostIn(array $parts): string
    {
        return $parts['host'] ?? '';
    }

    /**
     * @param  array{scheme?: string, host?: string, port?: int, user?: string, pass?: string, path?: string, query?: string, fragment?: string}  $parts
     */
    private static function schemeIn(array $parts): string
    {
        return $parts['scheme'] ?? '';
    }

    /**
     * @param  array{scheme?: string, host?: string, port?: int, user?: string, pass?: string, path?: string, query?: string, fragment?: string}  $parts
     */
    private static function assemble(array $parts): string
    {
        $host = self::hostIn($parts);
        $port = $parts['port'] ?? null;
        $authority = $host;

        if ($port !== null) {
            $authority .= ':' . $port;
        }

        return self::schemeIn($parts) . '://' . $authority . rtrim($parts['path'] ?? '', '/');
    }

    /**
     * @param  array{scheme?: string, host?: string, port?: int, user?: string, pass?: string, path?: string, query?: string, fragment?: string}  $parts
     */
    private static function authorityOf(array $parts): string
    {
        $unsaid = self::PLAIN_PORT;

        if (self::schemeIn($parts) === self::ENCRYPTED_SCHEME) {
            $unsaid = self::ENCRYPTED_PORT;
        }

        return self::hostIn($parts) . ':' . ($parts['port'] ?? $unsaid);
    }

    /**
     * @param  array{scheme?: string, host?: string, port?: int, user?: string, pass?: string, path?: string, query?: string, fragment?: string}  $parts
     */
    private static function originOf(array $parts): string
    {
        return strtolower(self::schemeIn($parts) . '://' . self::authorityOf($parts));
    }

    /**
     * Whether a written out address is loopback, or every address a name resolved to is.
     *
     * @param  list<string>  $resolved
     */
    private static function isOnThisMachine(bool $literal, string $host, array $resolved): bool
    {
        if ($literal) {
            return self::isLoopbackAddress($host);
        }

        return $resolved !== [] && array_all($resolved, self::isLoopbackAddress(...));
    }

    private static function asAHost(string $address): string
    {
        if (str_contains($address, ':')) {
            return sprintf('[%s]', $address);
        }

        return $address;
    }

    private static function isLoopbackAddress(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return str_starts_with($address, self::IPV4_LOOPBACK_PREFIX);
        }

        return inet_pton($address) === inet_pton(self::IPV6_LOOPBACK);
    }
}

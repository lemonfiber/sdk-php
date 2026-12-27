<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Tests\Support;

use Lemonfiber\Sdk\Http\HostResolver;

/**
 * A resolver that answers every name with the addresses it was given.
 */
final readonly class Resolving implements HostResolver
{
    /**
     * @param  list<string>  $addresses
     */
    public function __construct(private array $addresses) {}

    /**
     * @return list<string>
     */
    public function addressesFor(string $host): array
    {
        return $this->addresses;
    }
}

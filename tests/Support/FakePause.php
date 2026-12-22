<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Tests\Support;

use Lemonfiber\Sdk\Time\Duration;
use Lemonfiber\Sdk\Time\Pause;

/**
 * A wait that passes at once, keeping the length of each it was asked for.
 */
final class FakePause implements Pause
{
    /**
     * @var list<int>
     */
    private array $waited = [];

    public function wait(Duration $length): void
    {
        $this->waited[] = $length->milliseconds;
    }

    /**
     * The milliseconds of each wait asked for, in order.
     *
     * @return list<int>
     */
    public function waited(): array
    {
        return $this->waited;
    }
}

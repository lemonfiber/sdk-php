<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Time;

use function microtime;
use function time_sleep_until;

/**
 * The machine's own wait, which holds the process for the length asked.
 */
final readonly class SystemPause implements Pause
{
    public function wait(Duration $length): void
    {
        time_sleep_until(microtime(true) + $length->inSeconds());
    }
}

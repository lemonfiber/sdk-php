<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Time;

/**
 * Somewhere a wait is spent.
 */
interface Pause
{
    /**
     * Returns once `$length` has passed.
     */
    public function wait(Duration $length): void;
}

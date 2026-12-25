<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Time\Duration;
use Lemonfiber\Sdk\Time\SystemPause;

it('holds the process for the length it was asked', function (): void {
    $started = hrtime(true);

    new SystemPause()->wait(Duration::ofMilliseconds(50));

    expect(hrtime(true) - $started)->toBeGreaterThanOrEqual(50_000_000);
});

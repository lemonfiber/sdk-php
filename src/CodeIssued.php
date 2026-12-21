<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk;

use SensitiveParameter;

/**
 * A code to sign a member in by, as the door issued it.
 */
final readonly class CodeIssued
{
    /**
     * @param string $code                 the code the member approves, shown to them; it finishes nothing without the handle
     * @param string $approveAt            where the member approves it
     * @param int    $lapsesAtEpochSeconds when it lapses
     * @param WaitingCode $waiting        the handle that finishes it, kept in memory only
     */
    public function __construct(
        #[SensitiveParameter]
        public string $code,
        public string $approveAt,
        public int $lapsesAtEpochSeconds,
        public WaitingCode $waiting,
    ) {}

    /**
     * What is said of the code: everything but the code itself.
     *
     * @return array{code: string, approveAt: string, lapsesAtEpochSeconds: int, waiting: WaitingCode}
     */
    public function __debugInfo(): array
    {
        return [
            'code' => Concealed::HIDDEN,
            'approveAt' => $this->approveAt,
            'lapsesAtEpochSeconds' => $this->lapsesAtEpochSeconds,
            'waiting' => $this->waiting,
        ];
    }
}

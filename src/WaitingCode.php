<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk;

use SensitiveParameter;

/**
 * The handle the door answers with a sign-in code, which finishes that sign-in once the code is approved.
 *
 * It opens a member's session, so it is held {@see Concealed}, where no dump,
 * export, trace or serialisation reaches it.
 */
final readonly class WaitingCode
{
    /**
     * @param Concealed<string> $handle
     */
    private function __construct(private Concealed $handle) {}

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['handle' => Concealed::HIDDEN];
    }

    /** The handle as the door answered it. */
    public static function of(#[SensitiveParameter] string $handle): self
    {
        return new self(Concealed::of($handle));
    }

    /** The handle itself, for the one request that finishes the sign-in. */
    public function reveal(): string
    {
        return $this->handle->reveal();
    }
}

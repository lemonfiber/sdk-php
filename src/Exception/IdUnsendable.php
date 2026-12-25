<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Exception;

use InvalidArgumentException;

/**
 * An event id to resume live updates from that a `Last-Event-ID` header cannot
 * carry as it is: one holding a control character, a space or a tab at either
 * end, or a character past ASCII.
 *
 * `kind` is the same word in every lemonfiber SDK.
 */
final class IdUnsendable extends InvalidArgumentException implements Problem
{
    public const string KIND = 'id_unsendable';

    public readonly string $kind;

    private function __construct(string $message)
    {
        parent::__construct($message);
        $this->kind = self::KIND;
    }

    public static function toResumeFrom(): self
    {
        return new self(
            'The event id to resume live updates from cannot be sent back in a Last-Event-ID header: it holds a control character, a space or a tab at either end, or a character past ASCII. Nothing was opened.',
        );
    }
}

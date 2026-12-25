<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Exception;

use Lemonfiber\Sdk\Events\ServerEvent;
use RuntimeException;

use function sprintf;

/**
 * Live updates passed one of the limits the reader holds them to, and nothing
 * after that place was read.
 *
 * `kind` is the same word in every lemonfiber SDK. `completed` holds the events
 * the same arrival finished before the limit was passed, in order.
 */
final class StreamLimitPassed extends RuntimeException implements AnswerUnusable
{
    public const string LINE_TOO_LONG = 'line_too_long';

    public const string EVENT_TOO_LARGE = 'event_too_large';

    public const string HELD_TOO_MUCH = 'held_too_much';

    /**
     * @param  list<ServerEvent>  $completed
     */
    private function __construct(
        public readonly string $kind,
        public readonly int $limit,
        string $message,
        public readonly array $completed = [],
    ) {
        parent::__construct($message);
    }

    public static function lineTooLong(int $limit): self
    {
        return new self(self::LINE_TOO_LONG, $limit, sprintf(
            'Live updates carried a line longer than %s, the most this client reads in one line, so nothing after it was read.',
            self::bytes($limit),
        ));
    }

    public static function eventTooLarge(int $limit): self
    {
        return new self(self::EVENT_TOO_LARGE, $limit, sprintf(
            'Live updates carried an event larger than %s, the most this client reads in one event, so nothing after it was read.',
            self::bytes($limit),
        ));
    }

    public static function heldTooMuch(int $limit): self
    {
        return new self(self::HELD_TOO_MUCH, $limit, sprintf(
            'Live updates asked this client to hold more than %s at once, the most it holds, so nothing after that was read.',
            self::bytes($limit),
        ));
    }

    /**
     * The same refusal, after the events the same arrival finished before it.
     *
     * @param  list<ServerEvent>  $completed
     */
    public function after(array $completed): self
    {
        return new self($this->kind, $this->limit, $this->getMessage(), $completed);
    }

    private static function bytes(int $limit): string
    {
        return match ($limit) {
            1 => '1 byte',
            default => sprintf('%d bytes', $limit),
        };
    }
}

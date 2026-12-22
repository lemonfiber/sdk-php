<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Events;

use Generator;
use Lemonfiber\Sdk\Exception\IdUnsendable;
use Lemonfiber\Sdk\Exception\StreamInterrupted;
use Lemonfiber\Sdk\Exception\StreamLimitPassed;
use Lemonfiber\Sdk\Time\Clock;
use Lemonfiber\Sdk\Time\Duration;

/**
 * One connection's worth of updates, ending as soon as the signs of life stop.
 */
final readonly class EventStream
{
    /**
     * How many beats of silence a stream is given before it is called broken.
     *
     * Two, not one. A single missed beat is far more often a slow moment than a
     * dead connection, and the server's beat is what a client measures against
     * rather than a promise about the network underneath it. Ending the stream
     * on the first miss is the thing the doubling exists to prevent.
     */
    private const int SILENCE_ALLOWED = 2;

    public function __construct(
        private EventSource $source,
        private Clock $clock,
        private Duration $heartbeat,
        private StreamLimits $limits = new StreamLimits(),
    ) {}

    /**
     * One connection, resuming after `$lastEventId` when one is given.
     *
     * @return Generator<int, ServerEvent>
     *
     * @throws IdUnsendable
     * @throws StreamInterrupted
     * @throws StreamLimitPassed
     */
    public function listen(?string $lastEventId = null): Generator
    {
        return $this->resume($this->reader($lastEventId));
    }

    /**
     * A reader for a first connection, or one resuming after `$lastEventId`,
     * held to this stream's limits.
     *
     * @throws IdUnsendable
     */
    public function reader(?string $lastEventId = null): SseParser
    {
        return new SseParser($lastEventId, $this->limits);
    }

    /**
     * One connection, read by `$parser` and resuming from the last event id it
     * holds. What the next connection resumes from is on the parser once this
     * ends: {@see SseParser::reconnecting()}.
     *
     * @return Generator<int, ServerEvent>
     *
     * @throws StreamInterrupted
     * @throws StreamLimitPassed once the events the same arrival finished before it are handed out
     */
    public function resume(SseParser $parser): Generator
    {
        $lastHeard = $this->clock->elapsedSeconds();

        foreach ($this->source->open($parser->lastEventId()) as $chunk) {
            $now = $this->clock->elapsedSeconds();

            if ($chunk === '') {
                if ($now - $lastHeard > $this->heartbeat->inSeconds() * self::SILENCE_ALLOWED) {
                    throw StreamInterrupted::wentQuiet($this->heartbeat->milliseconds);
                }

                continue;
            }

            $lastHeard = $now;

            try {
                $events = $parser->feed($chunk);
            } catch (StreamLimitPassed $refused) {
                foreach ($refused->completed as $event) {
                    yield $event;
                }

                throw $refused;
            }

            foreach ($events as $event) {
                yield $event;
            }
        }

        throw StreamInterrupted::ended();
    }
}

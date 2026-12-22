<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Events;

use Generator;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\EnvelopeReader;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Exception\IdUnsendable;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\StreamInterrupted;
use Lemonfiber\Sdk\Exception\StreamLimitPassed;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Time\Duration;
use Lemonfiber\Sdk\Time\Pause;
use Lemonfiber\Sdk\Time\SystemPause;

use function max;
use function min;

/**
 * Updates across reconnections, marking everything held before a break as out of date.
 */
final readonly class EventFeed
{
    public const int FIRST_WAIT_MILLISECONDS = 1000;

    public const int LONGEST_WAIT_MILLISECONDS = 30_000;

    /**
     * A broken connection is reopened after the reconnection time the stream
     * asked for, or after this feed's own wait where that is longer: `$firstWait`,
     * one second where none is given, doubled after each break in a row. No wait
     * is longer than `$longestWait`, thirty seconds where none is given, whatever
     * the stream asked for.
     *
     * @throws ConfigurationProblem
     */
    public function __construct(
        private EventStream $stream,
        private EnvelopeReader $reader,
        private HeldValues $held,
        private int $reconnectLimit,
        private ?string $lastEventId = null,
        private Pause $pause = new SystemPause(),
        private ?Duration $firstWait = null,
        private ?Duration $longestWait = null,
    ) {
        if ($reconnectLimit < 0) {
            throw ConfigurationProblem::reconnectLimitBelowZero($reconnectLimit);
        }
    }

    /**
     * @return Generator<int, Envelope<mixed>>
     *
     * @throws ApiVersionMismatch
     * @throws IdUnsendable
     * @throws RequestFailed
     * @throws StreamInterrupted
     * @throws StreamLimitPassed
     * @throws Unreachable
     * @throws UnreadableResponse
     */
    public function follow(): Generator
    {
        $parser = $this->stream->reader($this->lastEventId);
        $longest = $this->millisecondsOf($this->longestWait, self::LONGEST_WAIT_MILLISECONDS);
        $first = min($this->millisecondsOf($this->firstWait, self::FIRST_WAIT_MILLISECONDS), $longest);
        $own = $first;
        $breaks = 0;

        while (true) {
            try {
                foreach ($this->stream->resume($parser) as $event) {
                    $breaks = 0;
                    $own = $first;

                    $envelope = $this->reader->read($event->data);
                    $this->held->remember($envelope);

                    yield $envelope;
                }
            } catch (StreamInterrupted) {
                $this->held->markGapped();
                $breaks++;

                if ($breaks > $this->reconnectLimit) {
                    throw StreamInterrupted::gaveUpAfter($this->reconnectLimit);
                }

                $this->pause->wait(Duration::ofMilliseconds(min(max($parser->retry() ?? $own, $own), $longest)));
                $own = min($own * 2, $longest);
                $parser = $parser->reconnecting();
            }
        }
    }

    /**
     * What the stream has shown so far, and whether each part still stands.
     */
    public function held(): HeldValues
    {
        return $this->held;
    }

    private function millisecondsOf(?Duration $given, int $otherwise): int
    {
        if (! $given instanceof Duration) {
            return $otherwise;
        }

        return $given->milliseconds;
    }
}

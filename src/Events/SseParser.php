<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Events;

use function array_pop;
use function explode;

use Lemonfiber\Sdk\Exception\UnreadableResponse;

use function str_contains;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strpos;
use function substr;

/**
 * Turns arriving bytes into events, holding partial lines until the rest arrives.
 *
 * Neither what is held of an unfinished line nor the data of an unfinished
 * event grows past {@see LARGEST} bytes: a stream that sends more of either is
 * refused rather than held. Each is counted on its own and given back as it
 * ends, so a stream of any length is read while its events stay below that.
 */
final class SseParser
{
    /** The most bytes one event's data, or one unfinished line, may hold. */
    private const int LARGEST = 16 * 1024 * 1024;

    private const string DEFAULT_KIND = 'message';

    private const string CARRIAGE_RETURN = "\r";

    private const string LINE_FEED = "\n";

    /** The line that has not ended yet. */
    private string $line = '';

    /** A carriage return what arrived ended on, held until what follows says whether a line feed is part of the same ending. */
    private string $returned = '';

    private string $kind = '';

    /** The unfinished event's data, its lines joined, or null where it has none. */
    private ?string $data = null;

    public function __construct(private ?string $lastEventId = null) {}

    /**
     * @return list<ServerEvent>
     *
     * @throws UnreadableResponse where an event, or a line of one, is larger than may be held
     */
    public function feed(string $chunk): array
    {
        $lines = $this->linesIn($this->returned . $chunk);
        $unfinished = array_pop($lines);
        $events = [];

        foreach ($lines as $line) {
            $event = $this->consume($this->line . $line);
            $this->line = '';

            if ($event instanceof ServerEvent) {
                $events[] = $event;
            }
        }

        $this->line .= $unfinished;

        if (strlen($this->line) > self::LARGEST) {
            throw UnreadableResponse::eventTooLarge(self::LARGEST);
        }

        return $events;
    }

    /**
     * The id of the last event that carried one.
     */
    public function lastEventId(): ?string
    {
        return $this->lastEventId;
    }

    /**
     * What arrived, cut at every line's end, the last of it the line that has not ended.
     *
     * @return non-empty-list<string>
     */
    private function linesIn(string $arrived): array
    {
        $this->returned = '';

        if (str_ends_with($arrived, self::CARRIAGE_RETURN)) {
            $this->returned = self::CARRIAGE_RETURN;
            $arrived = substr($arrived, 0, -1);
        }

        return explode(self::LINE_FEED, str_replace(["\r\n", self::CARRIAGE_RETURN], self::LINE_FEED, $arrived));
    }

    private function consume(string $line): ?ServerEvent
    {
        if ($line === '') {
            return $this->dispatch();
        }

        $colon = strpos($line, ':');

        if ($colon === false) {
            $this->field($line, '');

            return null;
        }

        $value = substr($line, $colon + 1);

        if (str_starts_with($value, ' ')) {
            $value = substr($value, 1);
        }

        $this->field(substr($line, 0, $colon), $value);

        return null;
    }

    private function field(string $name, string $value): void
    {
        if ($name === 'event') {
            $this->kind = $value;
        } elseif ($name === 'data') {
            $this->gather($value);
        } elseif ($name === 'id' && ! str_contains($value, "\0")) {
            $this->lastEventId = $value;
        }
    }

    /**
     * @throws UnreadableResponse
     */
    private function gather(string $line): void
    {
        if ($this->data === null) {
            $this->data = $line;
        } else {
            $this->data .= self::LINE_FEED . $line;
        }

        if (strlen($this->data) > self::LARGEST) {
            throw UnreadableResponse::eventTooLarge(self::LARGEST);
        }
    }

    private function dispatch(): ?ServerEvent
    {
        $data = $this->data;
        $kind = $this->kind;

        $this->data = null;
        $this->kind = '';

        if ($data === null) {
            return null;
        }

        if ($kind === '') {
            $kind = self::DEFAULT_KIND;
        }

        return new ServerEvent(
            $kind,
            $data,
            $this->lastEventId,
        );
    }
}

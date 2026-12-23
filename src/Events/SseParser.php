<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Events;

use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Exception\IdUnsendable;
use Lemonfiber\Sdk\Exception\StreamLimitPassed;

use function preg_match;
use function str_contains;
use function str_starts_with;
use function strcspn;
use function strlen;
use function strpos;
use function substr;

/**
 * Reads the bytes of one connection's event stream, as the HTML standard reads
 * them, into events, in whatever chunks the bytes arrive.
 *
 * A chunk may end inside a line, a character, a carriage return and line feed
 * pair or the byte order mark, so the start of a line is held until its end
 * arrives and an event until a blank line ends it. Any split of the same bytes
 * gives the same events, the same last event id and retry, and the same
 * refusal. Each line is read as UTF-8 once it is whole, a sequence that is not
 * UTF-8 as U+FFFD.
 *
 * The last event id outlives the event that set it, and is what a
 * reconnection sends back as `Last-Event-ID`: the last one dispatched that the
 * header can carry. `retry` is the reconnection time the stream asked for.
 */
final class SseParser
{
    /**
     * The longest reconnection time taken, in milliseconds: 2⁵³ − 1. A longer
     * one is ignored, as one that is not digits is.
     */
    public const int MOST_RETRY = 9_007_199_254_740_991;

    private const string BOM = "\u{FEFF}";

    private const string MESSAGE = 'message';

    private const string LINE_TERMINATORS = "\r\n";

    private const string CARRIAGE_RETURN = "\r";

    private const string LINE_FEED = "\n";

    private const string COLON = ':';

    private const string SPACE = ' ';

    private const string NUL = "\0";

    private const string DIGITS = '/\A[0-9]+\z/';

    /**
     * Nothing but printable ASCII, with a space or a tab allowed between, as
     * http holds the value of every header it writes.
     */
    private const string HEADER_VALUE = '/\A(?:[\x21-\x7E](?:[\x21-\x7E \t]*[\x21-\x7E])?)?\z/';

    /**
     * The start of a line whose end has not arrived, or, while the stream may
     * still open with a byte order mark, its first bytes.
     */
    private string $pending = '';

    private StreamPlace $place = StreamPlace::Opening;

    /**
     * Each `data` value gathered for the event, a line feed after each.
     */
    private string $data = '';

    private string $name = '';

    /**
     * The last event id buffer, which outlives the event that set it.
     */
    private string $id;

    /**
     * The last event id dispatched that a header can carry.
     */
    private string $lastEventId;

    private ?StreamLimitPassed $refused = null;

    /**
     * The events the chunk being read has completed so far.
     *
     * @var list<ServerEvent>
     */
    private array $completed = [];

    /**
     * A reader for a first connection, or for one that resumes from
     * `$lastEventId` and the reconnection time `$retry` an earlier one asked
     * for: an event with no id of its own carries the id resumed from.
     *
     * @throws ConfigurationProblem where `$retry` is below zero or past {@see self::MOST_RETRY}
     * @throws IdUnsendable where a `Last-Event-ID` header cannot carry `$lastEventId`
     */
    public function __construct(
        ?string $lastEventId = null,
        private readonly StreamLimits $limits = new StreamLimits(),
        private ?int $retry = null,
    ) {
        $this->id = $lastEventId ?? '';

        if (! $this->carried($this->id)) {
            throw IdUnsendable::toResumeFrom();
        }

        if ($retry !== null && ($retry < 0 || $retry > self::MOST_RETRY)) {
            throw ConfigurationProblem::streamSettingOutOfRange('wait before reconnecting', 'milliseconds', $retry, self::MOST_RETRY);
        }

        $this->lastEventId = $this->id;
    }

    /**
     * Reads `$chunk`, the next bytes of the stream, and hands back each event it
     * completes, in order.
     *
     * @return list<ServerEvent>
     *
     * @throws StreamLimitPassed where the stream passes one of the limits, holding the
     *                           events this chunk completed before that place; every
     *                           later call is refused the same way
     */
    public function feed(string $chunk): array
    {
        if ($this->refused instanceof StreamLimitPassed) {
            throw $this->refused;
        }

        $this->completed = [];

        try {
            $this->read($chunk);
        } catch (StreamLimitPassed $refused) {
            $this->refused = $refused;

            throw $refused->after($this->completed);
        }

        return $this->completed;
    }

    /**
     * The last event id dispatched that a `Last-Event-ID` header can carry, or
     * the one resumed from; null where there is none, or the stream set it to
     * nothing.
     */
    public function lastEventId(): ?string
    {
        return match ($this->lastEventId) {
            '' => null,
            default => $this->lastEventId,
        };
    }

    /**
     * The reconnection time, in milliseconds, the stream asked for with `retry`,
     * or the one resumed from; null where neither asked for one.
     */
    public function retry(): ?int
    {
        return $this->retry;
    }

    /**
     * A reader for the next connection: the same limits, resuming from this
     * one's last event id and reconnection time.
     */
    public function reconnecting(): self
    {
        return new self($this->lastEventId(), $this->limits, $this->retry);
    }

    private function carried(string $id): bool
    {
        return preg_match(self::HEADER_VALUE, $id) === 1;
    }

    /**
     * A `retry` value as milliseconds: ASCII digits and nothing else, at least
     * one, and no more than {@see self::MOST_RETRY}; null for anything else.
     */
    private function milliseconds(string $value): ?int
    {
        $milliseconds = (int) $value;

        return match (true) {
            preg_match(self::DIGITS, $value) !== 1, $milliseconds > self::MOST_RETRY => null,
            default => $milliseconds,
        };
    }

    /**
     * @throws StreamLimitPassed
     */
    private function read(string $chunk): void
    {
        if ($this->place !== StreamPlace::Opening) {
            $this->lines($chunk);

            return;
        }

        $this->pending .= $chunk;

        if (str_starts_with(self::BOM, $this->pending)) {
            return;
        }

        $this->place = StreamPlace::Reading;
        $opened = $this->pending;
        $this->pending = '';

        if (str_starts_with($opened, self::BOM)) {
            $opened = substr($opened, strlen(self::BOM));
        }

        $this->lines($opened);
    }

    /**
     * @throws StreamLimitPassed
     */
    private function lines(string $chunk): void
    {
        $at = 0;
        $length = strlen($chunk);

        if ($this->place === StreamPlace::AfterReturn && $length > 0) {
            $this->place = StreamPlace::Reading;

            if ($chunk[0] === self::LINE_FEED) {
                $at = 1;
            }
        }

        while (($end = $at + strcspn($chunk, self::LINE_TERMINATORS, $at)) < $length) {
            $line = $this->pending . substr($chunk, $at, $end - $at);
            $this->pending = '';

            $this->within(strlen($line));
            $this->line($line);

            $at = $end + 1;

            if ($chunk[$end] !== self::CARRIAGE_RETURN) {
                continue;
            }

            if ($at === $length) {
                $this->place = StreamPlace::AfterReturn;
            } elseif ($chunk[$at] === self::LINE_FEED) {
                $at++;
            }
        }

        $this->pending .= substr($chunk, $at);
        $this->within(strlen($this->pending));
    }

    /**
     * Whether a line of `$length` bytes, whole or still arriving, is within the
     * limits. Of two limits it passes, the one with less room for it is named,
     * and the line's own where they have the same: that is the one a line
     * growing a byte at a time passes first, however it is cut into chunks.
     *
     * @throws StreamLimitPassed
     */
    private function within(int $length): void
    {
        $room = $this->limits->held - strlen($this->data) - strlen($this->name);
        $tooLong = $length > $this->limits->line;

        if ($length > $room && (! $tooLong || $room < $this->limits->line)) {
            throw StreamLimitPassed::heldTooMuch($this->limits->held);
        }

        if ($tooLong) {
            throw StreamLimitPassed::lineTooLong($this->limits->line);
        }
    }

    /**
     * One whole line, its end taken off.
     *
     * @throws StreamLimitPassed
     */
    private function line(string $line): void
    {
        if ($line !== '') {
            $colon = strpos($line, self::COLON);
            $field = $line;
            $value = '';

            if ($colon !== false) {
                $field = substr($line, 0, $colon);
                $value = substr($line, $colon + 1);
            }

            if (str_starts_with($value, self::SPACE)) {
                $value = substr($value, 1);
            }

            $this->field($field, $value);

            return;
        }

        $this->dispatch();
    }

    /**
     * @throws StreamLimitPassed
     */
    private function field(string $field, string $value): void
    {
        if ($field === 'event') {
            $this->name = $value;
        } elseif ($field === 'data') {
            $this->gather($value);
        } elseif ($field === 'id' && ! str_contains($value, self::NUL)) {
            $this->id = $value;
        } elseif ($field === 'retry') {
            $this->retry = $this->milliseconds($value) ?? $this->retry;
        }
    }

    /**
     * @throws StreamLimitPassed
     */
    private function gather(string $value): void
    {
        if (strlen($this->data) + strlen($value) > $this->limits->event) {
            throw StreamLimitPassed::eventTooLarge($this->limits->event);
        }

        $this->data .= $value . self::LINE_FEED;
    }

    /**
     * A blank line: the last event id is set, and an event dispatched where any
     * data was gathered.
     */
    private function dispatch(): void
    {
        $id = Utf8::decoded($this->id);
        $name = $this->name;
        $data = $this->data;

        $this->name = '';
        $this->data = '';

        if ($this->carried($id)) {
            $this->lastEventId = $id;
        }

        if ($data === '') {
            return;
        }

        $this->completed[] = new ServerEvent(
            match ($name) {
                '' => self::MESSAGE,
                default => Utf8::decoded($name),
            },
            Utf8::decoded(substr($data, 0, -1)),
            match ($id) {
                '' => null,
                default => $id,
            },
        );
    }
}

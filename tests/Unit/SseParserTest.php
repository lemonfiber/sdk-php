<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Events\ServerEvent;
use Lemonfiber\Sdk\Events\SseParser;
use Lemonfiber\Sdk\Events\StreamLimits;
use Lemonfiber\Sdk\Exception\ConfigurationProblem;
use Lemonfiber\Sdk\Exception\IdUnsendable;
use Lemonfiber\Sdk\Exception\StreamLimitPassed;

it('reads one event', function (): void {
    $events = new SseParser()->feed("event: status\ndata: {\"a\":1}\n\n");

    expect($events)->toHaveCount(1)
        ->and($events[0]->kind)->toBe('status')
        ->and($events[0]->data)->toBe('{"a":1}')
        ->and($events[0]->id)->toBeNull();
});

it('holds a partial line until the rest arrives', function (): void {
    $parser = new SseParser();

    expect($parser->feed("event: sta"))->toBe([])
        ->and($parser->feed("tus\ndata: one\n"))->toBe([]);

    $events = $parser->feed("\n");

    expect($events)->toHaveCount(1)
        ->and($events[0]->kind)->toBe('status')
        ->and($events[0]->data)->toBe('one');
});

it('joins several data lines with a line break', function (): void {
    $events = new SseParser()->feed("data: one\ndata: two\n\n");

    expect($events[0]->data)->toBe("one\ntwo");
});

it('calls an event without a name a message', function (): void {
    $events = new SseParser()->feed("data: one\n\n");

    expect($events[0]->kind)->toBe('message');
});

it('remembers the last id it was given', function (): void {
    $parser = new SseParser();
    $events = $parser->feed("id: 42\ndata: one\n\n");

    expect($events[0]->id)->toBe('42')
        ->and($parser->lastEventId())->toBe('42');
});

it('starts from the id it was handed', function (): void {
    $parser = new SseParser('7');

    expect($parser->lastEventId())->toBe('7')
        ->and($parser->feed("data: one\n\n")[0]->id)->toBe('7');
});

it('keeps the last id across an event that carries none', function (): void {
    $parser = new SseParser();
    $parser->feed("id: 42\ndata: one\n\n");

    expect($parser->feed("data: two\n\n")[0]->id)->toBe('42');
});

it('ignores an id holding a null', function (): void {
    $parser = new SseParser();
    $parser->feed("id: 42\ndata: one\n\n");
    $parser->feed("id: bad\0id\ndata: two\n\n");

    expect($parser->lastEventId())->toBe('42');
});

it('ignores a comment', function (): void {
    expect(new SseParser()->feed(": a sign of life\n\n"))->toBe([]);
});

it('ignores a field it does not know', function (): void {
    $events = new SseParser()->feed("note: 3000\ndata: one\n\n");

    expect($events)->toHaveCount(1)
        ->and($events[0]->data)->toBe('one');
});

it('reads a field written with no value', function (): void {
    $events = new SseParser()->feed("data\ndata: one\n\n");

    expect($events[0]->data)->toBe("\none");
});

it('keeps a space that is not the one after the colon', function (): void {
    expect(new SseParser()->feed("data:  padded\n\n")[0]->data)->toBe(' padded');
});

it('reads a value written with no space after the colon', function (): void {
    expect(new SseParser()->feed("data:one\n\n")[0]->data)->toBe('one');
});

it('gives nothing for a blank line with no data behind it', function (): void {
    expect(new SseParser()->feed("event: status\n\n"))->toBe([]);
});

it('forgets a name that was never dispatched', function (): void {
    $parser = new SseParser();
    $parser->feed("event: status\n\n");

    expect($parser->feed("data: one\n\n")[0]->kind)->toBe('message');
});

it('reads lines however they end', function (string $chunk): void {
    $events = new SseParser()->feed($chunk);

    expect($events)->toHaveCount(1)
        ->and($events[0]->data)->toBe('one');
})->with([
    'line feed' => ["data: one\n\n"],
    'carriage return and line feed' => ["data: one\r\n\r\n"],
    'carriage return alone, with the stream continuing' => ["data: one\r\rdata: two\r"],
]);

it('treats a carriage return and line feed as one ending', function (): void {
    $events = new SseParser()->feed("data: one\r\ndata: two\r\n\r\n");

    expect($events)->toHaveCount(1)
        ->and($events[0]->data)->toBe("one\ntwo");
});

it('reads a field whose value is nothing at all', function (): void {
    $events = new SseParser()->feed("data:\n\n");

    expect($events)->toHaveCount(1)
        ->and($events[0]->data)->toBe('');
});

it('passes over a line feed the next arrival opens with after a carriage return', function (): void {
    $parser = new SseParser();

    expect($parser->feed("data: one\r"))->toBe([]);

    $events = $parser->feed("\n\r");

    expect($events)->toHaveCount(1)
        ->and($events[0]->data)->toBe('one');
});

it('ends a line at a carriage return that ends the arrival', function (): void {
    $events = new SseParser()->feed("data: one\r\r");

    expect($events)->toHaveCount(1)
        ->and($events[0]->data)->toBe('one');
});

it('reads several events out of one arrival', function (): void {
    $events = new SseParser()->feed("data: one\n\ndata: two\n\n");

    expect($events)->toHaveCount(2)
        ->and($events[0]->data)->toBe('one')
        ->and($events[1]->data)->toBe('two');
});

it('reads the reconnection time the stream asks for, and keeps it past one it cannot read', function (): void {
    $parser = new SseParser();

    expect($parser->retry())->toBeNull();

    $parser->feed("retry: 1500\n");

    expect($parser->retry())->toBe(1500);

    $parser->feed("retry: soon\nretry: 9007199254740992\n");

    expect($parser->retry())->toBe(1500);

    $parser->feed('retry: ' . SseParser::MOST_RETRY . "\n");

    expect($parser->retry())->toBe(SseParser::MOST_RETRY);
});

it('sets the last event id when a blank line ends the event, not before', function (): void {
    $parser = new SseParser();
    $parser->feed("id: 42\n");

    expect($parser->lastEventId())->toBeNull();

    $parser->feed("\n");

    expect($parser->lastEventId())->toBe('42');
});

it('clears the last event id the stream sets to nothing', function (): void {
    $parser = new SseParser('7');
    $events = $parser->feed("id\ndata: one\n\n");

    expect($events[0]->id)->toBeNull()
        ->and($parser->lastEventId())->toBeNull();
});

it('hands an event the id a header cannot carry, and keeps the one before it to resume from', function (): void {
    $parser = new SseParser('6');
    $events = $parser->feed("id: café\ndata: one\n\n");

    expect($events[0]->id)->toBe('café')
        ->and($parser->lastEventId())->toBe('6');
});

it('starts from the reconnection time it was handed', function (): void {
    expect(new SseParser('9', retry: 250)->retry())->toBe(250)
        ->and(new SseParser(retry: 0)->retry())->toBe(0)
        ->and(new SseParser(retry: SseParser::MOST_RETRY)->retry())->toBe(SseParser::MOST_RETRY);
});

it('refuses a reconnection time no stream can ask for', function (int $retry): void {
    expect(fn(): SseParser => new SseParser(retry: $retry))
        ->toThrow(ConfigurationProblem::class, sprintf('Live updates take a wait before reconnecting of 0 to %d milliseconds. %d was given.', SseParser::MOST_RETRY, $retry));
})->with([
    'below zero' => [-1],
    'past the longest' => [SseParser::MOST_RETRY + 1],
]);

it('refuses to resume from an id a header cannot carry', function (string $id): void {
    expect(fn(): SseParser => new SseParser($id))->toThrow(function (IdUnsendable $refused) use ($id): void {
        expect($refused->kind)->toBe('id_unsendable')
            ->and($refused->kind)->toBe(IdUnsendable::KIND)
            ->and($refused->getMessage())->toContain('cannot be sent back in a Last-Event-ID header')
            ->and($refused->getMessage())->not->toContain($id);
    });
})->with([
    'a space at the end' => ['7 '],
    'a space at the start' => [' 7'],
    'a tab at the end' => ["7\t"],
    'past ascii' => ['café'],
    'a line feed' => ["a\nb"],
    'a carriage return' => ["a\rb"],
    'nul' => ["a\0b"],
    'a control character' => ["a\x01b"],
    'delete' => ["a\x7F"],
]);

it('resumes from an id a header carries, spaces and tabs between included', function (string $id): void {
    expect(new SseParser($id)->lastEventId())->toBe($id);
})->with([
    'one character' => ['7'],
    'printable ascii' => ['!~'],
    'a space between' => ['7 8'],
    'a tab between' => ["7\t8"],
]);

it('reads the next connection with the same limits, from the id and time this one ends on', function (): void {
    $parser = new SseParser(null, new StreamLimits(line: 12));
    $parser->feed("id: 5\nretry: 40\ndata: one\n\ndata: unfin");

    $next = $parser->reconnecting();
    $events = $next->feed("data: two\n\n");

    expect($next->lastEventId())->toBe('5')
        ->and($next->retry())->toBe(40)
        ->and($events)->toHaveCount(1)
        ->and($events[0]->data)->toBe('two')
        ->and($events[0]->id)->toBe('5')
        ->and(fn(): array => $next->feed("data: 1234567\n"))->toThrow(StreamLimitPassed::class);
});

it('reads a stream within its own limits by default', function (): void {
    $limits = new StreamLimits();

    expect($limits->line)->toBe(16 * 1024 * 1024)
        ->and($limits->event)->toBe(16 * 1024 * 1024)
        ->and($limits->held)->toBe(32 * 1024 * 1024)
        ->and(StreamLimits::SIXTEEN_MIB)->toBe(16_777_216)
        ->and(StreamLimits::THIRTY_TWO_MIB)->toBe(33_554_432);
});

it('refuses a limit below zero, naming it', function (string $limit): void {
    expect(fn(): StreamLimits => new StreamLimits(...[$limit => -1]))
        ->toThrow(ConfigurationProblem::class, sprintf('Live updates take a %s limit of 0 or more bytes. -1 was given.', $limit));
})->with(['line', 'event', 'held']);

it('takes a limit of zero', function (): void {
    expect(new StreamLimits(0, 0, 0)->held)->toBe(0);
});

it('refuses a stream past a limit, after the events the same arrival finished', function (): void {
    $parser = new SseParser(null, new StreamLimits(line: 10));

    expect(fn(): array => $parser->feed("data: one\n\ndata: two\n\ndata: 12345\n\n"))
        ->toThrow(function (StreamLimitPassed $refused): void {
            expect($refused->kind)->toBe(StreamLimitPassed::LINE_TOO_LONG)
                ->and($refused->limit)->toBe(10)
                ->and(array_map(static fn(ServerEvent $event): string => $event->data, $refused->completed))->toBe(['one', 'two']);
        })
        ->and(fn(): array => $parser->feed("data: three\n\n"))
        ->toThrow(function (StreamLimitPassed $again): void {
            expect($again->kind)->toBe(StreamLimitPassed::LINE_TOO_LONG)
                ->and($again->completed)->toBe([]);
        });
});

it('reads nothing more of what it held once a limit is passed', function (): void {
    $parser = new SseParser(null, new StreamLimits(line: 100, event: 4));

    expect(fn(): array => $parser->feed("event: x\ndata: 12345\n"))->toThrow(StreamLimitPassed::class);

    $refused = null;

    try {
        $parser->feed("\n");
    } catch (StreamLimitPassed $caught) {
        $refused = $caught;
    }

    expect($refused?->kind)->toBe(StreamLimitPassed::EVENT_TOO_LARGE)
        ->and($refused?->completed)->toBe([]);
});

it('says which limit was passed and how many bytes it holds', function (string $named, int $limit, string $kind, string $said): void {
    $refused = match ($named) {
        'line' => StreamLimitPassed::lineTooLong($limit),
        'event' => StreamLimitPassed::eventTooLarge($limit),
        default => StreamLimitPassed::heldTooMuch($limit),
    };

    expect($refused->kind)->toBe($kind)
        ->and($refused->limit)->toBe($limit)
        ->and($refused->getMessage())->toBe($said)
        ->and($refused->completed)->toBe([]);
})->with([
    'a line' => ['line', 10, 'line_too_long', 'Live updates carried a line longer than 10 bytes, the most this client reads in one line, so nothing after it was read.'],
    'an event' => ['event', 1, 'event_too_large', 'Live updates carried an event larger than 1 byte, the most this client reads in one event, so nothing after it was read.'],
    'what is held' => ['held', 0, 'held_too_much', 'Live updates asked this client to hold more than 0 bytes at once, the most it holds, so nothing after that was read.'],
    'two bytes held' => ['held', 2, 'held_too_much', 'Live updates asked this client to hold more than 2 bytes at once, the most it holds, so nothing after that was read.'],
]);

it('keeps the refusal it was given when handed the events before it', function (): void {
    $event = new ServerEvent('message', 'one');
    $refused = StreamLimitPassed::heldTooMuch(3)->after([$event]);

    expect($refused->kind)->toBe('held_too_much')
        ->and($refused->limit)->toBe(3)
        ->and($refused->getMessage())->toContain('more than 3 bytes')
        ->and($refused->completed)->toBe([$event]);
});

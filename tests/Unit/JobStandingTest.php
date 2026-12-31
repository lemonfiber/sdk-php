<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\JobStanding;
use Lemonfiber\Sdk\Tests\Support\VendoredDefinition;
use Lemonfiber\Sdk\UnrecognisedWord;

const A_NAME = 'k3n9v2xq';

/**
 * The answer work still going arrives as.
 *
 * @return Envelope<mixed>
 */
function namedWork(): Envelope
{
    return new Envelope(Api::VERSION, 'job', ['job' => A_NAME, 'action' => 'repair']);
}

/**
 * The answer work that ended before it finished arrives as, for this reason.
 *
 * @return Envelope<mixed>
 */
function endedWork(string $why): Envelope
{
    return new Envelope(Api::VERSION, 'ended', ['job' => A_NAME, 'action' => 'repair', 'ended' => $why]);
}

/**
 * The answer finished work arrives as, which is the command's own envelope.
 *
 * @return Envelope<mixed>
 */
function whatItCameTo(): Envelope
{
    return new Envelope(Api::VERSION, 'repair', ['acted' => false, 'offered' => []]);
}

/**
 * Which of the three a standing is, as a word a test can compare.
 */
function wordFor(JobStanding $standing): string
{
    return $standing->answering(
        static fn(): string => 'still going',
        static fn(Envelope $outcome): string => 'finished as ' . $outcome->kind,
        static fn(string|UnrecognisedWord $why): string => 'ended: ' . reasonShown($why),
    );
}

it('reads work still going from the status it is still going under', function (): void {
    expect(wordFor(JobStanding::of(A_NAME, 202, namedWork())))->toBe('still going');
});

it('reads work that ended apart from work still going, and says why it ended', function (string $why): void {
    expect(wordFor(JobStanding::of(A_NAME, 200, endedWork($why))))->toBe('ended: ' . $why);
})->with(['released', 'let-go', 'quiet']);

it('refuses a name answered at any status but the one work still going is answered at', function (int $status): void {
    expect(static fn(): JobStanding => JobStanding::of(A_NAME, $status, namedWork()))
        ->toThrow(UnreadableResponse::class, 'named the work at ' . $status);
})->with([200, 201, 203]);

it('hands the ended arm a reason it was not generated with as unrecognised, exactly as it arrived', function (string $why): void {
    $handed = JobStanding::of(A_NAME, 200, endedWork($why))->answering(
        static fn(): null => null,
        static fn(): null => null,
        static fn(string|UnrecognisedWord $ending): string|UnrecognisedWord => $ending,
    );

    expect($handed)->toEqual(new UnrecognisedWord($why))
        ->and(wordFor(JobStanding::of(A_NAME, 200, endedWork($why))))->toBe('ended: a word it has none for, ' . $why);
})->with(['stopped', 'Released', ' released', 'let go', '', 'ausgelaufen ✓']);

it('hands the ended arm a listed reason as the listed word itself', function (string $why): void {
    $handed = JobStanding::of(A_NAME, 200, endedWork($why))->answering(
        static fn(): null => null,
        static fn(): null => null,
        static fn(string|UnrecognisedWord $ending): string|UnrecognisedWord => $ending,
    );

    expect($handed)->toBe($why);
})->with(['released', 'let-go', 'quiet']);

it('refuses work that ended and does not say why in a word', function (mixed $data): void {
    expect(static fn(): JobStanding => JobStanding::of(A_NAME, 200, new Envelope(Api::VERSION, 'ended', $data)))
        ->toThrow(UnreadableResponse::class, 'ended and not why');
})->with([
    'no reason' => [['job' => A_NAME, 'action' => 'repair']],
    'a reason that is not a word' => [['job' => A_NAME, 'action' => 'repair', 'ended' => 1]],
    'a reason that is null' => [['job' => A_NAME, 'action' => 'repair', 'ended' => null]],
    'no payload' => ['ended'],
]);

it('reads finished work apart from work that ended, on the same status', function (): void {
    expect(wordFor(JobStanding::of(A_NAME, 200, whatItCameTo())))->toBe('finished as repair');
});

it('hands the finished arm what the work came to', function (): void {
    $came = JobStanding::of(A_NAME, 200, whatItCameTo())->answering(
        static fn(): Envelope => whatItCameTo(),
        static fn(Envelope $outcome): Envelope => $outcome,
        static fn(): Envelope => endedWork('released'),
    );

    expect($came->kind)->toBe('repair')
        ->and($came->data)->toBe(['acted' => false, 'offered' => []]);
});

it('carries the name the work goes by, whichever standing it is in', function (): void {
    expect(JobStanding::of(A_NAME, 202, namedWork())->job)->toBe(A_NAME)
        ->and(JobStanding::of(A_NAME, 200, endedWork('released'))->job)->toBe(A_NAME)
        ->and(JobStanding::of(A_NAME, 200, whatItCameTo())->job)->toBe(A_NAME);
});

it('hands on every field the contract gives work that is going and work that ended', function (): void {
    $going = JobStanding::of(A_NAME, 202, new Envelope(Api::VERSION, 'job', ['job' => A_NAME, 'action' => 'repair']));
    $ended = JobStanding::of(A_NAME, 200, new Envelope(Api::VERSION, 'ended', ['job' => A_NAME, 'action' => 'repair', 'ended' => 'quiet']));

    expect(VendoredDefinition::fields('job', 'Started'))->toEqualCanonicalizing(['action', 'job'])
        ->and(VendoredDefinition::fields('ended', 'Ended'))->toEqualCanonicalizing(['action', 'ended', 'job'])
        ->and([$going->job, $going->action])->toBe([A_NAME, 'repair'])
        ->and([$ended->job, $ended->action, wordFor($ended)])->toBe([A_NAME, 'repair', 'ended: quiet']);
});

it('names no action where the payload names none in text, and none for work that finished', function (): void {
    expect(JobStanding::of(A_NAME, 202, new Envelope(Api::VERSION, 'job', ['job' => A_NAME, 'action' => 7]))->action)->toBeNull()
        ->and(JobStanding::of(A_NAME, 202, new Envelope(Api::VERSION, 'job', null))->action)->toBeNull()
        ->and(JobStanding::of(A_NAME, 200, whatItCameTo())->action)->toBeNull();
});

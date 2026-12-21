<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Concealed;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\EnvelopeReader;
use Lemonfiber\Sdk\Exception\Problem;
use Lemonfiber\Sdk\Tests\Support\Printing;

const A_VALUE_NOBODY_SEES = 'a-value-that-opens-a-session';

it('hands back the value it holds, whatever the value is', function (mixed $value): void {
    expect(Concealed::of($value)->reveal())->toBe($value);
})->with([
    'text' => [A_VALUE_NOBODY_SEES],
    'a list' => [['name=value']],
    'nothing' => [null],
]);

it('says it is hidden where it is dumped', function (): void {
    expect(Concealed::of(A_VALUE_NOBODY_SEES)->__debugInfo())->toBe(['value' => '(hidden)']);
});

it('keeps the value out of every way it is printed, and out of anything serialised', function (mixed $holding): void {
    foreach (Printing::everyWay($holding) as $how => $printed) {
        expect($printed)->not->toBe('', $how)
            ->and($printed)->not->toContain(A_VALUE_NOBODY_SEES, $how);
    }

    expect(static fn(): string => serialize($holding))->toThrow(Exception::class);
})->with([
    'the value' => [Concealed::of(A_VALUE_NOBODY_SEES)],
    'a list of values' => [Concealed::of([A_VALUE_NOBODY_SEES])],
    'a payload holding it' => [['token' => Concealed::of(A_VALUE_NOBODY_SEES), 'until' => 1789380000]],
    'an envelope read' => [new EnvelopeReader(secrets: ['admission' => ['fields' => ['token' => true]]])
        ->read('{"api_version":1,"kind":"admission","data":{"token":"' . A_VALUE_NOBODY_SEES . '","until":1789380000}}')],
]);

it('keeps the value out of the trace of an answer that is not read', function (string $body): void {
    $read = Printing::thrownBy(static fn(): Envelope => new EnvelopeReader()->read($body));
    $each = Printing::thrownBy(static fn(): array => new EnvelopeReader()->readEach($body));

    foreach ([$read, $each] as $unread) {
        expect($unread)->toBeInstanceOf(Problem::class)
            ->and($unread->getMessage())->not->toContain(A_VALUE_NOBODY_SEES)
            ->and(Printing::framesOf($unread))->not->toContain(A_VALUE_NOBODY_SEES);
    }
})->with([
    'another version' => ['{"api_version":9,"kind":"admission","data":{"token":"' . A_VALUE_NOBODY_SEES . '"}}'],
    'no JSON' => ['{"token":"' . A_VALUE_NOBODY_SEES . '"'],
]);

it('conceals a value once, and nothing where there is none', function (): void {
    $held = Concealed::of(A_VALUE_NOBODY_SEES);

    expect(Concealed::hiding(A_VALUE_NOBODY_SEES)->reveal())->toBe(A_VALUE_NOBODY_SEES)
        ->and(Concealed::hiding($held))->toBe($held)
        ->and(Concealed::hiding(null))->toBeNull();
});

it('hands back a value whether it arrived concealed or as itself', function (): void {
    expect(Concealed::revealed(Concealed::of(A_VALUE_NOBODY_SEES)))->toBe(A_VALUE_NOBODY_SEES)
        ->and(Concealed::revealed(A_VALUE_NOBODY_SEES))->toBe(A_VALUE_NOBODY_SEES)
        ->and(Concealed::revealed(null))->toBeNull();
});

<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Envelope\EnvelopeReader;
use Lemonfiber\Sdk\Tests\Support\ClosedSetWords;

it('finds enough closed sets in the contract\'s examples to speak for the rest', function (): void {
    $words = new ClosedSetWords();
    $sets = [];

    foreach (ClosedSetWords::kinds() as $kind) {
        foreach ($words->placesIn($kind) as $place) {
            $sets[$place['of']] = true;
        }
    }

    expect(count($sets))->toBeGreaterThanOrEqual(100);
});

it('hands on a word the contract does not name as it came, with everything beside it', function (string $kind): void {
    $answer = ClosedSetWords::example($kind);
    $read = [];
    $sent = [];

    foreach (new ClosedSetWords()->placesIn($kind) as $place) {
        $newer = ClosedSetWords::renamed($answer['data'], $place['path'], $place['isKey']);
        $envelope = new EnvelopeReader()->read(json_encode([...$answer, 'data' => $newer], JSON_THROW_ON_ERROR));

        $sent[] = $newer;
        $read[] = ClosedSetWords::revealed($envelope->data);
    }

    expect($read)->toBe($sent)
        ->and($sent)->not->toContain($answer['data']);
})->with(ClosedSetWords::kinds());

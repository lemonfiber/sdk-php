<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Refusal;
use Lemonfiber\Sdk\Remedy;
use Lemonfiber\Sdk\Tests\Support\VendoredDefinition;

/**
 * A problem document as lemonfiber writes one, changed where a case says.
 *
 * @param  array<string, mixed>  $changed
 * @return array<string, mixed>
 */
function aProblemDocument(array $changed = []): array
{
    return [
        'code' => 'bundle.leak',
        'severity' => 'critical',
        'state' => 'guided',
        'summary' => 'The bundle still held something that reads as a credential',
        'meaning' => 'Nothing has been written.',
        'remedies' => [
            ['action' => 'Report which file this names'],
            ['action' => 'Send a diagnostic bundle', 'detail' => 'lemonfiber support'],
        ],
        'detail' => 'services.txt line 3 — nothing was written',
        'retry_after' => 30,
        ...$changed,
    ];
}

/**
 * The remedies of a refusal, each as its action and its detail.
 *
 * @return list<array{string, ?string}>
 */
function whatARefusalSaysToDo(Refusal $refusal): array
{
    return array_map(static fn(Remedy $remedy): array => [$remedy->action(), $remedy->detail()], $refusal->remedies());
}

it('reads every field of the problem document', function (): void {
    $refusal = Refusal::from(aProblemDocument());

    expect($refusal?->code())->toBe('bundle.leak')
        ->and($refusal?->severity())->toBe('critical')
        ->and($refusal?->state())->toBe('guided')
        ->and($refusal?->summary())->toBe('The bundle still held something that reads as a credential')
        ->and($refusal?->meaning())->toBe('Nothing has been written.')
        ->and($refusal?->detail())->toBe('services.txt line 3 — nothing was written')
        ->and($refusal?->cause())->toBeNull()
        ->and($refusal?->retryAfter())->toBe(30)
        ->and(match (true) {
            $refusal instanceof Refusal => whatARefusalSaysToDo($refusal),
            default => [],
        })->toBe([
            ['Report which file this names', null],
            ['Send a diagnostic bundle', 'lemonfiber support'],
        ]);
});

it('leaves absent what lemonfiber left out, given as null or not given at all', function (array $document): void {
    $refusal = Refusal::from($document);

    expect($refusal)->toBeInstanceOf(Refusal::class)
        ->and($refusal?->detail())->toBeNull()
        ->and($refusal?->cause())->toBeNull()
        ->and($refusal?->retryAfter())->toBeNull();
})->with([
    'null' => [aProblemDocument(['detail' => null, 'cause' => null, 'retry_after' => null])],
    'not given' => [array_diff_key(aProblemDocument(), ['detail' => true, 'retry_after' => true])],
]);

it('reads the problem beneath this one, as a problem of its own', function (): void {
    $refusal = Refusal::from(aProblemDocument(['cause' => aProblemDocument([
        'code' => 'disk.full',
        'detail' => null,
        'remedies' => [],
    ])]));

    expect($refusal?->cause()?->code())->toBe('disk.full')
        ->and($refusal?->cause()?->detail())->toBeNull()
        ->and($refusal?->cause()?->remedies())->toBe([])
        ->and($refusal?->cause()?->cause())->toBeNull();
});

it('reads nothing from a document the contract does not describe', function (mixed $document): void {
    expect(Refusal::from($document))->toBeNull();
})->with([
    'not a table' => ['a sentence'],
    'no code' => [array_diff_key(aProblemDocument(), ['code' => true])],
    'a severity that is not text' => [aProblemDocument(['severity' => 3])],
    'no state' => [array_diff_key(aProblemDocument(), ['state' => true])],
    'no summary' => [array_diff_key(aProblemDocument(), ['summary' => true])],
    'no meaning' => [array_diff_key(aProblemDocument(), ['meaning' => true])],
    'no remedies' => [array_diff_key(aProblemDocument(), ['remedies' => true])],
    'remedies that are not a list' => [aProblemDocument(['remedies' => ['first' => ['action' => 'Wait']]])],
    'a remedy that is not a table' => [aProblemDocument(['remedies' => ['Wait']])],
    'a remedy with no action' => [aProblemDocument(['remedies' => [['detail' => 'soon']]])],
    'a remedy whose detail is not text' => [aProblemDocument(['remedies' => [['action' => 'Wait', 'detail' => 5]]])],
    'a detail that is not text' => [aProblemDocument(['detail' => ['services.txt']])],
    'a wait that is not a count' => [aProblemDocument(['retry_after' => '30'])],
    'a wait below nothing' => [aProblemDocument(['retry_after' => -1])],
    'a cause that is not a problem' => [aProblemDocument(['cause' => 'the disk'])],
    'a cause missing its code' => [aProblemDocument(['cause' => array_diff_key(aProblemDocument(), ['code' => true])])],
]);

it('reads a wait of nothing as no wait left, not as none named', function (): void {
    expect(Refusal::from(aProblemDocument(['retry_after' => 0]))?->retryAfter())->toBe(0);
});

it('hands on every step of a run that stopped part-way, a word it was not generated with among them', function (): void {
    $steps = [
        ['came' => 'answered', 'landed' => true, 'recipe' => 'welcome', 'step' => 'send'],
        ['came' => 'mislaid', 'landed' => false, 'recipe' => 'welcome', 'step' => 'ask'],
    ];

    expect(Refusal::from(aProblemDocument(['steps' => $steps]))?->steps())->toBe($steps)
        ->and(VendoredDefinition::fields('error', 'ProblemStep'))->toEqualCanonicalizing(array_keys($steps[0]))
        ->and(Refusal::from(aProblemDocument())?->steps())->toBe([]);
});

it('reads no refusal from steps the contract does not describe', function (mixed $steps): void {
    expect(Refusal::from(aProblemDocument(['steps' => $steps])))->toBeNull();
})->with([
    'not a list' => [['send' => []]],
    'not a table' => ['send'],
    'a step that is not a table' => [['send']],
    'a step that does not say whether it landed' => [[['came' => 'answered', 'recipe' => 'welcome', 'step' => 'send']]],
    'a step without a name' => [[['came' => 'answered', 'landed' => true, 'recipe' => 'welcome']]],
]);

it('has a method for every field the contract gives a problem', function (): void {
    $fields = VendoredDefinition::fields('error', 'Problem');

    expect($fields)->not->toBe([]);

    foreach ($fields as $field) {
        expect(method_exists(Refusal::class, lcfirst(str_replace('_', '', ucwords((string) $field, '_')))))->toBeTrue((string) $field);
    }
});

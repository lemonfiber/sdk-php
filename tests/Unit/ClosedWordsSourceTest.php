<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Scripts\ClosedWordsSource;
use Lemonfiber\Sdk\Scripts\SchemaTypes;
use Lemonfiber\Sdk\Scripts\ShapePlan;

/**
 * The plan over one kind carrying `$defs`, each of which its payload reaches.
 *
 * @param  array<string, array<mixed, mixed>>  $defs
 */
function planReaching(array $defs): ShapePlan
{
    return new ShapePlan(['WordEnvelope' => [
        '$defs' => $defs,
        'properties' => ['data' => ['properties' => array_map(static fn(string $name): array => ['$ref' => '#/$defs/' . $name], array_combine(array_keys($defs), array_keys($defs)))]],
    ]], []);
}

it('reads the words of a closed set of strings, written either way the contract writes one', function (array $schema): void {
    expect(ClosedWordsSource::wordsOf($schema))->toBe(['released', "let-go's"]);
})->with([
    'an enum' => [['type' => 'string', 'enum' => ['released', "let-go's"]]],
    'a oneOf of consts' => [['oneOf' => [['type' => 'string', 'const' => 'released', 'description' => 'Its name was released.'], ['const' => "let-go's"]]]],
    'an anyOf of consts' => [['anyOf' => [['const' => 'released'], ['const' => "let-go's"]]]],
]);

it('reads no closed set where one is not a set of strings', function (array $schema): void {
    expect(ClosedWordsSource::wordsOf($schema))->toBeNull();
})->with([
    'a string' => [['type' => 'string']],
    'an empty enum' => [['enum' => []]],
    'an enum holding a number' => [['enum' => ['released', 1]]],
    'an enum holding null' => [['enum' => ['released', null]]],
    'a branch that is a shape' => [['oneOf' => [['const' => 'released'], ['type' => 'object']]]],
    'a branch that is not a schema' => [['oneOf' => [['const' => 'released'], 'quiet']]],
    'a const of null' => [['oneOf' => [['const' => 'released'], ['const' => null]]]],
]);

it('writes each closed set the plan names under its alias, and nothing for any other definition', function (): void {
    $plan = planReaching([
        'JobEnding' => ['oneOf' => [['const' => 'released'], ['const' => "let-go's"]]],
        'Name' => ['type' => 'string'],
        'State' => ['enum' => ['on', 'off']],
    ]);

    $written = new ClosedWordsSource(new SchemaTypes($plan))->written($plan->everyNamed());

    expect($written)->toContain("public const array LISTED = [\n        'JobEnding' => ['released', 'let-go\\'s'],\n        'State' => ['on', 'off'],\n    ];")
        ->and($written)->not->toContain("'Name'");
});

it('writes an empty list where the plan names no closed set', function (): void {
    $plan = planReaching(['Name' => ['type' => 'string']]);

    expect(new ClosedWordsSource(new SchemaTypes($plan))->written($plan->everyNamed()))->toContain('public const array LISTED = [];');
});

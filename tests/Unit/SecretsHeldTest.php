<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Scripts\SecretMark;
use Lemonfiber\Sdk\Scripts\SecretsHeld;

/**
 * An object of text fields, those in `$marked` marked secret and those in `$plain` not.
 *
 * @param  list<string>  $marked
 * @param  list<string>  $plain
 * @return array<string, mixed>
 */
function anObjectMarking(array $marked, array $plain = []): array
{
    return ['type' => 'object', 'properties' => [
        ...array_fill_keys($marked, ['type' => 'string', SecretMark::KEYWORD => true]),
        ...array_fill_keys($plain, ['type' => 'string']),
    ]];
}

it('says where a payload holds each marked value', function (array $payload, array $tree): void {
    $defs = ['Account' => anObjectMarking(['pass'], ['user']), 'Word' => ['type' => 'string'], 'Node' => ['properties' => ['next' => ['$ref' => '#/$defs/Node']]]];

    expect(new SecretsHeld('word', $defs)->in($payload))->toBe($tree);
})->with([
    'none' => [anObjectMarking([], ['user']), []],
    'none round a cycle' => [['$ref' => '#/$defs/Node'], []],
    'none in a definition it does not carry' => [['$ref' => '#/$defs/Gone'], []],
    'its own' => [anObjectMarking(['pass'], ['user']), ['fields' => ['pass' => true]]],
    'a definition\'s' => [['$ref' => '#/$defs/Account'], ['fields' => ['pass' => true]]],
    'a property\'s' => [['properties' => ['a' => ['$ref' => '#/$defs/Account'], 'b' => ['$ref' => '#/$defs/Word']]], ['fields' => ['a' => ['fields' => ['pass' => true]]]]],
    'every item\'s' => [['items' => ['$ref' => '#/$defs/Account']], ['each' => ['fields' => ['pass' => true]]]],
    'every value\'s' => [['additionalProperties' => ['$ref' => '#/$defs/Account']], ['each' => ['fields' => ['pass' => true]]]],
    'one of several items\'' => [['prefixItems' => [['type' => 'string'], ['$ref' => '#/$defs/Account']]], ['each' => ['fields' => ['pass' => true]]]],
    'each of several shapes\'' => [['oneOf' => [anObjectMarking(['a'], ['of']), anObjectMarking(['b'], ['of'])]], ['fields' => ['a' => true, 'b' => true]]],
    'one shape\'s, and what it holds beside it' => [['anyOf' => [['type' => 'null'], anObjectMarking(['a'])], ...anObjectMarking(['b'])], ['fields' => ['b' => true, 'a' => true]]],
    'one marked in each shape holding it' => [['oneOf' => [anObjectMarking(['a']), anObjectMarking(['a'])]], ['fields' => ['a' => true]]],
    'one further in, in each of several shapes' => [
        ['oneOf' => [['properties' => ['in' => anObjectMarking(['a'])]], ['properties' => ['in' => anObjectMarking(['b'])]]]],
        ['fields' => ['in' => ['fields' => ['a' => true, 'b' => true]]]],
    ],
]);

it('refuses a payload whose marks one tree cannot say, naming the kind and where', function (array $payload, string $what): void {
    $defs = ['Node' => ['properties' => ['pass' => ['type' => 'string', SecretMark::KEYWORD => true], 'next' => ['$ref' => '#/$defs/Node']]]];

    expect(fn(): array => new SecretsHeld('word', $defs)->in($payload))->toThrow(UnexpectedValueException::class, 'The kind `word` ' . $what . '.');
})->with([
    'under a cycle' => [['$ref' => '#/$defs/Node'], 'marks a value secret under `Node`, which refers back to itself'],
    'marked in one shape only' => [['oneOf' => [anObjectMarking(['a']), anObjectMarking([], ['a'])]], 'marks `a` secret in one shape of a value and not in another'],
    'marked in a later shape only' => [['oneOf' => [anObjectMarking([], ['a']), anObjectMarking(['a'])]], 'marks `a` secret in one shape of a value and not in another'],
    'inside a marked value' => [['properties' => ['account' => [...anObjectMarking(['pass']), SecretMark::KEYWORD => true]]], 'marks `account` secret and marks a value inside it too'],
    'among values beside named fields' => [[...anObjectMarking([], ['user']), 'additionalProperties' => anObjectMarking(['pass'])], 'marks a value secret among those it holds beside named fields'],
]);

it('says it for each kind holding one, by kind', function (): void {
    expect(SecretsHeld::inEach([
        'admission' => ['properties' => ['data' => ['$ref' => '#/$defs/Account']], '$defs' => ['Account' => anObjectMarking(['pass'])]],
        'status' => ['properties' => ['data' => anObjectMarking([], ['health'])]],
        'bare' => [],
        'no schema' => 'text',
    ]))->toBe(['admission' => ['fields' => ['pass' => true]]]);
});

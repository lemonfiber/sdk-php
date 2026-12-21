<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Scripts\SecretMark;

/**
 * A kind whose payload is `$payload`, carrying `$defs`.
 *
 * @param  array<string, mixed>  $payload
 * @param  array<string, mixed>  $defs
 * @return array<string, mixed>
 */
function aKindHolding(array $payload, array $defs = []): array
{
    return ['word' => ['$defs' => $defs, 'properties' => ['kind' => ['type' => 'string'], 'data' => $payload]]];
}

/**
 * A schema of text marked as `$mark`.
 *
 * @return array<string, mixed>
 */
function markedAs(mixed $mark): array
{
    return ['type' => 'string', SecretMark::KEYWORD => $mark];
}

it('honours the mark on a property of an object, at any depth of a payload', function (array $payload, array $defs): void {
    /** @var array<string, mixed> $payload */
    /** @var array<string, mixed> $defs */
    expect(new SecretMark()->refusedInKinds(aKindHolding($payload, $defs)))->toBe([]);
})->with([
    'its own property' => [['properties' => ['pass' => markedAs(true)]], []],
    'a property of a definition' => [['$ref' => '#/$defs/Account'], ['Account' => ['properties' => ['pass' => markedAs(true)]]]],
    'a property beside a reference' => [['properties' => ['pass' => ['$ref' => '#/$defs/Pass', SecretMark::KEYWORD => true]]], ['Pass' => ['type' => 'string']]],
    'a property of a property' => [['properties' => ['account' => ['properties' => ['pass' => markedAs(true)]]]], []],
    'a property of an item' => [['items' => ['properties' => ['pass' => markedAs(true)]]], []],
    'a property of one of several items' => [['prefixItems' => [['properties' => ['pass' => markedAs(true)]]]], []],
    'a property of a value of a map' => [['additionalProperties' => ['properties' => ['pass' => markedAs(true)]]], []],
    'a property of one of several shapes' => [['oneOf' => [['properties' => ['pass' => markedAs(true)]]], 'anyOf' => [['properties' => ['pass' => markedAs(true)]]]], []],
    'a property named as a keyword is' => [['properties' => ['default' => markedAs(true), 'items' => markedAs(true)]], []],
    'a mark of false wherever it is' => [['items' => markedAs(false), SecretMark::KEYWORD => false], ['Pass' => markedAs(false)]],
    'the keyword inside a value' => [['properties' => ['pass' => ['default' => markedAs('text'), 'enum' => [markedAs(1)]]]], []],
]);

it('refuses the mark anywhere else, naming where', function (array $payload, array $defs, string $where): void {
    /** @var array<string, mixed> $payload */
    /** @var array<string, mixed> $defs */
    expect(new SecretMark()->refusedInKinds(aKindHolding($payload, $defs)))->toBe([$where]);
})->with([
    'the payload' => [markedAs(true), [], 'word/properties/data (no property of an object)'],
    'a definition' => [[], ['Pass' => markedAs(true)], 'word/$defs/Pass (no property of an object)'],
    'every item' => [['properties' => ['names' => ['items' => markedAs(true)]]], [], 'word/properties/data/properties/names/items (no property of an object)'],
    'one of several items' => [['prefixItems' => [[], markedAs(true)]], [], 'word/properties/data/prefixItems/1 (no property of an object)'],
    'every value of a map' => [['additionalProperties' => markedAs(true)], [], 'word/properties/data/additionalProperties (no property of an object)'],
    'one of several shapes' => [['properties' => ['either' => ['anyOf' => [[], markedAs(true)]]]], [], 'word/properties/data/properties/either/anyOf/1 (no property of an object)'],
    'under a keyword this reads nothing of' => [['not' => markedAs(true)], [], 'word/properties/data/not (no property of an object)'],
]);

it('refuses a mark that is no boolean, wherever it is', function (mixed $mark, string $written): void {
    expect(new SecretMark()->refusedInKinds(aKindHolding(['properties' => ['pass' => markedAs($mark)], 'items' => markedAs($mark)])))->toBe([
        sprintf('word/properties/data/properties/pass (%s, neither true nor false)', $written),
        sprintf('word/properties/data/items (%s, neither true nor false)', $written),
    ])->and(new SecretMark()->refusedInArgument(markedAs($mark), 'word'))->toBe([sprintf('word (%s, neither true nor false)', $written)]);
})->with([
    'text' => ['true', '"true"'],
    'a number' => [1, '1'],
    'null' => [null, 'null'],
    'an object' => [['of' => true], '{"of":true}'],
]);

it('refuses a mark an envelope holds outside its payload, one it reaches through a definition included', function (array $kind, array $refused): void {
    expect(new SecretMark()->refusedInKinds(['word' => $kind]))->toBe($refused);
})->with([
    'on the envelope' => [[SecretMark::KEYWORD => true], ['word (outside its payload)']],
    'on a property of it' => [['properties' => ['host' => markedAs(true)]], ['word (outside its payload)']],
    'through a definition' => [
        ['properties' => ['host' => ['$ref' => '#/$defs/Host']], '$defs' => ['Host' => ['properties' => ['pass' => markedAs(true)]]]],
        ['word (outside its payload)'],
    ],
    'that is no boolean' => [['properties' => ['host' => markedAs(1)]], ['word/properties/host (1, neither true nor false)']],
    'through no mark at all, round a cycle' => [['properties' => ['host' => ['$ref' => '#/$defs/Host']], '$defs' => ['Host' => ['properties' => ['next' => ['$ref' => '#/$defs/Host']]]]], []],
]);

it('honours the mark on an argument as a whole, and refuses it inside one', function (): void {
    $mark = new SecretMark();

    expect($mark->refusedInArgument(markedAs(true), 'word'))->toBe([])
        ->and($mark->refusedInArgument(['items' => markedAs(true)], 'word'))->toBe(['word (inside an argument)'])
        ->and($mark->refusedInArgument(['items' => ['properties' => ['pass' => markedAs(true)]]], 'word'))->toBe(['word (inside an argument)'])
        ->and($mark->refusedInArgument(['anyOf' => [markedAs('yes')]], 'word'))->toBe(['word/anyOf/0 ("yes", neither true nor false)']);
});

it('takes every mark out of a schema and leaves the rest', function (): void {
    expect(new SecretMark()->without([...markedAs(true), 'items' => markedAs(false)]))->toBe(['type' => 'string', 'items' => ['type' => 'string']]);
});

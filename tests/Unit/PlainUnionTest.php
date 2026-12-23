<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Scripts\PlainUnion;

const TEXT_OR_A_NUMBER = ['string' => ['type' => 'string'], 'integer' => ['type' => 'integer']];

it('reads one of several plain types, each with its own schema, and whether null is among them', function (array $schema, array $branches, bool $nullable): void {
    expect(new PlainUnion()->read($schema))->toBe(['branches' => $branches, 'nullable' => $nullable]);
})->with([
    'a list of types' => [['type' => ['string', 'integer']], TEXT_OR_A_NUMBER, false],
    'a list of types with null' => [['type' => ['string', 'null', 'integer'], 'default' => 'a'], TEXT_OR_A_NUMBER, true],
    'a list of types beside a bound' => [['type' => ['string', 'integer'], 'minimum' => 0], ['string' => ['type' => 'string', 'minimum' => 0], 'integer' => ['type' => 'integer', 'minimum' => 0]], false],
    'any of several' => [['anyOf' => array_values(TEXT_OR_A_NUMBER), 'default' => 1, 'description' => 'd', 'title' => 't'], TEXT_OR_A_NUMBER, false],
    'one of several' => [['oneOf' => [...array_values(TEXT_OR_A_NUMBER), ['type' => 'null']]], TEXT_OR_A_NUMBER, true],
    'several or null' => [['anyOf' => [['anyOf' => array_values(TEXT_OR_A_NUMBER), 'description' => 'd'], ['type' => 'null']]], TEXT_OR_A_NUMBER, true],
    'several, each with a format' => [
        ['anyOf' => [['type' => 'string', 'minLength' => 1], ['type' => 'number', 'format' => 'double'], ['type' => 'boolean', 'title' => 't']]],
        ['string' => ['type' => 'string', 'minLength' => 1], 'number' => ['type' => 'number', 'format' => 'double'], 'boolean' => ['type' => 'boolean', 'title' => 't']],
        false,
    ],
]);

it('reads nothing of an argument that is not one of several plain types', function (array $schema): void {
    expect(new PlainUnion()->read($schema))->toBeNull();
})->with([
    'no type at all' => [[]],
    'one plain type' => [['type' => 'string']],
    'one plain type or null' => [['anyOf' => [['type' => 'string'], ['type' => 'null']]]],
    'no type listed' => [['type' => []]],
    'types that are no list' => [['type' => ['a' => 'string', 'b' => 'integer']]],
    'a type that is no name' => [['type' => ['string', 'integer', 1]]],
    'a list among them' => [['type' => ['string', 'integer', 'array']]],
    'a map among them' => [['anyOf' => [...array_values(TEXT_OR_A_NUMBER), ['type' => 'object']]]],
    'a branch that is no schema' => [['anyOf' => [...array_values(TEXT_OR_A_NUMBER), true]]],
    'branches that are no list' => [['anyOf' => TEXT_OR_A_NUMBER]],
    'the same type twice' => [['anyOf' => [...array_values(TEXT_OR_A_NUMBER), ['type' => 'string', 'format' => 'uri']]]],
    'a constraint on a branch' => [['anyOf' => [['type' => 'string', 'pattern' => 'a'], ['type' => 'integer']]]],
    'a longer least length' => [['anyOf' => [['type' => 'string', 'minLength' => 2], ['type' => 'integer']]]],
    'a constraint beside the branches' => [['anyOf' => array_values(TEXT_OR_A_NUMBER), 'enum' => ['a']]],
    'both keywords' => [['anyOf' => array_values(TEXT_OR_A_NUMBER), 'oneOf' => array_values(TEXT_OR_A_NUMBER)]],
]);

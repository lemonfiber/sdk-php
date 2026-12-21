<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Scripts\ListedSchemas;

it('names every place a list stands where a schema belongs', function (array $kind, array $where): void {
    expect(new ListedSchemas()->inKinds(['word' => $kind, 'other' => 'no schema']))->toBe($where);
})->with([
    'a property' => [['properties' => ['data' => ['properties' => ['said' => [['type' => 'string']]]]]], ['word/properties/data/properties/said']],
    'a definition' => [['$defs' => ['Word' => ['string'], 'Phrase' => [['type' => 'string']]]], ['word/$defs/Word', 'word/$defs/Phrase']],
    'one of several shapes' => [['anyOf' => [['type' => 'string'], [['type' => 'string']]]], ['word/anyOf/1']],
    'the kind itself' => [[['type' => 'object']], ['word']],
]);

it('names nothing where each place holds a schema', function (array $kind): void {
    expect(new ListedSchemas()->inKinds(['word' => $kind]))->toBe([]);
})->with([
    'a schema that allows anything' => [['properties' => ['data' => []]]],
    'keywords that hold lists' => [['required' => ['data'], 'type' => ['object', 'null'], 'enum' => [[1]], 'properties' => ['data' => ['default' => [[1]], 'prefixItems' => [['type' => 'string']]]]]],
]);

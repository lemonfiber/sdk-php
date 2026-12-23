<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Concealed;
use Lemonfiber\Sdk\Envelope\Concealment;

/**
 * `$data` with each concealed value written as what it holds, marked as concealed.
 */
function whatIsConcealedIn(mixed $data): mixed
{
    return match (true) {
        $data instanceof Concealed => ['concealed' => $data->reveal()],
        is_array($data) => array_map(whatIsConcealedIn(...), $data),
        default => $data,
    };
}

it('conceals each value the tree names, and leaves everything else as it arrived', function (array $held, mixed $data, mixed $read): void {
    /** @var array<string, mixed> $held */
    expect(whatIsConcealedIn(Concealment::of($data, $held)))->toBe($read);
})->with([
    'nothing marked' => [[], ['token' => 'a'], ['token' => 'a']],
    'a marked property' => [['fields' => ['token' => true]], ['token' => 'a', 'until' => 1], ['token' => ['concealed' => 'a'], 'until' => 1]],
    'a marked property holding a list' => [['fields' => ['inputs' => true]], ['inputs' => ['a=b']], ['inputs' => ['concealed' => ['a=b']]]],
    'a marked property that is null' => [['fields' => ['token' => true]], ['token' => null], ['token' => null]],
    'a marked property that is absent' => [['fields' => ['token' => true]], ['until' => 1], ['until' => 1]],
    'every marked property' => [['fields' => ['join' => true, 'decline' => true]], ['join' => 'a', 'decline' => 'b'], ['join' => ['concealed' => 'a'], 'decline' => ['concealed' => 'b']]],
    'one further in' => [['fields' => ['account' => ['fields' => ['pass' => true]]]], ['account' => ['pass' => 'a', 'user' => 'b']], ['account' => ['pass' => ['concealed' => 'a'], 'user' => 'b']]],
    'one in every item of a list' => [['each' => ['fields' => ['key' => true]]], [['key' => 'a'], ['key' => 'b', 'n' => 1]], [['key' => ['concealed' => 'a']], ['key' => ['concealed' => 'b'], 'n' => 1]]],
    'one in every value of a map' => [['fields' => ['by_name' => ['each' => ['fields' => ['key' => true]]]]], ['by_name' => ['x' => ['key' => 'a']]], ['by_name' => ['x' => ['key' => ['concealed' => 'a']]]]],
    'a payload that is no object' => [['fields' => ['token' => true]], 'a', 'a'],
    'a value that is no object where one was described' => [['fields' => ['account' => ['fields' => ['pass' => true]]]], ['account' => null], ['account' => null]],
]);

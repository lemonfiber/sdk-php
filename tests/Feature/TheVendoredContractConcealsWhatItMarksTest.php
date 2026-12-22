<?php

declare(strict_types=1);

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Concealed;
use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Generated\Secrets;
use Lemonfiber\Sdk\Http\ActRequest;
use Lemonfiber\Sdk\Http\ReadRequest;
use Lemonfiber\Sdk\Scripts\Actions;
use Lemonfiber\Sdk\Scripts\SecretMark;
use Lemonfiber\Sdk\Tests\Support\Printing;
use Saloon\Http\Faking\MockResponse;

/**
 * The marks the vendored contract puts beside its secrets, read from its own files, held against the committed generated
 * client: the table it conceals an answer by, the reader taking an answer of each kind, and each action class.
 *
 * Request bodies under bodies/ are left out: this client generates no shape from them.
 */

const A_STAND_IN_FOR_WHAT_IS_MARKED = 'a-stand-in-for-what-the-contract-marks';

const THE_VENDORED_CONTRACT_FILES = __DIR__ . '/../../contract/web-api';

/**
 * A file of the vendored contract, decoded.
 *
 * @return array<mixed, mixed>
 */
function aFileOfTheVendoredContract(string $path): array
{
    $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

    return is_array($decoded) ? $decoded : [];
}

/**
 * Each entry the vendored contract's index lists under `$list`, by its name, with the path of the file it is written in.
 *
 * @return array<string, string>
 */
function listedByTheVendoredIndex(string $list): array
{
    $listed = aFileOfTheVendoredContract(THE_VENDORED_CONTRACT_FILES . '/index.json')[$list] ?? null;
    $files = [];

    foreach (is_array($listed) ? $listed : [] as $name => $file) {
        $files[(string) $name] = (string) realpath(THE_VENDORED_CONTRACT_FILES . '/' . (is_string($file) ? $file : ''));
    }

    return $files;
}

/**
 * Where a schema written in the vendored file `$file` holds a value the contract marks, as {@see Secrets::HELD} writes a
 * tree: `fields` names each property holding one, `true` where it is itself marked, and `each` is the tree of every value
 * of a list or a map. A reference is followed into the file it names, once on any one path.
 *
 * @param  array<mixed, mixed>  $schema
 * @param  list<string>  $within  the files the walk is inside of
 * @return array<mixed, mixed>
 */
function marksUnderAVendoredSchema(array $schema, string $file, array $within): array
{
    $reference = $schema['$ref'] ?? null;
    $named = is_string($reference) ? (string) realpath(dirname($file) . '/' . $reference) : '';
    $tree = $named === '' || in_array($named, $within, true) ? [] : marksUnderAVendoredSchema(aFileOfTheVendoredContract($named), $named, [...$within, $named]);

    foreach (is_array($schema['properties'] ?? null) ? $schema['properties'] : [] as $name => $property) {
        $property = is_array($property) ? $property : [];
        $held = SecretMark::marks($property) ? true : marksUnderAVendoredSchema($property, $file, $within);

        if ($held !== []) {
            $tree = array_replace_recursive($tree, ['fields' => [$name => $held]]);
        }
    }

    foreach (['anyOf', 'oneOf', 'allOf'] as $keyword) {
        foreach (is_array($schema[$keyword] ?? null) ? $schema[$keyword] : [] as $shape) {
            $tree = array_replace_recursive($tree, is_array($shape) ? marksUnderAVendoredSchema($shape, $file, $within) : []);
        }
    }

    $prefixed = is_array($schema['prefixItems'] ?? null) ? $schema['prefixItems'] : [];

    foreach ([$schema['items'] ?? null, $schema['additionalProperties'] ?? null, ...array_values($prefixed)] as $value) {
        $each = is_array($value) ? marksUnderAVendoredSchema($value, $file, $within) : [];

        if ($each !== []) {
            $tree = array_replace_recursive($tree, ['each' => $each]);
        }
    }

    return $tree;
}

/**
 * Each kind the vendored contract's index lists whose answer holds a marked value, with where its whole answer holds them.
 *
 * @return array<string, array<mixed, mixed>>
 */
function kindsTheVendoredContractMarks(): array
{
    $marked = [];

    foreach (listedByTheVendoredIndex('kinds') as $kind => $file) {
        $tree = marksUnderAVendoredSchema(aFileOfTheVendoredContract($file), $file, [$file]);

        if ($tree !== []) {
            $marked[$kind] = $tree;
        }
    }

    return $marked;
}

/**
 * Each argument the vendored contract marks, by its action and its name: the class the action is generated as, the
 * argument's name, and whether it is a list.
 *
 * @return array<string, array{0: string, 1: string, 2: bool}>
 */
function argumentsTheVendoredContractMarks(): array
{
    $marked = [];

    foreach (listedByTheVendoredIndex('actions') as $action => $file) {
        $arguments = aFileOfTheVendoredContract($file)['arguments'] ?? null;

        foreach (is_array($arguments) ? $arguments : [] as $argument) {
            $name = is_array($argument) ? $argument['name'] ?? null : null;
            $type = is_array($argument) ? $argument['type'] ?? null : null;

            if (is_string($name) && is_array($type) && SecretMark::marks($type)) {
                $types = $type['type'] ?? null;
                $marked[$action . ' ' . $name] = [
                    'Lemonfiber\\Sdk\\Generated\\' . Actions::pascal($action) . Actions::SUFFIX,
                    $name,
                    $types === 'array' || (is_array($types) && in_array('array', $types, true)),
                ];
            }
        }
    }

    return $marked;
}

/**
 * A tree with every map in it in the order of its keys.
 *
 * @param  array<mixed, mixed>  $tree
 * @return array<mixed, mixed>
 */
function inTheOrderOfItsKeys(array $tree): array
{
    ksort($tree);

    return array_map(static fn(mixed $branch): mixed => is_array($branch) ? inTheOrderOfItsKeys($branch) : $branch, $tree);
}

/**
 * A value holding the stand-in at each place `$tree` names, and nothing else.
 *
 * @param  array<mixed, mixed>  $tree
 * @return array<mixed, mixed>
 */
function holdingTheStandInWhere(array $tree): array
{
    $each = $tree['each'] ?? null;
    $value = [];

    foreach (is_array($tree['fields'] ?? null) ? $tree['fields'] : [] as $name => $held) {
        $value[$name] = is_array($held) ? holdingTheStandInWhere($held) : A_STAND_IN_FOR_WHAT_IS_MARKED;
    }

    return is_array($each) ? [holdingTheStandInWhere($each)] : $value;
}

/**
 * The path of each place `$tree` names in `$value` that holds no concealed stand-in.
 *
 * @param  array<mixed, mixed>  $tree
 * @return list<string>
 */
function placesHoldingNoConcealedStandIn(mixed $value, array $tree, string $path): array
{
    if (! is_array($value)) {
        return [$path];
    }

    $each = is_array($tree['each'] ?? null) ? $tree['each'] : [];
    $missed = [];

    foreach (is_array($tree['fields'] ?? null) ? $tree['fields'] : [] as $name => $held) {
        $inner = $value[$name] ?? null;
        $at = $path . '/' . $name;
        $concealed = $inner instanceof Concealed && $inner->reveal() === A_STAND_IN_FOR_WHAT_IS_MARKED;
        $missed = [...$missed, ...(is_array($held) ? placesHoldingNoConcealedStandIn($inner, $held, $at) : ($concealed ? [] : [$at]))];
    }

    foreach ($each === [] ? [] : $value as $key => $inner) {
        $missed = [...$missed, ...placesHoldingNoConcealedStandIn($inner, $each, $path . '/' . $key)];
    }

    return $missed;
}

/**
 * The generated action `$class`, taking `$value` as its argument `$argument`.
 */
function theGeneratedActionTaking(string $class, string $argument, mixed $value): ActionRequest
{
    if (! is_subclass_of($class, ActionRequest::class)) {
        throw new LogicException($class . ' is generated as no action');
    }

    return new ReflectionClass($class)->newInstanceArgs([$argument => $value]);
}

it('reads from the vendored contract a kind holding a marked value and an action taking one', function (): void {
    expect(kindsTheVendoredContractMarks())->not->toBeEmpty()
        ->and(argumentsTheVendoredContractMarks())->not->toBeEmpty();
});

it('conceals an answer by a committed table naming every kind and property the vendored contract marks, and no other', function (): void {
    $held = [];

    foreach (Secrets::HELD as $kind => $tree) {
        $held[$kind] = ['fields' => ['data' => $tree]];
    }

    expect(inTheOrderOfItsKeys(kindsTheVendoredContractMarks()))->toBe(inTheOrderOfItsKeys($held));
});

it('reads an answer of each kind the vendored contract marks with no marked value printed, each still revealed', function (string $kind, array $marks): void {
    /** @var array<mixed, mixed> $marks */
    [$client] = clientAnswering([ReadRequest::class => MockResponse::make([...holdingTheStandInWhere($marks), 'api_version' => Api::VERSION, 'kind' => $kind])]);
    $envelope = $client->read(Api::DEVICE_KEYS_ENDPOINT);

    expect(Printing::revealing(A_STAND_IN_FOR_WHAT_IS_MARKED, Printing::everyWay($envelope)))->toBe([], $kind . ' is printed with what it marks')
        ->and(placesHoldingNoConcealedStandIn(['data' => $envelope->data], $marks, $kind))->toBe([], $kind . ' holds what it marks unconcealed');
})->with(static function (): array {
    $answers = [];

    foreach (kindsTheVendoredContractMarks() as $kind => $marks) {
        $answers[$kind] = [$kind, $marks];
    }

    return $answers;
});

it('prints no argument the vendored contract marks where its generated action is printed, and sends it', function (string $class, string $argument, bool $listed): void {
    $value = $listed ? [A_STAND_IN_FOR_WHAT_IS_MARKED] : A_STAND_IN_FOR_WHAT_IS_MARKED;
    $action = theGeneratedActionTaking($class, $argument, $value);
    [$client, $mock] = clientAnswering([ActRequest::class => MockResponse::make(['api_version' => Api::VERSION, 'kind' => 'job', 'data' => ['id' => 'j1']])]);
    $client->act($action);
    $sent = theBodySent($mock)[$argument] ?? null;

    expect(Printing::revealing(A_STAND_IN_FOR_WHAT_IS_MARKED, Printing::everyWay($action)))->toBe([], $class . ' is printed with ' . $argument)
        ->and($sent === $value)->toBeTrue($class . ' sends no ' . $argument . ' as it was given');
})->with(argumentsTheVendoredContractMarks(...));

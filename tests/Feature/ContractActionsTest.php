<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Tests\Support\ContractTree;

/**
 * The generator writing a class per action the contract lists, and refusing a
 * list it cannot write as classes that tell the truth.
 */

/**
 * A contract with one kind and the actions given, keyed by name.
 *
 * @param  array<mixed, mixed>  $actions
 * @return array<string, mixed>
 */
function contractActing(array $actions): array
{
    return [
        'api_version' => 1,
        'actions' => $actions,
        'kinds' => ['word' => aWordKind()],
    ];
}

/**
 * The one kind every contract here describes.
 *
 * @return array<string, mixed>
 */
function aWordKind(): array
{
    return [
        'type' => 'object',
        'properties' => [
            'api_version' => ['type' => 'integer'],
            'kind' => ['type' => 'string'],
            'data' => ['type' => 'object'],
        ],
        'required' => ['api_version', 'kind', 'data'],
    ];
}

/**
 * An action as the contract describes one.
 *
 * @param  list<array{name: string, type: array<array-key, mixed>}>  $arguments
 * @param  list<string>  $consent
 * @return array<string, mixed>
 */
function anAction(string $name, array $arguments = [], array $consent = [], bool $rehearsal = true): array
{
    return ['action' => $name, 'arguments' => $arguments, 'consent' => $consent, 'rehearsal' => $rehearsal];
}

/**
 * What a generated action answers, asked in a process of its own that loads this package and the tree's classes.
 */
function askTheActions(string $tree, string $question): string
{
    $script = sprintf(
        'require %s; foreach (glob(%s) as $f) { require_once $f; } echo json_encode(%s);',
        var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true),
        var_export($tree . '/src/Generated/*Action.php', true),
        $question,
    );

    return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script) . ' 2>&1');
}

/** @return array<string, mixed> */
function aList(): array
{
    return ['default' => [], 'description' => 'The forms to act on.', 'items' => ['type' => 'string'], 'type' => 'array'];
}

/**
 * An object of the string fields named, each of them required.
 *
 * @param  list<string>  $fields
 * @return array<string, mixed>
 */
function aRecord(array $fields): array
{
    return ['type' => 'object', 'properties' => array_fill_keys($fields, ['type' => 'string']), 'required' => $fields];
}

it('writes a class per action, taking each argument by name with its type and default', function (): void {
    $tree = ContractTree::withFile(json_encode(contractActing([
        'stop-seeding' => anAction('stop-seeding', [
            ['name' => 'forms', 'type' => aList()],
            ['name' => 'age_limit', 'type' => ['default' => null, 'minimum' => 0, 'type' => ['integer', 'null']]],
            ['name' => 'seasons', 'type' => ['default' => [], 'items' => ['format' => 'uint32', 'minimum' => 0, 'type' => 'integer'], 'type' => 'array']],
            ['name' => 'confirm', 'type' => ['default' => false, 'type' => 'boolean']],
        ], ['confirm']),
    ]), JSON_THROW_ON_ERROR));

    $result = ContractTree::generate($tree);
    $source = (string) file_get_contents($tree . '/src/Generated/StopSeedingAction.php');

    expect($result['status'])->toBe(0)
        ->and($source)->toContain('final class StopSeedingAction extends ActionRequest')
        ->and($source)->toContain('public readonly array $forms = [],')
        ->and($source)->toContain('public readonly ?int $ageLimit = null,')
        ->and($source)->toContain('@param  int<0, max>|null  $ageLimit')
        ->and($source)->toContain('@param  list<int<0, max>>  $seasons')
        ->and($source)->toContain("@param  bool  \$confirm  Carries the operator's yes.")
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\StopSeedingAction(forms: ["tv"], ageLimit: 12)->payload()'))
        ->toBe('{"forms":["tv"],"age_limit":12,"seasons":[],"confirm":false}')
        ->and(askTheActions($tree, '[new Lemonfiber\Sdk\Generated\StopSeedingAction()->endpoint(), new Lemonfiber\Sdk\Generated\StopSeedingAction()->consent()]'))
        ->toBe('["\/api\/actions\/stop-seeding",["confirm"]]');

    ContractTree::remove($tree);
});

it('takes a map of names to plain values as an array keyed by name, and sends it as an object, an empty one included', function (): void {
    $tree = ContractTree::withFile(json_encode(contractActing([
        'settings-set' => anAction('settings-set', [
            ['name' => 'values', 'type' => ['additionalProperties' => ['type' => 'string'], 'default' => new stdClass(), 'type' => 'object']],
            ['name' => 'limits', 'type' => ['additionalProperties' => ['minimum' => 0, 'type' => 'integer'], 'default' => ['down' => 5], 'type' => ['object', 'null']]],
        ]),
    ]), JSON_THROW_ON_ERROR));

    $source = '';

    expect(ContractTree::generate($tree)['status'])->toBe(0)
        ->and($source = (string) file_get_contents($tree . '/src/Generated/SettingsSetAction.php'))->toContain('public readonly array $values = [],')
        ->and($source)->toContain("public readonly ?array \$limits = ['down' => 5],")
        ->and($source)->toContain('@param  array<string, string>  $values')
        ->and($source)->toContain('@param  array<string, int<0, max>>|null  $limits')
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\SettingsSetAction(values: ["domain" => "home.example.org"])->payload()'))
        ->toBe('{"values":{"domain":"home.example.org"},"limits":{"down":5}}')
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\SettingsSetAction()->payload()'))
        ->toBe('{"values":{},"limits":{"down":5}}')
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\SettingsSetAction(limits: null)->payload()'))
        ->toBe('{"values":{},"limits":null}');

    ContractTree::remove($tree);
});

it('asks for the arguments that have no default before those that do', function (): void {
    $tree = ContractTree::withFile(json_encode(contractActing([
        'down' => anAction('down', [
            ['name' => 'forms', 'type' => aList()],
            ['name' => 'wait', 'type' => ['type' => 'boolean']],
        ]),
    ]), JSON_THROW_ON_ERROR));

    expect(ContractTree::generate($tree)['status'])->toBe(0)
        ->and((string) file_get_contents($tree . '/src/Generated/DownAction.php'))
        ->toContain("        public readonly bool \$wait,\n        public readonly array \$forms = [],")
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\DownAction(true)->payload()'))
        ->toBe('{"forms":[],"wait":true}');

    ContractTree::remove($tree);
});

it('offers a rehearsal only where the action takes one, and rehearses a copy', function (): void {
    $tree = ContractTree::withFile(json_encode(contractActing([
        'restart' => anAction('restart', [['name' => 'forms', 'type' => aList()]]),
        'accept' => anAction('accept', rehearsal: false),
    ]), JSON_THROW_ON_ERROR));

    $question = '[($a = new Lemonfiber\Sdk\Generated\RestartAction(forms: ["tv"]))->rehearsed()->payload(), $a->payload(), '
        . 'method_exists(Lemonfiber\Sdk\Generated\AcceptAction::class, "rehearsed")]';

    expect(ContractTree::generate($tree)['status'])->toBe(0)
        ->and(askTheActions($tree, $question))->toBe('[{"forms":["tv"],"dry_run":true},{"forms":["tv"]},false]');

    ContractTree::remove($tree);
});

it('writes no action where the contract lists none', function (): void {
    $tree = ContractTree::withFile(json_encode(contractActing([]), JSON_THROW_ON_ERROR));

    expect(ContractTree::generate($tree)['status'])->toBe(0)
        ->and(glob($tree . '/src/Generated/*Action.php'))->toBe([$tree . '/src/Generated/KeyCallableAction.php']);

    ContractTree::remove($tree);
});

it('refuses a list of actions it cannot write as classes, names what is wrong, and writes nothing', function (mixed $actions, string $named): void {
    $tree = ContractTree::withFile(json_encode(['actions' => $actions] + contractActing([]), JSON_THROW_ON_ERROR));

    $result = ContractTree::generate($tree);

    expect($result['status'])->toBe(1)
        ->and($result['stderr'])->toContain($named)
        ->and($result['stderr'])->toContain('Nothing was generated.')
        ->and(is_dir($tree . '/src/Generated'))->toBeFalse();

    ContractTree::remove($tree);
})->with([
    'a list rather than a map' => [[anAction('restart')], 'something other than a map'],
    'a name no action has' => [['Restart' => anAction('Restart')], 'which is no action name'],
    'an entry describing another' => [['restart' => anAction('up')], '`restart` is not described as itself'],
    'no word on rehearsal' => [['restart' => ['action' => 'restart', 'arguments' => [], 'consent' => []]], 'whether it can be rehearsed'],
    'arguments not a list' => [['restart' => ['action' => 'restart', 'arguments' => 'forms', 'consent' => [], 'rehearsal' => true]], 'lists its arguments as something other than a list'],
    'an argument twice' => [['restart' => anAction('restart', [['name' => 'forms', 'type' => aList()], ['name' => 'forms', 'type' => aList()]])], 'lists its argument `forms` twice'],
    'a default of another type' => [['support' => anAction('support', [['name' => 'filenames', 'type' => ['default' => 'Replaced', 'type' => 'boolean']]])], 'its argument `filenames` the default "Replaced", which is not of its type'],
    'a list item of another type' => [['restart' => anAction('restart', [['name' => 'forms', 'type' => ['default' => [1], 'items' => ['type' => 'string'], 'type' => 'array']]])], 'the default [1]'],
    'a list where its schema belongs' => [['set' => anAction('set', [['name' => 'value', 'type' => [['type' => 'string']]]])], 'gives its argument `value` with a list where a schema belongs: value.'],
    'a list where the schema of its items belongs' => [['set' => anAction('set', [['name' => 'value', 'type' => ['type' => 'array', 'items' => [[['type' => 'string']]]]]])], 'with a list where a schema belongs: value/items/0.'],
    'a constraint a parameter cannot hold' => [['quality-set' => anAction('quality-set', [['name' => 'preset', 'type' => ['enum' => ['hd'], 'type' => 'string']]])], 'with `enum`'],
    'a plain type or a list' => [['set' => anAction('set', [['name' => 'value', 'type' => ['type' => ['string', 'array']]]])], 'which is not one type a parameter can be'],
    'one of several plain types, with a default of none of them' => [['set' => anAction('set', [['name' => 'value', 'type' => ['default' => 0.5, 'type' => ['string', 'integer', 'null']]]])], 'the default 0.5, which is not of its type'],
    'one of several plain types and never null, with null for its default' => [['set' => anAction('set', [['name' => 'value', 'type' => ['default' => null, 'type' => ['string', 'integer']]]])], 'the default null, which is not of its type'],
    'one of several plain types, one with a bound that is not whole' => [['set' => anAction('set', [['name' => 'value', 'type' => ['anyOf' => [['type' => 'string'], ['type' => 'integer', 'minimum' => 0.5]]]]])], 'with a bound that is not a whole number'],
    'a list whose items name a bound that is not whole' => [['set' => anAction('set', [['name' => 'value', 'type' => ['items' => ['minimum' => 0.5, 'type' => 'integer'], 'type' => 'array']]])], 'with a bound that is not a whole number'],
    'a list whose items hold a constraint a parameter cannot' => [['set' => anAction('set', [['name' => 'value', 'type' => ['items' => ['enum' => ['a'], 'type' => 'string'], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a map to objects' => [['set' => anAction('set', [['name' => 'values', 'type' => ['additionalProperties' => ['type' => 'object'], 'type' => 'object']]])], 'a map to something other than one plain type'],
    'a map that names no type for its values' => [['set' => anAction('set', [['name' => 'values', 'type' => ['type' => 'object']]])], 'a map to something other than one plain type'],
    'a map whose default is a list' => [['set' => anAction('set', [['name' => 'values', 'type' => ['additionalProperties' => ['type' => 'string'], 'default' => ['a'], 'type' => 'object']]])], 'the default ["a"]'],
    'a map whose default holds another type' => [['set' => anAction('set', [['name' => 'values', 'type' => ['additionalProperties' => ['type' => 'string'], 'default' => ['a' => 1], 'type' => 'object']]])], 'the default {"a":1}'],
    'values of a map on something other than a map' => [['set' => anAction('set', [['name' => 'value', 'type' => ['additionalProperties' => ['type' => 'string'], 'type' => 'string']]])], 'with `additionalProperties`, which only a map holds'],
    'a list of objects' => [['set' => anAction('set', [['name' => 'value', 'type' => ['items' => ['type' => 'object'], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records with a record for its default' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['default' => [['pem' => 'a']], 'items' => aRecord(['pem']), 'type' => 'array']]])], 'the default [{"pem":"a"}]'],
    'a list of records with a field that is not one plain type' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['properties' => ['pem' => ['type' => 'object']], 'type' => 'object'], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records with a field that holds a constraint' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['properties' => ['pem' => ['enum' => ['a'], 'type' => 'string']], 'type' => 'object'], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records with a field a shape cannot name' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['properties' => ['the-pem' => ['type' => 'string']], 'type' => 'object'], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records requiring a field they do not hold' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['required' => ['issuer']] + aRecord(['pem']), 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records listing their required fields as a map' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['required' => ['a' => 'pem']] + aRecord(['pem']), 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records requiring a field by something other than its name' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['required' => [1]] + aRecord(['pem']), 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records that hold a constraint' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => aRecord(['pem']) + ['additionalProperties' => false], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of records with no fields' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['properties' => [], 'type' => 'object'], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of one of a record and a plain type' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['anyOf' => [aRecord(['pem']), ['type' => 'string']]], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of one of no records' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['oneOf' => []], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'a list of one of records beside a constraint' => [['set' => anAction('set', [['name' => 'keys', 'type' => ['items' => ['anyOf' => [aRecord(['pem'])], 'type' => 'object'], 'type' => 'array']]])], 'a list of something other than one plain type'],
    'consent in an argument it does not take' => [['forget' => anAction('forget', consent: ['confirm'])], 'says consent travels in `confirm`, which it does not take'],
    'two actions written as one class' => [['ab-c' => anAction('ab-c'), 'a-bc' => anAction('a-bc')], 'would be written as ABcAction, as another action already is'],
    'a class this already writes' => [['key-callable' => anAction('key-callable')], 'KeyCallableAction, a class this already writes'],
]);

it('reads the actions the directory lists, each from its own file', function (): void {
    $tree = ContractTree::withDirectory([
        'index.json' => ['api_version' => 1, 'actions' => ['restart' => 'actions/restart.json'], 'kinds' => ['word' => 'kinds/word.json']],
        'actions/restart.json' => anAction('restart', [['name' => 'forms', 'type' => aList()]]),
        'kinds/word.json' => aWordKind(),
    ]);

    expect(ContractTree::generate($tree)['status'])->toBe(0)
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\RestartAction(forms: ["tv"])->payload()'))->toBe('{"forms":["tv"]}');

    ContractTree::remove($tree);
});

it('takes an argument that refers to a definition, or is one schema or null, as that definition\'s type', function (): void {
    $tree = ContractTree::withDirectory([
        'index.json' => ['api_version' => 1, 'actions' => ['undo' => 'actions/undo.json'], 'kinds' => ['word' => 'kinds/word.json']],
        'actions/undo.json' => anAction('undo', [
            ['name' => 'at', 'type' => ['anyOf' => [['$ref' => '../defs/Instant.json'], ['type' => 'null']], 'default' => null, 'description' => 'When.']],
            ['name' => 'since', 'type' => ['$ref' => '../defs/Instant.json', 'default' => 0]],
        ]),
        'defs/Instant.json' => ['$schema' => 'https://json-schema.org/draft/2020-12/schema', 'type' => 'integer', 'format' => 'uint64', 'minimum' => 0, 'description' => 'A moment.'],
        'kinds/word.json' => aWordKind(),
    ]);

    $result = ContractTree::generate($tree);
    $source = (string) file_get_contents($tree . '/src/Generated/UndoAction.php');

    expect($result['status'])->toBe(0)
        ->and($source)->toContain('public readonly ?int $at = null,')
        ->and($source)->toContain('@param  int<0, max>|null  $at  When.')
        ->and($source)->toContain('public readonly int $since = 0,')
        ->and($source)->toContain('@param  int<0, max>  $since  A moment.')
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\UndoAction(at: 1790000000)->payload()'))
        ->toBe('{"at":1790000000,"since":0}');

    ContractTree::remove($tree);
});

it('takes an argument of one of several plain types as any of them, and sends the one it was given', function (): void {
    $tree = ContractTree::withDirectory([
        'index.json' => ['api_version' => 1, 'actions' => ['fetch' => 'actions/fetch.json'], 'kinds' => ['word' => 'kinds/word.json']],
        'actions/fetch.json' => anAction('fetch', [
            ['name' => 'item_id', 'type' => ['anyOf' => [['$ref' => '../defs/CuratorId.json'], ['type' => 'null']], 'default' => null, 'description' => 'The one item.']],
            ['name' => 'held', 'type' => ['$ref' => '../defs/CuratorId.json', 'x-lemonfiber-secret' => true]],
            ['name' => 'kept', 'type' => ['type' => ['string', 'integer', 'null'], 'minimum' => 0, 'default' => 7, 'x-lemonfiber-secret' => true]],
        ]),
        'defs/CuratorId.json' => [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'description' => "The curator's own id.",
            'anyOf' => [['type' => 'string', 'minLength' => 1], ['type' => 'integer', 'format' => 'int64']],
        ],
        'kinds/word.json' => aWordKind(),
    ]);

    $result = ContractTree::generate($tree);
    $source = (string) file_get_contents($tree . '/src/Generated/FetchAction.php');

    expect($result['status'])->toBe(0)
        ->and($source)->toContain('public readonly string|int|null $itemId = null,')
        ->and($source)->toContain('@param  string|int|null  $itemId  The one item.')
        ->and($source)->toContain('@param  Concealed<string|int>|string|int  $held  The curator\'s own id.')
        ->and($source)->toContain('Concealed|string|int $held,')
        ->and($source)->toContain('public readonly Concealed $held;')
        ->and($source)->toContain('@param  Concealed<string|int<0, max>>|string|int<0, max>|null  $kept')
        ->and($source)->toContain('Concealed|string|int|null $kept = 7,')
        ->and($source)->toContain('public readonly ?Concealed $kept;')
        ->and(askTheActions($tree, '[new Lemonfiber\Sdk\Generated\FetchAction(held: "7", itemId: "7")->payload(), new Lemonfiber\Sdk\Generated\FetchAction(held: 7, itemId: 7, kept: null)->payload()]'))
        ->toBe('[{"item_id":"7","held":"7","kept":7},{"item_id":7,"held":7,"kept":null}]');

    ContractTree::remove($tree);
});

it('leaves an argument of either of two schemas, one of them no plain type, to be refused', function (): void {
    $tree = ContractTree::withDirectory([
        'index.json' => ['api_version' => 1, 'actions' => ['set' => 'actions/set.json'], 'kinds' => ['word' => 'kinds/word.json']],
        'actions/set.json' => anAction('set', [['name' => 'value', 'type' => ['anyOf' => [['type' => 'string'], aList()]]]]),
        'kinds/word.json' => aWordKind(),
    ]);

    expect(ContractTree::generate($tree)['stderr'])->toContain('which a parameter cannot hold');

    ContractTree::remove($tree);
});

it('leaves a definition an argument reaches within itself a reference, to be refused', function (): void {
    $tree = ContractTree::withDirectory([
        'index.json' => ['api_version' => 1, 'actions' => ['set' => 'actions/set.json'], 'kinds' => ['word' => 'kinds/word.json']],
        'actions/set.json' => anAction('set', [['name' => 'value', 'type' => ['$ref' => '../defs/Loop.json']]]),
        'defs/Loop.json' => ['anyOf' => [['$ref' => 'Loop.json'], ['type' => 'null']]],
        'kinds/word.json' => aWordKind(),
    ]);

    expect(ContractTree::generate($tree)['stderr'])->toContain('which a parameter cannot hold');

    ContractTree::remove($tree);
});

it('takes a list of objects of named plain fields, or of one of several, as a list of array shapes, and sends each as an object', function (): void {
    $tree = ContractTree::withDirectory([
        'index.json' => ['api_version' => 1, 'actions' => ['trust' => 'actions/trust.json'], 'kinds' => ['word' => 'kinds/word.json']],
        'actions/trust.json' => anAction('trust', [
            ['name' => 'signers', 'type' => ['default' => [], 'description' => 'Who signs.', 'items' => ['$ref' => '../defs/Signer.json'], 'type' => 'array']],
            ['name' => 'marks', 'type' => ['items' => [
                'description' => 'A mark.',
                'properties' => ['at' => ['format' => 'uint64', 'type' => 'integer'], 'kept' => ['type' => 'boolean'], 'weight' => ['type' => 'number'], 'note' => ['description' => 'Why.', 'type' => 'string']],
                'required' => ['at'],
                'title' => 'Mark',
                'type' => 'object',
            ], 'type' => 'array']],
        ]),
        'defs/Signer.json' => [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'description' => 'Who signs.',
            'anyOf' => [aRecord(['pem']), ['description' => 'A keyless identity.'] + aRecord(['issuer', 'subject'])],
        ],
        'kinds/word.json' => aWordKind(),
    ]);

    $result = ContractTree::generate($tree);
    $source = (string) file_get_contents($tree . '/src/Generated/TrustAction.php');

    expect($result['status'])->toBe(0)
        ->and($source)->toContain('public readonly array $signers = [],')
        ->and($source)->toContain('@param  list<array{pem: string}|array{issuer: string, subject: string}>  $signers  Who signs.')
        ->and($source)->toContain('@param  list<array{at: int, kept?: bool, weight?: float, note?: string}>  $marks')
        ->and(askTheActions($tree, 'new Lemonfiber\Sdk\Generated\TrustAction(marks: [["at" => 1]], signers: [["pem" => "k"], ["issuer" => "i", "subject" => "s"]])->payload()'))
        ->toBe('{"signers":[{"pem":"k"},{"issuer":"i","subject":"s"}],"marks":[{"at":1}]}');

    ContractTree::remove($tree);
});

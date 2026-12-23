<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Scripts\SecretMark;
use Lemonfiber\Sdk\Tests\Support\ContractTree;

/**
 * The generator reading the mark the contract puts beside a secret, and the client keeping what it marks out of sight.
 */

const A_MARKED_VALUE = 'a-value-the-contract-marks';

/**
 * A contract with one kind, `word`, whose payload is `$payload`, and the arguments of one action.
 *
 * @param  array<string, mixed>  $payload
 * @param  array<string, mixed>  $defs
 * @param  array<string, mixed>  $envelope  what the kind holds beside its payload
 * @param  array<string, mixed>|null  $argument
 */
function contractMarking(array $payload, array $defs = [], array $envelope = [], ?array $argument = null): string
{
    $kind = [...['type' => 'object', 'properties' => ['kind' => ['type' => 'string'], 'data' => $payload], '$defs' => $defs], ...$envelope];
    $arguments = [];

    if ($argument !== null) {
        $arguments = [['name' => 'word', 'type' => $argument]];
    }

    $action = ['action' => 'say', 'arguments' => $arguments, 'consent' => [], 'rehearsal' => false];

    return json_encode(['api_version' => 1, 'kinds' => ['word' => $kind], 'actions' => ['say' => $action]], JSON_THROW_ON_ERROR);
}

/**
 * A tree holding the vendored contract with `$marks` laid over the files named.
 *
 * @param  array<string, array<string, mixed>>  $marks  by each file's path in the contract
 */
function theVendoredContractWith(array $marks): string
{
    $root = dirname(__DIR__, 2) . '/contract/web-api/';
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_PATHNAME)) as $file) {
        if (! is_string($file)) {
            $file = '';
        }

        $path = substr($file, strlen($root));
        $text = (string) file_get_contents($file);
        $files[$path] = $text;

        if (array_key_exists($path, $marks)) {
            $files[$path] = array_replace_recursive((array) json_decode($text, true, 512, JSON_THROW_ON_ERROR), $marks[$path]);
        }
    }

    return ContractTree::withDirectory($files);
}

/**
 * What the generator says of a contract, and the file it writes, where it writes one.
 *
 * @return array{status: int, stderr: string, written: string}
 */
function generatedFrom(string $contract, string $file): array
{
    $tree = ContractTree::withFile($contract);
    $result = ContractTree::generate($tree);
    $written = '';

    if (is_file($tree . '/src/Generated/' . $file)) {
        $written = (string) file_get_contents($tree . '/src/Generated/' . $file);
    }
    ContractTree::remove($tree);

    return [...$result, 'written' => $written];
}

it('names each property of a payload it conceals, wherever the payload holds it', function (array $payload, string $held, string $type): void {
    /** @var array<string, mixed> $payload */
    $defs = [
        'Account' => ['type' => 'object', 'properties' => ['pass' => ['type' => 'string', SecretMark::KEYWORD => true], 'user' => ['type' => 'string']], 'required' => ['pass', 'user']],
        'Pass' => ['type' => 'string'],
    ];
    $contract = contractMarking($payload, $defs);

    expect(generatedFrom($contract, 'Secrets.php'))->toMatchArray(['status' => 0, 'stderr' => ''])
        ->and(generatedFrom($contract, 'Secrets.php')['written'])->toContain("        'word' => {$held},\n")
        ->and(generatedFrom($contract, 'WordEnvelope.php')['written'])->toContain($type)
        ->and(generatedFrom($contract, 'WordEnvelope.php')['written'])->toContain("use Lemonfiber\\Sdk\\Concealed;\n");
})->with([
    'one that may be null, and one beside a reference' => [
        ['type' => 'object', 'properties' => ['join' => ['type' => ['string', 'null'], SecretMark::KEYWORD => true], 'secret' => ['$ref' => '#/$defs/Pass', SecretMark::KEYWORD => true]], 'required' => ['secret']],
        "['fields' => ['join' => true, 'secret' => true]]",
        '@phpstan-type Data array{join?: Concealed<string>|null, secret: Concealed<Pass>}',
    ],
    'one a definition holds, listed' => [
        ['type' => 'object', 'properties' => ['accounts' => ['type' => 'array', 'items' => ['$ref' => '#/$defs/Account']]], 'required' => ['accounts']],
        "['fields' => ['accounts' => ['each' => ['fields' => ['pass' => true]]]]]",
        '@phpstan-type Account array{pass: Concealed<string>, user: string}',
    ],
]);

it('writes no kind and no import where nothing is marked, a mark of false included', function (): void {
    $contract = contractMarking(['type' => 'object', 'properties' => ['pass' => ['type' => 'string', SecretMark::KEYWORD => false]]], argument: ['type' => 'string', SecretMark::KEYWORD => false]);

    expect(generatedFrom($contract, 'Secrets.php')['written'])->toContain('public const array HELD = [];')
        ->and(generatedFrom($contract, 'WordEnvelope.php')['written'])->toContain('@phpstan-type Data array{pass?: string}')
        ->and(generatedFrom($contract, 'WordEnvelope.php')['written'])->not->toContain('Concealed')
        ->and(generatedFrom($contract, 'SayAction.php')['written'])->toContain('public readonly string $word,')
        ->and(generatedFrom($contract, 'SayAction.php')['written'])->not->toContain('Concealed');
});

it('refuses a mark it does not honour, naming where it is, and writes nothing', function (string $contract, string $where): void {
    expect(generatedFrom($contract, 'Contract.php'))->toMatchArray(['status' => 1, 'written' => ''])
        ->and(generatedFrom($contract, 'Contract.php')['stderr'])->toContain($where);
})->with([
    'the payload as a whole' => [contractMarking(['type' => 'string', SecretMark::KEYWORD => true]), 'word/properties/data (no property of an object)'],
    'a property of the envelope' => [contractMarking([], envelope: ['properties' => ['host' => ['type' => 'string', SecretMark::KEYWORD => true], 'data' => []]]), 'word (outside its payload)'],
    'a mark that is no boolean' => [contractMarking(['properties' => ['pass' => ['type' => 'string', SecretMark::KEYWORD => 'true']]]), 'word/properties/data/properties/pass ("true", neither true nor false)'],
    'a cycle of definitions' => [
        contractMarking(['$ref' => '#/$defs/Node'], ['Node' => ['properties' => ['pass' => ['type' => 'string', SecretMark::KEYWORD => true], 'next' => ['$ref' => '#/$defs/Node']]]]),
        'The kind `word` marks a value secret under `Node`, which refers back to itself.',
    ],
    'an item of a list an argument takes' => [
        contractMarking([], argument: ['type' => 'array', 'items' => ['type' => 'string', SecretMark::KEYWORD => true]]),
        'The action `say` gives its argument `word` with a value marked secret where this generator conceals none: word (inside an argument).',
    ],
    'an argument marked with no boolean' => [
        contractMarking([], argument: ['type' => 'string', SecretMark::KEYWORD => 1]),
        'where this generator conceals none: word (1, neither true nor false).',
    ],
]);

it('takes a marked argument as itself or concealed, holds it concealed and sends it as itself', function (array $argument, string $property, string $parameter, string $sent): void {
    /** @var array<string, mixed> $argument */
    $written = generatedFrom(contractMarking([], argument: [...$argument, SecretMark::KEYWORD => true]), 'SayAction.php')['written'];

    expect($written)->toContain("use Lemonfiber\\Sdk\\Concealed;\n")
        ->and($written)->toContain($property)
        ->and($written)->toContain($parameter)
        ->and($written)->toContain('$this->word = Concealed::hiding($word);')
        ->and($written)->toContain("'word' => {$sent},\n");
})->with([
    'text' => [['type' => 'string'], "/** @var Concealed<string> */\n    public readonly Concealed \$word;", '#[\SensitiveParameter] Concealed|string $word,', '$this->word->reveal()'],
    'text or null' => [['type' => ['string', 'null'], 'default' => null], "/** @var Concealed<string>|null */\n    public readonly ?Concealed \$word;", '#[\SensitiveParameter] Concealed|string|null $word = null,', '$this->word?->reveal()'],
    'a list' => [['type' => 'array', 'items' => ['type' => 'string'], 'default' => []], "/** @var Concealed<list<string>> */\n    public readonly Concealed \$word;", '#[\SensitiveParameter] Concealed|array $word = [],', '$this->word->reveal()'],
    'a map' => [['type' => 'object', 'additionalProperties' => ['type' => 'string']], "/** @var Concealed<array<string, string>> */\n    public readonly Concealed \$word;", '#[\SensitiveParameter] Concealed|array $word,', '(object) $this->word->reveal()'],
    'a map or null' => [['type' => ['object', 'null'], 'additionalProperties' => ['type' => 'string'], 'default' => null], "/** @var Concealed<array<string, string>>|null */\n    public readonly ?Concealed \$word;", '#[\SensitiveParameter] Concealed|array|null $word = null,', '$this->word === null ? null : (object) $this->word?->reveal()'],
]);

it('reads the same client off a contract that marks its secrets, and prints none of them', function (): void {
    $mark = [SecretMark::KEYWORD => true];
    $tree = theVendoredContractWith([
        'defs/Admitted.json' => ['properties' => ['token' => $mark]],
        'defs/SignInCode.json' => ['properties' => ['code' => $mark, 'waiting' => $mark]],
        'defs/MintedKey.json' => ['properties' => ['secret' => $mark]],
        'actions/config-set.json' => ['arguments' => [2 => ['name' => 'value', 'type' => $mark]]],
        'actions/plugin-install.json' => ['arguments' => [5 => ['name' => 'inputs', 'type' => $mark]]],
    ]);

    expect(ContractTree::generate($tree))->toBe(['status' => 0, 'stderr' => '']);

    $said = (string) shell_exec(implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, __DIR__ . '/../Support/marked-contract.php', $tree, A_MARKED_VALUE])) . ' 2>&1');
    ContractTree::remove($tree);

    expect(json_decode($said, true))->toBe([
        'admitted' => A_MARKED_VALUE,
        'issued' => [A_MARKED_VALUE, A_MARKED_VALUE],
        'approved' => A_MARKED_VALUE,
        'unapproved' => A_MARKED_VALUE,
        'minted' => A_MARKED_VALUE,
        'sent' => [A_MARKED_VALUE, A_MARKED_VALUE, [A_MARKED_VALUE], null],
        'printed' => [],
    ], $said);
});

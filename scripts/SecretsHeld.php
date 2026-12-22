<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_is_list;
use function array_key_exists;
use function in_array;
use function is_array;
use function sprintf;

use UnexpectedValueException;

/**
 * Where a kind's payload holds the values the contract marks secret, as the tree the client conceals them by.
 *
 * `fields` names each property holding one, `true` where the property is itself
 * marked, and `each` is the tree of every value of a list or a map. A schema
 * whose marks one tree cannot say is refused, naming where: a property marked
 * in one shape a value may take and not in another, a mark inside a marked
 * value, and a marked value under a cycle of definitions.
 *
 * @phpstan-type Tree array{fields?: array<array-key, mixed>, each?: array<string, mixed>}
 */
final readonly class SecretsHeld
{
    private const string FIELDS = 'fields';

    private const string EACH = 'each';

    /**
     * @param  array<mixed, mixed>  $defs  the definitions the kind carries, by name
     */
    public function __construct(private string $kind, private array $defs) {}

    /**
     * The tree of each kind whose payload holds a marked value, by kind.
     *
     * @param  array<mixed, mixed>  $kinds
     * @return array<string, Tree>
     *
     * @throws UnexpectedValueException naming the kind, where one tree cannot say where it holds them
     */
    public static function inEach(array $kinds): array
    {
        $trees = [];

        foreach ($kinds as $kind => $schema) {
            if (! is_array($schema)) {
                $schema = [];
            }

            $properties = self::part($schema, 'properties');
            $tree = new self((string) $kind, self::part($schema, '$defs'))
                ->in(self::part($properties, 'data'));

            if ($tree !== []) {
                $trees[(string) $kind] = $tree;
            }
        }

        return $trees;
    }

    /**
     * The tree of a payload, empty where it holds no marked value.
     *
     * @param  array<mixed, mixed>  $payload
     * @return Tree
     *
     * @throws UnexpectedValueException
     */
    public function in(array $payload): array
    {
        return $this->pruned($this->treeOf($payload, []));
    }

    /**
     * Every property a schema describes, marked or not, so that two shapes of one value can be held against each other.
     *
     * @param  array<mixed, mixed>  $schema
     * @param  list<string>  $within  the definitions the walk is inside of
     * @return Tree
     *
     * @throws UnexpectedValueException
     */
    private function treeOf(array $schema, array $within): array
    {
        $tree = $this->treeOfDefinition(ShapePlan::definitionIn($schema['$ref'] ?? null), $within);

        foreach (self::part($schema, 'properties') as $name => $property) {
            if (is_array($property)) {
                $tree = $this->merged($tree, [self::FIELDS => [$name => $this->treeOfProperty((string) $name, $property, $within)]]);
            }
        }

        foreach ([...$this->schemasIn($schema['anyOf'] ?? null), ...$this->schemasIn($schema['oneOf'] ?? null)] as $shape) {
            $tree = $this->merged($tree, $this->treeOf($shape, $within));
        }

        foreach ([...$this->schemasIn($schema['items'] ?? null), ...$this->schemasIn($schema['prefixItems'] ?? null), ...$this->schemasIn($schema['additionalProperties'] ?? null)] as $value) {
            $tree = $this->merged($tree, [self::EACH => $this->treeOf($value, $within)]);
        }

        return $tree;
    }

    /**
     * @param  array<mixed, mixed>  $property
     * @param  list<string>  $within
     * @return Tree|true
     *
     * @throws UnexpectedValueException
     */
    private function treeOfProperty(string $name, array $property, array $within): array|true
    {
        if (! SecretMark::marks($property)) {
            return $this->treeOf($property, $within);
        }

        unset($property[SecretMark::KEYWORD]);

        if (SecretMark::reaches($property, $this->defs)) {
            throw $this->refusal(sprintf('marks `%s` secret and marks a value inside it too', $name));
        }

        return true;
    }

    /**
     * @param  list<string>  $within
     * @return Tree
     *
     * @throws UnexpectedValueException
     */
    private function treeOfDefinition(?string $name, array $within): array
    {
        $definition = null;

        if ($name !== null) {
            $definition = $this->defs[$name] ?? null;
        }

        if ($name === null || ! is_array($definition)) {
            return [];
        }

        if (! in_array($name, $within, true)) {
            return $this->treeOf($definition, [...$within, $name]);
        }

        if (SecretMark::reaches($definition, $this->defs)) {
            throw $this->refusal(sprintf('marks a value secret under `%s`, which refers back to itself', $name));
        }

        return [];
    }

    /**
     * The schemas a keyword holds, one or a list of them.
     *
     * @return list<array<mixed, mixed>>
     */
    private function schemasIn(mixed $held): array
    {
        $schemas = [];

        $listed = [$held];

        if (is_array($held) && array_is_list($held)) {
            $listed = $held;
        }

        foreach ($listed as $schema) {
            if (is_array($schema)) {
                $schemas[] = $schema;
            }
        }

        return $schemas;
    }

    /**
     * Two trees of one value as one.
     *
     * @param  array<array-key, mixed>  $one
     * @param  array<array-key, mixed>  $other
     * @return Tree
     *
     * @throws UnexpectedValueException where a property is marked in one and not in the other
     */
    private function merged(array $one, array $other): array
    {
        $fields = self::part($one, self::FIELDS);

        foreach (self::part($other, self::FIELDS) as $name => $field) {
            $mine = $field;

            if (array_key_exists($name, $fields)) {
                $mine = $fields[$name];
            }

            if (is_array($mine) !== is_array($field)) {
                throw $this->refusal(sprintf('marks `%s` secret in one shape of a value and not in another', $name));
            }

            if (! is_array($mine) || ! is_array($field)) {
                $fields[$name] = true;

                continue;
            }

            $fields[$name] = $this->merged($mine, $field);
        }

        return [self::FIELDS => $fields, self::EACH => $this->mergedEach(self::part($one, self::EACH), self::part($other, self::EACH))];
    }

    /**
     * @param  array<array-key, mixed>  $one
     * @param  array<array-key, mixed>  $other
     * @return array<string, mixed>
     *
     * @throws UnexpectedValueException
     */
    private function mergedEach(array $one, array $other): array
    {
        if ($one === [] && $other === []) {
            return [];
        }

        return $this->merged($one, $other);
    }

    /**
     * A tree with every branch holding no marked value taken out.
     *
     * @param  array<array-key, mixed>  $tree
     * @return Tree
     *
     * @throws UnexpectedValueException where the values beside named fields hold one, since a tree cannot tell those from the fields
     */
    private function pruned(array $tree): array
    {
        $described = self::part($tree, self::FIELDS);
        $fields = [];

        foreach ($described as $name => $field) {
            $kept = true;

            if (is_array($field)) {
                $kept = $this->pruned($field);
            }

            if ($kept !== []) {
                $fields[$name] = $kept;
            }
        }

        $each = self::part($tree, self::EACH);

        if ($each !== []) {
            $each = $this->pruned($each);
        }

        if ($described !== [] && $each !== []) {
            throw $this->refusal('marks a value secret among those it holds beside named fields');
        }

        $pruned = [];

        if ($fields !== []) {
            $pruned[self::FIELDS] = $fields;
        }

        if ($each !== []) {
            $pruned[self::EACH] = $each;
        }

        return $pruned;
    }

    /**
     * @param  array<array-key, mixed>  $tree
     * @return array<array-key, mixed>
     */
    private static function part(array $tree, string $part): array
    {
        if (! is_array($tree[$part] ?? null)) {
            return [];
        }

        return $tree[$part];
    }

    private function refusal(string $what): UnexpectedValueException
    {
        return new UnexpectedValueException(sprintf('The kind `%s` %s.', $this->kind, $what));
    }
}

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_diff;
use function array_diff_key;
use function array_is_list;
use function array_key_exists;
use function array_keys;
use function array_map;
use function count;
use function is_array;
use function is_string;

/**
 * An argument that is one of several plain types, or null beside them, read into the schema of each.
 *
 * Named as a list of types, or as `anyOf` or `oneOf` whose branches are each a
 * plain type, null, or such a union again. A branch that is anything else, or
 * that holds a constraint a parameter cannot, is no plain type, and an argument
 * with one is no union this reads.
 */
final readonly class PlainUnion
{
    private const string NULL = 'null';

    /** The keywords naming the branches, and what may stand beside them. */
    private const array NAMING = ['anyOf', 'oneOf'];

    private const array BESIDE = ['default', 'description', 'title'];

    /** The keywords a branch may hold. */
    private const array A_BRANCH_HOLDS = ['type', 'format', 'minimum', 'maximum', 'minLength', 'description', 'title'];

    /** The one least length a branch may hold, which says the text is not empty and which a payload's type leaves unsaid too. */
    private const int NOT_EMPTY = 1;

    /**
     * The schema of each plain type the argument may be, and whether it may also be null, or nothing where it is
     * not one of several.
     *
     * @param  array<mixed, mixed>  $schema
     * @return array{branches: non-empty-array<string, array<mixed, mixed>>, nullable: bool}|null
     */
    public function read(array $schema): ?array
    {
        $branches = [];
        $nullable = false;

        foreach ($this->branches($schema) ?? [] as ['type' => $type, 'schema' => $branch]) {
            if ($type === self::NULL) {
                $nullable = true;
            } elseif (array_key_exists($type, $branches)) {
                return null;
            } else {
                $branches[$type] = $branch;
            }
        }

        if (count($branches) < 2) {
            return null;
        }

        return ['branches' => $branches, 'nullable' => $nullable];
    }

    /**
     * Every plain type and null a schema comes down to, or nothing where it comes down to anything else.
     *
     * @param  array<mixed, mixed>  $schema
     * @return list<array{type: string, schema: array<mixed, mixed>}>|null
     */
    private function branches(array $schema): ?array
    {
        $named = $this->named($schema);

        if ($named === null) {
            return $this->plain($schema);
        }

        $found = [];

        foreach ($named as $branch) {
            if (! is_array($branch)) {
                return null;
            }

            $below = $this->branches($branch);

            if ($below === null) {
                return null;
            }

            $found = [...$found, ...$below];
        }

        return $found;
    }

    /**
     * The branches a schema names, or nothing where it names none, or holds a constraint beside them.
     *
     * @param  array<mixed, mixed>  $schema
     * @return list<mixed>|null
     */
    private function named(array $schema): ?array
    {
        $types = $schema['type'] ?? null;

        if (is_array($types) && array_is_list($types)) {
            return array_map(static fn(mixed $type): array => ['type' => $type] + array_diff_key($schema, ['default' => null]), $types);
        }

        foreach (self::NAMING as $keyword) {
            $branches = $schema[$keyword] ?? null;

            if (is_array($branches) && array_is_list($branches) && array_diff(array_keys($schema), [$keyword, ...self::BESIDE]) === []) {
                return $branches;
            }
        }

        return null;
    }

    /**
     * A schema that is one plain type or null, or nothing where it is neither.
     *
     * @param  array<mixed, mixed>  $schema
     * @return list<array{type: string, schema: array<mixed, mixed>}>|null
     */
    private function plain(array $schema): ?array
    {
        $type = $schema['type'] ?? null;
        $plain = is_string($type)
            && ($type === self::NULL || array_key_exists($type, ActionArgument::SCALARS))
            && array_diff(array_keys($schema), self::A_BRANCH_HOLDS) === []
            && ($schema['minLength'] ?? self::NOT_EMPTY) === self::NOT_EMPTY;

        if (! $plain) {
            return null;
        }

        return [['type' => $type, 'schema' => $schema]];
    }
}

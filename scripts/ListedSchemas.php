<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_is_list;
use function is_array;
use function strval;

/**
 * Every place the contract holds a list where a schema belongs, as a property that is `[{...}]` does.
 *
 * Read as a schema, such a list describes nothing, so what it holds would be
 * generated as anything at all. An empty one is the schema that allows
 * anything, since `{}` and `[]` decode alike.
 */
final readonly class ListedSchemas
{
    /**
     * Each one in the kinds, named by its path from its kind.
     *
     * @param  array<mixed, mixed>  $kinds
     * @return list<string>
     */
    public function inKinds(array $kinds): array
    {
        $found = [];

        foreach ($kinds as $kind => $schema) {
            if (is_array($schema)) {
                $found = [...$found, ...$this->under($schema, strval($kind))];
            }
        }

        return $found;
    }

    /**
     * Each one at or under a schema, named by its path.
     *
     * @param  array<mixed, mixed>  $schema
     * @return list<string>
     */
    public function under(array $schema, string $path): array
    {
        if ($schema !== [] && array_is_list($schema)) {
            return [$path];
        }

        $found = [];

        foreach (SecretMark::directlyUnder($schema) as $at => $inner) {
            $found = [...$found, ...$this->under($inner, $path . '/' . $at)];
        }

        return $found;
    }
}

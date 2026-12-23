<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_any;
use function array_diff_key;
use function array_intersect_key;
use function array_is_list;
use function array_key_exists;
use function array_map;
use function array_replace;
use function in_array;
use function is_array;
use function is_bool;
use function sprintf;
use function str_starts_with;
use function strval;

/**
 * The mark the contract puts beside a value that is a secret, and where this generator honours it.
 *
 * Honoured on a property of an object a payload holds, at any depth, and on an
 * action's argument as a whole. Anywhere else, and as anything but a boolean,
 * it is refused rather than read as no mark.
 */
final readonly class SecretMark
{
    /** The keyword the contract marks a secret with. */
    public const string KEYWORD = 'x-lemonfiber-secret';

    /** The keywords holding a value or a list of names, where a key is no keyword. */
    private const array LITERALS = ['const', 'default', 'enum', 'examples', 'required'];

    private const string PROPERTIES = 'properties';

    private const string DEFINITIONS = '$defs';

    /** The keywords holding schemas by name, where a key is no keyword. */
    private const array NAMED = [self::PROPERTIES, self::DEFINITIONS];

    /**
     * Whether a schema is marked secret.
     *
     * @param  array<mixed, mixed>  $schema
     */
    public static function marks(array $schema): bool
    {
        return ($schema[self::KEYWORD] ?? null) === true;
    }

    /**
     * Whether a schema, or any definition it reaches, marks anything secret.
     *
     * @param  array<mixed, mixed>  $schema
     * @param  array<mixed, mixed>  $defs  the definitions the schema's references name
     * @param  list<string>  $within  the definitions already on the way here
     */
    public static function reaches(array $schema, array $defs, array $within = []): bool
    {
        if (self::marks($schema)) {
            return true;
        }

        $name = ShapePlan::definitionIn($schema['$ref'] ?? null);

        if ($name !== null && ! in_array($name, $within, true) && is_array($defs[$name] ?? null) && self::reaches($defs[$name], $defs, [...$within, $name])) {
            return true;
        }

        return array_any(self::directlyUnder($schema), fn(array $inner): bool => self::reaches($inner, $defs, $within));
    }

    /**
     * Each schema directly under one, by its path from it.
     *
     * @param  array<mixed, mixed>  $schema
     * @return array<string, array<mixed, mixed>>
     */
    public static function directlyUnder(array $schema): array
    {
        $found = [];

        foreach ($schema as $key => $value) {
            if (is_array($value) && ! in_array($key, self::LITERALS, true)) {
                $found = array_replace($found, self::heldBy(strval($key), $value));
            }
        }

        return $found;
    }

    /**
     * Every mark in the kinds this generator does not honour, each named by its path from its kind.
     *
     * @param  array<mixed, mixed>  $kinds
     * @return list<string>
     */
    public function refusedInKinds(array $kinds): array
    {
        $found = [];

        foreach ($kinds as $kind => $schema) {
            if (is_array($schema)) {
                $found = [...$found, ...$this->refusedInKind($schema, strval($kind))];
            }
        }

        return $found;
    }

    /**
     * Every mark under an action's argument this generator does not honour, each named by its path.
     *
     * @param  array<mixed, mixed>  $argument
     * @return list<string>
     */
    public function refusedInArgument(array $argument, string $path): array
    {
        $within = array_diff_key($argument, [self::KEYWORD => true]);

        $refused = $this->refusedAt($argument, $path, true);

        if (self::reaches($within, [])) {
            return [...$refused, sprintf('%s (inside an argument)', $path)];
        }

        return [...$refused, ...$this->refusedUnder($within, $path, false)];
    }

    /**
     * A schema with every mark taken out of it.
     *
     * @param  array<mixed, mixed>  $schema
     * @return array<mixed, mixed>
     */
    public function without(array $schema): array
    {
        if (is_bool($schema[self::KEYWORD] ?? null)) {
            $schema = array_diff_key($schema, [self::KEYWORD => true]);
        }

        return array_map(
            fn(mixed $value): mixed => match (true) {
                is_array($value) => $this->without($value),
                default => $value,
            },
            $schema,
        );
    }

    /**
     * Every mark under a kind this generator does not honour, each named by its path.
     *
     * An envelope's payload is read under `data`, so a mark anywhere else in the
     * envelope conceals nothing, and nor does one on the payload as a whole.
     *
     * @param  array<mixed, mixed>  $kind
     * @return list<string>
     */
    private function refusedInKind(array $kind, string $path): array
    {
        $defs = [];
        $properties = [];

        if (is_array($kind[self::DEFINITIONS] ?? null)) {
            $defs = $kind[self::DEFINITIONS];
        }

        if (is_array($kind[self::PROPERTIES] ?? null)) {
            $properties = $kind[self::PROPERTIES];
        }

        $payload = array_intersect_key($properties, ['data' => true]);
        $beside = [...array_diff_key($kind, [self::DEFINITIONS => true]), self::PROPERTIES => array_diff_key($properties, $payload)];
        $outside = [sprintf('%s (outside its payload)', $path)];

        if (! self::reaches($beside, $defs)) {
            $outside = $this->refusedUnder($beside, $path, false);
        }

        return [
            ...$outside,
            ...$this->refusedUnder($payload, $path . '/' . self::PROPERTIES, false),
            ...$this->refusedUnder([self::DEFINITIONS => $defs], $path, false),
        ];
    }

    /**
     * Every mark at or under a schema that is not a boolean, or is `true` where none is honoured.
     *
     * @param  array<mixed, mixed>  $schema
     * @param  bool  $here  whether the mark is honoured on this schema itself
     * @return list<string>
     */
    private function refusedUnder(array $schema, string $path, bool $here): array
    {
        $found = $this->refusedAt($schema, $path, $here);

        foreach (self::directlyUnder($schema) as $at => $inner) {
            $found = [...$found, ...$this->refusedUnder($inner, $path . '/' . $at, str_starts_with($at, self::PROPERTIES . '/'))];
        }

        return $found;
    }

    /**
     * Each schema a keyword holds, by its path from the schema the keyword is in: the one it is, or each it names or lists.
     *
     * @param  array<mixed, mixed>  $held
     * @return array<string, array<mixed, mixed>>
     */
    private static function heldBy(string $keyword, array $held): array
    {
        if (! in_array($keyword, self::NAMED, true) && ! array_is_list($held)) {
            return [$keyword => $held];
        }

        $found = [];

        foreach ($held as $name => $inner) {
            if (is_array($inner)) {
                $found[$keyword . '/' . strval($name)] = $inner;
            }
        }

        return $found;
    }

    /**
     * A schema's own mark, where it is one this generator does not honour.
     *
     * @param  array<mixed, mixed>  $schema
     * @return list<string>
     */
    private function refusedAt(array $schema, string $path, bool $here): array
    {
        $mark = false;

        if (array_key_exists(self::KEYWORD, $schema)) {
            $mark = $schema[self::KEYWORD];
        }

        return match (true) {
            ! is_bool($mark) => [sprintf('%s (%s, neither true nor false)', $path, References::written($mark))],
            $mark && ! $here => [sprintf('%s (no property of an object)', $path)],
            default => [],
        };
    }
}

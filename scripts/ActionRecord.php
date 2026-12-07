<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_all;
use function array_diff;
use function array_is_list;
use function array_key_exists;
use function array_keys;
use function array_map;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function preg_match;
use function sprintf;

/**
 * An item of a list an action takes that is an object of named plain fields, or one of several such objects.
 *
 * Written as the array shape static analysis reads, a union of shapes where the
 * item is one of several. A field that is not one plain type, a name an array
 * shape cannot carry unquoted, or a required field the object does not hold is
 * not a record, and the argument is refused as a list of something else.
 */
final readonly class ActionRecord
{
    /** The keywords a record may hold beside its fields. */
    private const array A_RECORD_HOLDS = ['type', 'properties', 'required', 'description', 'title'];

    /** The keywords a union of records may hold beside its branches. */
    private const array A_UNION_HOLDS = ['anyOf', 'oneOf', 'description', 'title'];

    /** The keywords a field of a record may hold. */
    private const array A_FIELD_HOLDS = ['type', 'format', 'description', 'title'];

    /** A field name an array shape carries without quotes. */
    private const string NAME = '/^[a-z_][a-z0-9_]*$/';

    /**
     * The array shape an item is, or nothing where it is not a record or a union of records.
     */
    public function shapeOf(mixed $item): ?string
    {
        if (! is_array($item)) {
            return null;
        }

        $branches = $item['anyOf'] ?? $item['oneOf'] ?? null;

        if ($branches === null) {
            return $this->record($item);
        }

        if (! is_array($branches) || ! array_is_list($branches) || $branches === [] || array_diff(array_keys($item), self::A_UNION_HOLDS) !== []) {
            return null;
        }

        $shapes = array_map($this->record(...), $branches);

        return in_array(null, $shapes, true) ? null : implode('|', $shapes);
    }

    /**
     * The array shape one object of named plain fields is, or nothing where it is not one.
     */
    private function record(mixed $schema): ?string
    {
        if (! is_array($schema) || ($schema['type'] ?? null) !== 'object' || array_diff(array_keys($schema), self::A_RECORD_HOLDS) !== []) {
            return null;
        }

        $properties = $schema['properties'] ?? null;
        $required = $schema['required'] ?? [];

        if (! is_array($properties) || $properties === [] || array_is_list($properties) || ! is_array($required) || ! array_is_list($required)) {
            return null;
        }

        $fields = [];

        foreach ($properties as $name => $field) {
            $type = $this->field($field);

            if (! is_string($name) || preg_match(self::NAME, $name) !== 1 || $type === null) {
                return null;
            }

            $fields[] = sprintf('%s%s: %s', $name, in_array($name, $required, true) ? '' : '?', $type);
        }

        $held = array_all($required, static fn(mixed $name): bool => is_string($name) && array_key_exists($name, $properties));

        return $held ? 'array{' . implode(', ', $fields) . '}' : null;
    }

    /**
     * The plain type a field is, or nothing where it is not one.
     */
    private function field(mixed $schema): ?string
    {
        if (! is_array($schema) || array_diff(array_keys($schema), self::A_FIELD_HOLDS) !== []) {
            return null;
        }

        $type = $schema['type'] ?? null;

        return is_string($type) && array_key_exists($type, ActionArgument::SCALARS) ? ActionArgument::SCALARS[$type] : null;
    }
}

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function is_array;
use function is_string;
use function preg_replace;
use function rtrim;
use function sprintf;
use function strval;

/**
 * The fields the contract marks as going away, as the prose of the class that names their shape.
 *
 * An array shape has no place for a note on one of its fields, so each is named
 * in the docblock above the shapes, with the contract's own description of it.
 */
final readonly class GoingAway
{
    /** The keyword the contract marks a field that goes away with. */
    public const string KEYWORD = 'deprecated';

    /**
     * The docblock lines naming each marked field of the shapes given, ending in an empty one, or nothing where none is marked.
     *
     * @param  array<string, array<mixed, mixed>>  $shapes  each shape's name to its schema
     */
    public function lines(array $shapes): string
    {
        $lines = '';

        foreach ($shapes as $shape => $schema) {
            foreach ($this->markedIn($schema) as $name => $property) {
                $lines .= rtrim(sprintf(' * `%s` of `%s` is going away. %s', $name, $shape, $this->described($property))) . "\n";
            }
        }

        if ($lines === '') {
            return '';
        }

        return $lines . " *\n";
    }

    /**
     * Each field of a shape the contract marks as going away, by its name.
     *
     * @param  array<mixed, mixed>  $schema
     * @return array<string, array<mixed, mixed>>
     */
    private function markedIn(array $schema): array
    {
        $marked = [];
        $properties = $schema['properties'] ?? null;

        if (! is_array($properties)) {
            return [];
        }

        foreach ($properties as $name => $property) {
            if (is_array($property) && ($property[self::KEYWORD] ?? null) === true) {
                $marked[strval($name)] = $property;
            }
        }

        return $marked;
    }

    /**
     * What the contract says of a field, on one line and closing no comment.
     *
     * @param  array<mixed, mixed>  $property
     */
    private function described(array $property): string
    {
        $said = $property['description'] ?? null;

        if (! is_string($said)) {
            return '';
        }

        return strval(preg_replace(['~\s+~', '~\*/~'], [' ', '* /'], $said));
    }
}

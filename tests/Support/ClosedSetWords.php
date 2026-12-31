<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Tests\Support;

use function array_key_exists;
use function array_key_first;
use function array_map;
use function array_shift;
use function basename;
use function count;
use function dirname;
use function file_get_contents;
use function glob;
use function implode;
use function is_array;
use function is_string;
use function json_decode;

use const JSON_THROW_ON_ERROR;

use Lemonfiber\Sdk\Concealed;
use LogicException;

/**
 * Every word of a closed set the contract's example answers hold, and each such
 * answer with that word one its set does not list.
 *
 * A closed set lists words, or tells the variants of an object apart by the one
 * word a property may hold, or by the one key they are held under.
 *
 * @phpstan-type Path list<int|string>
 * @phpstan-type Place array{of: string, path: Path, isKey: bool}
 */
final class ClosedSetWords
{
    /** A word no closed set of the contract lists. */
    public const string NEWER = 'a-word-from-a-newer-stack';

    /** @var array<string, array<mixed>> */
    private array $definitions = [];

    /**
     * Every kind the contract gives an example answer of.
     *
     * @return list<string>
     */
    public static function kinds(): array
    {
        $kinds = [];

        $files = glob(self::contract() . '/examples/kinds/*.json');

        if ($files === false) {
            throw new LogicException('the contract holds no example answers');
        }

        foreach ($files as $file) {
            $kinds[] = basename($file, '.json');
        }

        return $kinds;
    }

    /**
     * The contract's example answer of a kind.
     *
     * @return array<mixed>
     */
    public static function example(string $kind): array
    {
        return self::read('/examples/kinds/' . $kind . '.json');
    }

    /**
     * Each place the example answer of a kind holds a word of a closed set.
     *
     * @return list<Place>
     */
    public function placesIn(string $kind): array
    {
        $data = self::under(self::under(self::read('/kinds/' . $kind . '.json'), 'properties'), 'data');

        return $this->places($data, self::example($kind)['data'] ?? null, $kind, []);
    }

    /**
     * A value with the word at a place one its set does not list.
     *
     * @param  Path  $path
     */
    public static function renamed(mixed $value, array $path, bool $isKey): mixed
    {
        if ($path === [] || ! is_array($value)) {
            return self::NEWER;
        }

        $step = array_shift($path);
        $renamed = [];

        foreach ($value as $key => $held) {
            if ($key !== $step) {
                $renamed[$key] = $held;
            } elseif ($isKey && $path === []) {
                $renamed[self::NEWER] = $held;
            } else {
                $renamed[$key] = self::renamed($held, $path, $isKey);
            }
        }

        return $renamed;
    }

    /**
     * A value read from an answer with each secret the reader concealed as it was sent.
     */
    public static function revealed(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::revealed(...), $value);
        }

        return Concealed::revealed($value);
    }

    /**
     * @param  array<mixed>  $schema
     * @param  Path  $path
     * @return list<Place>
     */
    private function places(array $schema, mixed $value, string $of, array $path): array
    {
        $reference = $schema['$ref'] ?? null;

        if (is_string($reference)) {
            $name = basename($reference, '.json');

            return $this->places($this->definition($name), $value, $name, $path);
        }

        $places = [];

        foreach ([...self::under($schema, 'oneOf'), ...self::under($schema, 'anyOf')] as $variant) {
            if (is_array($variant)) {
                $places = [...$places, ...$this->chosen($variant, $value, $of, $path)];
            }
        }

        if (! is_array($value)) {
            return $places;
        }

        foreach ($value as $key => $held) {
            $declared = $this->declared($schema, $key);
            $at = [...$path, $key];
            $places = [...$places, ...$this->places($declared, $held, implode('.', $at), $at)];
        }

        return $places;
    }

    /**
     * What a schema declares of the value held under a key.
     *
     * @param  array<mixed>  $schema
     * @return array<mixed>
     */
    private function declared(array $schema, int|string $key): array
    {
        $candidates = [
            self::under(self::under($schema, 'properties'), $key),
            self::under($schema, 'additionalProperties'),
            self::under($schema, 'items'),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate !== []) {
                return $candidate;
            }
        }

        return [];
    }

    /**
     * The word that says a value is this variant where it is, and what stands under it.
     *
     * @param  array<mixed>  $variant
     * @param  Path  $path
     * @return list<Place>
     */
    private function chosen(array $variant, mixed $value, string $of, array $path): array
    {
        if (array_key_exists('$ref', $variant)) {
            return $this->places($variant, $value, $of, $path);
        }

        if (is_array($value)) {
            return $this->picked($variant, $value, $of, $path);
        }

        if (is_string($value) && ($variant['const'] ?? null) === $value) {
            return [['of' => $of, 'path' => $path, 'isKey' => false]];
        }

        return [];
    }

    /**
     * The tag or the key that picks this variant of an object where it is the one.
     *
     * @param  array<mixed>  $variant
     * @param  array<mixed>  $value
     * @param  Path  $path
     * @return list<Place>
     */
    private function picked(array $variant, array $value, string $of, array $path): array
    {
        $declared = self::under($variant, 'properties');

        foreach ($declared as $tag => $property) {
            if (is_array($property) && array_key_exists('const', $property)) {
                if (($value[$tag] ?? null) !== $property['const']) {
                    return [];
                }

                return [['of' => $of, 'path' => [...$path, $tag], 'isKey' => false], ...$this->places($variant, $value, $of, $path)];
            }
        }

        $key = array_key_first($value);

        if ($key === null || count($value) !== 1 || ! array_key_exists($key, $declared)) {
            return [];
        }

        return [['of' => $of, 'path' => [...$path, $key], 'isKey' => true], ...$this->places($variant, $value, $of, $path)];
    }

    /**
     * @return array<mixed>
     */
    private function definition(string $name): array
    {
        return $this->definitions[$name] ??= self::read('/defs/' . $name . '.json');
    }

    /**
     * @param  array<mixed>  $schema
     * @return array<mixed>
     */
    private static function under(array $schema, int|string $key): array
    {
        $held = $schema[$key] ?? null;

        if (! is_array($held)) {
            return [];
        }

        return $held;
    }

    /**
     * @return array<mixed>
     */
    private static function read(string $path): array
    {
        $document = json_decode((string) file_get_contents(self::contract() . $path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($document)) {
            throw new LogicException($path . ' of the contract holds no object');
        }

        return $document;
    }

    private static function contract(): string
    {
        return dirname(__DIR__, 2) . '/contract/web-api';
    }
}

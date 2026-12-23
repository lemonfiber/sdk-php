<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_all;
use function array_any;
use function array_diff;
use function array_filter;
use function array_is_list;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_values;
use function count;
use function implode;
use function in_array;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;
use function json_encode;
use function sprintf;
use function str_replace;
use function strval;
use function trim;

use UnexpectedValueException;

/**
 * One argument an action takes, read from the JSON Schema the contract gives it.
 *
 * Read into what a PHP constructor parameter needs: the type PHP checks, the
 * type static analysis reads, and the default. An argument the
 * contract gives no default is a parameter a caller must pass. An argument of
 * one of several plain types is a parameter of any of them. A schema this
 * cannot write as a parameter, or a default that is not of the argument's own
 * type, is refused naming the action and the argument, rather than written as
 * a parameter that accepts something else. An argument marked secret is one the
 * action holds concealed.
 *
 * @phpstan-type Argument array{wire: string, param: string, native: string, doc: string, optional: bool, default: mixed, description: string, map: bool, secret: bool}
 */
final readonly class ActionArgument
{
    /** Each JSON type this writes, to the PHP type it is written as. */
    public const array SCALARS = ['string' => 'string', 'boolean' => 'bool', 'integer' => 'int', 'number' => 'float'];
    /** The keywords an argument's schema may hold; any other is a constraint this cannot write. */
    private const array UNDERSTOOD = ['type', 'items', 'additionalProperties', 'default', 'description', 'title', 'format', 'minimum', 'maximum'];

    /** What one item of a list a parameter takes may say of itself where it is one plain type: its format and bounds. */
    private const array AN_ITEM_HOLDS = ['type', 'format', 'minimum', 'maximum'];

    private const string ARRAY = 'array';

    private const string OBJECT = 'object';

    private const string NULL = 'null';

    public function __construct(
        private string $action,
        private string $wire,
        private string $param,
    ) {}

    /**
     * @param  array<mixed, mixed>  $schema
     * @return Argument
     *
     * @throws UnexpectedValueException naming the action and the argument
     */
    public function read(array $schema): array
    {
        $listed = new ListedSchemas()->under($schema, $this->wire);

        if ($listed !== []) {
            throw $this->refusal(sprintf('with a list where a schema belongs: %s', implode(', ', $listed)));
        }

        $mark = new SecretMark();
        $unhonoured = $mark->refusedInArgument($schema, $this->wire);

        if ($unhonoured !== []) {
            throw $this->refusal(sprintf('with a value marked secret where this generator conceals none: %s', implode(', ', $unhonoured)));
        }

        $secret = SecretMark::marks($schema);
        $schema = $mark->without($schema);
        $union = new PlainUnion()->read($schema);

        if ($union !== null) {
            return $this->anyOf($union['branches'], $union['nullable'], $schema, $secret);
        }

        $schema = $this->orNull($schema);
        $beyond = array_diff(array_keys($schema), self::UNDERSTOOD);

        if ($beyond !== []) {
            throw $this->refusal(sprintf('with `%s`, which a parameter cannot hold', implode('`, `', array_map(strval(...), $beyond))));
        }

        ['base' => $base, 'nullable' => $nullable] = $this->named($schema['type'] ?? null);

        if ($base !== self::OBJECT && array_key_exists('additionalProperties', $schema)) {
            throw $this->refusal('with `additionalProperties`, which only a map holds');
        }
        $doc = $this->docType($base, $schema);
        $native = match ($base) {
            self::ARRAY, self::OBJECT => 'array',
            default => self::SCALARS[$base],
        };
        $default = null;

        if ($nullable) {
            $native = '?' . $native;
            $doc .= '|null';
        }

        if (array_key_exists('default', $schema)) {
            $default = $this->defaultOf($schema['default'], $base, $nullable, $schema);
        }

        return [
            'wire' => $this->wire,
            'param' => $this->param,
            'native' => $native,
            'doc' => $doc,
            'optional' => array_key_exists('default', $schema),
            'default' => $default,
            'description' => $this->described($schema['description'] ?? null),
            'map' => $base === self::OBJECT,
            'secret' => $secret,
        ];
    }

    /**
     * An argument of one of several plain types, sent as the one it was given.
     *
     * @param  non-empty-array<string, array<mixed, mixed>>  $branches  each type's own schema, by the type
     * @param  array<mixed, mixed>  $schema
     * @return Argument
     *
     * @throws UnexpectedValueException
     */
    private function anyOf(array $branches, bool $nullable, array $schema, bool $secret): array
    {
        $native = [];
        $doc = [];

        foreach ($branches as $type => $branch) {
            $native[] = self::SCALARS[$type];
            $doc[] = $this->scalarType($type, $branch);
        }

        $orNull = '';
        $default = $schema['default'] ?? null;
        $optional = array_key_exists('default', $schema);
        $fits = match (true) {
            $default === null => $nullable,
            default => array_any(array_keys($branches), fn(string $type): bool => $this->isOf($default, $type)),
        };

        if ($nullable) {
            $orNull = '|null';
        }

        if ($optional && ! $fits) {
            throw $this->notOfItsType($default);
        }

        return [
            'wire' => $this->wire,
            'param' => $this->param,
            'native' => implode('|', $native) . $orNull,
            'doc' => implode('|', $doc) . $orNull,
            'optional' => $optional,
            'default' => $default,
            'description' => $this->described($schema['description'] ?? null),
            'map' => false,
            'secret' => $secret,
        ];
    }

    /**
     * A schema that is one schema or null, written as that schema with null among its types.
     *
     * @param  array<mixed, mixed>  $schema
     * @return array<mixed, mixed>
     */
    private function orNull(array $schema): array
    {
        $either = $schema['anyOf'] ?? null;

        if (! is_array($either) || ! array_is_list($either) || count($either) !== 2) {
            return $schema;
        }

        $rest = array_values(array_filter($either, static fn(mixed $one): bool => $one !== ['type' => self::NULL]));

        if (count($rest) !== 1 || ! is_array($rest[0]) || ! is_string($rest[0]['type'] ?? null)) {
            return $schema;
        }

        unset($schema['anyOf']);

        return [...$rest[0], ...$schema, 'type' => [$rest[0]['type'], self::NULL]];
    }

    /**
     * The one JSON type an argument is, and whether it may also be null.
     *
     * @return array{base: string, nullable: bool}
     *
     * @throws UnexpectedValueException
     */
    private function named(mixed $type): array
    {
        $types = $type;

        if (is_string($type)) {
            $types = [$type];
        }

        if (! is_array($types) || ! array_is_list($types)) {
            throw $this->refusal('with no type');
        }

        $nullable = in_array(self::NULL, $types, true);
        $rest = array_values(array_filter($types, static fn(mixed $one): bool => $one !== self::NULL));

        if (count($rest) !== 1 || ! is_string($rest[0]) || (! in_array($rest[0], [self::ARRAY, self::OBJECT], true) && ! array_key_exists($rest[0], self::SCALARS))) {
            throw $this->refusal(sprintf('as %s, which is not one type a parameter can be', json_encode($type, JSON_UNESCAPED_SLASHES)));
        }

        return ['base' => $rest[0], 'nullable' => $nullable];
    }

    /**
     * The type static analysis reads: a list's item type, a map's value type, and an integer's range.
     *
     * @param  array<mixed, mixed>  $schema
     *
     * @throws UnexpectedValueException
     */
    private function docType(string $base, array $schema): string
    {
        $items = $schema['items'] ?? null;
        $values = $schema['additionalProperties'] ?? null;
        $itemSchema = [];
        $valueSchema = [];

        if (is_array($items)) {
            $itemSchema = $items;
        }

        if (is_array($values)) {
            $valueSchema = $values;
        }

        return match ($base) {
            self::ARRAY => sprintf('list<%s>', new ActionRecord()->shapeOf($items) ?? $this->docType($this->itemType($items), $itemSchema)),
            self::OBJECT => sprintf('array<string, %s>', $this->docType($this->valueType($values), $valueSchema)),
            default => $this->scalarType($base, $schema),
        };
    }

    /**
     * A plain type, with an integer's range where it names one.
     *
     * @param  array<mixed, mixed>  $schema
     *
     * @throws UnexpectedValueException
     */
    private function scalarType(string $base, array $schema): string
    {
        if ($base !== 'integer' || (! array_key_exists('minimum', $schema) && ! array_key_exists('maximum', $schema))) {
            return self::SCALARS[$base];
        }

        $minimum = $schema['minimum'] ?? null;
        $maximum = $schema['maximum'] ?? null;

        if (($minimum !== null && ! is_int($minimum)) || ($maximum !== null && ! is_int($maximum))) {
            throw $this->refusal('with a bound that is not a whole number');
        }

        return sprintf('int<%s, %s>', $minimum ?? 'min', $maximum ?? 'max');
    }

    private function itemType(mixed $items): string
    {
        return $this->plain($items) ?? throw $this->refusal('as a list of something other than one plain type');
    }

    private function valueType(mixed $values): string
    {
        return $this->plain($values) ?? throw $this->refusal('as a map to something other than one plain type');
    }

    /**
     * The one plain type a schema of an item or a value is, where it is one.
     */
    private function plain(mixed $schema): ?string
    {
        if (! is_array($schema) || array_diff(array_keys($schema), self::AN_ITEM_HOLDS) !== []) {
            return null;
        }

        $type = $schema['type'] ?? null;

        if (! is_string($type) || ! array_key_exists($type, self::SCALARS)) {
            return null;
        }

        return $type;
    }

    /**
     * The default, where it is of the argument's own type.
     *
     * @param  array<mixed, mixed>  $schema
     *
     * @throws UnexpectedValueException
     */
    private function defaultOf(mixed $default, string $base, bool $nullable, array $schema): mixed
    {
        $fits = match (true) {
            $default === null => $nullable,
            $base === self::ARRAY => is_array($default) && array_is_list($default) && ($default === [] || (new ActionRecord()->shapeOf($schema['items'] ?? null) === null && $this->allOf($default, $this->itemType($schema['items'] ?? null)))),
            $base === self::OBJECT => is_array($default) && $this->keyedByName($default) && $this->allOf($default, $this->valueType($schema['additionalProperties'] ?? null)),
            default => $this->isOf($default, $base),
        };

        if (! $fits) {
            throw $this->notOfItsType($default);
        }

        return $default;
    }

    /**
     * @param  array<mixed, mixed>  $map
     */
    private function keyedByName(array $map): bool
    {
        return array_all(array_keys($map), static fn(mixed $key): bool => is_string($key));
    }

    /**
     * @param  array<mixed, mixed>  $values
     */
    private function allOf(array $values, string $type): bool
    {
        return array_all($values, fn(mixed $value): bool => $this->isOf($value, $type));
    }

    private function isOf(mixed $value, string $type): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'boolean' => is_bool($value),
            'integer' => is_int($value),
            default => is_int($value) || is_float($value),
        };
    }

    /**
     * The description, as one line a docblock can carry.
     */
    private function described(mixed $description): string
    {
        if (! is_string($description)) {
            return '';
        }

        return trim(str_replace(['*/', "\r\n", "\n", "\r"], ['* /', ' ', ' ', ' '], $description));
    }

    private function notOfItsType(mixed $default): UnexpectedValueException
    {
        return $this->refusal(sprintf('the default %s, which is not of its type', json_encode($default, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)));
    }

    private function refusal(string $what): UnexpectedValueException
    {
        return new UnexpectedValueException(sprintf('The action `%s` gives its argument `%s` %s.', $this->action, $this->wire, $what));
    }
}

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_keys;
use function array_map;
use function implode;
use function is_array;
use function is_int;
use function sprintf;

/**
 * The PHP source of the class saying where each kind's payload holds a marked value, after the header every generated file opens with.
 */
final readonly class SecretsSource
{
    public function __construct(private SchemaTypes $types) {}

    /**
     * @param  array<string, array<array-key, mixed>>  $held  each kind holding one, with the tree {@see SecretsHeld} reads
     */
    public function written(array $held): string
    {
        $entries = '';

        foreach ($held as $kind => $tree) {
            $entries .= sprintf("        %s => %s,\n", $this->types->quoted($kind), $this->literal($tree));
        }

        return sprintf(
            <<<'PHP'

                /**
                 * Where each kind's payload holds a value the contract marks secret.
                 */
                final class Secrets
                {
                    /**
                     * Each kind holding one, with the tree {@see \Lemonfiber\Sdk\Envelope\Concealment} conceals them by.
                     *
                     * @var array<string, array<string, mixed>>
                     */
                    public const array HELD = %s;
                }

                PHP,
            $entries === '' ? '[]' : "[\n" . $entries . '    ]',
        );
    }

    /**
     * @param  array<array-key, mixed>  $tree
     */
    private function literal(array $tree): string
    {
        $entries = array_map(
            fn(int|string $key): string => sprintf('%s => %s', is_int($key) ? $key : $this->types->quoted($key), is_array($tree[$key]) ? $this->literal($tree[$key]) : 'true'),
            array_keys($tree),
        );

        return '[' . implode(', ', $entries) . ']';
    }
}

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

        $written = '[]';

        if ($entries !== '') {
            $written = "[\n" . $entries . '    ]';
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
            $written,
        );
    }

    /**
     * @param  array<array-key, mixed>  $tree
     */
    private function literal(array $tree): string
    {
        $entries = array_map(
            fn(int|string $key): string => $this->entry($key, $tree[$key]),
            array_keys($tree),
        );

        return '[' . implode(', ', $entries) . ']';
    }

    /**
     * One key of a tree and what it holds below it, or `true` where it holds a marked value itself.
     */
    private function entry(int|string $key, mixed $held): string
    {
        $written = 'true';

        if (is_array($held)) {
            $written = $this->literal($held);
        }

        if (is_int($key)) {
            return sprintf('%d => %s', $key, $written);
        }

        return sprintf('%s => %s', $this->types->quoted($key), $written);
    }
}

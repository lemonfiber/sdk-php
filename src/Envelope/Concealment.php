<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Envelope;

use function array_intersect_key;
use function is_array;

use Lemonfiber\Sdk\Concealed;
use SensitiveParameter;

/**
 * Puts every value the contract marks secret behind {@see Concealed}, wherever a payload holds one.
 *
 * Where a payload holds them is a tree: `fields` names each property holding
 * one, `true` where the property is itself marked and a tree where it holds one
 * further in, and `each` is the tree of every value of a list or a map.
 */
final class Concealment
{
    /**
     * `$data` with each value `$held` names concealed. A property that is absent or null stays so.
     *
     * @param  array<array-key, mixed>  $held
     */
    public static function of(#[SensitiveParameter] mixed $data, array $held): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $fields = $held['fields'] ?? null;
        $each = $held['each'] ?? null;

        if (is_array($fields)) {
            foreach (array_intersect_key($fields, $data) as $name => $inner) {
                $data[$name] = match (true) {
                    is_array($inner) => self::of($data[$name], $inner),
                    default => Concealed::hiding($data[$name]),
                };
            }
        }

        if (is_array($each)) {
            foreach ($data as $key => $value) {
                $data[$key] = self::of($value, $each);
            }
        }

        return $data;
    }
}

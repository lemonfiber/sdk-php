<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk;

/**
 * A word of a closed set that this client was not generated with, as it arrived.
 *
 * A closed set is a field whose contract lists the words it may hold: a state,
 * an outcome, the reason work ended. A stack newer than this client may answer,
 * in the interface version this client speaks, with a word the list it was
 * generated with lacks. That word arrives as this rather than as a string, so
 * it is never equal to a word the list holds, `==` included, and a `match`
 * over the listed words reaches its default arm. The word itself is `$word`,
 * exactly as the answer gave it.
 */
final readonly class UnrecognisedWord
{
    public function __construct(public string $word) {}

    /**
     * The word as the listed one it is, or as an unrecognised one where `$listed` lacks it.
     *
     * @template T of string
     *
     * @param  list<T>  $listed  every word the closed set holds, as the generated contract lists them
     * @return T|self
     */
    public static function among(array $listed, string $word): string|self
    {
        foreach ($listed as $known) {
            if ($known === $word) {
                return $known;
            }
        }

        return new self($word);
    }
}

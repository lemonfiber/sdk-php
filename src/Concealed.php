<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk;

use Closure;
use SensitiveParameter;

/**
 * A value the contract marks secret, as a payload or an action carries it.
 *
 * Held where no dump, export, trace or serialisation reaches it: inside a
 * closure, which none of them prints.
 *
 * @template-covariant TValue
 */
final readonly class Concealed
{
    /** What is shown where the value would be. */
    public const string HIDDEN = '(hidden)';

    /** @var Closure(): TValue */
    private Closure $value;

    /**
     * @param TValue $value
     */
    private function __construct(#[SensitiveParameter] mixed $value)
    {
        $this->value = static fn(): mixed => $value;
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => self::HIDDEN];
    }

    /**
     * `$value`, concealed.
     *
     * @template T
     *
     * @param  T  $value
     * @return self<T>
     */
    public static function of(#[SensitiveParameter] mixed $value): self
    {
        return new self($value);
    }

    /**
     * `$value` concealed, as it is where it already was, and nothing where there is none to conceal.
     *
     * @template T
     *
     * @param  T|self<T>|null  $value
     * @return ($value is null ? null : self<T>)
     */
    public static function hiding(#[SensitiveParameter] mixed $value): ?self
    {
        if ($value === null || $value instanceof self) {
            return $value;
        }

        return self::of($value);
    }

    /**
     * The value itself, whether it arrived concealed or as itself.
     *
     * @template T
     *
     * @param  T|self<T>  $value
     * @return T
     */
    public static function revealed(#[SensitiveParameter] mixed $value): mixed
    {
        if ($value instanceof self) {
            return $value->reveal();
        }

        return $value;
    }

    /**
     * The value itself, for the one place that uses it.
     *
     * @return TValue
     */
    public function reveal(): mixed
    {
        return ($this->value)();
    }
}

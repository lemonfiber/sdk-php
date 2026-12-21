<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Tests\Support;

use function array_filter;
use function array_keys;
use function array_slice;

use Closure;

use function count;
use function ini_get;
use function ini_set;
use function json_encode;

use LogicException;

use function ob_get_clean;
use function ob_start;
use function print_r;

use RuntimeException;

use function str_contains;
use function substr;

use Throwable;

use function var_dump;
use function var_export;

/**
 * Every way a value is shown where it is dumped, exported, encoded or written into a trace.
 */
final class Printing
{
    /** How much of a text argument a trace written as text shows. */
    private const int WHAT_A_TRACE_KEEPS = 15;

    /**
     * What each of them shows of `$value`, by its name.
     *
     * @return array<string, string>
     */
    public static function everyWay(mixed $value): array
    {
        return [
            ...self::dumped($value),
            'var_export' => var_export($value, true),
            'json' => (string) json_encode($value),
        ];
    }

    /**
     * What a dump and a trace show of `$value`, by its name: the ways that ask an object what may be said of it.
     *
     * @return array<string, string>
     */
    public static function dumped(mixed $value): array
    {
        $trace = self::thrownBy(static function () use ($value): never {
            (static fn(mixed $value): never => throw new RuntimeException('printed'))($value);
        });

        ob_start();
        var_dump($value);

        return [
            'var_dump' => (string) ob_get_clean(),
            'print_r' => print_r($value, true),
            'a trace' => $trace->getTraceAsString(),
            'a trace exported' => self::framesOf($trace),
        ];
    }

    /**
     * The names of the ways in `$shown` that show any of `$secret` a trace has room for, or that show nothing at all.
     *
     * @param array<string, string> $shown
     *
     * @return list<string>
     */
    public static function revealing(string $secret, array $shown): array
    {
        $start = substr($secret, 0, self::WHAT_A_TRACE_KEEPS);

        return array_keys(array_filter($shown, static fn(string $said): bool => $said === '' || str_contains($said, $start)));
    }

    /**
     * What `$call` throws, with every frame's arguments in its trace whatever `zend.exception_ignore_args` says.
     */
    public static function thrownBy(Closure $call): Throwable
    {
        $ignored = (string) ini_get('zend.exception_ignore_args');
        ini_set('zend.exception_ignore_args', '0');

        try {
            $call();
        } catch (Throwable $thrown) {
            return $thrown;
        } finally {
            ini_set('zend.exception_ignore_args', $ignored);
        }

        throw new LogicException('nothing was thrown');
    }

    /**
     * Every frame of a trace from the call under test to where it threw, printed with its arguments.
     */
    public static function framesOf(Throwable $thrown): string
    {
        $frames = $thrown->getTrace();
        $held = count($frames);

        foreach ($frames as $at => $frame) {
            if ($frame['function'] === 'thrownBy') {
                $held = $at;

                break;
            }
        }

        return print_r(array_slice($frames, 0, $held), true);
    }
}

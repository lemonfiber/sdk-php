<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_any;
use function array_filter;
use function array_is_list;
use function array_keys;
use function array_map;
use function count;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function json_encode;
use function rtrim;
use function sprintf;
use function str_starts_with;
use function trim;

/**
 * The PHP source one action is written as, after the header every generated file opens with.
 *
 * A class per action: a constructor taking each argument by name, with the
 * type and default the contract gives it and the arguments it gives no default
 * first; the arguments carrying the operator's yes named; and `rehearsed()`
 * only where the action takes `dry_run`. An argument marked secret is taken as
 * itself or already concealed, and held concealed.
 *
 * @phpstan-import-type Argument from ActionArgument
 * @phpstan-import-type Action from Actions
 */
final readonly class ActionSource
{
    /** The class every action class imports by its short name. */
    public const array IMPORTED = ['ActionRequest', 'Concealed'];

    public function __construct(private SchemaTypes $types) {}

    /**
     * @param  Action  $action
     */
    public function written(string $class, array $action): string
    {
        $arguments = $this->ordered($action['arguments']);
        $import = '';
        $rehearsal = '';

        if (array_any($arguments, static fn(array $argument): bool => $argument['secret'])) {
            $import = "use Lemonfiber\\Sdk\\Concealed;\n";
        }

        if ($action['rehearsal']) {
            $rehearsal = $this->rehearsal();
        }

        return sprintf(
            <<<'PHP'

                use Lemonfiber\Sdk\ActionRequest;
                %s
                /**
                 * The `%s` action, as the contract lists it.%s
                 */
                final class %s extends ActionRequest
                {
                    /**
                     * The action's name, as the command line spells it.
                     */
                    public const string ACTION = %s;
                %s
                    public function action(): string
                    {
                        return self::ACTION;
                    }

                    /**
                     * @return list<string>
                     */
                    public function consent(): array
                    {
                        return %s;
                    }
                %s
                    /**
                     * @return array<string, mixed>
                     */
                    protected function arguments(): array
                    {
                        return [%s];
                    }
                }

                PHP,
            $import,
            $action['action'],
            $this->consentNote($action['consent']),
            $class,
            $this->types->quoted($action['action']),
            $this->constructor($arguments, $action['consent']),
            $this->literal($action['consent']),
            $rehearsal,
            $this->body($action['arguments']),
        );
    }

    /**
     * The arguments a caller must pass, then those with a default, each in the contract's order.
     *
     * @param  list<Argument>  $arguments
     * @return list<Argument>
     */
    private function ordered(array $arguments): array
    {
        return [
            ...array_filter($arguments, static fn(array $argument): bool => ! $argument['optional']),
            ...array_filter($arguments, static fn(array $argument): bool => $argument['optional']),
        ];
    }

    /**
     * @param  list<string>  $consent
     */
    private function consentNote(array $consent): string
    {
        if ($consent === []) {
            return '';
        }

        return sprintf(
            "\n *\n * `%s` %s the operator's yes to what it would cost.",
            implode('`, `', $consent),
            match (count($consent)) {
                1 => 'carries',
                default => 'carry',
            },
        );
    }

    /**
     * @param  list<Argument>  $arguments
     * @param  list<string>  $consent
     */
    private function constructor(array $arguments, array $consent): string
    {
        if ($arguments === []) {
            return '';
        }

        $docs = '';
        $parameters = '';
        $properties = '';
        $kept = '';

        foreach ($arguments as $argument) {
            $said = $argument['description'];
            $concealed = null;
            $default = '';

            if (in_array($argument['wire'], $consent, true)) {
                $said = trim("Carries the operator's yes. " . $argument['description']);
            }

            if ($argument['secret']) {
                $concealed = new ConcealedArgument($argument);
            }

            $docs .= rtrim(sprintf('     * @param  %s  $%s  %s', $concealed?->documented() ?? $argument['doc'], $argument['param'], $said)) . "\n";
            $declared = $concealed?->declared() ?? 'public readonly ' . $argument['native'];

            if ($argument['optional']) {
                $default = ' = ' . $this->literal($argument['default']);
            }

            $parameters .= sprintf("        %s $%s%s,\n", $declared, $argument['param'], $default);
            $properties .= $concealed?->property() ?? '';
            $kept .= $concealed?->kept() ?? '';
        }

        if ($kept !== '') {
            $kept = "\n" . $kept . '    ';
        }

        return sprintf(
            "%s\n    /**\n%s     */\n    public function __construct(\n%s    ) {%s}\n",
            $properties,
            $docs,
            $parameters,
            $kept,
        );
    }

    private function rehearsal(): string
    {
        return <<<'PHP'

                /**
                 * The same request, asking what it would do rather than doing it.
                 */
                public function rehearsed(): static
                {
                    return $this->asRehearsal();
                }

            PHP;
    }

    /**
     * @param  list<Argument>  $arguments
     */
    private function body(array $arguments): string
    {
        if ($arguments === []) {
            return '';
        }

        $entries = array_map(
            fn(array $argument): string => sprintf("            %s => %s,\n", $this->types->quoted($argument['wire']), $this->sent($argument)),
            $arguments,
        );

        return "\n" . implode('', $entries) . '        ';
    }

    /**
     * How an argument's value travels: a map as an object, so that an empty one is `{}`, and null as itself.
     *
     * @param  Argument  $argument
     */
    private function sent(array $argument): string
    {
        $held = sprintf('$this->%s', $argument['param']);
        $value = $held;

        if ($argument['secret']) {
            $value = new ConcealedArgument($argument)->revealed();
        }

        return match (true) {
            ! $argument['map'] => $value,
            str_starts_with($argument['native'], '?') => sprintf('%s === null ? null : (object) %s', $held, $value),
            default => sprintf('(object) %s', $value),
        };
    }

    private function literal(mixed $value): string
    {
        return match (true) {
            is_array($value) && array_is_list($value) => '[' . implode(', ', array_map($this->literal(...), $value)) . ']',
            is_array($value) => '[' . implode(', ', array_map(fn(int|string $key): string => $this->literal($key) . ' => ' . $this->literal($value[$key]), array_keys($value))) . ']',
            $value === null => 'null',
            $value === true => 'true',
            $value === false => 'false',
            is_string($value) => $this->types->quoted($value),
            default => json_encode($value, JSON_THROW_ON_ERROR),
        };
    }
}

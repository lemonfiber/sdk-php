<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function ltrim;
use function sprintf;
use function str_ends_with;
use function strlen;
use function substr;

/**
 * An action's argument marked secret, as the action's class writes it.
 *
 * Taken as itself or already concealed, held as `Concealed`, and revealed only
 * into the body the action is sent as.
 *
 * @phpstan-import-type Argument from ActionArgument
 */
final readonly class ConcealedArgument
{
    private const string OR_NULL = '|null';

    private bool $nullable;

    /** The type static analysis reads, less the null {@see ActionArgument} writes last. */
    private string $doc;

    /** The type PHP checks, less the mark of a nullable one. */
    private string $native;

    private string $param;

    /**
     * @param  Argument  $argument
     */
    public function __construct(array $argument)
    {
        $this->nullable = str_ends_with($argument['doc'], self::OR_NULL);
        $this->native = $this->lessNull(ltrim($argument['native'], '?'));
        $this->doc = $this->lessNull($argument['doc']);
        $this->param = $argument['param'];
    }

    /**
     * The type its parameter is documented with.
     */
    public function documented(): string
    {
        return sprintf('Concealed<%1$s>|%1$s%2$s', $this->doc, $this->orNull());
    }

    /**
     * The type its parameter is declared with, kept out of the arguments a trace prints.
     */
    public function declared(): string
    {
        return sprintf('#[\SensitiveParameter] Concealed|%s%s', $this->native, $this->orNull());
    }

    /**
     * The property it is held in.
     */
    public function property(): string
    {
        return sprintf(
            "\n    /** @var Concealed<%s>%s */\n    public readonly %sConcealed $%s;\n",
            $this->doc,
            $this->orNull(),
            $this->nullMark(),
            $this->param,
        );
    }

    /**
     * The statement that puts the parameter in the property.
     */
    public function kept(): string
    {
        return sprintf('        $this->%1$s = Concealed::hiding($%1$s);' . "\n", $this->param);
    }

    /**
     * The value revealed, as null where there is none.
     */
    public function revealed(): string
    {
        return sprintf('$this->%s%s->reveal()', $this->param, $this->nullMark());
    }

    private function lessNull(string $type): string
    {
        if (! str_ends_with($type, self::OR_NULL)) {
            return $type;
        }

        return substr($type, 0, -strlen(self::OR_NULL));
    }

    /**
     * The `?` a nullable type is marked with, or nothing.
     */
    private function nullMark(): string
    {
        if (! $this->nullable) {
            return '';
        }

        return '?';
    }

    private function orNull(): string
    {
        if (! $this->nullable) {
            return '';
        }

        return self::OR_NULL;
    }
}

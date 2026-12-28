<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Scripts;

use function array_keys;
use function array_map;
use function array_values;
use function implode;
use function is_array;
use function json_encode;
use function sprintf;
use function str_contains;

use UnexpectedValueException;

/**
 * The PHP source a contract's kinds are written as.
 *
 * Every file opens with the same header naming where it came from, so a reader
 * who finds one of these knows the artefact behind it. The header names the
 * vendored copy without its layout or its revision, so the same content is
 * written as the same bytes whichever layout or revision it was taken from;
 * the revision and the wire version are stated once, in `Contract`.
 *
 * @phpstan-import-type Action from Actions
 * @phpstan-import-type Words from HouseholdWords
 */
final readonly class GeneratedSource
{
    /** The classes every envelope class imports by their short names. */
    public const array IMPORTED = ['Concealed', 'Envelope', 'Payload', 'UnexpectedKind'];

    private const string NAMESPACE = 'Lemonfiber\\Sdk\\Generated';

    /** One enum case, as each generated enum writes it: its name and its value. */
    private const string CASE = "    case %s = %s;\n";

    private SchemaTypes $types;

    private GoingAway $goingAway;

    public function __construct(
        private string $stamp,
        private int $version,
        private ShapePlan $plan,
    ) {
        $this->types = new SchemaTypes($plan);
        $this->goingAway = new GoingAway();
    }

    /**
     * @param  array<mixed, mixed>  $schema
     *
     * @throws UnexpectedValueException naming the reference, where the kind holds one that resolves to no definition
     */
    public function envelopeClass(string $kind, string $name, array $schema): string
    {
        $properties = $schema['properties'] ?? null;
        $payload = null;
        $type = SchemaTypes::UNKNOWN;
        $also = [];

        if (is_array($properties)) {
            $payload = $properties['data'] ?? null;
        }

        if (is_array($payload)) {
            $type = $this->types->typeOf($payload);
            $also = [$payload];
        }

        $aliases = $this->aliases($name . 'Envelope', $also);

        return $this->header() . sprintf(
            <<<'PHP'

                %suse Lemonfiber\Sdk\Envelope\Envelope;
                use Lemonfiber\Sdk\Envelope\Payload;
                use Lemonfiber\Sdk\Exception\UnexpectedKind;

                /**
                 * The `%s` envelope, shaped as the contract describes it.
                 *
                %s%s * @phpstan-type Data %s
                 */
                final class %sEnvelope
                {
                    /**
                     * The kind an envelope must carry to be read as this one.
                     */
                    public const Kind KIND = Kind::%s;

                    /**
                     * The same envelope with its payload typed by its kind.
                     *
                     * @param  Envelope<mixed>  $envelope
                     * @return Envelope<Data>
                     *
                     * @throws UnexpectedKind
                     */
                    public static function in(Envelope $envelope): Envelope
                    {
                        /** @var Data $data */
                        $data = Payload::under(self::KIND, $envelope);

                        return new Envelope($envelope->apiVersion, $envelope->kind, $data, $envelope->host, $envelope->job);
                    }
                }

                PHP,
            $this->concealing($type . $aliases),
            $kind,
            $this->goingAway->lines($this->plan->namedOn($name . 'Envelope')),
            $aliases,
            $type,
            $name,
            $name,
        );
    }

    /**
     * The class every shape more than one kind carries is named on, once.
     *
     * @throws UnexpectedValueException naming the reference, where a shape holds one that resolves to no definition
     */
    public function shapesClass(): string
    {
        $aliases = $this->aliases(ShapePlan::SHARED, []);
        $import = $this->concealing($aliases);

        if ($import !== '') {
            $import .= "\n";
        }

        return $this->header() . sprintf(
            <<<'PHP'

                %s/**
                 * Every shape more than one kind carries, each named once and imported where it is used.
                 *
                %s%s */
                final class %s {}

                PHP,
            $import,
            $this->goingAway->lines($this->plan->namedOn(ShapePlan::SHARED)),
            $aliases,
            ShapePlan::SHARED,
        );
    }

    /**
     * @param  array<string, string>  $named  class name to the kind it came from
     */
    public function kindEnum(array $named): string
    {
        $cases = '';

        foreach ($named as $name => $kind) {
            $cases .= sprintf(self::CASE, $name, $this->types->quoted($kind));
        }

        return $this->header() . sprintf(
            <<<'PHP'

                /**
                 * Every kind the contract describes, and the only ones this package reads.
                 */
                enum Kind: string
                {
                %s}

                PHP,
            $cases,
        );
    }

    /**
     * @param  array<string, array{code: string, status: int, description: string}>  $refusals  case name to the refusal it came from
     */
    public function refusalEnum(array $refusals): string
    {
        $cases = '';

        foreach ($refusals as $name => $refusal) {
            $cases .= sprintf(self::CASE, $name, $this->types->quoted($refusal['code']));
        }

        return $this->header() . sprintf(
            <<<'PHP'

                /**
                 * Every code the contract lists a refusal as carrying.
                 *
                 * A code this list does not name is read by its status alone. What the
                 * contract says of each code is in {@see RefusalStatus} and
                 * {@see RefusalDescription}.
                 */
                enum RefusalCode: string
                {
                %s
                    /**
                     * The case a code names, or none where there is no code or one this list does not name.
                     */
                    public static function of(?string $code): ?self
                    {
                        return $code === null ? null : self::tryFrom($code);
                    }

                    /**
                     * The status a refusal carrying this code is answered with.
                     */
                    public function status(): int
                    {
                        return RefusalStatus::of($this);
                    }

                    /**
                     * The registry's own line about this code.
                     */
                    public function description(): string
                    {
                        return RefusalDescription::of($this);
                    }
                }

                PHP,
            $cases,
        );
    }

    /**
     * @param  array<string, array{code: string, status: int, description: string}>  $refusals  case name to the refusal it came from
     */
    public function refusalStatusClass(array $refusals): string
    {
        $arms = '';

        foreach ($refusals as $name => $refusal) {
            $arms .= sprintf("            RefusalCode::%s => %d,\n", $name, $refusal['status']);
        }

        return $this->refusalTable('RefusalStatus', 'The status each refusal code is answered with.', 'int', $arms);
    }

    /**
     * @param  array<string, array{code: string, status: int, description: string}>  $refusals  case name to the refusal it came from
     */
    public function refusalDescriptionClass(array $refusals): string
    {
        $arms = '';

        foreach ($refusals as $name => $refusal) {
            $arms .= sprintf("            RefusalCode::%s => %s,\n", $name, $this->types->quoted($refusal['description']));
        }

        return $this->refusalTable('RefusalDescription', 'The registry\'s own line about each refusal code.', 'string', $arms);
    }

    /**
     * @param  array<string, array{action: string, disturbs: bool, rehearsal: bool}>  $actions  case name to the action it came from
     */
    public function keyCallableEnum(array $actions): string
    {
        $cases = '';
        $disturbs = '';
        $rehearsal = '';

        foreach ($actions as $name => $action) {
            $cases .= sprintf(self::CASE, $name, $this->types->quoted($action['action']));
            $disturbs .= sprintf("            self::%s => %s,\n", $name, json_encode($action['disturbs'], JSON_THROW_ON_ERROR));
            $rehearsal .= sprintf("            self::%s => %s,\n", $name, json_encode($action['rehearsal'], JSON_THROW_ON_ERROR));
        }

        return $this->header() . sprintf(
            <<<'PHP'

                /**
                 * Every action an integration key may call, in the contract's order; any other is refused to a key.
                 */
                enum KeyCallableAction: string
                {
                %s
                    /**
                     * The case an action names, or none where a key may not call it.
                     */
                    public static function of(string $action): ?self
                    {
                        return self::tryFrom($action);
                    }

                    /**
                     * Whether calling it disturbs the running system.
                     */
                    public function disturbs(): bool
                    {
                        return match ($this) {
                %s        };
                    }

                    /**
                     * Whether it takes `dry_run`, so it can be rehearsed before the real call is offered.
                     */
                    public function rehearsal(): bool
                    {
                        return match ($this) {
                %s        };
                    }
                }

                PHP,
            $cases,
            $disturbs,
            $rehearsal,
        );
    }

    /**
     * @param  Action  $action
     */
    public function actionClass(string $class, array $action): string
    {
        return $this->header() . new ActionSource($this->types)->written($class, $action);
    }

    /**
     * @param  Words  $words
     */
    public function householdWordsClass(array $words): string
    {
        $examples = [];

        foreach ($words['examples'] as $example) {
            $examples[] = sprintf("['text' => %s, 'names' => %s]", $this->types->quoted($example['text']), $this->types->quoted($example['names']));
        }

        return $this->header() . sprintf(
            <<<'PHP'

                /**
                 * What a member's surface may not show, as the contract publishes it.
                 */
                final class HouseholdWords
                {
                    /**
                     * Every service, engine and tunnel named, the bundle's parts with hyphens read as spaces.
                     *
                     * @var list<string>
                     */
                    public const array NAMES = %s;

                    /**
                     * Every term for how the stack is built and run.
                     *
                     * @var list<string>
                     */
                    public const array TERMS = %s;

                    /**
                     * Every unit a size or a rate is written in.
                     *
                     * @var list<string>
                     */
                    public const array SIZES = %s;

                    /**
                     * Every mark that shows an address or a rate wherever it is written.
                     *
                     * @var list<string>
                     */
                    public const array MARKS = %s;

                    /**
                     * Every name lemonfiber gives its own things, each with what it names, rendered in every locale as declared.
                     *
                     * @var array<string, string>
                     */
                    public const array DECLARED = %s;

                    /**
                     * Texts a version, an address, a size or a rate makes unfit, each with what in it a member may not be shown.
                     *
                     * @var list<array{text: string, names: string}>
                     */
                    public const array EXAMPLES = %s;
                }

                PHP,
            $this->wordsOf($words['names']),
            $this->wordsOf($words['terms']),
            $this->wordsOf($words['sizes']),
            $this->wordsOf($words['marks']),
            $this->listOf(array_map(fn(string $name, string $names): string => $this->types->quoted($name) . ' => ' . $this->types->quoted($names), array_keys($words['declared']), $words['declared'])),
            $this->listOf($examples),
        );
    }

    /**
     * @param  array<string, array<array-key, mixed>>  $held  kind to where its payload holds a value marked secret
     */
    public function secretsClass(array $held): string
    {
        return $this->header() . new SecretsSource($this->types)->written($held);
    }

    /**
     * @param  array<string, array<mixed, mixed>>  $named  every definition the plan names, by name
     */
    public function closedWordsClass(array $named): string
    {
        return $this->header() . new ClosedWordsSource($this->types)->written($named);
    }

    public function contractClass(): string
    {
        return $this->header() . sprintf(
            <<<'PHP'

                /**
                 * What the vendored contract artefact states about itself.
                 */
                final class Contract
                {
                    /**
                     * The wire version these types were generated from.
                     */
                    public const int API_VERSION = %d;

                    /**
                     * The lemonfiber revision the artefact was vendored from.
                     */
                    public const string SOURCE = %s;
                }

                PHP,
            $this->version,
            $this->types->quoted($this->stamp),
        );
    }

    /**
     * `$words` as an array literal of one quoted word to a line inside a constant.
     *
     * @param  list<string>  $words
     */
    private function wordsOf(array $words): string
    {
        return $this->listOf(array_map($this->types->quoted(...), $words));
    }

    /**
     * `$entries`, each already PHP source, as an array literal of one entry to a line inside a constant.
     *
     * @param  list<string>  $entries
     */
    private function listOf(array $entries): string
    {
        if ($entries === []) {
            return '[]';
        }

        return "[\n" . implode('', array_map(static fn(string $entry): string => '        ' . $entry . ",\n", $entries)) . '    ]';
    }

    /**
     * The import a class needs where a type it names is concealed, or nothing where none is.
     */
    private function concealing(string $types): string
    {
        if (! str_contains($types, 'Concealed<')) {
            return '';
        }

        return "use Lemonfiber\Sdk\Concealed;\n";
    }

    /**
     * The docblock lines naming what an owner names and importing what it uses
     * from elsewhere, each ending in a line break.
     *
     * @param  list<array<mixed, mixed>>  $also  schemas beside the class's own definitions whose references it imports
     */
    private function aliases(string $class, array $also): string
    {
        $own = $this->plan->namedOn($class);
        $lines = '';

        foreach ($this->plan->importsFor($class, [...array_values($own), ...$also]) as $alias => $from) {
            $lines .= sprintf(" * @phpstan-import-type %s from %s\n", $alias, $from);
        }

        foreach ($own as $alias => $schema) {
            $lines .= sprintf(" * @phpstan-type %s %s\n", $alias, $this->types->typeOf($schema, $alias));
        }

        return $lines;
    }

    /**
     * One thing the contract says of every refusal code, as a class answering it for a code.
     */
    private function refusalTable(string $class, string $summary, string $type, string $arms): string
    {
        return $this->header() . sprintf(
            <<<'PHP'

                /**
                 * %s
                 */
                final class %s
                {
                    public static function of(RefusalCode $code): %s
                    {
                        return match ($code) {
                %s        };
                    }
                }

                PHP,
            $summary,
            $class,
            $type,
            $arms,
        );
    }

    private function header(): string
    {
        return sprintf(
            <<<'PHP'
                <?php

                // Generated from the contract vendored under contract/. Do not edit.
                // Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
                // Regenerate with `composer contract:generate`.

                declare(strict_types=1);

                namespace %s;

                PHP,
            self::NAMESPACE,
        );
    }
}

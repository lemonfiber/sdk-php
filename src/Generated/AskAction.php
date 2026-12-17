<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `ask` action, as the contract lists it.
 */
final class AskAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'ask';

    /**
     * @param  string|null  $name  Who an action addressed to somebody in the household is for, as they sign in.
     * @param  string|null  $id  The thing an action is about, by its id: the title or episode a player's progress is on or a subtitle is flagged on, by the identifier the shelf lists it under, the title a member asks for, by the identifier their search listed it under, the wake a phone confirms, or the cleanup plan the operator applies, by the id drawing it answered.
     * @param  string|null  $kind  Whether the title asked for is a series, a film, music or books, as a page of a member's search names it: `tv`, `movies`, `music` or `books`.
     * @param  list<int<0, max>>  $seasons  The seasons of a series asked for. None names every season not already here or on its way.
     * @param  string|null  $unit  What is asked for within music or books, as a page of a member's search names it: `album` or `artist`, `book`, `author` or `series`. Absent asks for an album or a book.
     * @param  string|null  $found  The token a page of a member's search vouched for the title asked for with, handed back as the page gave it.
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $id = null,
        public readonly ?string $kind = null,
        public readonly array $seasons = [],
        public readonly ?string $unit = null,
        public readonly ?string $found = null,
    ) {}

    public function action(): string
    {
        return self::ACTION;
    }

    /**
     * @return list<string>
     */
    public function consent(): array
    {
        return [];
    }

    /**
     * The same request, asking what it would do rather than doing it.
     */
    public function rehearsed(): static
    {
        return $this->asRehearsal();
    }

    /**
     * @return array<string, mixed>
     */
    protected function arguments(): array
    {
        return [
            'name' => $this->name,
            'id' => $this->id,
            'kind' => $this->kind,
            'seasons' => $this->seasons,
            'unit' => $this->unit,
            'found' => $this->found,
        ];
    }
}

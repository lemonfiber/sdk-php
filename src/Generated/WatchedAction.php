<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `watched` action, as the contract lists it.
 */
final class WatchedAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'watched';

    /**
     * @param  string|null  $name  Who an action addressed to somebody in the household is for, as they sign in.
     * @param  string|null  $id  The thing an action is about, by its id: the title or episode a player's progress is on or a subtitle is flagged on, by the identifier the shelf lists it under, the title a member asks for, by the identifier their search listed it under, the wake a phone confirms, or the cleanup plan the operator applies, by the id drawing it answered.
     * @param  int<0, max>|null  $position  How far into it the member is, in whole seconds.
     * @param  bool|null  $ended  Whether the member finished it. Absent says nothing about finishing, which is a position like any other.
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $id = null,
        public readonly ?int $position = null,
        public readonly ?bool $ended = null,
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
            'position' => $this->position,
            'ended' => $this->ended,
        ];
    }
}

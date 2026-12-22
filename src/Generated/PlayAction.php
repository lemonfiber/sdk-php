<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Concealed;

/**
 * The `play` action, as the contract lists it.
 */
final class PlayAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'play';

    /** @var Concealed<string>|null */
    public readonly ?Concealed $pass;

    /**
     * @param  string|null  $device  The id a player keeps for the device it plays on, which a grant, a browser's play and a channel opened for a browser open a session for.
     * @param  string|null  $id  The thing an action is about, by its id: the title or episode a player's progress is on or a subtitle is flagged on, by the identifier the shelf lists it under, the title a member asks for, by the identifier their search listed it under, the wake a phone confirms, or the cleanup plan the operator applies, by the id drawing it answered.
     * @param  Concealed<string>|string|null  $pass  The pass a browser holds, handed back for a new one around the same session.
     */
    public function __construct(
        public readonly ?string $device = null,
        public readonly ?string $id = null,
        #[\SensitiveParameter] Concealed|string|null $pass = null,
    ) {
        $this->pass = Concealed::hiding($pass);
    }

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
            'device' => $this->device,
            'id' => $this->id,
            'pass' => $this->pass?->reveal(),
        ];
    }
}

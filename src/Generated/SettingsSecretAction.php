<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Concealed;

/**
 * The `settings-secret` action, as the contract lists it.
 */
final class SettingsSecretAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'settings-secret';

    /** @var Concealed<string>|null */
    public readonly ?Concealed $value;

    /**
     * @param  string|null  $secret  The secret a value is entered for, as the settings read and a service held back name it.
     * @param  Concealed<string>|string|null  $value  What to change the key to, or the value a secret is entered with, written as exactly itself and never where it is debugged.
     */
    public function __construct(
        public readonly ?string $secret = null,
        #[\SensitiveParameter] Concealed|string|null $value = null,
    ) {
        $this->value = Concealed::hiding($value);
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
            'secret' => $this->secret,
            'value' => $this->value?->reveal(),
        ];
    }
}

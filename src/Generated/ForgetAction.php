<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `forget` action, as the contract lists it.
 *
 * `confirm` carries the operator's yes to what it would cost.
 */
final class ForgetAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'forget';

    /**
     * @param  bool  $confirm  Carries the operator's yes. Whether a cost the action would incur was agreed to in advance.
     * @param  string|null  $unseen  The listing of everything lemonfiber keeps, as it named itself, that is agreed to be removed though Docker does not say whether a service still runs. An answer of its own that no other stands for.
     */
    public function __construct(
        public readonly bool $confirm = false,
        public readonly ?string $unseen = null,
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
        return ['confirm'];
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
            'confirm' => $this->confirm,
            'unseen' => $this->unseen,
        ];
    }
}

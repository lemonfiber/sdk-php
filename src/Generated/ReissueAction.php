<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `reissue` action, as the contract lists it.
 *
 * `confirm` carries the operator's yes to what it would cost.
 */
final class ReissueAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'reissue';

    /**
     * @param  string|null  $name  Who an action addressed to somebody in the household is for, as they sign in.
     * @param  bool  $withCode  Whether a one-time code is given beside the personal link, for a device nobody can type a password on.
     * @param  bool  $lost  Whether a device of theirs is lost, so the request service is asked to sign everybody out too. Unconfirmed, what that comes to is said and nothing is done.
     * @param  bool  $confirm  Carries the operator's yes. Whether a cost the action would incur was agreed to in advance.
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly bool $withCode = false,
        public readonly bool $lost = false,
        public readonly bool $confirm = false,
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
            'name' => $this->name,
            'with_code' => $this->withCode,
            'lost' => $this->lost,
            'confirm' => $this->confirm,
        ];
    }
}

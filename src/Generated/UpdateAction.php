<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `update` action, as the contract lists it.
 *
 * `offer`, `confirm`, `approved` carry the operator's yes to what it would cost.
 */
final class UpdateAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'update';

    /**
     * @param  bool  $wait  Whether anything still downloading is let finish before the stop.
     * @param  bool  $interrupt  Whether anything still downloading is interrupted, which an update asks to be told.
     * @param  string|null  $service  The one service to act on instead of the whole stack.
     * @param  string|null  $offer  Carries the operator's yes. What was read before answering — the offer a repair's yes was read in, the listing a restore's was, what a replacement would stop — as it named itself.
     * @param  bool  $confirm  Carries the operator's yes. Whether a cost the action would incur was agreed to in advance.
     * @param  list<string>  $approved  Carries the operator's yes. Every value a recipe would carry elsewhere that is approved, as `value@destination`, every privileged shape, as `shape@service`, and every credential granted to a plugin, as `setting@plugin`, exactly as the reading lists them.
     */
    public function __construct(
        public readonly bool $wait = false,
        public readonly bool $interrupt = false,
        public readonly ?string $service = null,
        public readonly ?string $offer = null,
        public readonly bool $confirm = false,
        public readonly array $approved = [],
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
        return ['offer', 'confirm', 'approved'];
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
            'wait' => $this->wait,
            'interrupt' => $this->interrupt,
            'service' => $this->service,
            'offer' => $this->offer,
            'confirm' => $this->confirm,
            'approved' => $this->approved,
        ];
    }
}

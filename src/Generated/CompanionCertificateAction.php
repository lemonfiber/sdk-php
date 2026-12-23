<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Concealed;

/**
 * The `companion-certificate` action, as the contract lists it.
 *
 * `offer` carries the operator's yes to what it would cost.
 */
final class CompanionCertificateAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'companion-certificate';

    /** @var Concealed<string>|null */
    public readonly ?Concealed $password;

    /**
     * @param  Concealed<string>|string|null  $password  The operator password, given again with a yes that asks for it.
     * @param  string|null  $offer  Carries the operator's yes. What was read before answering — the offer a repair's yes was read in, the listing a restore's was, what a replacement would stop — as it named itself.
     */
    public function __construct(
        #[\SensitiveParameter] Concealed|string|null $password = null,
        public readonly ?string $offer = null,
    ) {
        $this->password = Concealed::hiding($password);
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
        return ['offer'];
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
            'password' => $this->password?->reveal(),
            'offer' => $this->offer,
        ];
    }
}

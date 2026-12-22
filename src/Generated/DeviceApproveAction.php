<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;
use Lemonfiber\Sdk\Concealed;

/**
 * The `device-approve` action, as the contract lists it.
 */
final class DeviceApproveAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'device-approve';

    /** @var Concealed<string>|null */
    public readonly ?Concealed $code;

    /**
     * @param  Concealed<string>|string|null  $code  The code another device's own app shows, which a member approves for their own account.
     */
    public function __construct(
        #[\SensitiveParameter] Concealed|string|null $code = null,
    ) {
        $this->code = Concealed::hiding($code);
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
            'code' => $this->code?->reveal(),
        ];
    }
}

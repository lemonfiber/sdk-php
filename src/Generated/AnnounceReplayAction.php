<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `announce-replay` action, as the contract lists it.
 */
final class AnnounceReplayAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'announce-replay';

    /**
     * @param  string|null  $line  What the household's line carries, as `<down>/<up>`, where the operator knows; or the announce line a replay decides, as the channel delivered it.
     * @param  string|null  $tracker  The tracker an announce line was announced on.
     * @param  string|null  $filter  The one filter an announce line is held against, or every filter where absent.
     */
    public function __construct(
        public readonly ?string $line = null,
        public readonly ?string $tracker = null,
        public readonly ?string $filter = null,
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
            'line' => $this->line,
            'tracker' => $this->tracker,
            'filter' => $this->filter,
        ];
    }
}

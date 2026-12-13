<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `logs-export` action, as the contract lists it.
 */
final class LogsExportAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'logs-export';

    /**
     * @param  list<string>  $forms  The forms to act on.
     * @param  list<string>  $services  The services to act on, leaving the rest of the form alone.
     * @param  int<0, max>|null  $tail  How many of each service's latest log lines to read, as `GET /api/logs` reads them.
     * @param  string|null  $severity  The least severity a log line declares to be kept: one of the words a log line's severity is shown as.
     * @param  string|null  $text  Text a log line contains, regardless of case, to be kept.
     */
    public function __construct(
        public readonly array $forms = [],
        public readonly array $services = [],
        public readonly ?int $tail = null,
        public readonly ?string $severity = null,
        public readonly ?string $text = null,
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
            'forms' => $this->forms,
            'services' => $this->services,
            'tail' => $this->tail,
            'severity' => $this->severity,
            'text' => $this->text,
        ];
    }
}

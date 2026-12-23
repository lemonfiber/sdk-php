<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\ActionRequest;

/**
 * The `subtitles-fetch` action, as the contract lists it.
 */
final class SubtitlesFetchAction extends ActionRequest
{
    /**
     * The action's name, as the command line spells it.
     */
    public const string ACTION = 'subtitles-fetch';

    /**
     * @param  string|null  $mediaType  The media type a quality choice applies to, or the one item a subtitle fetch is for is filed as.
     * @param  string|int|null  $itemId  The curator's own id for the one item a subtitle fetch is for, as the subtitles read lists each item missing a language, filed as the media type beside it; every item missing a wanted language where absent.
     */
    public function __construct(
        public readonly ?string $mediaType = null,
        public readonly string|int|null $itemId = null,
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
            'media_type' => $this->mediaType,
            'item_id' => $this->itemId,
        ];
    }
}

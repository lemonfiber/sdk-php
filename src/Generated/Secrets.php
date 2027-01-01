<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

/**
 * Where each kind's payload holds a value the contract marks secret.
 */
final class Secrets
{
    /**
     * Each kind holding one, with the tree {@see \Lemonfiber\Sdk\Envelope\Concealment} conceals them by.
     *
     * @var array<string, array<string, mixed>>
     */
    public const array HELD = [
        'administrator-reset' => ['fields' => ['password' => true]],
        'admission' => ['fields' => ['token' => true]],
        'grant' => ['fields' => ['token' => true]],
        'invitation' => ['fields' => ['code' => true, 'join' => true, 'link' => true]],
        'key-claim' => ['fields' => ['link' => true]],
        'minted-key' => ['fields' => ['secret' => true]],
        'play' => ['fields' => ['stream_from' => true]],
        'sign-in-code' => ['fields' => ['code' => true, 'waiting' => true]],
        'tuned' => ['fields' => ['direct' => true, 'transcoded' => true]],
    ];
}

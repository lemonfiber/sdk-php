<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Envelope\Payload;
use Lemonfiber\Sdk\Exception\UnexpectedKind;

/**
 * The `settings` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Choosable from Shapes
 * @phpstan-import-type PluginProving from Shapes
 * @phpstan-import-type StackMoveTaken from Shapes
 * @phpstan-import-type Unchecked from Shapes
 * @phpstan-import-type Unsettled from Shapes
 * @phpstan-import-type Unstopped from Shapes
 * @phpstan-import-type Unvetted from Shapes
 * @phpstan-import-type Waiting from Shapes
 * @phpstan-import-type Wiring from Shapes
 * @phpstan-type Owner array{of: 'core'}|array{namespace: string, of: 'namespace'}
 * @phpstan-type Reader array{default?: string|null, met: bool, needs: array<string, list<string>>, service: string, variable: string}
 * @phpstan-type ReaderDefault array{default?: string|null, met: bool, service: string, variable: string}
 * @phpstan-type SecretEntered array{claimed?: list<Wiring>, deferred?: list<string>, held: bool, proved: list<PluginProving>, restarts: list<string>, secret: string, starts: list<string>, stopped: list<string>, unasked?: string|null, unchecked?: list<Unchecked>, unrestarted?: string|null, unstopped: list<Unstopped>, whose: Owner}
 * @phpstan-type SecretFrom 'operator'|'recipe'|'granted'|'minted'
 * @phpstan-type SecretRead array{from?: SecretFrom|null, held: bool, name: string, readers: list<Reader>, whose: Owner}
 * @phpstan-type SettingChange array{agreement: string, applied: bool, claimed?: list<Wiring>, deferred?: list<string>, proved: list<PluginProving>, regenerates: list<string>, restarts: list<string>, settings: list<SettingMove>, starts: list<string>, stopped: list<string>, unasked?: string|null, unchecked?: list<Unchecked>, unrestarted?: string|null, unstopped: list<Unstopped>, waiting: list<Waiting>}
 * @phpstan-type SettingDefault array{of: 'core', value: string}|array{of: 'declared', value: string}|array{of: 'per-reader', readers: list<ReaderDefault>}|array{of: 'none'}
 * @phpstan-type SettingMove array{consequence?: string|null, default: SettingDefault, setting: string, value?: string|null, was?: string|null}
 * @phpstan-type SettingRead array{choices?: list<Choosable>|null, default?: string|null, description?: string|null, environment?: string|null, name: string, note?: string|null, readers: list<Reader>, value?: string|null, whose: Owner}
 * @phpstan-type SettingsReport array{change?: SettingChange|null, entered?: SecretEntered|null, guards?: list<StackMoveTaken>, rehearsed: bool, secrets: list<SecretRead>, settings: list<SettingRead>, unsettled?: list<Unsettled>, unvetted?: Unvetted|null, waiting: list<Waiting>, watched?: string|null}
 * @phpstan-type Data SettingsReport
 */
final class SettingsEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Settings;

    /**
     * The same envelope with its payload typed by its kind.
     *
     * @param  Envelope<mixed>  $envelope
     * @return Envelope<Data>
     *
     * @throws UnexpectedKind
     */
    public static function in(Envelope $envelope): Envelope
    {
        /** @var Data $data */
        $data = Payload::under(self::KIND, $envelope);

        return new Envelope($envelope->apiVersion, $envelope->kind, $data, $envelope->host, $envelope->job);
    }
}

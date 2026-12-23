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
 * The `wizard` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Choosable from Shapes
 * @phpstan-import-type SetUp from Shapes
 * @phpstan-import-type SettingReport from Shapes
 * @phpstan-import-type Validation from Shapes
 * @phpstan-type GuardQuestion array{asks: 'choice', choices: list<Choosable>, default?: string|null, description?: string|null, setting: string}|array{asks: 'value', description?: string|null, needs: array<string, list<string>>, setting: string}|array{asks: 'secret', needs: array<string, list<string>>, secret: string, why: string}
 * @phpstan-type Locale string
 * @phpstan-type Phase 'in-progress'|'reviewing'|'applying'|'applied'
 * @phpstan-type Ran bool
 * @phpstan-type SetupHouse array{locale: Locale, zone: Zone}
 * @phpstan-type StorageFinding array{found: 'links', inferred_from?: string|null}|array{found: 'copy-only', limitation?: string|null}|array{found: 'untested', reason: string}
 * @phpstan-type WizardReport array{asks: bool, at: WizardStep, guard: list<GuardQuestion>, house: SetupHouse, offered: bool, phase: Phase, plan: list<SettingReport>, proof?: Validation|null, ready_for_review: bool, rehearsed: Ran, setup: SetUp, storage?: StorageFinding|null, unanswered: list<WizardStep>, written: list<string>}
 * @phpstan-type WizardStep 'welcome'|'preflight'|'prerequisites'|'protocols'|'vpn'|'data-location'|'credentials'|'indexer-protocol'|'provider'|'service-user'|'library'|'household'|'notifications'|'autostart'|'review'
 * @phpstan-type Zone string
 * @phpstan-type Data WizardReport
 */
final class WizardEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Wizard;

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

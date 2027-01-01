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
 * The `uninstall` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type StillGoing from Shapes
 * @phpstan-import-type UninstallBackups from Shapes
 * @phpstan-import-type Unread from Shapes
 * @phpstan-type Coming array{name: string, progress: int}
 * @phpstan-type Foreign array{at: string, bytes: int, files: int}
 * @phpstan-type Item array{bytes?: int|null, kept?: string|null, name: string, secret: bool, sort: Sort, what: string}
 * @phpstan-type Outside array{by_hand: string, found: bool, what: string, why: string}
 * @phpstan-type Sort 'container'|'network'|'image'|'path'|'job'
 * @phpstan-type Tier 'stop'|'services'|'configuration'|'media'
 * @phpstan-type Uninstall array{manifest: UninstallManifest, rehearsed: bool, removal: UninstallRemoval, still_going?: list<StillGoing>}
 * @phpstan-type UninstallConfidence array{complete: bool, unread: list<string>}
 * @phpstan-type UninstallLeft array{by_hand: string, name: string, why: string}
 * @phpstan-type UninstallManifest array{agreement: string, backup?: string|null, backups?: UninstallBackups|null, bytes: int, coming: list<Coming>, coming_unread?: list<Unread>, confidence: UninstallConfidence, foreign: list<Foreign>, items: list<Item>, keeps: string, outside: list<Outside>, removes: string, tier: Tier, volume?: string|null}
 * @phpstan-type UninstallRemoval array{state: 'surveyed'}|array{state: 'confirmed'}|array{backups?: UninstallBackups|null, credentials: list<string>, gone: list<string>, not_backed_up: bool, state: 'complete'}|array{backups?: UninstallBackups|null, credentials: list<string>, gone: list<string>, left: list<UninstallLeft>, not_backed_up: bool, state: 'partial'}
 * @phpstan-type Data Uninstall
 */
final class UninstallEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Uninstall;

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

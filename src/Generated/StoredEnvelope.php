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
 * The `stored` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type UninstallBackups from Shapes
 * @phpstan-type Kept array{at: string, secret: bool, what: string, why: string}
 * @phpstan-type Root array{at: string, what: string}
 * @phpstan-type Stored array{agreement?: string|null, backup: string, beside: list<StoredBeside>, jobs?: list<StoredJob>|null, kept: list<Kept>, only_backups?: UninstallBackups|null, rehearsed: bool, removal: StoredRemoval, roots: list<Root>, running?: list<string>|null, services: list<StoredService>}
 * @phpstan-type StoredBeside array{what: string, why: string}
 * @phpstan-type StoredJob array{kept?: string|null, name: string, what: string}
 * @phpstan-type StoredLeft array{at: string, why: string}
 * @phpstan-type StoredRemoval array{state: 'not-asked'}|array{state: 'unconfirmed'}|array{gone: list<string>, left: list<StoredLeft>, state: 'done'}
 * @phpstan-type StoredService array{at: list<string>, service: string}
 * @phpstan-type Data Stored
 */
final class StoredEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Stored;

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

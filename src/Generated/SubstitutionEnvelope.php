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
 * The `substitution` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type CreatedAgain from Shapes
 * @phpstan-import-type CredentialGrantEnded from Shapes
 * @phpstan-import-type StackMoveTaken from Shapes
 * @phpstan-import-type SubstitutionUnran from Shapes
 * @phpstan-import-type Unfilled from Shapes
 * @phpstan-import-type Unsettled from Shapes
 * @phpstan-import-type Unvetted from Shapes
 * @phpstan-type Along array{called: string, capability: string, was?: string|null}
 * @phpstan-type LeftBehind array{capability: string, kind: string, said: string}
 * @phpstan-type Substitution array{along: list<Along>, asked_by: list<string>, capability: string, leaves_behind: list<LeftBehind>, leaves_unfilled: list<Unfilled>, now: string, setting: string, starts: list<string>, starts_called: list<string>, stops: list<string>, stops_called: list<string>, was?: string|null, why?: string|null}
 * @phpstan-type SubstitutionReport array{agreement: string, applied: bool, created_again?: list<CreatedAgain>, ended?: list<CredentialGrantEnded>, guards?: list<StackMoveTaken>, rehearsed: bool, restarts?: list<string>, signing_in?: string|null, substitution: Substitution, unran?: list<SubstitutionUnran>, unsettled?: list<Unsettled>, unvetted?: Unvetted|null, watched?: string|null}
 * @phpstan-type Data SubstitutionReport
 */
final class SubstitutionEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Substitution;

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

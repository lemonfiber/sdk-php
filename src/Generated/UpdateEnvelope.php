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
 * The `update` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type MoveOffered from Shapes
 * @phpstan-import-type Notes from Shapes
 * @phpstan-import-type PluginProving from Shapes
 * @phpstan-import-type StackEdit from Shapes
 * @phpstan-import-type StackMoveTaken from Shapes
 * @phpstan-import-type SubstitutionUnran from Shapes
 * @phpstan-import-type Unchecked from Shapes
 * @phpstan-import-type Unclaimed from Shapes
 * @phpstan-import-type Unread from Shapes
 * @phpstan-import-type Unsettled from Shapes
 * @phpstan-import-type Unstopped from Shapes
 * @phpstan-import-type Unvetted from Shapes
 * @phpstan-import-type UpdateChange from Shapes
 * @phpstan-import-type Volume from Shapes
 * @phpstan-import-type Wiring from Shapes
 * @phpstan-type Ending 'updated'|'not-fetched'|'not-started'|'not-reached'
 * @phpstan-type Room array{found: 'measured', volume: Volume}|array{found: 'unverified', reason: string}
 * @phpstan-type StackUpdateReport array{applied: list<UpdateApplied>, backs_up: bool, backup?: string|null, changelog: Notes, changes: list<UpdateChange>, claimed?: list<Wiring>, confirmed: bool, guards?: list<StackMoveTaken>, halted?: string|null, held?: list<string>, in_flight: list<string>, in_flight_unread?: list<Unread>, interrupted?: list<string>, interrupted_unread?: list<Unread>, interrupts?: list<string>, left_stopped?: list<string>, moved?: list<StackMoveTaken>, moves?: list<MoveOffered>, offer: string, proved?: list<PluginProving>, proxy?: string|null, pulled_into?: Room|null, rehearsed: bool, stack_edits: list<StackEdit>, state: UpdateState, stayed_down?: list<SubstitutionUnran>, stopped?: list<string>, unasked?: string|null, unchecked?: list<Unchecked>, unclaimed?: list<Unclaimed>, unsettled?: list<Unsettled>, unstopped?: list<Unstopped>, unvetted?: Unvetted|null, watched?: string|null}
 * @phpstan-type UpdateApplied array{detail?: string|null, ending: Ending, from: string, reversal: UpdateReversal, service: string, to: string}
 * @phpstan-type UpdateReversal 'rollback'|'restore'
 * @phpstan-type UpdateState 'current'|'updates-available'|'updated'|'partial'|'failed'
 * @phpstan-type Data StackUpdateReport
 */
final class UpdateEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Update;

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

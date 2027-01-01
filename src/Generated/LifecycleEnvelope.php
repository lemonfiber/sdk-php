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
 * The `lifecycle` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Condition from Shapes
 * @phpstan-import-type ConflictReport from Shapes
 * @phpstan-import-type CreatedAgain from Shapes
 * @phpstan-import-type Forwarded from Shapes
 * @phpstan-import-type MoveOffered from Shapes
 * @phpstan-import-type Plan from Shapes
 * @phpstan-import-type PluginProving from Shapes
 * @phpstan-import-type Service from Shapes
 * @phpstan-import-type StackEdit from Shapes
 * @phpstan-import-type StackMoveTaken from Shapes
 * @phpstan-import-type StillGoing from Shapes
 * @phpstan-import-type Unchecked from Shapes
 * @phpstan-import-type Unclaimed from Shapes
 * @phpstan-import-type Unsettled from Shapes
 * @phpstan-import-type Unstopped from Shapes
 * @phpstan-import-type Unvetted from Shapes
 * @phpstan-import-type UpInstallOffered from Shapes
 * @phpstan-import-type Waiting from Shapes
 * @phpstan-import-type Wiring from Shapes
 * @phpstan-type Down array{because?: string|null, how: Fell, name: string, said?: list<string>, service: string}
 * @phpstan-type Fell 'keeps-restarting'|'stopped'|'undecided'
 * @phpstan-type LeftOver array{cut_off?: bool, remove: string, service: string}
 * @phpstan-type LifecycleReport array{action: string, claimed?: list<Wiring>, command: list<string>, compose_said?: string|null, condition?: Condition|null, created_again?: list<CreatedAgain>, down?: list<Down>, fencing?: string|null, forwarded?: Forwarded|null, forwarding?: string|null, guards?: list<StackMoveTaken>, held?: string|null, installing?: list<UpInstallOffered>, left_over?: list<LeftOver>, moves?: list<MoveOffered>, narrowed?: string|null, networks_created?: list<string>, networks_recreated?: list<string>, offer?: string|null, outside_fence?: list<string>, passing?: string|null, plan: Plan, port_conflicts?: list<ConflictReport>, proved?: list<PluginProving>, rehearsed: bool, rendering?: string|null, restarts: list<string>, secured?: string|null, services: list<Service>, stack_edits: list<StackEdit>, status?: int|null, still_going?: list<StillGoing>, stopped?: list<string>, swept?: list<string>, switched?: Switched|null, unasked?: string|null, unchecked?: list<Unchecked>, unclaimed?: list<Unclaimed>, unegressed?: list<string>, unfenced?: list<string>, unrendered?: list<string>, unsettled?: list<Unsettled>, unstopped?: list<Unstopped>, unvetted?: Unvetted|null, unwatched?: string|null, waiting?: list<Waiting>, watched?: string|null}
 * @phpstan-type Switched array{kept: list<string>, started: list<string>, stop_command?: list<string>|null, stopped: list<string>}
 * @phpstan-type Data LifecycleReport
 */
final class LifecycleEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Lifecycle;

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

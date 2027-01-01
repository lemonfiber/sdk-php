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
 * The `plugins` envelope, shaped as the contract describes it.
 *
 * @phpstan-import-type Apis from Shapes
 * @phpstan-import-type CredentialGrantEnded from Shapes
 * @phpstan-import-type DoctorVerdict from Shapes
 * @phpstan-import-type Finding from Shapes
 * @phpstan-import-type GrantOwner from Shapes
 * @phpstan-import-type Instant from Shapes
 * @phpstan-import-type PluginConstraint from Shapes
 * @phpstan-import-type PluginEvidence from Shapes
 * @phpstan-import-type PluginGrant from Shapes
 * @phpstan-import-type PluginMark from Shapes
 * @phpstan-import-type PluginNonconforming from Shapes
 * @phpstan-import-type PluginProving from Shapes
 * @phpstan-import-type PluginShape from Shapes
 * @phpstan-import-type PluginTaking from Shapes
 * @phpstan-import-type StackMoveTaken from Shapes
 * @phpstan-import-type StepCame from Shapes
 * @phpstan-import-type UndoReversal from Shapes
 * @phpstan-import-type Unsettled from Shapes
 * @phpstan-import-type Unvetted from Shapes
 * @phpstan-import-type UpdateChange from Shapes
 * @phpstan-import-type Vouch from Shapes
 * @phpstan-import-type Waiting from Shapes
 * @phpstan-import-type Wired from Shapes
 * @phpstan-type Contribution array{action?: string|null, at: string, category?: string|null, detail?: string|null, expect?: Expect|null, expected?: list<PluginExpectedFailure>, fixture?: string|null, for?: string|null, id: string, request?: PluginRequest|null, service?: string|null, timeout_s?: int|null, title?: string|null, why?: string|null}
 * @phpstan-type Expect array{body_starts_with?: string|null, content_type?: string|null, exit?: int|null, json?: array<string, Expected>|null, json_array_min?: int|null, json_at_least?: array<string, int>|null, json_has_keys?: list<string>|null, json_is_absent?: bool|null, json_types?: array<string, ExpectedKind>|null, status?: int|null, stdout_starts_with?: string|null}
 * @phpstan-type Expected bool|int|string
 * @phpstan-type ExpectedKind 'bool'|'int'|'str'|'list'|'dict'
 * @phpstan-type OfferedOperations array{operations: list<string>, unshown?: array<string, string>}
 * @phpstan-type PluginAsking array{capability: string, each?: bool, files?: string|null, media_types?: list<string>, native?: Apis|null}
 * @phpstan-type PluginBuiltOn array{image: string, release: string}
 * @phpstan-type PluginChange array{path: string, placeholders: list<PluginPlaceholder>, puts: PluginPuts}
 * @phpstan-type PluginChangedCheck array{before?: DoctorVerdict|null, now: Finding}
 * @phpstan-type PluginDeclaration array{claims?: list<string>, license?: string, overrides?: list<PluginOverriding>, reaches?: list<string>, reviewed?: bool, secrets?: list<PluginSecret>, stops?: list<PluginStopping>, upstream?: string}
 * @phpstan-type PluginDeclaredVerdict 'fails'
 * @phpstan-type PluginDemand array{plugin: string, ran?: PluginRecipeRan|null, recipe: PluginRecipe}
 * @phpstan-type PluginExpectedFailure array{constraint: PluginConstraint, fixture: string, place?: string|null, reason: string, verdict: PluginDeclaredVerdict}
 * @phpstan-type PluginGranting array{approval: string, asks?: string|null, credential: string, for: string, of?: string|null, owner: GrantOwner}
 * @phpstan-type PluginInstall array{against?: PluginEvidence|null, asks: list<Wired>, awaits?: list<string>, changes: list<PluginChange>, contests: list<WiringContest>, ended?: list<CredentialGrantEnded>, granting: list<PluginGranting>, overrides: list<PluginOverriding>, proofs: list<PluginProving>, recipes_ran: list<PluginRecipeRan>, recorded: bool, restarts: list<string>, reversed?: UndoReversal|null, secured?: string|null, sharing: list<PluginSharing>, standing_by: list<StandingBy>, taking: list<PluginTaking>, verified?: PluginVerification|null, waiting: list<Waiting>, would: PluginInstalled}
 * @phpstan-type PluginInstalled array{contributions?: list<Contribution>, declared?: PluginDeclaration, declined?: list<PluginGrant>, description?: string|null, forms?: list<string>, from?: string, granted?: list<PluginGrant>, images?: list<Vouch>, installed_at?: Instant|null, manifest?: string, marked?: list<PluginMark>, name?: string|null, owed?: list<string>, plugin: string, provides?: list<string>, recipes?: list<PluginRecipe>, request_proofs?: list<PluginRequestProof>, revision?: string, run_proofs?: list<PluginRunProof>, services: list<PluginPlaced>, signed?: string, tree?: string, version: string}
 * @phpstan-type PluginInstalls array{agreement?: string|null, demand?: PluginDemand|null, guards?: list<StackMoveTaken>, install?: PluginInstall|null, installed: list<PluginInstalled>, nonconforming?: list<PluginNonconforming>, proof?: PluginReproof|null, rehearsed: bool, removal?: PluginRemoval|null, sources?: list<PluginSource>, substituted?: list<PluginSubstituted>, unproxied?: bool, unsettled?: list<Unsettled>, unvetted?: Unvetted|null, update?: PluginUpdate|null, watched?: string|null}
 * @phpstan-type PluginOverriding array{setting: string, why: string}
 * @phpstan-type PluginPair array{approval?: string, from?: string, origin: string, release?: string, to: string, value: string}
 * @phpstan-type PluginPlaced array{asks?: list<PluginAsking>, asks_for?: string|null, built_on?: PluginBuiltOn|null, config_path: string, contract?: int|null, description?: string, digest: string, fields?: ServiceFields, fronts?: string|null, health?: string|null, hidden?: bool, icon?: string|null, image: string, listens?: int|null, media_types?: list<string>, memory_mib?: int|null, name?: string, native?: string|null, networks?: list<string>, offers?: array<string, OfferedOperations>, provides?: list<string>, reached?: PluginReached|null, reaches?: string|null, replaces?: string|null, service: string, shape?: PluginShape|null, speaks?: list<string>, starting?: string|null, tag: string, takes_data: bool, upstream?: array<string, string>}
 * @phpstan-type PluginPlaceholder array{form: PluginPlaceholderForm, secret: string}
 * @phpstan-type PluginPlaceholderForm 'plain'|'pbkdf2'|'bcrypt'
 * @phpstan-type PluginPuts 'directory'|'document'|'key'|'secrets'|'starting'|'upstream'
 * @phpstan-type PluginReached array{group?: string|null, port: int, tier: 'loopback'}|array{group?: string|null, hostname: string, port: int, tier: 'proxied'}|array{group?: string|null, hostname: string, port: int, tier: 'household'}
 * @phpstan-type PluginRecipe array{id: string, inputs?: list<PluginRecipeInput>, on?: PluginRecipeOn, pairs: list<PluginPair>, steps: list<PluginStep>, title: string, why: string}
 * @phpstan-type PluginRecipeInput array{ask: string, name: string, secret: bool}
 * @phpstan-type PluginRecipeOn 'install'|'demand'|'claim'
 * @phpstan-type PluginRecipeRan array{held: bool, recipe: string, steps: list<PluginStepRan>, why?: string|null}
 * @phpstan-type PluginRemoval array{ended?: list<CredentialGrantEnded>, interrupts: list<string>, leaves: list<PluginUnfilled>, plugin: string, removed: bool, went_back: UndoReversal}
 * @phpstan-type PluginReproof array{asked: bool, cleared: bool, kept: list<PluginNonconforming>, plugin: string, proofs: list<PluginProving>}
 * @phpstan-type PluginRequest array{accept?: string|null, headers?: array<string, string>, method: string, path: string, varies?: array<string, string>}
 * @phpstan-type PluginRequestProof array{expect: Expect, proof: string, request: PluginRequest, service: string, title: string, why: string}
 * @phpstan-type PluginReshipped array{becomes: list<PluginPlaceholder>, path: string, was: list<PluginPlaceholder>}
 * @phpstan-type PluginRestored array{placed: bool, running: bool, version: string}
 * @phpstan-type PluginRun array{args: list<string>, timeout_s?: int|null}
 * @phpstan-type PluginRunProof array{expect: Expect, proof: string, run: PluginRun, service: string, title: string, why: string}
 * @phpstan-type PluginSecret array{captured?: bool, for?: string|null, id: string, lapses_s?: int|null, minted?: bool, needed_to_start?: bool, needs?: array<string, list<ServiceConstant>>, of: string, was?: string|null, why: string}
 * @phpstan-type PluginSharing array{adapter: string, at: string, upstream: string}
 * @phpstan-type PluginSource array{from: string, plugin: string, standing: PluginSourceStanding}
 * @phpstan-type PluginSourceStanding array{standing: 'reachable'}|array{standing: 'unreachable', why: string}|array{standing: 'unasked', why: string}
 * @phpstan-type PluginStep array{id: string, method: string, native?: string|null, path: string, to: string}
 * @phpstan-type PluginStepRan array{came: StepCame, landed: bool, status?: int|null, step: string, to: string, tries: int, why?: string|null}
 * @phpstan-type PluginStopped array{recipe: string, step: string, title: string}
 * @phpstan-type PluginStopping array{host: string, said?: string|null, steps?: list<PluginStopped>}
 * @phpstan-type PluginSubstituted array{capability: string, plugin: string, service: string}
 * @phpstan-type PluginUnfilled array{capability: string, filled_by: string}
 * @phpstan-type PluginUpdate array{from: string, install: PluginInstall, interrupts: list<string>, plugin: string, reshipped: list<PluginReshipped>, restored?: PluginRestored|null, steps?: list<UpdateChange>, stopped?: string|null, to: string, went_back: UndoReversal}
 * @phpstan-type PluginVerification array{broke: list<PluginChangedCheck>, unsettled: list<PluginChangedCheck>}
 * @phpstan-type RecordedWith string|int|bool
 * @phpstan-type Schedule array{default: string, setting: string}
 * @phpstan-type ServiceCertificate array{certificate: string, key: string, names: list<string>}
 * @phpstan-type ServiceChecked array{command: list<string>, start_s: int}
 * @phpstan-type ServiceConstant string|int|bool
 * @phpstan-type ServiceEgress array{hosts: list<ServiceEgressHost>, opens?: list<ServiceEgressOpens>, read_at?: string|null}
 * @phpstan-type ServiceEgressHost array{host: string, read_from: list<string>}
 * @phpstan-type ServiceEgressOpens array{hosts: list<ServiceEgressHost>, name: string, plex_link?: string|null, settings?: list<string>}
 * @phpstan-type ServiceFields array{accounts_at?: string|null, accounts_in?: list<string>, args?: list<string>, certificate?: ServiceCertificate|null, checked?: ServiceChecked|null, config_ro?: bool, container_hostname?: string|null, data_ro?: bool, egress?: ServiceEgress|null, env?: array<string, ServiceValue>, joins?: list<string>, mem_limit_mib?: int|null, metrics?: ServiceMetrics|null, mount?: list<ServiceMount>, network?: ServiceNetwork|null, pictures?: string|null, posture?: ServicePosture, publish?: list<ServicePublish>, rebuilt?: list<string>, rehearsal?: ServiceRehearsal|null, schedule?: Schedule|null, shares_config?: string|null, tmpfs?: list<string>, user_mode?: ServiceUserModeWritten|null, with?: string|null}
 * @phpstan-type ServiceIdVariables array{gid_env: string, uid_env: string}
 * @phpstan-type ServiceMetrics array{path: string, port: int, series: list<string>}
 * @phpstan-type ServiceMount array{from: string, ro?: bool, to: string}
 * @phpstan-type ServiceNetwork array{egress_for?: string|null, fenced?: bool, fronted?: bool, internal?: bool, via?: string|null}
 * @phpstan-type ServicePosture 'standard'|'confined'
 * @phpstan-type ServicePublish array{listens?: int|null, port: int}
 * @phpstan-type ServiceRehearsal array{at: string, service: string}
 * @phpstan-type ServiceSecretOf array{secret: string, within?: string|null}
 * @phpstan-type ServiceSetting array{default: ServiceConstant, description?: string|null, needs?: array<string, list<ServiceConstant>>, one_of?: list<SettingChoice>|null, reached_at?: bool, recorded_with?: RecordedWith|null, setting: string, was?: string|null}
 * @phpstan-type ServiceUrlOf array{files?: string|null, native?: string|null, url_of: string}
 * @phpstan-type ServiceUserMode 'image'|'puid-env'|'uid'
 * @phpstan-type ServiceUserModeWritten ServiceUserMode|ServiceIdVariables
 * @phpstan-type ServiceValue ServiceConstant|ServiceSetting|ServiceUrlOf|ServiceSecretOf
 * @phpstan-type SettingChoice ServiceConstant|SettingChoiceNeeding|SettingChoiceDescribed
 * @phpstan-type SettingChoiceDescribed array{description: string, needs?: array<string, list<ServiceConstant>>, value: ServiceConstant}
 * @phpstan-type SettingChoiceNeeding array{needs: array<string, list<ServiceConstant>>, values: list<ServiceConstant>}
 * @phpstan-type StandingBy array{candidate: WiringCandidate, capability: string, filler: WiringCandidate, running?: bool|null}
 * @phpstan-type WiringCandidate array{called: string, service: string}
 * @phpstan-type WiringContest array{by: string, candidates: list<WiringCandidate>, capability: string, claimants: list<string>, goes_on: bool, now?: WiringCandidate|null}
 * @phpstan-type Data PluginInstalls
 */
final class PluginsEnvelope
{
    /**
     * The kind an envelope must carry to be read as this one.
     */
    public const Kind KIND = Kind::Plugins;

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

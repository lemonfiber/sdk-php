<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

/**
 * Every shape more than one kind carries, each named once and imported where it is used.
 *
 * @phpstan-type Action array{does: 'remove', id: string, resource: string}|array{does: 'restore', key: string, value?: string|null, wrote: string}|array{does: 'delete', path: string}|array{does: 'withdraw', key: string, owner: string, path: string, written: int}|array{does: 'rewind', path: string, previous: string, written: int}|array{does: 'reseed', path: string, plugin: string, secret: string, written: int}|array{does: 'move-back', from: string, to: string}|array{does: 'rename-back', from: string, to: string}|array{does: 'keep-copy', to: string, volume: string}|array{current: string, does: 'repin', previous: string}|array{does: 'reconfigure', field: string, id: string, resource: string, value?: string|null}|array{does: 'revoke', name: string}|array{does: 'reinstate', name: string}|array{does: 'revoke-device', name: string}|array{does: 'reinstate-device', name: string}|array{does: 'push-endpoint', name: string}|array{does: 'keep-metadata', serial: int}|array{does: 'let-in', member: string}|array{does: 'leave-cleaned', path: string}|array{does: 'resettle', filed?: string|null, name: string, recorded?: string|null, value?: string|null}|array{does: 'regrab', kind: VideoKind, release: string, title: CuratorId}|array{does: 'unask', kept: string, reference: string, unit: Unit, whole: bool}|array{does: 'regrant', give: bool, grant: PluginGrant, plugin: string}|array{does: 'rehold', earlier?: string|null, filed?: string|null, kept?: string|null, name: string}|array{does: 'unreplaced', service: string}|array{does: 'unrepinned'}|array{does: 'unmoved', service: string}|array{does: 'run', running: bool, service: string}|array{does: 'unrouted', service: string}|array{curator: string, does: 'unsynced'}|array{does: 'leave', path: string}
 * @phpstan-type Address array{caution?: string|null, url: string}
 * @phpstan-type Alert array{affected: list<string>, check: string, exit?: int|null, id?: string|null, kind: string, meaning: string, moment: Moment, notification?: 'problem'|'completion'|'update'|'backup'|'request'|'member'|'ready', remedies: list<Remedy>, severity: ProblemSeverity, summary: string}
 * @phpstan-type Answer array{answered: 'held', down: BandwidthHeld, period?: Period|null, up: BandwidthHeld}|array{answered: 'silent', said: string}
 * @phpstan-type Apis string|list<string>
 * @phpstan-type AskingStanding 'unlimited'|'within-quota'|'near-quota'|'quota-exhausted'
 * @phpstan-type BandwidthHeld array{accepted?: int|null, asked?: int|null, moving?: int|null, verdict: BandwidthVerdict}
 * @phpstan-type BandwidthReading array{limit: Limit, resolved: Resolved, says: string}
 * @phpstan-type BandwidthVerdict 'unasked'|'nothing-to-limit'|'holding'|'ignored'|'overrunning'
 * @phpstan-type Based array{image: string, release: string, basis: 'recorded', digests: list<string>}|array{image: string, release: string, basis: 'unproven', why: string}|array{image: string, release: string, basis: 'refused', why: string}
 * @phpstan-type BookUnit 'book'|'author'|'series'
 * @phpstan-type Candidate array{bytes: int, consequence?: string|null, name: string, standing: SeedingStanding}
 * @phpstan-type Cap array{exceeded: WhenExceeded, monthly: int}
 * @phpstan-type Capacity array{down: int, source: Source, taken: int, through_tunnel: bool, up: int}
 * @phpstan-type CarryingReport array{backup_first: bool, because: string, existing: string, ours: string, refused: bool, service: string, verdict: string}
 * @phpstan-type ChangelogState 'current'|'pending'|'stale'
 * @phpstan-type Choosable array{description?: string|null, needs: array<string, list<string>>, open: bool, value: string}
 * @phpstan-type Chosen array{chosen: 'derived'}|array{chosen: 'named', door: string}|array{chosen: 'refused', door: Refusal}
 * @phpstan-type ChosenAt 'page'|'app'|'media-server'
 * @phpstan-type Code string
 * @phpstan-type Condition 'inactive'|'degraded'|'partial'|'active'
 * @phpstan-type ConflictReport array{held_by: string, port: int, wanted_by: string}
 * @phpstan-type Counted array{limit?: int|null, period?: string|null, remaining?: int|null, used: int}
 * @phpstan-type CreatedAgain array{running: bool, service: string}
 * @phpstan-type CredentialGrantEnded array{grant: CredentialGranted, held: bool, rotate: string}
 * @phpstan-type CredentialGrantState 'granted'|'waiting'
 * @phpstan-type CredentialGranted array{asks?: string|null, at?: Instant|null, credential: string, for: string, of?: string|null, owner: GrantOwner, plugin: string, state: CredentialGrantState}
 * @phpstan-type CredentialReach array{reach: 'updated'}|array{detail: string, reach: 'pending'}|array{detail: string, reach: 'failed'}
 * @phpstan-type CredentialTaken array{state: 'accepted'}|array{state: 'refused', why: string}
 * @phpstan-type Criticality 'critical'|'core'|'important'|'enhancing'|'optional'
 * @phpstan-type CuratorId string|int
 * @phpstan-type DashboardProtocol 'usenet'|'torrent'
 * @phpstan-type DeviceKeyBacking 'strongbox'|'enclave'|'tee'|'security-key'|'platform'
 * @phpstan-type Disposition 'shown'|'recorded'|'rehearsed'|'held'|'reapplied'|'would-reapply'|'synced'|'would-sync'
 * @phpstan-type Disruptive array{bounded?: int|null, disturbs: string, only: string}
 * @phpstan-type DoctorCategory 'environment'|'storage'|'network'|'vpn'|'credentials'|'services'|'providers'|'queue'|'config'
 * @phpstan-type DoctorVerdict array{note?: string|null, outcome: 'pass'}|array{cause?: Problem|null, code: Code, detail?: string|null, meaning: string, outcome: 'warn', remedies: list<Remedy>, retry_after?: int|null, severity: ProblemSeverity, state: ProblemState, steps?: list<ProblemStep>, summary: string}|array{cause?: Problem|null, code: Code, detail?: string|null, meaning: string, outcome: 'fail', remedies: list<Remedy>, retry_after?: int|null, severity: ProblemSeverity, state: ProblemState, steps?: list<ProblemStep>, summary: string}|array{outcome: 'unverified', reason: string, remedy: Remedy}|array{outcome: 'skipped', reason: string}
 * @phpstan-type Dropped array{needs: StackProtocol, profile: string}
 * @phpstan-type Entry array{reference?: string|null, requirements: list<string>, summary: string}
 * @phpstan-type EpisodeNumbers array{number: int, season: int}
 * @phpstan-type Estimate array{bytes: int, measured: bool}
 * @phpstan-type Facing 'asking'|'watching'|'shelf'|'operators'|'carriage'|'unstated'
 * @phpstan-type Filtered array{forms: list<string>, id: string, name: string, needs: StackProtocol, profile: string}
 * @phpstan-type Finding array{category: DoctorCategory, caused_by?: string|null, check: string, disruptive?: Disruptive|null, onset?: Instant|null, origin: ValueOrigin, said?: string|null, service?: string|null, service_name?: string|null, title: string, verdict: DoctorVerdict}
 * @phpstan-type Footprint array{estimated_mib: int, unestimated: list<string>}
 * @phpstan-type Forwarded array{now?: int|null, pushed: bool, was?: int|null}
 * @phpstan-type Freshness array{as: 'live'}|array{as: 'as_of', at: Instant}
 * @phpstan-type FrontDoorBeside array{address?: Address|null, because: string, facing: Facing, reaches: FrontDoorReaches, service: string, unaddressed?: string|null}
 * @phpstan-type FrontDoorReaches 'here'|'not-here'|'unknown'
 * @phpstan-type FrontDoorReport array{address?: Address|null, beside: list<FrontDoorBeside>, chosen?: Chosen|null, facing?: Facing|null, meaning: string, reaches: FrontDoorReaches, service?: string|null, standing: FrontDoorStanding, unaddressed?: string|null}
 * @phpstan-type FrontDoorStanding 'established'|'library-only'|'unreachable'|'stranded'|'none'
 * @phpstan-type GrantOwner 'service'|'operator'
 * @phpstan-type Group array{entries: list<Entry>, title: string}
 * @phpstan-type Holding array{answer: Answer, client: string, pulling?: Pulling|null}
 * @phpstan-type HouseholdMember array{accepted?: bool|null, access: MemberAccess, asking?: MemberAsking|null, chosen?: PasswordChosen|null, claimed: bool, code_used?: Instant|null, invited_at?: Instant|null, last_seen?: Instant|null, link_until?: Instant|null, locked?: MemberLocked|null, name: string, own_account?: string|null, requests: list<MemberRequest>, standing: MemberStanding, taken_out?: TakenOut|null, to_hand_over: list<string>, tried_at?: Instant|null, way_in?: WayIn|null, way_said?: string|null}
 * @phpstan-type HouseholdReport array{allows?: string|null, available: bool, filtering?: string|null, findings: list<Obstacle>, members: list<HouseholdMember>, noted: list<string>, policy?: Policy|null, rehearsed: bool, signs_in_itself?: SignsInItself|null}
 * @phpstan-type Installed 'homebrew'|'scoop'|'winget'|'cargo'|'distribution'|'installer'|'elsewhere'|'image'|'untellable'
 * @phpstan-type Instant int
 * @phpstan-type Jump 'major'|'minor'|'patch'|'untellable'
 * @phpstan-type KeyPurpose 'home-assistant'|'mcp'|'other'
 * @phpstan-type Level 'unknown'|'ample'|'advisory'|'warning'|'critical'|'exhausted'
 * @phpstan-type Limit array{as: 'unlimited'}|array{as: 'share', at: int}|array{as: 'absolute', at: int}
 * @phpstan-type Line array{detail: string, said: string, step: WalkthroughStep}
 * @phpstan-type LockedHow 'held'|'left-off'|'not-told'
 * @phpstan-type MediaKind 'tv'|'movies'
 * @phpstan-type Medium 'film'|'series'|'episode'|'other'
 * @phpstan-type MemberAccess array{administrator: bool, age_limit?: int|null, disabled: bool, every_library: bool, libraries: list<string>, rated?: Rated|null, restriction: Restriction, unrated: Unrated}
 * @phpstan-type MemberAct 'play'|'ask'|'live-tv'|'sign-in'
 * @phpstan-type MemberAsking array{films: Counted, frees_up?: Instant|null, policy: Policy, standing: AskingStanding, television: Counted}
 * @phpstan-type MemberLocked array{at: Instant, said: string, standing: LockedHow, until: Instant}
 * @phpstan-type MemberRequest array{also_asked?: list<string>, arrived?: Instant|null, asked?: Instant|null, estimate?: Estimate|null, id: string, kind?: TitleKind|null, media?: string|null, refused?: Refused|null, shelf_id?: string|null, state?: RequestState|null, title?: string|null, unit?: TitleUnit|null, waiting_days?: int|null, year?: int|null}
 * @phpstan-type MemberStanding 'invited'|'expired'|'declined'|'active'|'suspended'
 * @phpstan-type Metered array{down: int, excludes: string, incomplete: list<string>, month: string, up: int}
 * @phpstan-type Moment 'onset'|'resolved'
 * @phpstan-type MoveOffered array{approvals?: list<string>, changes?: list<UpdateChange>, configured_by?: string|null, from?: string|null, interrupts?: list<string>, plugin: string, service: string, shipped_in?: string|null, taking?: list<PluginTaking>, withdrawn?: string|null}
 * @phpstan-type MovedReport array{from: int, service: string, to: int}
 * @phpstan-type MusicChoice array{format: string, means: string, note: string, scope: string, size_per_hour: string, targets: string}
 * @phpstan-type MusicUnit 'album'|'artist'
 * @phpstan-type NewsKind 'updates'|'requests'|'problems'
 * @phpstan-type Notes array{releases: list<ReleaseSummary>, requirements: array<string, Requirement>, running?: Release|null, state: ChangelogState}
 * @phpstan-type NotificationKind 'problem'|'completion'|'update'|'backup'|'request'|'member'|'ready'
 * @phpstan-type Obstacle array{code: Code, remedy: string, said: string}
 * @phpstan-type Pairing array{caution?: string|null, compare: string, material: PairingMaterial, replacing: string, until: Instant, written: string}
 * @phpstan-type PairingMaterial array{address: string, expires: Instant, fingerprint: string, stack: string}
 * @phpstan-type Passed array{at?: Instant|null, to: list<string>}
 * @phpstan-type PasswordChosen array{at: Instant, by: ChosenAt}
 * @phpstan-type Period 'active'|'quiet'
 * @phpstan-type Pinned array{fingerprint: string}
 * @phpstan-type Plan array{dropped: list<Dropped>, filtered: list<Filtered>, footprint: Footprint, forms: list<string>, installing?: list<UpInstallOffered>, offer?: string|null, profiles: list<string>, restarts?: list<string>, running?: list<string>|null, services: list<string>, vanished?: list<Vanished>}
 * @phpstan-type PluginConstraint 'status'|'json'|'json_has_keys'|'json_types'|'json_at_least'|'json_array_min'|'json_is_absent'|'content_type'|'body_starts_with'|'exit'|'stdout_starts_with'
 * @phpstan-type PluginEvidence 'recordings'|'service'
 * @phpstan-type PluginFailingAsDeclared array{constraint: PluginConstraint, fixture: string, held: string, place?: string|null, reason: string}
 * @phpstan-type PluginGrant array{asks?: string|null, at?: Instant|null, credential: string, for: string, of?: string|null, owner?: GrantOwner}
 * @phpstan-type PluginMark array{proofs?: list<PluginMarkedProof>|null, service: string, stands: PluginMarkStands}
 * @phpstan-type PluginMarkStands array{is: 'stopped'}|array{because?: string|null, is: 'running'}
 * @phpstan-type PluginMarkedProof array{came_to: PluginVerdict, establishes: string, of: string, proof: string, said?: list<string>}
 * @phpstan-type PluginNonconforming array{at: Instant, capability: string, operation: string, plugin: string, why: string}
 * @phpstan-type PluginProving array{asks: string, came_to?: PluginVerdict|null, establishes: string, of?: string|null, proof: string, said?: list<string>, why: string}
 * @phpstan-type PluginShape 'egress-guard'|'render'
 * @phpstan-type PluginTaking array{approval: string, devices: list<string>, grants: list<string>, grouped: bool, service: string, shape: PluginShape}
 * @phpstan-type PluginVerdict array{outcome: 'passed'}|array{faults: list<string>, outcome: 'failed'}|array{outcome: 'unproven', why: string}|array{declared: list<PluginFailingAsDeclared>, outcome: 'failing-as-declared'}|array{outcome: 'open', why: string}
 * @phpstan-type Policy 'trusted'|'within-a-limit'|'everything-waits'
 * @phpstan-type Problem array{cause?: mixed, code: Code, detail?: string|null, meaning: string, remedies: list<Remedy>, retry_after?: int|null, severity: ProblemSeverity, state: ProblemState, steps?: list<ProblemStep>, summary: string}
 * @phpstan-type ProblemSeverity 'advisory'|'warning'|'error'|'critical'
 * @phpstan-type ProblemState 'actionable'|'guided'|'remediable'|'unknown'|'suppressed'
 * @phpstan-type ProblemStep array{came: StepCame, landed: bool, recipe: string, step: string}
 * @phpstan-type Proof array{against: string, checked?: int|null, state: ProofState, why?: string|null}
 * @phpstan-type ProofState 'working'|'unproven'|'unknown'
 * @phpstan-type Propagation array{consumer: string, reach: CredentialReach}
 * @phpstan-type Protocols array{torrent: bool, usenet: bool}
 * @phpstan-type Pulling 'fetching'|'stopped'
 * @phpstan-type Rated array{allows: list<string>, fell_back: bool, holds_back: list<string>}
 * @phpstan-type Reached 'within'|'warning'|'exceeded'
 * @phpstan-type Reaches array{capability: string, files?: string|null, how: 'asked', media_types?: list<string>, native?: Apis|null, origins: array<string, ValueOrigin>, services: list<string>, settled: WiringSettled}|array{how: 'by-name', service: string, why: string}
 * @phpstan-type Reason 'no-indexers'|'indexers-failed'|'nothing-matched'|'none-met-the-preset'|'tunnel-down'|'not-grabbed'|'stalled'|'import-failed'|'no-media-server'|'not-visible'
 * @phpstan-type Refusal array{because: string, named: string}
 * @phpstan-type Refused array{at?: Instant|null, expired?: bool, reason: string, told?: Passed|null}
 * @phpstan-type Release array{carried?: string|null, delivers?: string|null, groups: list<Group>, notices?: list<string>, patches?: string|null, released_on?: string|null, tag: string, user_facing: bool, version: string, withdrawn?: string|null}
 * @phpstan-type ReleaseSummary array{delivers?: string|null, patches?: string|null, released_on?: string|null, user_facing: bool, version: string, withdrawn?: string|null}
 * @phpstan-type Remedy array{action: string, detail?: string|null}
 * @phpstan-type RequestState 'waiting-for-approval'|'declined'|'failed'|'getting'|'partly-here'|'here'|'gone'
 * @phpstan-type Requirement array{feature: string, shipped_in: list<string>, url?: string|null, withdrawn?: bool}
 * @phpstan-type ResetSignedOut array{how: SignedOutHow, place: SignedOutOf, said: string}
 * @phpstan-type Resolved array{is: 'unlimited'}|array{bytes_per_second: int, is: 'at'}|array{is: 'unmeasured'}
 * @phpstan-type RespiteStanding array{standing: 'none'}|array{seconds: int, standing: 'in-force'}|array{seconds: int, standing: 'expired'}
 * @phpstan-type Restraint 'unlimited'|'limited'|'scheduled-active'|'scheduled-quiet'|'overridden'|'cap-warning'|'cap-exceeded'
 * @phpstan-type Restriction 'unrestricted'|'rating-limited'|'library-limited'|'both'|'inconsistent'
 * @phpstan-type Rhythm array{from: string, to: string}
 * @phpstan-type Role 'data'|'services'|'images'
 * @phpstan-type RunHealth 'not-run'|'succeeded'|'failed'
 * @phpstan-type ScheduledRun array{ended: Instant, exit?: int|null, log: list<string>, started: Instant}
 * @phpstan-type ScheduledService array{fired: bool, health: RunHealth, id: string, last?: ScheduledRun|null, name: string, running: bool, skipped: int}
 * @phpstan-type Scope array{scope: 'whole_stack'}|array{name: string, scope: 'service'}|array{project: string, scope: 'existing', trees: list<Tree>}
 * @phpstan-type SeedSeverity array{severity: 'informational'}|array{breakage: string, remediation: string, severity: 'warning'}
 * @phpstan-type SeedState array{state: 'wired'}|array{left?: string|null, service: string, state: 'restarted'}|array{state: 'already-wired'}|array{state: 'drifted'}|array{path: string, state: 'kept'}|array{state: 'stale'}|array{ours: string, state: 'conflicted', yours?: string|null}|array{state: 'adopted'}|array{state: 'unmanaged'}|array{ours?: string|null, state: 'would-wire', yours?: string|null}|array{state: 'would-adopt'}|array{state: 'taken-back'}|array{state: 'would-take-back'}|array{reason: string, state: 'observed'}|array{reason: string, state: 'unmatched'}|array{credential: string, cure: string, state: 'not-granted'}|array{reason: string, state: 'left-off'}|array{reason: string, state: 'skipped'}|array{detail: string, state: 'failed'}|array{reason: string, state: 'refused'}
 * @phpstan-type SeedingStanding array{standing: 'never_imported'}|array{ratio: int, standing: 'seeding'}|array{standing: 'left_alone'}
 * @phpstan-type SelfUpdateStanding 'current'|'update-available'|'managed-externally'|'check-failed'
 * @phpstan-type Service array{criticality: Criticality, depends_on: list<string>, describes: string, exit?: int|null, forms: list<string>, id: string, name: string, profile: string, state: ServiceState}
 * @phpstan-type ServiceState 'failed'|'crash-looping'|'unhealthy'|'absent'|'stopped'|'starting'|'running'|'healthy'|'host-managed'
 * @phpstan-type SetUp 'none'|'part-way'|'done'
 * @phpstan-type SettingReport array{key: string, origin: ValueOrigin, secret: bool, value: string}
 * @phpstan-type Shape 'pipeline'|'library-only'
 * @phpstan-type Sharing array{acting?: string|null, applied: bool, cap?: Cap|null, capacity?: Capacity|null, cautions: list<string>, clients: list<Holding>, down: BandwidthReading, means: string, metered?: Metered|null, ratio?: string|null, reached?: Reached|null, rehearsed: bool, respite: RespiteStanding, respite_says?: string|null, restraint: Restraint, rhythm?: Rhythm|null, untouched: list<string>, up: BandwidthReading, zone?: string|null}
 * @phpstan-type SignedOutHow 'signed-out'|'still-signed-in'|'not-known'
 * @phpstan-type SignedOutOf 'media-server'|'lemonfiber'|'request-service'
 * @phpstan-type SignsInItself array{address?: string|null, said: string}
 * @phpstan-type Source 'declared'|'observed'
 * @phpstan-type StackEdit array{diff: string, path: string}
 * @phpstan-type StackMoveTaken array{from?: string|null, plugin: string, service: string, taken: bool, why?: string|null}
 * @phpstan-type StackProtocol 'usenet'|'torrent'
 * @phpstan-type Stage 'not-monitored'|'monitored'|'searching'|'found'|'grabbed'|'downloading'|'downloaded'|'importing'|'imported'|'available'
 * @phpstan-type Stance 'unchanged'|'pending'|'blocked'|'applied'
 * @phpstan-type StepCame 'answered'|'skipped'|'not-reached'|'unreachable'|'refused'|'withheld'|'declined'|'unexpected'|'uncaptured'|'oversized'
 * @phpstan-type StillGoing array{service: string, stop: string}
 * @phpstan-type SubstitutionUnran array{because: string, service: string}
 * @phpstan-type TakenOut 'deleted'|'kept'|'not-known'
 * @phpstan-type Term array{also_called: list<string>, deep?: string|null, forms: list<string>, short: string, word: string}
 * @phpstan-type TitleKind 'tv'|'movies'|'music'|'books'|'comics'|'audiobooks'|'podcasts'
 * @phpstan-type TitleUnit 'album'|'artist'|'book'|'author'|'series'
 * @phpstan-type Tree array{archive_path: string, host_path: string}
 * @phpstan-type Triggered array{state: 'started'}|array{state: 'not-started'}|array{detail: string, state: 'failed'}
 * @phpstan-type Unchecked array{adapter: string, service: string, why: string}
 * @phpstan-type Unclaimed array{adapter?: string|null, service: string, why: string}
 * @phpstan-type Undo array{action: Action, target: string}
 * @phpstan-type UndoDeleted array{outcome: 'gone'}|array{bytes: int, files: int, outcome: 'kept'}|array{outcome: 'unread', why: string}
 * @phpstan-type UndoDeleting array{became?: UndoDeleted|null, bytes?: int|null, files?: int|null, reference: string, target: string, title: string, uncounted?: string|null, unit: Unit}
 * @phpstan-type UndoLeft array{because: string, target: string}
 * @phpstan-type UndoNoted array{because: string, target: string}
 * @phpstan-type UndoReversal array{deletes?: list<UndoDeleting>, ended?: list<CredentialGrantEnded>, given?: list<CredentialGranted>, left: list<UndoLeft>, noted?: list<UndoNoted>, offer?: string|null, rehearsed: bool, reversed: list<Undo>, unsettled?: list<Unsettled>, update?: UndoneUpdate|null, watched?: string|null}
 * @phpstan-type UndoneService array{accounts: bool, goes_back_to?: Instant|null, service: string}
 * @phpstan-type UndoneUpdate array{from: string, plugin: string, services: list<UndoneService>, to: string}
 * @phpstan-type Unfilled array{by: string, capability: string, files?: string|null, media_types?: list<string>, native?: Apis|null}
 * @phpstan-type UninstallBackups array{alone: bool, archives: int, at: string, by_hand: string, bytes: int, marked: list<UninstallMarked>, newest?: string|null, newest_made?: Instant|null}
 * @phpstan-type UninstallMarked array{made: Instant, name: string}
 * @phpstan-type Unit array{medium: 'music', unit: MusicUnit}|array{medium: 'books', unit: BookUnit}
 * @phpstan-type Unrated 'held-back'|'let-through'
 * @phpstan-type Unread array{because: UnreadBecause, protocol: DashboardProtocol, service: string}
 * @phpstan-type UnreadBecause 'silent'|'refused'|'unasked'
 * @phpstan-type Unsettled array{remedy: Remedy, step: string, why: string}
 * @phpstan-type Unstopped array{because: string, service: string}
 * @phpstan-type UnsupportedReport array{because: string, what: string}
 * @phpstan-type Unvetted array{overlay: string, services: list<string>}
 * @phpstan-type UpInstallOffered array{approvals?: list<string>, offer?: string|null, plugin: string, taking?: list<PluginTaking>, why?: string|null}
 * @phpstan-type UpdateChange array{because: string, current: string, irreversible: bool, jump: Jump, refused: bool, service: string, target: string}
 * @phpstan-type UpdateReport array{afterwards: string, asked?: string|null, at?: string|null, carries: string, changed?: string|null, command?: string|null, configuration?: string|null, installed: Installed, instead?: string|null, offered?: string|null, owner?: string|null, replaceable?: bool|null, running: string, standing: SelfUpdateStanding, untold?: string|null}
 * @phpstan-type Validation array{observed: string, outcome: 'valid'}|array{detail: string, outcome: 'rejected'}|array{detail: string, outcome: 'unreachable'}|array{detail: string, outcome: 'degraded'}
 * @phpstan-type ValueOrigin array{origin: 'bundled'}|array{origin: 'operator'}|array{named: string, origin: 'plugin'}|array{origin: 'unknown', why: string}|array{named: string, origin: 'overridden', replaced: mixed}|array{named: string, origin: 'orphaned'}
 * @phpstan-type ValueReplaced array{from: mixed, value?: string|null, withheld: bool}
 * @phpstan-type Vanished array{forms: list<string>, plugin: string}
 * @phpstan-type VideoKind 'tv'|'movies'
 * @phpstan-type Violation array{location: string, message: string}
 * @phpstan-type Volume array{at: string, committed: int, free?: int|null, level: Level, limit?: int|null, point: string, projected?: int|null, reading: Freshness, role: Role}
 * @phpstan-type Vouch array{built_on?: Based|null, digest: string, image: string, service: string, by: string, provenance: 'signed'}|array{built_on?: Based|null, digest: string, image: string, service: string, provenance: 'unproven', why: string}|array{built_on?: Based|null, digest: string, image: string, service: string, provenance: 'refused', why: string}
 * @phpstan-type Waiting array{service: string, wants: list<Wanted>}
 * @phpstan-type WalkthroughStep 'choosing'|'searching'|'grabbing'|'downloading'|'importing'|'scanning'|'available'
 * @phpstan-type Wanted array{choices?: list<string>|null, description?: string|null, kind: 'setting', setting: string}|array{kind: 'secret', secret: string}|array{kind: 'service', service: string}|array{kind: 'beside', service: string}
 * @phpstan-type WayIn 'invited'|'password'|'code'|'open'|'not-known'
 * @phpstan-type WhenExceeded 'pause'|'throttle'|'continue'
 * @phpstan-type Whose 'stack'|'operator'
 * @phpstan-type Wired array{by: string, origin: ValueOrigin, reaches: Reaches}
 * @phpstan-type Wiring array{connection: string, severity: SeedSeverity, state: SeedState}
 * @phpstan-type WiringSettled array{settled: 'outright'}|array{settled: 'each'}|array{claimants: list<string>, settled: 'contested'}|array{over: list<string>, settled: 'chosen', whose: Whose, why?: string|null}|array{settled: 'unfilled'}|array{over: list<string>, settled: 'declined'}
 */
final class Shapes {}

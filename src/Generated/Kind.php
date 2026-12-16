<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

/**
 * Every kind the contract describes, and the only ones this package reads.
 */
enum Kind: string
{
    case Admission = 'admission';
    case Adoption = 'adoption';
    case Alert = 'alert';
    case Alerts = 'alerts';
    case Announce = 'announce';
    case Approval = 'approval';
    case Archives = 'archives';
    case Askable = 'askable';
    case AskableKinds = 'askable-kinds';
    case Asked = 'asked';
    case Automations = 'automations';
    case Backup = 'backup';
    case Bandwidth = 'bandwidth';
    case Beside = 'beside';
    case Boot = 'boot';
    case Bundle = 'bundle';
    case Caller = 'caller';
    case Capabilities = 'capabilities';
    case Catalogue = 'catalogue';
    case Certificate = 'certificate';
    case Channels = 'channels';
    case Clients = 'clients';
    case Config = 'config';
    case Copying = 'copying';
    case Credentials = 'credentials';
    case CrossSeed = 'cross-seed';
    case Dashboard = 'dashboard';
    case DeviceChallenge = 'device-challenge';
    case DeviceKey = 'device-key';
    case DeviceKeyMetadata = 'device-key-metadata';
    case DeviceKeys = 'device-keys';
    case Doctor = 'doctor';
    case Ended = 'ended';
    case Error = 'error';
    case Forms = 'forms';
    case FrontDoor = 'front-door';
    case Glossary = 'glossary';
    case Grant = 'grant';
    case Guide = 'guide';
    case Handoff = 'handoff';
    case Held = 'held';
    case History = 'history';
    case Hosting = 'hosting';
    case Household = 'household';
    case Import = 'import';
    case InFlight = 'in-flight';
    case Invitation = 'invitation';
    case Job = 'job';
    case KeyClaim = 'key-claim';
    case Keys = 'keys';
    case Lifecycle = 'lifecycle';
    case Log = 'log';
    case Logs = 'logs';
    case LogsExported = 'logs-exported';
    case Migration = 'migration';
    case MintedKey = 'minted-key';
    case Music = 'music';
    case News = 'news';
    case NewsItems = 'news-items';
    case Notify = 'notify';
    case NotifyHeard = 'notify-heard';
    case NotifyMine = 'notify-mine';
    case Outbound = 'outbound';
    case Pairing = 'pairing';
    case PartWay = 'part-way';
    case Password = 'password';
    case Pausing = 'pausing';
    case Play = 'play';
    case PlaybackStats = 'playback-stats';
    case Playing = 'playing';
    case PluginCatalogue = 'plugin-catalogue';
    case PluginClaims = 'plugin-claims';
    case PluginConformance = 'plugin-conformance';
    case PluginProvenance = 'plugin-provenance';
    case PluginRecording = 'plugin-recording';
    case Plugins = 'plugins';
    case Preview = 'preview';
    case Provenance = 'provenance';
    case Pull = 'pull';
    case PushEndpoint = 'push-endpoint';
    case PushEndpoints = 'push-endpoints';
    case PushKey = 'push-key';
    case Quality = 'quality';
    case Queue = 'queue';
    case Ran = 'ran';
    case Removal = 'removal';
    case Renewed = 'renewed';
    case Repair = 'repair';
    case Replacement = 'replacement';
    case Replay = 'replay';
    case Reset = 'reset';
    case Restore = 'restore';
    case Seed = 'seed';
    case SelfUpdate = 'self-update';
    case Served = 'served';
    case Settings = 'settings';
    case Settled = 'settled';
    case Setup = 'setup';
    case SignInCode = 'sign-in-code';
    case SignedOut = 'signed-out';
    case Space = 'space';
    case Stack = 'stack';
    case Standing = 'standing';
    case Start = 'start';
    case Status = 'status';
    case Step = 'step';
    case StopSeeding = 'stop-seeding';
    case Stored = 'stored';
    case Stuck = 'stuck';
    case Substitution = 'substitution';
    case SubtitleFlag = 'subtitle-flag';
    case SubtitleLanguages = 'subtitle-languages';
    case Subtitles = 'subtitles';
    case Title = 'title';
    case Trace = 'trace';
    case Tuned = 'tuned';
    case Undo = 'undo';
    case Uninstall = 'uninstall';
    case Untuned = 'untuned';
    case Update = 'update';
    case Upgrade = 'upgrade';
    case Upkeep = 'upkeep';
    case Version = 'version';
    case ViewingHistory = 'viewing-history';
    case Wake = 'wake';
    case Walkthrough = 'walkthrough';
    case WalkthroughOffer = 'walkthrough-offer';
    case Watch = 'watch';
    case Watched = 'watched';
    case Watcher = 'watcher';
    case Wiring = 'wiring';
    case Wizard = 'wizard';
    case Word = 'word';
}

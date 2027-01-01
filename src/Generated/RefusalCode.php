<?php

// Generated from the contract vendored under contract/. Do not edit.
// Contract::SOURCE names its revision and Contract::API_VERSION its wire version.
// Regenerate with `composer contract:generate`.

declare(strict_types=1);

namespace Lemonfiber\Sdk\Generated;

/**
 * Every code the contract lists a refusal as carrying.
 *
 * A code this list does not name is read by its status alone. What the
 * contract says of each code is in {@see RefusalStatus} and
 * {@see RefusalDescription}.
 */
enum RefusalCode: string
{
    case NotAdmitted = 'ADMIT-4';
    case Elsewhere = 'ADMIT-5';
    case NotYours = 'ADMIT-6';
    case Unconfirmed = 'ADMIT-7';
    case NotThePassword = 'ADMIT-8';
    case TooManyAttempts = 'ADMIT-9';
    case NotAPassword = 'ADMIT-10';
    case KeyInTheClear = 'ADMIT-11';
    case NotForAKey = 'ADMIT-12';
    case NotOpen = 'ADMIT-13';
    case ShortChoice = 'ADMIT-14';
    case CodeNotWaiting = 'ADMIT-15';
    case TooManyCodes = 'ADMIT-16';
    case SignsInByPassword = 'ADMIT-17';
    case NotACodeRequest = 'ADMIT-18';
    case NoSession = 'ADMIT-19';
    case WakeUnasked = 'ADMIT-20';
    case ClaimedAlready = 'ADMIT-21';
    case ChooseFirst = 'ADMIT-22';
    case ClaimUnanswered = 'ADMIT-23';
    case ResetUnfinished = 'ADMIT-24';
    case NoLine = 'ANNOUNCE-1';
    case NoSuchFilter = 'ANNOUNCE-2';
    case NoSuchAction = 'ASK-1';
    case MissingArgument = 'ASK-2';
    case UnrecognisedArgument = 'ASK-3';
    case UnwantedArgument = 'ASK-4';
    case ArgumentsTogether = 'ASK-5';
    case NotArguments = 'ASK-6';
    case NoSuchJob = 'ASK-7';
    case NotAnAnswer = 'ASK-8';
    case NoEndpoint = 'ASK-9';
    case WrongMethod = 'ASK-10';
    case NotAKeyRequest = 'ASK-11';
    case NotAnIdempotencyKey = 'ASK-12';
    case IdempotencyKeyReused = 'ASK-13';
    case NotARevocation = 'ASK-14';
    case NotRun = 'AUTOMATION-1';
    case QueryRefused = 'AUTOMATION-2';
    case NothingToKeep = 'BACKUP-8';
    case BundleNotHeld = 'BUNDLE-8';
    case NoWatchData = 'CLEANUP-1';
    case PlanChanged = 'CLEANUP-2';
    case NoSuchPlan = 'CLEANUP-3';
    case Held = 'CLEANUP-4';
    case ReplacementMoved = 'CRED-4';
    case GivenRejected = 'CRED-6';
    case GivenUnanswered = 'CRED-7';
    case NotADeviceName = 'DEVICE-1';
    case DeviceNameTaken = 'DEVICE-2';
    case PublicHalfTaken = 'DEVICE-3';
    case NotP256 = 'DEVICE-4';
    case NoAttestation = 'DEVICE-5';
    case AttestationUnverified = 'DEVICE-6';
    case InSoftware = 'DEVICE-7';
    case UntrustedApp = 'DEVICE-8';
    case NotRegistered = 'DEVICE-9';
    case ChallengeNotStanding = 'DEVICE-10';
    case SignatureWrong = 'DEVICE-11';
    case NoChallenge = 'DEVICE-12';
    case AttestationRevoked = 'DEVICE-13';
    case NoBrowserAttestation = 'DEVICE-14';
    case BrowserAttestationUnverified = 'DEVICE-15';
    case NoMetadata = 'DEVICE-16';
    case ModelUnlisted = 'DEVICE-17';
    case NoAttachment = 'DEVICE-18';
    case ModelCompromised = 'DEVICE-19';
    case SyncedPasskey = 'DEVICE-20';
    case UserNotVerified = 'DEVICE-21';
    case NotTheConsole = 'DEVICE-22';
    case UntrustedModel = 'DEVICE-23';
    case NotEs256 = 'DEVICE-24';
    case NotMetadata = 'DEVICE-25';
    case MetadataUnverified = 'DEVICE-26';
    case MetadataDated = 'DEVICE-27';
    case MetadataOlder = 'DEVICE-28';
    case CountDidNotRise = 'DEVICE-29';
    case NoFormNamed = 'FORM-1';
    case NoSuchForm = 'FORM-2';
    case FormsConflict = 'FORM-3';
    case AnotherReading = 'GONE-2';
    case NotScheduled = 'HOST-7';
    case SignsInItself = 'INVITE-12';
    case InUse = 'KEPT-2';
    case JobStays = 'KEPT-3';
    case UseUnknown = 'KEPT-4';
    case BadName = 'KEY-1';
    case NotAScope = 'KEY-2';
    case NotAPurpose = 'KEY-3';
    case NameTaken = 'KEY-5';
    case NoSuchMember = 'KEY-6';
    case NotForYourself = 'KEY-8';
    case NoSuchKey = 'KEY-10';
    case MembersMayNotMint = 'KEY-11';
    case ClaimNotOpen = 'KEY-12';
    case Unlinkable = 'KEY-13';
    case AlreadyWorking = 'LIFE-3';
    case RegistryRefused = 'LIFE-4';
    case RestartMoved = 'LIFE-10';
    case MountLinked = 'LIFE-11';
    case OfflineInstallMoved = 'LIFE-12';
    case OfflineInstallUnheld = 'LIFE-14';
    case OfflineInstallUnread = 'LIFE-15';
    case PullThrottled = 'LIFE-16';
    case MountUnowned = 'LIFE-17';
    case UnclaimedStopped = 'LIFE-18';
    case UnclaimedRunning = 'LIFE-19';
    case RestartUnmet = 'LIFE-20';
    case RunStillGoing = 'LIFE-22';
    case ClientSilent = 'LIFE-23';
    case NoSuchDashboard = 'METRICS-1';
    case NoSuchRange = 'METRICS-2';
    case OfferMoved = 'MIGRATE-1';
    case NotABackendName = 'NOTIFY-1';
    case BackendNameTaken = 'NOTIFY-2';
    case NoSuchBackend = 'NOTIFY-3';
    case HostedUnacknowledged = 'NOTIFY-4';
    case NotABackendAddress = 'NOTIFY-5';
    case BackendIncomplete = 'NOTIFY-6';
    case NotARetrySchedule = 'NOTIFY-7';
    case NotOffered = 'NOTIFY-8';
    case NoSuchWake = 'NOTIFY-9';
    case EventsRefused = 'NOTIFY-10';
    case CertificateMoved = 'PAIR-6';
    case NotAnItem = 'PLAY-1';
    case NotOnTheirShelf = 'PLAY-2';
    case NotADevice = 'PLAY-3';
    case NothingToPlayFrom = 'PLAY-4';
    case ServerSilent = 'PLAY-5';
    case NobodyNamed = 'PLAY-6';
    case NotInTheHousehold = 'PLAY-7';
    case SignsNoDeviceIn = 'PLAY-8';
    case NoSuchPicture = 'PLAY-9';
    case NoLiveTv = 'PLAY-10';
    case NotTheirStream = 'PLAY-11';
    case NotTheirPass = 'PLAY-12';
    case NotALanguage = 'PLAY-20';
    case Unflagged = 'PLAY-21';
    case CodeNotApproved = 'PLAY-22';
    case CannotApprove = 'PLAY-23';
    case TooManyApprovals = 'PLAY-24';
    case Unreadable = 'PLUGIN-2';
    case Refused = 'PLUGIN-3';
    case Unrecorded = 'PLUGIN-4';
    case Already = 'PLUGIN-5';
    case Nowhere = 'PLUGIN-6';
    case Unwritable = 'PLUGIN-7';
    case Unrecordable = 'PLUGIN-8';
    case Unproved = 'PLUGIN-9';
    case NothingToRemove = 'PLUGIN-10';
    case NothingToUpdate = 'PLUGIN-11';
    case Stuck = 'PLUGIN-12';
    case Answered = 'PLUGIN-13';
    case TwoSources = 'PLUGIN-14';
    case SourceOff = 'PLUGIN-15';
    case Unfetched = 'PLUGIN-16';
    case NoRevision = 'PLUGIN-17';
    case CatalogueOff = 'PLUGIN-18';
    case CatalogueUnreachable = 'PLUGIN-19';
    case SignatureUnverified = 'PLUGIN-20';
    case CatalogueUnreadable = 'PLUGIN-21';
    case NotCatalogued = 'PLUGIN-22';
    case NotAsReviewed = 'PLUGIN-23';
    case SpelledAlike = 'PLUGIN-24';
    case PluginOfferMoved = 'PLUGIN-25';
    case Unapproved = 'PLUGIN-26';
    case AnotherPlugin = 'PLUGIN-27';
    case Occupied = 'PLUGIN-28';
    case CatalogueReplaced = 'PLUGIN-29';
    case NewestUnkept = 'PLUGIN-30';
    case SchemeRefused = 'PLUGIN-31';
    case AddressRefused = 'PLUGIN-32';
    case HeaderNamed = 'PLUGIN-33';
    case InputUnmatched = 'PLUGIN-34';
    case CallRefused = 'PLUGIN-35';
    case StepFailed = 'PLUGIN-36';
    case PathNotPlain = 'PLUGIN-37';
    case ValueWithheld = 'PLUGIN-38';
    case NothingToProve = 'PLUGIN-39';
    case StrangerReplacing = 'PLUGIN-40';
    case NothingToRun = 'PLUGIN-44';
    case ManifestUnkept = 'PLUGIN-45';
    case UnaimedCrossing = 'PLUGIN-46';
    case NoGrant = 'PLUGIN-47';
    case EarlierTaken = 'PLUGIN-48';
    case AnotherSource = 'PLUGIN-49';
    case Unconforming = 'PLUGIN-50';
    case KeyUnreadable = 'PLUGIN-51';
    case UndeclaredForm = 'PLUGIN-52';
    case UnclaimedRecipe = 'PLUGIN-53';
    case UnsignedAsNamed = 'PLUGIN-54';
    case NamedKeyUnreadable = 'PLUGIN-55';
    case KeyForUndeclared = 'PLUGIN-56';
    case NotAPushName = 'PUSH-1';
    case PushNameTaken = 'PUSH-2';
    case PushNotHttps = 'PUSH-3';
    case PushKeysUnreadable = 'PUSH-4';
    case PushNotRegistered = 'PUSH-5';
    case BrowserPushOff = 'PUSH-6';
    case NoWakeToRead = 'PUSH-7';
    case NoLimit = 'QUOTA-2';
    case NotWaiting = 'QUOTA-4';
    case NoReason = 'QUOTA-5';
    case Nobody = 'QUOTA-6';
    case NeverHere = 'QUOTA-7';
    case NothingMeasured = 'RATE-1';
    case NoZone = 'RATE-2';
    case LimitUnreadable = 'RATE-3';
    case NothingToLimit = 'RATE-4';
    case NothingToPause = 'RATE-5';
    case PausingMoved = 'RATE-6';
    case Unwanted = 'READ-1';
    case Repeated = 'READ-2';
    case NoSuchRead = 'READ-3';
    case NoTerm = 'READ-4';
    case NotASeason = 'READ-5';
    case NoSetting = 'READ-6';
    case NoMember = 'READ-7';
    case NoShelfWithoutAMember = 'READ-8';
    case NotACount = 'READ-9';
    case TooManyAtOnce = 'READ-10';
    case NoSuchGroup = 'READ-11';
    case NoSuchRemoval = 'READ-12';
    case NoUpdateObject = 'READ-13';
    case NotALineCount = 'READ-14';
    case NotAChoice = 'READ-15';
    case MemberAndDefaults = 'READ-16';
    case NoReleaseToExplain = 'READ-17';
    case Cannot = 'REHEARSE-1';
    case NotYet = 'REHEARSE-2';
    case RemovalMoved = 'REMOVE-7';
    case Stale = 'REPAIR-1';
    case MovedOn = 'RESTORE-11';
    case Unrenderable = 'SERVE-6';
    case NoJobName = 'SERVE-7';
    case Unanswered = 'SERVE-8';
    case NotServing = 'SERVE-9';
    case NoSuchSetting = 'SETTING-1';
    case ASecret = 'SETTING-2';
    case TakenElsewhere = 'SETTING-3';
    case UnwritableValue = 'SETTING-4';
    case SettingsMoved = 'SETTING-5';
    case AlreadyHolds = 'SETTING-6';
    case OutsideItsChoices = 'SETTING-7';
    case OwnerSetUp = 'SETTING-9';
    case NoSuchSecret = 'SETTING-11';
    case NotEntered = 'SETTING-12';
    case SecretHeld = 'SETTING-13';
    case NotWaitedFor = 'SETTING-14';
    case UnwritableSecret = 'SETTING-15';
    case NotReviewed = 'SETUP-1';
    case DoesNotApply = 'SETUP-5';
    case AlreadySetUp = 'SETUP-7';
    case NothingToRecover = 'SETUP-8';
    case GuardUnanswered = 'SETUP-16';
    case NowhereToMeasure = 'SPACE-2';
    case NothingToAsk = 'SPACE-4';
    case NotHeld = 'SPACE-5';
    case AnotherOffer = 'SPACE-6';
    case NotOnOffer = 'SPACE-8';
    case StackUnreadable = 'STACK-1';
    case StackUnusable = 'STACK-2';
    case StackNotSetUp = 'STACK-4';
    case StackNotWritten = 'STACK-5';
    case StackInvalid = 'STACK-6';
    case StackMalformed = 'STACK-7';
    case StackUnrecognised = 'STACK-8';
    case StackNeedsNewer = 'STACK-9';
    case StackUnassembled = 'STACK-10';
    case ProjectEdited = 'STACK-11';
    case ResetMoved = 'STACK-13';
    case ServiceUnfenced = 'STACK-15';
    case ServiceUnegressed = 'STACK-18';
    case ServiceOwed = 'STACK-19';
    case ServiceWaiting = 'STACK-21';
    case FenceUnheld = 'STACK-22';
    case ProjectUnreadable = 'STACK-23';
    case RootRefused = 'STORAGE-9';
    case MovedForGood = 'UNDO-5';
    case DeletesFiles = 'UNDO-6';
    case DeletionMoved = 'UNDO-7';
    case NoSuchService = 'UPDATE-2';
    case StillTransferring = 'UPDATE-3';
    case CaptureLeftItDown = 'UPDATE-4';
    case UpdateMoved = 'UPDATE-5';
    case BackupNotMade = 'UPDATE-6';
    case CutOff = 'UPDATE-7';
    case NoSuchFiller = 'WIRE-1';
    case CannotFill = 'WIRE-2';
    case NothingAsks = 'WIRE-3';
    case ChoiceUnwritable = 'WIRE-4';
    case WiringMoved = 'WIRE-5';
    case Unreasonable = 'WIRE-6';
    case AlreadyFills = 'WIRE-7';
    case VpnDeclined = 'WIRE-8';
    case MediaShared = 'WIRE-9';
    case MediaUnserved = 'WIRE-10';
    case NotASearch = 'WISH-1';
    case NotAPlace = 'WISH-2';
    case NotAskable = 'WISH-3';
    case CannotFetch = 'WISH-4';
    case AlreadyHere = 'WISH-5';
    case NothingLeft = 'WISH-6';
    case NoRoom = 'WISH-7';
    case NotWorking = 'WISH-8';
    case NotSetUp = 'WISH-9';
    case NotItsSeason = 'WISH-10';
    case NobodyAsking = 'WISH-11';
    case NotAMember = 'WISH-12';
    case NoPicture = 'WISH-13';
    case NotChecked = 'WISH-15';
    case Unrecognised = 'WORD-1';
    case Halted = 'XSEED-1';
    case CrossDevice = 'XSEED-2';

    /**
     * The case a code names, or none where there is no code or one this list does not name.
     */
    public static function of(?string $code): ?self
    {
        return $code === null ? null : self::tryFrom($code);
    }

    /**
     * The status a refusal carrying this code is answered with.
     */
    public function status(): int
    {
        return RefusalStatus::of($this);
    }

    /**
     * The registry's own line about this code.
     */
    public function description(): string
    {
        return RefusalDescription::of($this);
    }
}

<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk;

use function get_debug_type;
use function is_int;

use Lemonfiber\Sdk\Exception\UnreadableResponse;
use SensitiveParameter;

/**
 * What the door hands back: a session, and when it stops being one.
 *
 * The token travels in the same header the per-run token does, so a caller
 * holds one thing rather than two — which is the surface's own decision and the
 * reason {@see Client::at()} takes a token rather than a kind of token.
 *
 * **`until` is carried because a client that ignores it re-learns it the hard
 * way.** A session that has expired answers like one that was never valid, and
 * the difference matters to whoever is looking at the screen: an expired
 * session is answered by signing in again, and a rejected one may not be.
 *
 * **Carried as the count of seconds since the epoch the wire carries.** A
 * timezone is a rendering decision belonging to whoever shows something to
 * somebody, and nothing a caller decides with this — whether a session has
 * expired — changes with where the reader is standing.
 */
final readonly class Admitted
{
    private function __construct(
        #[SensitiveParameter]
        public string $token,
        public int $untilEpochSeconds,
        /**
         * The household member this session is for, where it is a member's.
         *
         * **Absent is the operator**, and that is the whole of the
         * discriminator. A second field naming which kind of person this is
         * could disagree with this one, and the day they disagreed a caller
         * would have to choose which to believe.
         *
         * The id and nothing else. What that member is called, what they may
         * watch and what they have left are read from the household report,
         * which carries all of it per member — so there is one fact here and no
         * second copy of anything that could go stale against the read.
         *
         * Carried as it arrives rather than as a type of this client's own. A
         * caller that wants *member or operator* as a closed set is describing
         * its own application, and building one here would put that decision in
         * the one place every application has to share.
         */
        public ?string $member,
    ) {}

    /**
     * What is said of the session: everything but the token that opens it.
     *
     * @return array{token: string, untilEpochSeconds: int, member: string|null}
     */
    public function __debugInfo(): array
    {
        return [
            'token' => Concealed::HIDDEN,
            'untilEpochSeconds' => $this->untilEpochSeconds,
            'member' => $this->member,
        ];
    }

    /**
     * The one place an answer becomes an admission.
     *
     * Takes the fields the `admission` envelope carries rather than the
     * envelope, so that reading the envelope stays in one place —
     * {@see Admission} — and this type is something a test can build.
     *
     * **`$member` defaults to absent, which reads as the operator.** That is
     * the wire's own default — the field is optional there — so a body without
     * it builds the same session here as it describes there.
     *
     * **An ending that is not a count of seconds refuses the whole answer**
     * rather than becoming a session with a guessed one: a moment already past
     * throws away a session the stack just opened, and a far-future one leaves
     * an application believing in a session long after the stack has stopped
     * honouring it.
     *
     * @throws UnreadableResponse
     */
    public static function of(#[SensitiveParameter] string $token, mixed $until, ?string $member = null): self
    {
        if (! is_int($until)) {
            throw UnreadableResponse::endingUnreadable(get_debug_type($until));
        }

        return new self($token, $until, $member);
    }
}

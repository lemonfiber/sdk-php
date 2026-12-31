<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk;

use function is_array;
use function is_string;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\ClosedWords;
use Lemonfiber\Sdk\Generated\EndedEnvelope;
use Lemonfiber\Sdk\Generated\Kind;

/**
 * Where the work one name stands for got to.
 *
 * An action that reaches the services runs for minutes, so it is not waited
 * for: the request is answered with a name, and the name is redeemed
 * afterwards for whatever became of the work. This is what redeeming one says.
 *
 * Three states, and the kind tells them apart:
 *
 * | status | kind | where it got to |
 * |---|---|---|
 * | `202` | `job` | still going |
 * | `200` | the command's own | finished, and this is what it came to |
 * | `200` | `ended` | ended before it finished, and why |
 *
 * Work that ended was released by name, let go for want of anybody asking, or
 * followed services that stopped saying anything. It is neither of the other
 * two, so {@see self::answering()} takes an arm for each of the three, has no
 * default, and hands the ended arm which of those it was. A stack newer than
 * this client may give a reason in a word this client was not generated with;
 * the ended arm is handed that word as {@see UnrecognisedWord}, exactly as it came.
 *
 * A failure is not one of the three. Work that stopped on a problem answers
 * with the `error` envelope at the status that problem warrants, which is a
 * refusal and arrives as {@see Exception\RequestFailed} carrying the sentence
 * lemonfiber wrote; a name this run never handed out arrives as
 * {@see Exception\NoSuchJob}.
 *
 * The action the name was for is carried while the work is going and where it
 * ended. Finished work names it by the kind of what it came to.
 *
 * @phpstan-import-type JobEnding from EndedEnvelope
 */
final readonly class JobStanding
{
    /**
     * The status work still going is answered under.
     */
    private const int STILL_GOING = 202;

    /**
     * @param Envelope<mixed>|null $outcome
     * @param JobEnding|UnrecognisedWord|null $ending
     */
    private function __construct(
        public string $job,
        private ?Envelope $outcome,
        private string|UnrecognisedWord|null $ending,
        /**
         * The action the work carries out, as lemonfiber named it, and none
         * for work that finished.
         */
        public ?string $action = null,
    ) {}

    /**
     * The standing an answer describes.
     *
     * @param Envelope<mixed> $envelope
     *
     * @throws UnreadableResponse
     */
    public static function of(string $job, int $status, Envelope $envelope): self
    {
        if ($envelope->kind === Kind::Ended->value) {
            return new self($job, null, self::endingIn($envelope->data), self::actionIn($envelope->data));
        }

        if ($envelope->kind !== Kind::Job->value) {
            return new self($job, $envelope, null);
        }

        if ($status !== self::STILL_GOING) {
            throw UnreadableResponse::namedAt($status);
        }

        return new self($job, null, null, self::actionIn($envelope->data));
    }

    /**
     * Say what happens for each of the three, and answer with whichever fits.
     *
     * Every arm is required, so a state cannot be forgotten into a fall-through.
     * Give them by name.
     *
     * @template T
     *
     * @param  callable(): T  $stillRunning
     * @param  callable(Envelope<mixed>): T  $finished
     * @param  callable(JobEnding|UnrecognisedWord): T  $ended
     * @return T
     */
    public function answering(callable $stillRunning, callable $finished, callable $ended): mixed
    {
        if ($this->outcome instanceof Envelope) {
            return $finished($this->outcome);
        }

        if ($this->ending === null) {
            return $stillRunning();
        }

        return $ended($this->ending);
    }

    /**
     * The action a payload names, or none where it names none in text.
     */
    private static function actionIn(mixed $data): ?string
    {
        if (is_array($data) && is_string($data['action'] ?? null)) {
            return $data['action'];
        }

        return null;
    }

    /**
     * Why the work ended, read from the `ended` envelope's payload: one of the
     * listed words, or the word it gave as {@see UnrecognisedWord}.
     *
     * @return JobEnding|UnrecognisedWord
     *
     * @throws UnreadableResponse
     */
    private static function endingIn(mixed $data): string|UnrecognisedWord
    {
        $ending = null;

        if (is_array($data)) {
            $ending = $data['ended'] ?? null;
        }

        if (! is_string($ending)) {
            throw UnreadableResponse::endingUnknown();
        }

        return UnrecognisedWord::among(ClosedWords::LISTED['JobEnding'], $ending);
    }
}

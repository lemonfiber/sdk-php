<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Exception;

use function implode;

use Lemonfiber\Sdk\Picture;
use RuntimeException;

use function sprintf;

/**
 * An answer arrived in a shape this client cannot read.
 */
final class UnreadableResponse extends RuntimeException implements AnswerUnusable
{
    public static function notJson(string $detail): self
    {
        return new self(sprintf(
            'The answer was not readable as JSON: %s',
            $detail,
        ));
    }

    public static function notAnEnvelope(): self
    {
        return new self(
            'The answer was readable as JSON but was not the wrapper every lemonfiber answer arrives in.',
        );
    }

    public static function versionMissing(): self
    {
        return new self(
            'The answer carries no whole-number api_version, so there is no way to tell whether this client can read it.',
        );
    }

    public static function kindMissing(): self
    {
        return new self(
            'The answer carries no kind, so there is no way to tell what it holds.',
        );
    }

    public static function endingUnreadable(string $carried): self
    {
        return new self(sprintf(
            'The session came back with an ending that is a %s rather than a count of seconds.',
            $carried,
        ));
    }

    public static function codeUnissued(): self
    {
        return new self(
            'Asking for a sign-in code came back without the code or the place to approve it.',
        );
    }

    public static function namedAt(int $status): self
    {
        return new self(sprintf(
            'The answer named the work at %d, and a name is answered only while the work is still going, at 202.',
            $status,
        ));
    }

    public static function endingUnknown(): self
    {
        return new self(
            'The answer says the work ended and not why, in a word.',
        );
    }

    public static function hostUnreadable(): self
    {
        return new self(
            'The answer names the machine it is about with something other than a name.',
        );
    }

    public static function jobUnreadable(): self
    {
        return new self(
            'The answer names the work that said it with something other than a name.',
        );
    }

    public static function dataMissing(): self
    {
        return new self(
            'The answer carries no data.',
        );
    }

    public static function notAPicture(string $contentType): self
    {
        return new self(sprintf(
            'The answer is not a picture this client shows: it was labelled "%s", and a picture is one of %s.',
            $contentType,
            implode(', ', Picture::MEDIA_TYPES),
        ));
    }

    public static function pictureUnlabelled(): self
    {
        return new self(sprintf(
            'The answer is not a picture this client shows: it was labelled with no type, and a picture is one of %s.',
            implode(', ', Picture::MEDIA_TYPES),
        ));
    }

    public static function pictureTooLarge(): self
    {
        return new self(sprintf(
            'The answer is larger than the %d bytes a picture is at most, so none of it was kept.',
            Picture::MOST_BYTES,
        ));
    }

    public static function eventTooLarge(int $most): self
    {
        return new self(sprintf(
            'Live updates carried an event larger than the %d bytes one is at most, so none of it was kept.',
            $most,
        ));
    }
}

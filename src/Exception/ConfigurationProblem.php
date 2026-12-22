<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Exception;

use InvalidArgumentException;

use function sprintf;

/**
 * A value supplied to this client cannot be used.
 */
final class ConfigurationProblem extends InvalidArgumentException implements Problem
{
    public static function unreadableAddress(string $address): self
    {
        return new self(sprintf(
            'The address "%s" could not be read. Give it as http://127.0.0.1 followed by the port lemonfiber printed when it started.',
            $address,
        ));
    }

    public static function addressIsNotOnThisMachine(string $host): self
    {
        return new self(sprintf(
            'lemonfiber answers only on the machine it runs on. The address "%s" points somewhere else, so nothing was sent to it.',
            $host,
        ));
    }

    public static function pinIsNotACertificateDigest(string $given): self
    {
        return new self(sprintf(
            'A certificate pin is the SHA-256 of the certificate, written as 64 hexadecimal characters. "%s" is not. A value of about 44 characters ending in "=" is the digest of the certificate\'s public key, which is a different value of the same size and is not what pairing material carries.',
            $given,
        ));
    }

    public static function pinnedAddressIsNotEncrypted(string $scheme): self
    {
        return new self(sprintf(
            'A certificate pin is checked while an encrypted connection is being set up, and an address starting with "%s" never sets one up, so the pin would decide nothing. Give the address as https, or give no pin and stay on this machine.',
            $scheme,
        ));
    }

    public static function requestLeavesTheStack(string $address): self
    {
        return new self(sprintf(
            'A request goes only to the stack its token was given for, at the scheme, host and port it was built with. This one was addressed to "%s", so nothing was sent.',
            $address,
        ));
    }

    public static function unsupportedScheme(string $scheme): self
    {
        return new self(sprintf(
            'The address has to start with http or https. This one starts with "%s".',
            $scheme,
        ));
    }

    public static function addressCarriesExtras(): self
    {
        return new self(
            'The address may carry a host, a port and a path, and nothing else. Sign-in details, a query and a fragment are not accepted here.',
        );
    }

    public static function portOutOfRange(int $port): self
    {
        return new self(sprintf(
            'A port is a number from 1 to 65535. %d falls outside that range.',
            $port,
        ));
    }

    public static function tokenIsEmpty(): self
    {
        return new self(
            'No run token was given. lemonfiber prints a fresh one each time it starts, and every request has to carry it.',
        );
    }

    public static function tokenHasHiddenCharacters(): self
    {
        return new self(
            'The run token holds characters that cannot travel in a request. Copy it again from what lemonfiber printed.',
        );
    }

    public static function attemptIsUnnamed(): self
    {
        return new self(
            'An action names the attempt it is part of, and this name is blank. A stack cannot tell a re-send from a second change without one, so give a fresh value for each attempt or give none at all.',
        );
    }

    public static function attemptNameHasHiddenCharacters(): self
    {
        return new self(
            'The name given for this attempt holds characters that cannot travel in a request, so it would end the header it travels in and begin another. Build it from something printable.',
        );
    }

    public static function lengthOfTimeNotPositive(int $milliseconds): self
    {
        return new self(sprintf(
            'A length of time has to be more than zero milliseconds. %d was given.',
            $milliseconds,
        ));
    }

    public static function reconnectLimitBelowZero(int $limit): self
    {
        return new self(sprintf(
            'The number of reconnections to allow cannot be less than zero. %d was given.',
            $limit,
        ));
    }

    public static function streamLimitBelowZero(string $limit, int $bytes): self
    {
        return new self(sprintf(
            'The %s limit on live updates is a number of bytes, and cannot be less than zero. %d was given.',
            $limit,
            $bytes,
        ));
    }

    public static function reconnectionTimeOutOfRange(int $milliseconds, int $most): self
    {
        return new self(sprintf(
            'The time to wait before reconnecting is a number of milliseconds from 0 to %d, the longest a stream can ask for. %d was given.',
            $most,
            $milliseconds,
        ));
    }

    public static function logsNameNoService(): self
    {
        return new self(
            'A window on the logs is a window on one service, and none was named. Name the service the lines should come from.',
        );
    }

    public static function windowHoldsNoLines(int $lines): self
    {
        return new self(sprintf(
            'A window on the logs holds at least one line, and %d were asked for. Say how many lines to show; lemonfiber names its own ceiling if the number is past it.',
            $lines,
        ));
    }

    public static function agreementNamesNoOffer(): self
    {
        return new self(
            'An agreement to repairs names the offer it answers, and this one names none. Ask what could be put right, and answer with the agreement that offer came back with.',
        );
    }

    public static function mintPartHoldsALineFeed(): self
    {
        return new self(
            'A mint\'s name, scope, purpose and challenge are each one line of the text a device key signs, and one of them holds a line feed. Nothing was sent.',
        );
    }

    /**
     * A name that is no path segment, said with what names the thing it was meant to name.
     */
    public static function namesNoPathSegment(string $namedBy, string $named): self
    {
        return new self(sprintf(
            '%s "%s" is not one: it names no path segment, so nothing was sent.',
            $namedBy,
            $named,
        ));
    }
}

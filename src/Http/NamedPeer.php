<?php

declare(strict_types=1);

namespace Lemonfiber\Sdk\Http;

use function array_shift;

use ArrayObject;
use Closure;

use function explode;
use function feof;
use function fopen;
use function fread;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\NetworkException;
use GuzzleHttp\Exception\NetworkTimeoutException;

use function implode;
use function is_resource;

use Lemonfiber\Sdk\Time\Duration;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

use function restore_error_handler;

use Saloon\Data\FactoryCollection;
use SensitiveParameter;

use function set_error_handler;
use function sprintf;
use function str_contains;
use function stream_context_create;
use function stream_get_meta_data;
use function stream_set_timeout;

/**
 * An encrypted peer reached at one address and held to another name.
 *
 * The connection is made to the address given, so the name is not resolved
 * again, and the certificate presented there has to be one the platform trusts
 * for the name. A peer that presents any other is dropped during the handshake,
 * before the request, and the token in it, is written.
 */
final readonly class NamedPeer
{
    /** How much of the wait may be left, in seconds, when the platform's own timer says it is over: a sixty-fourth of one. */
    private const float TIMER_SLACK_SECONDS = 0.015625;

    /** What the platform says of a connection that was made and never answered. */
    private const string UNANSWERED = 'HTTP request failed!';

    /**
     * @param  array{}|array{cafile: string}  $trusting  the authorities a certificate is checked against, the platform's own where none are given
     */
    public function __construct(private FactoryCollection $factory, private array $trusting = []) {}

    /**
     * What the peer at `$address` answered `$request`, within what is left of `$call`.
     *
     * An answer that is not streamed is read whole before it is returned.
     *
     * @throws ConnectException where no connection was made, so nothing was sent
     * @throws NetworkException where one was made and nothing answered over it
     */
    public function answer(#[SensitiveParameter] RequestInterface $request, string $address, Call $call, bool $streamed): ResponseInterface
    {
        $connection = $this->opened($request, $address, $call);
        $response = $this->headOf($connection);

        if ($streamed) {
            return $response->withBody($this->factory->streamFactory->createStreamFromResource($connection));
        }

        return $response->withBody($this->factory->streamFactory->createStream($this->readWhole($connection, $request, $call)));
    }

    /**
     * @return resource
     *
     * @throws ConnectException
     * @throws NetworkException
     */
    private function opened(#[SensitiveParameter] RequestInterface $request, string $address, Call $call): mixed
    {
        $context = stream_context_create($this->asking($request, $call->secondsLeft()));
        [$connection, $why] = self::heard(static fn(): mixed => fopen((string) $request->getUri()->withHost($address), 'r', context: $context));

        if (is_resource($connection)) {
            return $connection;
        }

        if (! str_contains($why, self::UNANSWERED)) {
            throw new ConnectException($why, $request);
        }

        if ($call->secondsLeft() <= self::TIMER_SLACK_SECONDS) {
            throw new NetworkTimeoutException($why, $request);
        }

        throw new NetworkException($why, $request);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function asking(#[SensitiveParameter] RequestInterface $request, float $secondsLeft): array
    {
        $headers = [];

        foreach ($request->getHeaders() as $name => $values) {
            $headers[] = sprintf('%s: %s', $name, implode(', ', $values));
        }

        return [
            'http' => [
                'method' => $request->getMethod(),
                'header' => $headers,
                'content' => (string) $request->getBody(),
                'follow_location' => 0,
                'ignore_errors' => true,
                'timeout' => $secondsLeft,
            ],
            'ssl' => [
                'peer_name' => $request->getUri()->getHost(),
                'min_proto_version' => STREAM_CRYPTO_PROTO_TLSv1_2,
                ...$this->trusting,
            ],
        ];
    }

    /**
     * The answer's status and headers, as the platform read them, with no body yet.
     *
     * @param  resource  $connection
     */
    private function headOf(mixed $connection): ResponseInterface
    {
        /** @var non-empty-list<string> $lines */
        $lines = stream_get_meta_data($connection)['wrapper_data'];
        $response = $this->factory->responseFactory->createResponse((int) explode(' ', array_shift($lines))[1]);

        foreach ($lines as $line) {
            [$name, $value] = explode(':', $line, 2);
            $response = $response->withAddedHeader($name, $value);
        }

        return $response;
    }

    /**
     * @param  resource  $connection
     *
     * @throws NetworkTimeoutException
     */
    private function readWhole(mixed $connection, #[SensitiveParameter] RequestInterface $request, Call $call): string
    {
        $read = '';

        while (! feof($connection)) {
            $left = $call->secondsLeft();

            if ($left <= 0.0) {
                throw new NetworkTimeoutException('The wait ran out while the answer was being read.', $request);
            }

            $wait = Duration::ofFractionalSeconds($left);
            stream_set_timeout($connection, $wait->wholeSeconds(), $wait->remainingMicroseconds());
            [$chunk] = self::heard(static fn(): string|false => fread($connection, ChunkedReader::CHUNK_BYTES));
            $read .= $chunk;
        }

        return $read;
    }

    /**
     * What a call to the platform answered, and what it warned of on the way.
     *
     * The warnings are taken in place of whatever handles them, and the handler
     * that was in place before is put back once the call is over.
     *
     * @template T
     *
     * @param  Closure(): T  $asked
     * @return array{0: T, 1: string}
     */
    private static function heard(Closure $asked): array
    {
        /** @var ArrayObject<int, string> $said */
        $said = new ArrayObject();

        set_error_handler(static function (int $level, string $message) use ($said): bool {
            $said->append($message);

            return true;
        });

        try {
            $answered = $asked();

            return [$answered, implode(' ', $said->getArrayCopy())];
        } finally {
            restore_error_handler();
        }
    }
}

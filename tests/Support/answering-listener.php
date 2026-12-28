<?php

declare(strict_types=1);

// A peer that reads each request's head, writes it down, and answers every one
// with the same answer. Given the status 0 it holds the connection open and never
// answers, until long after any wait a test gives a call is over; given the
// status 1 it hangs up without answering; given the status 2 it answers with a
// picture stating no length, sends `body` bytes of it, and holds the connection
// open as status 0 does; given the status 3 it answers the first request it hears,
// keeps that connection open for more, and hangs up on every later request, over
// whichever connection it came, writing after each head which connection that was.
// Started as:
//
//   answering-listener.php <tcp|tls> <host> <heard-file> <status> <location or -> <body> <name>
//
// The certificate is signed for `name`, and written beside the heard file as
// `<heard-file>.pem`. It writes the port it listens on, and the digest of the certificate it
// presents or "-", on one line for the test that started it.

$given = $_SERVER['argv'] ?? null;

if (! is_array($given) || count($given) !== 8) {
    throw new RuntimeException('started without the seven things it answers with');
}

[, $mode, $host, $heard, $status, $location, $body, $name] = array_map(
    static fn(mixed $one): string => match (true) {
        is_string($one) => $one,
        default => '',
    },
    $given,
);

$context = [];
$digest = '-';

if ($mode === 'tls') {
    $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    $request = match (true) {
        $key instanceof OpenSSLAsymmetricKey => openssl_csr_new(['commonName' => $name], $key),
        default => false,
    };
    $certificate = match (true) {
        $request instanceof OpenSSLCertificateSigningRequest => openssl_csr_sign($request, null, $key, 1),
        default => false,
    };

    if (! $certificate instanceof OpenSSLCertificate) {
        throw new RuntimeException('no certificate could be signed');
    }

    $certificatePem = '';
    $keyPem = '';
    openssl_x509_export($certificate, $certificatePem);
    openssl_pkey_export($key, $keyPem);

    $pem = tempnam(sys_get_temp_dir(), 'answering-listener');

    if ($pem === false || ! is_string($certificatePem) || ! is_string($keyPem)) {
        throw new RuntimeException('nowhere to keep the certificate');
    }

    file_put_contents($pem, $certificatePem . $keyPem);
    file_put_contents($heard . '.pem', $certificatePem);
    $context = ['ssl' => ['local_cert' => $pem, 'verify_peer' => false]];
    $digest = (string) openssl_x509_fingerprint($certificate, 'sha256');
}

$listening = stream_socket_server(
    sprintf('%s://%s:0', $mode, $host),
    $errorNumber,
    $error,
    STREAM_SERVER_BIND | STREAM_SERVER_LISTEN,
    stream_context_create($context),
);

if ($listening === false) {
    throw new RuntimeException('nothing could listen');
}

$listensAt = (string) stream_socket_get_name($listening, false);

fwrite(STDOUT, substr($listensAt, (int) strrpos($listensAt, ':') + 1) . ' ' . $digest . "\n");

set_error_handler(static fn(): bool => true);

$redirect = '';

if ($location !== '-') {
    $redirect = sprintf("Location: %s\r\n", $location);
}

$answer = sprintf("HTTP/1.1 %s Answered\r\n", $status)
    . $redirect
    . "Content-Type: application/json\r\n"
    . sprintf("Content-Length: %d\r\n", strlen($body))
    . "Connection: close\r\n\r\n"
    . $body;

// Connections it heard and will not answer, each with when it was heard.
$held = [];

// How long a connection is held without an answer, in seconds. Longer than any
// call a test waits on, so a call that ends at all ends at its own wait; and not
// forever, so a client that waits on nothing fails its test rather than hanging it.
$holdsFor = 3;

$waitsFor = 60;

if ($status === '0') {
    $waitsFor = 1;
}

// The connection status 3 answered over and keeps open.
$kept = null;
$answeredOne = false;

// Until the test that started it ends it.
for (;;) {
    $ready = array_filter([$listening, $kept]);
    $none = null;

    if ($kept !== null && stream_select($ready, $none, $none, $waitsFor) > 0 && in_array($kept, $ready, true)) {
        $accepted = $kept;
        $kept = null;
    } else {
        $accepted = stream_socket_accept($listening, $waitsFor);
    }

    foreach ($held as $at => [$connection, $heardAt]) {
        if (microtime(true) - $heardAt >= $holdsFor) {
            fclose($connection);
            unset($held[$at]);
        }
    }

    if ($accepted === false) {
        continue;
    }

    stream_set_timeout($accepted, 5);
    $head = '';

    while (($line = fgets($accepted)) !== false && $line !== "\r\n") {
        $head .= $line;
    }

    if ($head !== '') {
        file_put_contents($heard, $head . "\n", FILE_APPEND);
    }

    if ($status === '0') {
        $held[] = [$accepted, microtime(true)];

        continue;
    }

    if ($status === '1') {
        fclose($accepted);

        continue;
    }

    if ($status === '2') {
        fwrite($accepted, "HTTP/1.1 200 Answered\r\nContent-Type: image/png\r\nConnection: close\r\n\r\n");
        fwrite($accepted, str_repeat('x', (int) $body));
        $held[] = [$accepted, microtime(true)];

        continue;
    }

    if ($status === '3') {
        if ($head !== '') {
            file_put_contents($heard, sprintf("Came-From: %s\n\n", stream_socket_get_name($accepted, true)), FILE_APPEND);
        }

        if (! $answeredOne && $head !== '') {
            $answeredOne = true;
            fwrite($accepted, str_replace(['HTTP/1.1 3 ', "Connection: close\r\n"], ['HTTP/1.1 200 ', ''], $answer));
            $kept = $accepted;

            continue;
        }

        fclose($accepted);

        continue;
    }

    if ($head !== '') {
        fwrite($accepted, $answer);
    }

    fclose($accepted);
}

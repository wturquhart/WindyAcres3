<?php
declare(strict_types=1);

final class SmtpError extends RuntimeException
{
}

function smtp_read($fp): string
{
    $data = '';
    while (($line = fgets($fp, 2048)) !== false) {
        $data .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    if ($data === '') {
        throw new SmtpError('server closed the connection');
    }
    return $data;
}

function smtp_cmd($fp, string $cmd, array $expect = [250]): string
{
    fwrite($fp, $cmd . "\r\n");
    $resp = smtp_read($fp);
    $code = (int) substr($resp, 0, 3);
    if (!in_array($code, $expect, true)) {
        throw new SmtpError(trim($cmd) . ' -> ' . trim($resp));
    }
    return $resp;
}

function smtp_send(
    array $c,
    string $from,
    string $fromName,
    string $to,
    string $subject,
    string $body,
    ?string $replyTo
): void {
    $host    = $c['host'];
    $port    = (int) $c['port'];
    $timeout = (int) ($c['timeout'] ?? 15);
    $scheme  = ($c['secure'] ?? 'tls') === 'ssl' ? 'ssl' : 'tcp';

    $ctx = stream_context_create([
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host],
    ]);

    $fp = @stream_socket_client(
        $scheme . '://' . $host . ':' . $port,
        $errno,
        $errstr,
        $timeout,
        STREAM_CLIENT_CONNECT,
        $ctx
    );
    if (!$fp) {
        throw new SmtpError('connect failed: ' . $errstr . ' (' . $errno . ')');
    }
    stream_set_timeout($fp, $timeout);

    try {
        $greet = smtp_read($fp);
        if ((int) substr($greet, 0, 3) !== 220) {
            throw new SmtpError('greeting: ' . trim($greet));
        }

        $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
        fwrite($fp, $ehlo . "\r\n");
        $resp = smtp_read($fp);
        if ((int) substr($resp, 0, 3) !== 250) {
            fwrite($fp, "HELO localhost\r\n");
            $resp2 = smtp_read($fp);
            if ((int) substr($resp2, 0, 3) !== 250) {
                throw new SmtpError('EHLO/HELO refused: ' . trim($resp));
            }
        }

        if (($c['secure'] ?? 'tls') === 'tls') {
            smtp_cmd($fp, 'STARTTLS', [220]);
            if (@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                throw new SmtpError('STARTTLS negotiation failed');
            }
            smtp_cmd($fp, $ehlo);
        }

        if (($c['user'] ?? '') !== '') {
            smtp_cmd($fp, 'AUTH LOGIN', [334]);
            smtp_cmd($fp, base64_encode($c['user']), [334]);
            smtp_cmd($fp, base64_encode($c['pass']), [235]);
        }

        smtp_cmd($fp, 'MAIL FROM:<' . $from . '>');
        smtp_cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtp_cmd($fp, 'DATA', [354]);

        $domain = substr($from, (int) strrpos($from, '@') + 1);
        $head = [
            'Date: ' . date('r'),
            'From: ' . $fromName . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $subject,
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=utf-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: windyacres-site',
        ];
        if ($replyTo !== null) {
            $head[] = 'Reply-To: ' . $replyTo;
        }

        $data = implode("\r\n", $head) . "\r\n\r\n" . str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body));
        $data = preg_replace('/^\./m', '..', $data);

        fwrite($fp, $data . "\r\n.\r\n");
        $resp = smtp_read($fp);
        if ((int) substr($resp, 0, 3) !== 250) {
            throw new SmtpError('message rejected: ' . trim($resp));
        }

        fwrite($fp, "QUIT\r\n");
        @fclose($fp);
    } catch (Throwable $e) {
        @fclose($fp);
        throw $e;
    }
}
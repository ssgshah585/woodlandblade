<?php
declare(strict_types=1);

namespace App\Libraries;

/**
 * Pure-PHP Configurable SMTP Client (TLS / SSL / Plain Auth) for shared cPanel hosting.
 * Never fabricates delivery when credentials are missing or connection fails.
 */
class SmtpMailer
{
    public function send(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): array
    {
        if (empty($cfg['enabled']) || empty($cfg['host'])) {
            return [
                'status' => 'skipped_unconfigured',
                'error' => 'SMTP delivery is disabled or SMTP_HOST is not configured.',
            ];
        }

        $host = (string) $cfg['host'];
        $port = (int) ($cfg['port'] ?? 587);
        $enc = strtolower((string) ($cfg['encryption'] ?? 'tls'));
        $timeout = (int) ($cfg['timeout'] ?? 15);
        $fromEmail = (string) ($cfg['from_email'] ?? 'no-reply@woodlandblade.com');
        $fromName = (string) ($cfg['from_name'] ?? 'Woodland Blade');

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout);
        if (!$socket) {
            return ['status' => 'failed', 'error' => "SMTP connect failed ({$errno}): {$errstr}"];
        }

        stream_set_timeout($socket, $timeout);

        try {
            $this->expect($socket, 220);
            $serverHost = $_SERVER['SERVER_NAME'] ?? 'woodlandblade.com';
            $this->command($socket, "EHLO {$serverHost}", [250]);

            if ($enc === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('Failed to negotiate TLS encryption.');
                }
                $this->command($socket, "EHLO {$serverHost}", [250]);
            }

            if (!empty($cfg['username']) && !empty($cfg['password'])) {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode((string) $cfg['username']), [334]);
                $this->command($socket, base64_encode((string) $cfg['password']), [235]);
            }

            $this->command($socket, "MAIL FROM:<{$fromEmail}>", [250]);
            $this->command($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $boundary = 'wb_' . bin2hex(random_bytes(12));
            $plain = $textBody !== '' ? $textBody : strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody));
            $headers = [
                'Date: ' . gmdate('r'),
                'From: "' . $this->encodeHeader($fromName) . "\" <{$fromEmail}>",
                'To: "' . $this->encodeHeader($toName ?: $toEmail) . "\" <{$toEmail}>",
                'Subject: ' . $this->encodeHeader($subject),
                'MIME-Version: 1.0',
                "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plain)) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--{$boundary}--\r\n.";

            // Dot-stuff lines beginning with .
            $payload = preg_replace('/^\.(?!\r?$)/m', '..', $payload);
            fwrite($socket, $payload . "\r\n");
            $this->expect($socket, 250);
            $this->command($socket, 'QUIT', [221]);
            fclose($socket);

            return ['status' => 'sent', 'error' => null];
        } catch (\Throwable $e) {
            @fclose($socket);
            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    private function command($socket, string $cmd, array $expectedCodes): string
    {
        fwrite($socket, $cmd . "\r\n");
        return $this->expect($socket, $expectedCodes);
    }

    private function expect($socket, int|array $expected): string
    {
        $codes = (array) $expected;
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new \RuntimeException('SMTP unexpected response: ' . trim($response));
        }
        return $response;
    }

    private function encodeHeader(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }
}


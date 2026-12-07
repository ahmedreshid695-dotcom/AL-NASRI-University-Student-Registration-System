<?php
declare(strict_types=1);

namespace App\Services;

class SmtpMailer
{
    public static function isConfigured(): bool
    {
        global $ALNASRI_SECRETS;
        $smtp = $ALNASRI_SECRETS['smtp'] ?? [];
        return !empty($smtp['host'])
            && !empty($smtp['port'])
            && !empty($smtp['username'])
            && !empty($smtp['password'])
            && !empty($smtp['from_email']);
    }

    public static function sendHtml(string $toEmail, string $toName, string $subject, string $htmlBody): array
    {
        global $ALNASRI_SECRETS;
        $smtp = $ALNASRI_SECRETS['smtp'] ?? [];

        if (!self::isConfigured()) {
            return [
                'ok' => false,
                'configured' => false,
                'error' => 'SMTP email service is not configured. Please configure SMTP credentials in config/secrets.php.',
            ];
        }

        $host = (string)$smtp['host'];
        $port = (int)$smtp['port'];
        $enc  = strtolower((string)($smtp['encryption'] ?? 'tls'));
        $user = (string)$smtp['username'];
        $pass = (string)$smtp['password'];
        $fromEmail = (string)$smtp['from_email'];
        $fromName  = (string)($smtp['from_name'] ?? 'ALNASRI');

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$sock) {
            error_log("SMTP connect error ({$host}:{$port}): {$errstr} ({$errno})");
            return ['ok' => false, 'configured' => true, 'error' => 'Could not connect to SMTP server.'];
        }

        stream_set_timeout($sock, 15);

        $read = static function () use ($sock): string {
            $data = '';
            while (($line = fgets($sock, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };

        $cmd = static function (string $command, array $expectedCodes) use ($sock, $read): array {
            fwrite($sock, $command . "\r\n");
            $resp = $read();
            $code = (int)substr($resp, 0, 3);
            if (!in_array($code, $expectedCodes, true)) {
                return [false, $resp];
            }
            return [true, $resp];
        };

        try {
            $greeting = $read();
            if ((int)substr($greeting, 0, 3) !== 220) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'Invalid SMTP greeting.'];
            }

            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
            [$ok, $resp] = $cmd("EHLO {$ehloHost}", [250]);
            if (!$ok) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'SMTP EHLO failed.'];
            }

            if ($enc === 'tls') {
                [$ok, $resp] = $cmd('STARTTLS', [220]);
                if (!$ok) {
                    fclose($sock);
                    return ['ok' => false, 'configured' => true, 'error' => 'SMTP STARTTLS failed.'];
                }
                if (!@stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    fclose($sock);
                    return ['ok' => false, 'configured' => true, 'error' => 'TLS negotiation failed.'];
                }
                [$ok, $resp] = $cmd("EHLO {$ehloHost}", [250]);
                if (!$ok) {
                    fclose($sock);
                    return ['ok' => false, 'configured' => true, 'error' => 'SMTP post-TLS EHLO failed.'];
                }
            }

            [$ok] = $cmd('AUTH LOGIN', [334]);
            if (!$ok) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'SMTP AUTH LOGIN failed.'];
            }
            [$ok] = $cmd(base64_encode($user), [334]);
            if (!$ok) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'SMTP username rejected.'];
            }
            [$ok] = $cmd(base64_encode($pass), [235]);
            if (!$ok) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'SMTP authentication failed.'];
            }

            [$ok] = $cmd("MAIL FROM:<{$fromEmail}>", [250]);
            if (!$ok) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'SMTP MAIL FROM rejected.'];
            }

            [$ok] = $cmd("RCPT TO:<{$toEmail}>", [250, 251]);
            if (!$ok) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'Recipient email rejected by SMTP server.'];
            }

            [$ok] = $cmd('DATA', [354]);
            if (!$ok) {
                fclose($sock);
                return ['ok' => false, 'configured' => true, 'error' => 'SMTP DATA command failed.'];
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $safeFromName = str_replace(["\r", "\n"], '', $fromName);
            $safeToName = str_replace(["\r", "\n"], '', $toName);
            $headers = [
                "From: \"{$safeFromName}\" <{$fromEmail}>",
                "To: \"{$safeToName}\" <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'Date: ' . date('r'),
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
            [$ok] = $cmd($payload, [250]);
            $cmd('QUIT', [221, 250]);
            fclose($sock);

            if (!$ok) {
                return ['ok' => false, 'configured' => true, 'error' => 'SMTP message delivery failed.'];
            }
            return ['ok' => true, 'configured' => true];
        } catch (\Throwable $e) {
            @fclose($sock);
            error_log('SMTP exception: ' . $e->getMessage());
            return ['ok' => false, 'configured' => true, 'error' => 'SMTP delivery error occurred.'];
        }
    }
}

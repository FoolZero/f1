<?php
declare(strict_types=1);

final class SmtpMailer {
    private array $cfg;
    private $socket = null;
    public function __construct(array $cfg) { $this->cfg = $cfg; }
    private function readResponse(): string {
        $response = '';
        while (($line = fgets($this->socket, 1024)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $response;
    }
    private function expect(array $codes): string {
        $response = $this->readResponse();
        if (!in_array((int)substr($response, 0, 3), $codes, true)) throw new RuntimeException('SMTP-fout: ' . trim($response));
        return $response;
    }
    private function command(string $command, array $codes): string {
        fwrite($this->socket, $command . "\r\n");
        return $this->expect($codes);
    }
    public function send(string $toEmail, string $toName, string $subject, string $html, string $text): void {
        if (empty($this->cfg['host']) || empty($this->cfg['username']) || empty($this->cfg['password'])) throw new RuntimeException('SMTP is nog niet volledig geconfigureerd.');
        $transport = $this->cfg['encryption'] === 'ssl' ? 'ssl://' : '';
        $this->socket = @stream_socket_client($transport . $this->cfg['host'] . ':' . $this->cfg['port'], $errno, $errstr, $this->cfg['timeout']);
        if (!$this->socket) throw new RuntimeException("Kan geen verbinding maken met SMTP-server: {$errstr} ({$errno})");
        stream_set_timeout($this->socket, $this->cfg['timeout']);
        try {
            $this->expect([220]);
            $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
            $this->command('EHLO ' . $host, [250]);
            if ($this->cfg['encryption'] === 'tls') {
                $this->command('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS kon niet worden gestart.');
                $this->command('EHLO ' . $host, [250]);
            }
            $this->command('AUTH LOGIN', [334]);
            $this->command(base64_encode((string)$this->cfg['username']), [334]);
            $this->command(base64_encode((string)$this->cfg['password']), [235]);
            $this->command('MAIL FROM:<' . $this->cfg['from_email'] . '>', [250]);
            $this->command('RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->command('DATA', [354]);
            $boundary = 'b1_' . bin2hex(random_bytes(12));
            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'From: ' . $this->encodeHeader($this->cfg['from_name']) . ' <' . $this->cfg['from_email'] . '>',
                'To: ' . $this->encodeHeader($toName) . ' <' . $toEmail . '>',
                'Subject: ' . $this->encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $host . '>',
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];
            $body = implode("\r\n", $headers) . "\r\n\r\n";
            $body .= '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text)) . "\r\n";
            $body .= '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "\r\n--" . $boundary . "--\r\n";
            $body = preg_replace('/(?m)^\./', '..', $body);
            fwrite($this->socket, $body . "\r\n.\r\n");
            $this->expect([250]);
            $this->command('QUIT', [221]);
        } finally {
            if (is_resource($this->socket)) fclose($this->socket);
        }
    }
    private function encodeHeader(string $value): string { return '=?UTF-8?B?' . base64_encode($value) . '?='; }
}

function send_account_mail(int $userId, string $to, string $name, string $subject, string $html, string $text, string $kind): bool {
    global $config, $pdo;
    $status = 'sent'; $error = null;
    try { (new SmtpMailer($config['smtp']))->send($to, $name, $subject, $html, $text); }
    catch (Throwable $e) { $status = 'failed'; $error = mb_substr($e->getMessage(), 0, 1000); }
    $stmt = $pdo->prepare('INSERT INTO email_log (user_id, message_type, recipient, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $kind, $to, $subject, $status, $error]);
    return $status === 'sent';
}
function account_mail_template(string $title, string $intro, string $buttonLabel, string $link, string $expiry): array {
    global $config;
    $safeTitle = h($title); $safeIntro = h($intro); $safeLink = h($link); $safeButton = h($buttonLabel);
    $html = '<!doctype html><html><body style="margin:0;background:#f3f5f8;font-family:Arial,sans-serif;color:#172033"><table role="presentation" width="100%"><tr><td align="center" style="padding:32px 12px"><table role="presentation" width="600" style="max-width:600px;background:#fff;border-radius:14px;overflow:hidden"><tr><td style="background:#10162f;color:#fff;padding:24px 32px;border-top:5px solid #e10600"><b style="font-size:22px">' . h($config['app_name']) . '</b></td></tr><tr><td style="padding:32px"><h1 style="font-size:24px">' . $safeTitle . '</h1><p style="line-height:1.6">' . $safeIntro . '</p><p style="margin:28px 0"><a href="' . $safeLink . '" style="background:#e10600;color:#fff;text-decoration:none;padding:14px 22px;border-radius:8px;display:inline-block;font-weight:bold">' . $safeButton . '</a></p><p style="font-size:13px;color:#667085">Deze link is geldig tot ' . h($expiry) . ' en kan één keer worden gebruikt.</p><p style="font-size:12px;color:#98a2b3;word-break:break-all">Werkt de knop niet? Open dan: ' . $safeLink . '</p></td></tr></table></td></tr></table></body></html>';
    $text = $title . "\n\n" . $intro . "\n\n" . $buttonLabel . ': ' . $link . "\n\nGeldig tot " . $expiry . '.';
    return [$html, $text];
}

<?php
declare(strict_types=1);

function create_account_token(int $userId, string $type, string $ttl): string {
    global $pdo;
    if (!in_array($type, ['invite', 'password_reset'], true)) throw new InvalidArgumentException('Ongeldig tokentype.');
    $pdo->prepare('UPDATE account_tokens SET used_at = NOW() WHERE user_id = ? AND token_type = ? AND used_at IS NULL')->execute([$userId, $type]);
    $plain = bin2hex(random_bytes(32));
    $hash = hash('sha256', $plain);
    $expires = (new DateTimeImmutable($ttl))->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare('INSERT INTO account_tokens (user_id, token_type, token_hash, expires_at, requested_ip) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $type, $hash, $expires, $_SERVER['REMOTE_ADDR'] ?? null]);
    return $plain;
}
function find_account_token(string $plain, ?string $expectedType = null): ?array {
    global $pdo;
    if (!preg_match('/^[a-f0-9]{64}$/', $plain)) return null;
    $sql = 'SELECT t.*, u.username, u.email, u.is_enabled FROM account_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW() AND u.is_enabled = 1';
    $params = [hash('sha256', $plain)];
    if ($expectedType) { $sql .= ' AND t.token_type = ?'; $params[] = $expectedType; }
    $stmt = $pdo->prepare($sql . ' LIMIT 1'); $stmt->execute($params);
    return $stmt->fetch() ?: null;
}
function consume_account_token(int $tokenId): void { global $pdo; $pdo->prepare('UPDATE account_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL')->execute([$tokenId]); }
function send_invitation(array $user): bool {
    $token = create_account_token((int)$user['id'], 'invite', '+48 hours');
    $link = app_url('set-password.php?token=' . urlencode($token));
    $expiry = (new DateTimeImmutable('+48 hours'))->format('d-m-Y H:i');
    [$html, $text] = account_mail_template('Welkom bij de F1 Pool', 'Er is een account voor je aangemaakt. Bevestig je account en kies een wachtwoord.', 'Account bevestigen', $link, $expiry);
    return send_account_mail((int)$user['id'], $user['email'], $user['username'], 'Bevestig je F1 Pool-account', $html, $text, 'invite');
}
function send_password_reset(array $user): bool {
    $token = create_account_token((int)$user['id'], 'password_reset', '+1 hour');
    $link = app_url('set-password.php?token=' . urlencode($token));
    $expiry = (new DateTimeImmutable('+1 hour'))->format('d-m-Y H:i');
    [$html, $text] = account_mail_template('Wachtwoord opnieuw instellen', 'Er is een verzoek ontvangen om je wachtwoord opnieuw in te stellen. Heb je dit niet aangevraagd, negeer dan deze e-mail.', 'Nieuw wachtwoord kiezen', $link, $expiry);
    return send_account_mail((int)$user['id'], $user['email'], $user['username'], 'Wachtwoord opnieuw instellen', $html, $text, 'password_reset');
}

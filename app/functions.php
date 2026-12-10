<?php
declare(strict_types=1);

function h(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function app_url(string $path = ''): string { global $config; return $config['app_url'] . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . (str_starts_with($path, 'http') ? $path : app_url($path))); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; }
function pull_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function verify_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('Ongeldige of verlopen sessie. Vernieuw de pagina.'); } }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

function current_user(): ?array {
    global $pdo;
    if (empty($_SESSION['user_id'])) return null;
    static $cached = null;
    if ($cached && (int)$cached['id'] === (int)$_SESSION['user_id']) return $cached;
    $stmt = $pdo->prepare('SELECT id, username, email, role, is_enabled, email_verified_at, avatar_path, force_password_change FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $cached = $stmt->fetch() ?: null;
    if (!$cached || !(bool)$cached['is_enabled']) { logout_user(); return null; }
    return $cached;
}
function login_user(int $id): void { session_regenerate_id(true); $_SESSION['user_id'] = $id; }
function logout_user(): void { unset($_SESSION['user_id']); session_regenerate_id(true); }
function require_login(): array { $u = current_user(); if (!$u) { flash('warning', 'Log eerst in.'); redirect('login.php'); } return $u; }
function require_admin(): array { $u = require_login(); if ($u['role'] !== 'admin') { http_response_code(403); exit('Geen toegang.'); } return $u; }

function audit(string $action, string $entityType, ?int $entityId, array $before = [], array $after = []): void {
    global $pdo;
    $u = current_user();
    $stmt = $pdo->prepare('INSERT INTO audit_log (actor_user_id, action, entity_type, entity_id, before_json, after_json, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$u['id'] ?? null, $action, $entityType, $entityId, $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null, $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null, $_SERVER['REMOTE_ADDR'] ?? null]);
}
function password_is_valid(string $password): bool {
    return strlen($password) >= 12 && preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password) && preg_match('/\d/', $password);
}
function verify_and_upgrade_password(array $user, string $password): bool {
    global $pdo;
    $hash = (string)($user['password_hash'] ?? '');
    $valid = false;
    if (str_starts_with($hash, 'legacy_sha256$')) {
        $valid = hash_equals(substr($hash, 14), hash('sha256', $password));
    } elseif ($hash !== '') {
        $valid = password_verify($password, $hash);
    }
    if ($valid && (str_starts_with($hash, 'legacy_sha256$') || password_needs_rehash($hash, PASSWORD_DEFAULT))) {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    return $valid;
}
function normalize_email(string $email): string { return mb_strtolower(trim($email)); }
function process_avatar(array $file, int $userId): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Selecteer een geldige afbeelding.');
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('De afbeelding mag maximaal 5 MB zijn.');
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) throw new RuntimeException('Gebruik een JPG-, PNG- of WebP-bestand.');
    if ($info[0] > 8000 || $info[1] > 8000) throw new RuntimeException('De afbeelding is te groot.');
    $src = match($info[2]) { IMAGETYPE_JPEG => imagecreatefromjpeg($file['tmp_name']), IMAGETYPE_PNG => imagecreatefrompng($file['tmp_name']), IMAGETYPE_WEBP => imagecreatefromwebp($file['tmp_name']) };
    if (!$src) throw new RuntimeException('De afbeelding kon niet worden gelezen.');
    $side = min($info[0], $info[1]); $sx = (int)(($info[0] - $side) / 2); $sy = (int)(($info[1] - $side) / 2);
    $dst = imagecreatetruecolor(256, 256); imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, $sx, $sy, 256, 256, $side, $side);
    $dir = dirname(__DIR__) . '/uploads/avatars'; if (!is_dir($dir) && !mkdir($dir, 0750, true)) throw new RuntimeException('Uploadmap kon niet worden aangemaakt.');
    $name = 'avatar_' . $userId . '_' . bin2hex(random_bytes(6)) . '.webp';
    if (!imagewebp($dst, $dir . '/' . $name, 86)) throw new RuntimeException('Opslaan van de afbeelding is mislukt.');
    imagedestroy($src); imagedestroy($dst); return 'uploads/avatars/' . $name;
}
function recalculate_all_scores(): void {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM participant_scores');
        $predictions=$pdo->query('SELECT id,user_id,race_id FROM predictions')->fetchAll();
        $actualDrivers=$pdo->prepare("SELECT driver_id,finish_position FROM result_entries WHERE race_id=? AND session_type=? AND finish_status='classified' AND finish_position BETWEEN 1 AND 3");
        $driverChoices=$pdo->prepare('SELECT driver_id,position FROM prediction_driver_choices WHERE prediction_id=? AND session_type=?');
        $actualTeams=$pdo->prepare('SELECT team_id,position FROM team_results WHERE race_id=? AND session_type=? AND position BETWEEN 1 AND 3');
        $teamChoices=$pdo->prepare('SELECT team_id,position FROM prediction_team_choices WHERE prediction_id=? AND session_type=?');
        $insert=$pdo->prepare('INSERT INTO participant_scores (user_id,race_id,session_type,points) VALUES (?,?,?,?)');
        foreach($predictions as $p){
            foreach(['sprint_qualifying','sprint_race','qualifying','race'] as $session){$actualDrivers->execute([$p['race_id'],$session]);$actual=$actualDrivers->fetchAll();if(count($actual)!==3)continue;$map=[];foreach($actual as $a)$map[(int)$a['driver_id']]=(int)$a['finish_position'];$driverChoices->execute([$p['id'],$session]);$points=0;foreach($driverChoices as $c){$id=(int)$c['driver_id'];if(isset($map[$id])){$points++;if($map[$id]===(int)$c['position'])$points++;}}$insert->execute([$p['user_id'],$p['race_id'],$session,$points]);}
            foreach(['sprint_race','race'] as $session){$actualTeams->execute([$p['race_id'],$session]);$actual=$actualTeams->fetchAll();if(count($actual)!==3)continue;$map=[];foreach($actual as $a)$map[(int)$a['team_id']]=(int)$a['position'];$teamChoices->execute([$p['id'],$session]);$points=0;foreach($teamChoices as $c){$id=(int)$c['team_id'];if(isset($map[$id])&&$map[$id]===(int)$c['position'])$points++;}$insert->execute([$p['user_id'],$p['race_id'],$session.'_teams',$points]);}
        }
        $pdo->commit();
    } catch(Throwable $e){$pdo->rollBack();throw $e;}
}
function unique_username(string $base): string {
    global $pdo;
    $base = preg_replace('/[^a-zA-Z0-9._-]/', '', trim($base)) ?: 'gebruiker';
    $candidate = $base; $i = 1;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    while (true) { $stmt->execute([$candidate]); if ((int)$stmt->fetchColumn() === 0) return $candidate; $candidate = $base . $i++; }
}

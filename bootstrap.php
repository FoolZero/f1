<?php
declare(strict_types=1);
$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['timezone']);
if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']);
    session_start();
}
try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_name']);
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
} catch (PDOException $e) {
    http_response_code(500); exit('Databaseverbinding mislukt. Controleer config.php en de installatie.');
}
function e(?string $v): string { return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path=''): string { global $config; return $config['base_url'].'/'.$path; }
function redirect(string $path): never { header('Location: '.url($path)); exit; }
function csrfToken(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verifyCsrf(): void { if (!hash_equals($_SESSION['csrf']??'', (string)($_POST['csrf']??''))) { http_response_code(419); exit('Ongeldig of verlopen formulier.'); } }
function currentUser(): ?array { global $pdo; static $done=false,$user=null; if ($done) return $user; $done=true; if (empty($_SESSION['user_id'])) return null; $s=$pdo->prepare('SELECT * FROM users WHERE id=?'); $s->execute([$_SESSION['user_id']]); $user=$s->fetch()?:null; if ($user && !$user['is_active']) { session_destroy(); $user=null; } return $user; }
function requireLogin(): array { $u=currentUser(); if (!$u) redirect('login.php'); return $u; }
function requireAdmin(): array { $u=requireLogin(); if ($u['role']!=='admin') { http_response_code(403); exit('Alleen toegankelijk voor administrators.'); } return $u; }
function flash(string $type,string $message): void { $_SESSION['flash'][]=['type'=>$type,'message'=>$message]; }
function takeFlashes(): array { $f=$_SESSION['flash']??[]; unset($_SESSION['flash']); return $f; }
function audit(PDO $pdo,int $actor,string $action,string $entity,?int $entityId,array $before=[],array $after=[]): void { $s=$pdo->prepare('INSERT INTO changelog(actor_user_id,action,entity_type,entity_id,before_json,after_json,ip_address) VALUES(?,?,?,?,?,?,?)'); $s->execute([$actor,$action,$entity,$entityId,$before?json_encode($before,JSON_UNESCAPED_UNICODE):null,$after?json_encode($after,JSON_UNESCAPED_UNICODE):null,$_SERVER['REMOTE_ADDR']??null]); }

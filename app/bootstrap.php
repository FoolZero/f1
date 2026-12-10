<?php
declare(strict_types=1);

function load_env(string $file): void {
    if (!is_file($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if (getenv($key) === false) putenv($key . '=' . $value);
    }
}
function env_value(string $key, ?string $default = null): ?string {
    $value = getenv($key);
    return $value === false ? $default : $value;
}

load_env(dirname(__DIR__) . '/.env');

date_default_timezone_set(env_value('APP_TIMEZONE', 'Europe/Amsterdam'));
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (filter_var(env_value('APP_HTTPS', '0'), FILTER_VALIDATE_BOOL)) ini_set('session.cookie_secure', '1');
session_name('f1pool_session');
session_start();

$config = [
    'app_name' => env_value('APP_NAME', 'F1 Pool 2027'),
    'app_url' => rtrim((string)env_value('APP_URL', 'http://localhost'), '/'),
    'db' => [
        'host' => env_value('DB_HOST', 'localhost'),
        'port' => env_value('DB_PORT', '3306'),
        'name' => env_value('DB_NAME', 'db_f1'),
        'user' => env_value('DB_USER', 'db_f1user'),
        'pass' => env_value('DB_PASS', 'CjcPqZhx$360?zem'),
    ],
    'smtp' => [
        'host' => env_value('SMTP_HOST', ''),
        'port' => (int)env_value('SMTP_PORT', '587'),
        'encryption' => strtolower((string)env_value('SMTP_ENCRYPTION', 'tls')),
        'username' => env_value('SMTP_USERNAME', 'info@baan8.nl'),
        'password' => env_value('SMTP_PASSWORD', 'pBa0616?0123'),
        'from_email' => env_value('SMTP_FROM_EMAIL', 'info@baan8.nl'),
        'from_name' => env_value('SMTP_FROM_NAME', 'Baan8 F1 Poule'),
        'timeout' => (int)env_value('SMTP_TIMEOUT', '20'),
    ],
];

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['db']['host'], $config['db']['port'], $config['db']['name']);
    $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Databaseverbinding mislukt. Controleer de .env-configuratie.');
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/tokens.php';
require_once __DIR__ . '/layout.php';

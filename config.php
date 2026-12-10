<?php
declare(strict_types=1);
return [
    'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('DB_PORT') ?: '3306',
    'db_name' => getenv('DB_NAME') ?: 'db_f1',
    'db_user' => getenv('DB_USER') ?: 'db_f1user',
    'db_pass' => getenv('DB_PASS') ?: 'CjcPqZhx$360?zem',
    'timezone' => getenv('APP_TIMEZONE') ?: 'Europe/Amsterdam',
    'base_url' => rtrim(getenv('APP_BASE_URL') ?: '', '/'),
    'auto_fetch_history' => filter_var(getenv('AUTO_FETCH_HISTORY') ?: '1', FILTER_VALIDATE_BOOL),
];

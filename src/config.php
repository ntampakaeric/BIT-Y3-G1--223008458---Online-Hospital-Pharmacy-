<?php
declare(strict_types=1);
// Environment-specific values. Override with environment variables in production.
$pass = getenv('DB_PASS');
return [
    'db_host'  => getenv('DB_HOST') ?: '127.0.0.1',
    'db_name'  => getenv('DB_NAME') ?: 'pharmacy_db',
    'db_user'  => getenv('DB_USER') ?: 'root',
    'db_pass'  => $pass === false ? '' : $pass,
    'debug'    => getenv('APP_DEBUG') === '1',
    'log_file' => __DIR__ . '/../storage/logs/app.log',
    'session_idle_seconds' => 1800,
];

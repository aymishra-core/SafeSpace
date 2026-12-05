<?php

declare(strict_types=1);

/**
 * AI Safe Space Driven Analysis Production
 * Copy this file to config.php. Do not put a real password in this example.
 * Set DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASS in the environment
 * when you do not want the password in config.php. The database account
 * is created by scripts/create_db_user.sql and is not the MySQL root account.
 */

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'safe_space',
        'user' => 'safe_space',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'AI Safe Space Driven Analysis Production',
        'idle_timeout' => 3600,
        'log_file' => dirname(__DIR__) . '/logs/app.log',
    ],
];

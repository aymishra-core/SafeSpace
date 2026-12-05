<?php

declare(strict_types=1);

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $path = dirname(__DIR__) . '/config/config.php';
        if (!is_file($path)) {
            $path = dirname(__DIR__) . '/config/config.example.php';
        }
        $loaded = require $path;
        if (!is_array($loaded)) {
            throw new RuntimeException('Configuration file did not return an array.');
        }
        $db = is_array($loaded['db'] ?? null) ? $loaded['db'] : [];
        $fromEnv = [
            'host' => 'DB_HOST',
            'port' => 'DB_PORT',
            'name' => 'DB_NAME',
            'user' => 'DB_USER',
            'pass' => 'DB_PASS',
        ];
        foreach ($fromEnv as $key => $name) {
            $value = getenv($name);
            if ($value !== false) {
                $db[$key] = (string) $value;
            }
        }
        $loaded['db'] = $db;
        $config = $loaded;
    }
    return $config;
}

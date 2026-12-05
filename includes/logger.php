<?php

declare(strict_types=1);

function app_log(string|Throwable $message): void
{
    try {
        $file = (string) (app_config()['app']['log_file'] ?? dirname(__DIR__) . '/logs/app.log');
    } catch (Throwable) {
        $file = dirname(__DIR__) . '/logs/app.log';
    }
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    if (is_file($file) && filesize($file) > 1048576) {
        @rename($file, $file . '.1');
    }
    if ($message instanceof Throwable) {
        $text = $message::class . ': ' . $message->getMessage()
            . ' in ' . $message->getFile() . ':' . $message->getLine();
    } else {
        $text = $message;
    }
    $line = date('c') . ' ' . str_replace(["\r", "\n"], ' ', $text) . PHP_EOL;
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}

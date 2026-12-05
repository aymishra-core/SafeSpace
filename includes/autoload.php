<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $file = dirname(__DIR__) . '/scoring/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $paths = [
        __DIR__ . "/{$class}.php",
        __DIR__ . "/Llm/{$class}.php",
    ];

    foreach ($paths as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

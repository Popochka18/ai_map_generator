<?php

declare(strict_types=1);

final class Config
{
    private static ?array $env = null;

    public static function load(): array
    {
        if (self::$env !== null) {
            return self::$env;
        }

        $env = [];
        $path = dirname(__DIR__) . '/.env';

        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (!str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $env[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
            }
        }

        self::$env = $env;

        return $env;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $env = self::load();

        return $env[$key] ?? getenv($key) ?: $default;
    }
}

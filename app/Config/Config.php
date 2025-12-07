<?php
namespace App\Config;

class Config {
    private static array $env = [];

    public static function loadEnv(string $path): void {
        if(!file_exists($path)) return;
        foreach(file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line){
            $line = trim($line);
            if($line === '' || $line[0] === '#') continue;

            $parts = explode('=', $line, 2);
            if(count($parts) !== 2) continue;

            $k = trim($parts[0]);
            $v = trim($parts[1]);

            // Удаляем кавычки если есть
            $v = trim($v, "'\"");

            self::$env[$k] = $v;
        }
    }

    public static function env(string $key, ?string $default = null): ?string {
        return self::$env[$key] ?? $default;
    }
}

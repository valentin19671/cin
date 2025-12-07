<?php
namespace App\Core;
use PDO;

class DB {
  private static ?PDO $pdo = null;

  public static function pdo(): PDO {
    if(self::$pdo) return self::$pdo;
    $dsn = \App\Config\Config::env('DB_DSN');
    $user = \App\Config\Config::env('DB_USER');
    $pass = \App\Config\Config::env('DB_PASS');
    $opts = [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false
    ];
    self::$pdo = new PDO($dsn, $user, $pass, $opts);
    return self::$pdo;
  }
}

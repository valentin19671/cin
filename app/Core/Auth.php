<?php
namespace App\Core;

use App\Models\User;

class Auth {
  public static function user(): ?array {
    return $_SESSION['user'] ?? null;
  }
  public static function check(): bool { return isset($_SESSION['user']); }
  public static function id(): ?int { return $_SESSION['user']['id'] ?? null; }
  public static function login(array $user): void { $_SESSION['user'] = $user; }
  public static function logout(): void { unset($_SESSION['user']); }
  public static function requireUser() {
    if(!self::check()){ header('Location: /login'); exit; }
  }
  public static function requireAdmin() {
    self::requireUser();
    if(($_SESSION['user']['role'] ?? 'user') !== 'admin'){ http_response_code(403); exit('Forbidden'); }
  }
}

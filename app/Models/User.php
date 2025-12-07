<?php
namespace App\Models;
use App\Core\DB;
use PDO;

class User {
  public static function findByEmail(string $email): ?array {
    $stmt = DB::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    return $u ?: null;
  }
  public static function findById(int $id): ?array {
    $stmt = DB::pdo()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    return $u ?: null;
  }
  public static function create(string $email, string $password, string $nickname): int {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = DB::pdo()->prepare('INSERT INTO users (email, password_hash, nickname, role, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())');
    $stmt->execute([$email,$hash,$nickname,'user']);
    $id = (int)DB::pdo()->lastInsertId();
    DB::pdo()->prepare('INSERT INTO user_points (user_id, points, updated_at) VALUES (?,?,NOW())')->execute([$id, 0]);
    DB::pdo()->prepare('INSERT INTO user_profiles (user_id) VALUES (?)')->execute([$id]);
    return $id;
  }
}

<?php
namespace App\Models;
use App\Core\DB;

class Video {

  // главная страница — список новинок
  public static function latest(int $limit=12): array {
    $stmt = DB::pdo()->prepare('
      SELECT
        id,
        slug,
        title,
        COALESCE(poster_small_path, poster_path) AS poster_small_path,
        year,
        duration_sec
      FROM videos
      WHERE published = 1
      ORDER BY id DESC
      LIMIT ?
    ');
    $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
  }

  // страница фильма
  public static function findBySlug(string $slug): ?array {
    $stmt = DB::pdo()->prepare('
      SELECT
        id,
        slug,
        title,
        description,
        year,
        country,
        duration_sec,
        video_path,
        trailer_path,
        trailer_url,
        kp_rating,
        imdb_rating,
        COALESCE(poster_big_path, poster_small_path, poster_path) AS poster_display
      FROM videos
      WHERE slug = ? AND published = 1
      LIMIT 1
    ');
    $stmt->execute([$slug]);
    $v = $stmt->fetch(\PDO::FETCH_ASSOC);
    return $v ?: null;
  }
}

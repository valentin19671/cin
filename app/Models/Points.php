<?php
namespace App\Models;
use App\Core\DB;

class Points {
  public static function addUniqueSeconds(int $userId, int $videoId, int $from, int $to, string $sessionId): int {
    // naive demo: count new seconds and add to user_points. In production, merge intervals.
    $delta = max(0, $to - $from);
    if($delta === 0) return 0;
    // store event
    $stmt = DB::pdo()->prepare('INSERT INTO watch_events (user_id, video_id, session_id, second_from, second_to, created_at) VALUES (?,?,?,?,?,NOW())');
    $stmt->execute([$userId, $videoId, $sessionId, $from, $to]);
    // add points
    DB::pdo()->prepare('UPDATE user_points SET points = points + ?, updated_at=NOW() WHERE user_id=?')->execute([$delta, $userId]);
    return $delta;
  }

  public static function levelForPoints(int $pts): array {
    $thresholds = [0, 10000, 50000, 200000];
    $level = 1;
    for($i=0;$i<count($thresholds);$i++){
      if($pts >= $thresholds[$i]) $level = $i+1;
    }
    $currBase = $thresholds[$level-1] ?? 0;
    $next = $thresholds[$level] ?? (int)ceil(200000 * pow(1.5, $level-3));
    $progress = max(0.0, min(1.0, ($pts - $currBase)/($next-$currBase)));
    return ['level'=>$level, 'next'=>$next, 'base'=>$currBase, 'progress'=>$progress];
  }
}

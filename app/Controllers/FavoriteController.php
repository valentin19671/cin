<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;

class FavoriteController extends Controller {
  public function add($params){
    Auth::requireUser();
    $vid = (int)($params['id'] ?? 0);
    $stmt = DB::pdo()->prepare('INSERT IGNORE INTO favorites (user_id, video_id, created_at) VALUES (?,?,NOW())');
    $stmt->execute([Auth::id(), $vid]);
    header('Location: /video/' . ($_POST['slug'] ?? ''));
  }
  public function remove($params){
    Auth::requireUser();
    $vid = (int)($params['id'] ?? 0);
    DB::pdo()->prepare('DELETE FROM favorites WHERE user_id=? AND video_id=?')->execute([Auth::id(), $vid]);
    header('Location: /video/' . ($_POST['slug'] ?? ''));
  }
}

<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;

class CommentController extends Controller {
  public function create($params){
    Auth::requireUser();
    $vid = (int)($params['id'] ?? 0);
    $body = trim($_POST['body'] ?? '');
    if($body){
      $stmt = DB::pdo()->prepare('INSERT INTO comments (user_id, video_id, body, status, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())');
      $stmt->execute([Auth::id(), $vid, $body, 'pending']);
    }
    header('Location: /video/' . ($_POST['slug'] ?? ''));
  }
}

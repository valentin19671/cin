<?php
namespace App\ControllersAdmin;
use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;

class CommentsController extends Controller {
  public function index(){
    Auth::requireAdmin();
    $rows = DB::pdo()->query('SELECT c.id, u.nickname, v.title, c.body, c.status, c.created_at FROM comments c JOIN users u ON u.id=c.user_id JOIN videos v ON v.id=c.video_id ORDER BY c.created_at DESC LIMIT 200')->fetchAll();
    $title = 'Админ — Комментарии';
    $view = 'admin/comments.php';
    $this->renderAdmin($view, compact('title','rows'));
  }
}

<?php
namespace App\ControllersAdmin;
use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;

class UsersController extends Controller {
  public function index(){
    Auth::requireAdmin();
    $sort = $_GET['sort'] ?? 'points';
    $allowed = ['points','level'];
    if(!in_array($sort,$allowed,true)) $sort='points';
    $orderby = $sort==='level' ? 'p.points DESC' : 'p.points DESC';
    $rows = DB::pdo()->query('SELECT u.id,u.email,u.nickname,u.role,p.points FROM users u JOIN user_points p ON p.user_id=u.id ORDER BY ' . $orderby . ' LIMIT 200')->fetchAll();
    $title = 'Админ — Пользователи';
    $view = 'admin/users.php';
    $this->renderAdmin($view, compact('title','rows','sort'));
  }
}

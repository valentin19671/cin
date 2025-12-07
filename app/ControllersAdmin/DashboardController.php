<?php
namespace App\ControllersAdmin;
use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;

class DashboardController extends Controller {
  public function index(){
    Auth::requireAdmin();
    $stats = [
      'users' => (int)DB::pdo()->query('SELECT COUNT(*) c FROM users')->fetch()['c'],
      'videos'=> (int)DB::pdo()->query('SELECT COUNT(*) c FROM videos')->fetch()['c'],
      'comments_pending'=> (int)DB::pdo()->query("SELECT COUNT(*) c FROM comments WHERE status='pending'")->fetch()['c']
    ];
    $title = 'Админ — Дашборд';
    $view = 'admin/dashboard.php';
    $this->renderAdmin($view, compact('title','stats'));
  }
}

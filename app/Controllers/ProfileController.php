<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Models\Points;

class ProfileController extends Controller {
  public function index(){
    Auth::requireUser();
    $u = Auth::user();
    $row = DB::pdo()->query('SELECT points FROM user_points WHERE user_id='.(int)$u['id'])->fetch();
    $points = (int)($row['points'] ?? 0);
    $lvl = Points::levelForPoints($points);
    $title = "Профиль";
    $view = 'profile/index.php';
    $this->render($view, compact('title','u','points','lvl'));
  }
}

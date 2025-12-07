<?php
namespace App\ControllersApi;
use App\Core\Controller;
use App\Core\DB;

class ApiVideoController extends Controller {
  public function list(){
    $q = trim($_GET['q'] ?? '');
    $sql = 'SELECT id, slug, title, poster_path, year, duration_sec FROM videos WHERE published=1';
    $params = [];
    if($q){
      $sql .= ' AND MATCH(title, description, seo_keywords) AGAINST(? IN NATURAL LANGUAGE MODE)';
      $params[] = $q;
    }
    $sql .= ' ORDER BY id DESC LIMIT 50';
    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    $this->json(['ok'=>true,'data'=>$st->fetchAll()]);
  }
}

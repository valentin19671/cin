<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\DB;
use PDO;

class HomeController extends Controller {
  public function index() {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = 20;
    $offset = ($page - 1) * $perPage;

    // Получаем фильмы с пагинацией
    $stmt = DB::pdo()->prepare("
        SELECT * FROM videos
        ORDER BY id DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Общее количество фильмов
    $total = (int)DB::pdo()->query("SELECT COUNT(*) FROM videos")->fetchColumn();
    $pages = ceil($total / $perPage);

    $title = "Cinemax — Главная";
    $view = 'home/index.php';
    $this->render($view, compact('title', 'videos', 'page', 'pages', 'total'));
  }
}

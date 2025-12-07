<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;

class SearchController extends Controller
{
    public function index()
    {
        $title = "Поиск";
        $q = trim($_GET['q'] ?? '');
        $videos = [];

        if ($q !== '') {
            $like = '%' . $q . '%';
            $pdo = DB::pdo();

            $sql = "
                SELECT DISTINCT v.id, v.title, v.slug, v.year, v.imdb_rating, v.poster_small_path
                FROM videos v
                LEFT JOIN video_people vp ON v.id = vp.video_id
                LEFT JOIN people p ON vp.person_id = p.id
                WHERE v.title LIKE :title
                   OR p.name LIKE :person
                ORDER BY v.year DESC
                LIMIT 100
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $like,
                ':person' => $like
            ]);

            $videos = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        $view = 'search/index.php';
        $this->render($view, compact('title', 'q', 'videos'));
    }
}

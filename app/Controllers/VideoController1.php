<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Video;
use App\Core\DB;

class VideoController extends Controller {

  public function show($params){
    $slug = $params['slug'] ?? '';
    $video = Video::findBySlug($slug);
    if(!$video){ http_response_code(404); exit('Видео не найдено'); }

    $id = (int)$video['id'];

    // TYPES
    $types = DB::pdo()->prepare("
      SELECT t.name FROM types t
      JOIN video_types vt ON vt.type_id = t.id
      WHERE vt.video_id=?
    ");
    $types->execute([$id]);
    $types = array_column($types->fetchAll(\PDO::FETCH_ASSOC),'name');

    // GENRES
    $genres = DB::pdo()->prepare("
      SELECT g.name FROM genres g
      JOIN video_genres vg ON vg.genre_id = g.id
      WHERE vg.video_id=?
    ");
    $genres->execute([$id]);
    $genres = array_column($genres->fetchAll(\PDO::FETCH_ASSOC),'name');

    // ACTORS
    $actors = DB::pdo()->prepare("
      SELECT people.name
      FROM people
      JOIN video_people vp ON vp.person_id = people.id
      WHERE vp.video_id=? AND vp.role='actor'
    ");
    $actors->execute([$id]);
    $actors = array_column($actors->fetchAll(\PDO::FETCH_ASSOC),'name');

    // DIRECTOR
    $director = DB::pdo()->prepare("
      SELECT people.name
      FROM people
      JOIN video_people vp ON vp.person_id = people.id
      WHERE vp.video_id=? AND vp.role='director'
      LIMIT 1
    ");
    $director->execute([$id]);
    $director = $director->fetchColumn();

    // теперь отдаём во view
    $title = $video['title'];
    $view = 'video/show.php';

    $this->render($view, compact('title','video','types','genres','actors','director'));
  }

}

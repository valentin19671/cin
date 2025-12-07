<?php
namespace App\ControllersAdmin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\DB;

class VideosController extends Controller
{
    
    private function savePoster(int $id, string $fieldName, ?string $oldPath): ?string {
    if(empty($_FILES[$fieldName]['tmp_name'])) return $oldPath;

    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/posters/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $ext = pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION);
    $fname = $fieldName . "_" . $id . "_" . time() . ($ext ? ".".$ext : "");
    $target = $uploadDir . $fname;

    if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $target)) {
        // delete old
        if ($oldPath && file_exists($_SERVER['DOCUMENT_ROOT'].$oldPath)) @unlink($_SERVER['DOCUMENT_ROOT'].$oldPath);
        return "/uploads/posters/".$fname;
    }

    return $oldPath;
}

    
    
    /**
     * Генерация slug из заголовка + проверка уникальности
     * (используем ТОЛЬКО при создании)
     */
    private function slugFromTitle(string $title): string
    {
        $ru = [
            'а','б','в','г','д','е','ё','ж','з','и','й','к','л','м',
            'н','о','п','р','с','т','у','ф','х','ц','ч','ш','щ','ъ',
            'ы','ь','э','ю','я',
            'А','Б','В','Г','Д','Е','Ё','Ж','З','И','Й','К','Л','М',
            'Н','О','П','Р','С','Т','У','Ф','Х','Ц','Ч','Ш','Щ','Ъ',
            'Ы','Ь','Э','Ю','Я'
        ];
        $en = [
            'a','b','v','g','d','e','e','zh','z','i','y','k','l','m',
            'n','o','p','r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya',
            'a','b','v','g','d','e','e','zh','z','i','y','k','l','m',
            'n','o','p','r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya'
        ];

        $t = str_replace($ru, $en, $title);
        $t = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $t));
        $t = trim($t, '-');
        if ($t === '') {
            $t = 'v' . time();
        }

        // уникальность
        $base = $t;
        $i = 1;
        while (true) {
            $st = DB::pdo()->prepare("SELECT id FROM videos WHERE slug=? LIMIT 1");
            $st->execute([$t]);
            if (!$st->fetch()) break;
            $t = $base . '-' . $i;
            $i++;
        }
        return $t;
    }

    /** Список видео (админ) */
    public function index()
    {
        Auth::requireAdmin();
        $rows  = DB::pdo()->query("
            SELECT id, title, slug, COALESCE(video_path,'') AS video_path
            FROM videos
            ORDER BY id DESC LIMIT 200
        ")->fetchAll();
        $title = "Админ — Видео";
        $this->renderAdmin("admin/videos.php", compact('title', 'rows'));
    }

    /** Загрузка видеофайла (шаг 1) */
    public function upload_video()
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $title = "Загрузка видео файла";
            $this->renderAdmin("admin/video-upload.php", compact('title'));
            return;
        }

        $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/videos/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $file = $_FILES['video'] ?? null;
        if (!$file || empty($file['tmp_name'])) {
            die('Файл не получен');
        }

        $ext    = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fname  = 'video_' . time() . '_' . mt_rand(1000, 9999) . ($ext ? '.' . $ext : '');
        $target = $uploadDir . $fname;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            die('Не удалось сохранить файл');
        }

        $video_url = "/uploads/videos/" . $fname;

        header("Location: ?admin=1&action=edit_after_upload&video_temp=" . urlencode($video_url));
        exit;
    }

    /** Форма после загрузки файла (шаг 2) */
    public function edit_after_upload()
    {
        Auth::requireAdmin();

        $video_url = $_GET['video_temp'] ?? '';
        if ($video_url === '') {
            die('Не передан video_temp');
        }

        $types  = DB::pdo()->query("SELECT id, name FROM types ORDER BY name")->fetchAll();
        $genres = DB::pdo()->query("SELECT id, name FROM genres ORDER BY name")->fetchAll();

        $title = "Добавление информации о видео";
        $this->renderAdmin("admin/video-edit.php", compact('title', 'video_url', 'types', 'genres'));
    }

    /** Сохранение нового видео (шаг 3) — ГЕНЕРАЦИЯ SLUG ТОЛЬКО ЗДЕСЬ */
   public function save()
{
    Auth::requireAdmin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?admin=1'); exit;
    }

    $title = trim($_POST['title'] ?? '');
    if ($title === '') $title = 'video-'.time();

    $slug = $this->slugFromTitle($title);

    DB::pdo()->prepare("
        INSERT INTO videos (title, slug, created_at, updated_at)
        VALUES (?, ?, NOW(), NOW())
    ")->execute([$title, $slug]);

    $id = (int)DB::pdo()->lastInsertId();

    // поля
    $year     = (int)($_POST['year'] ?? 2000);
    $desc     = trim($_POST['description'] ?? '');
    $country  = trim($_POST['country'] ?? '');
    $trailer  = trim($_POST['trailer_url'] ?? '');
    $director = trim($_POST['director'] ?? '');

    $kp_input   = trim($_POST['kp_rating'] ?? '');
    $imdb_input = trim($_POST['imdb_rating'] ?? '');
    $kp_rating   = ($kp_input === '') ? null : max(0.0, min(10.0, round((float)$kp_input, 1)));
    $imdb_rating = ($imdb_input === '') ? null : max(0.0, min(10.0, round((float)$imdb_input, 1)));

    DB::pdo()->prepare("
        UPDATE videos
        SET description=?, year=?, country=?, trailer_url=?, kp_rating=?, imdb_rating=?
        WHERE id=?
    ")->execute([
        $desc ?: null,
        $year,
        $country ?: null,
        $trailer ?: null,
        $kp_rating,
        $imdb_rating,
        $id
    ]);

    // =================== НОВЫЕ ДВА ПОСТЕРА ===================
    $poster_small_path = $this->savePoster($id, 'poster_small', null);
    $poster_big_path   = $this->savePoster($id, 'poster_big',   null);

    DB::pdo()->prepare("
        UPDATE videos
        SET poster_small_path=?, poster_big_path=?
        WHERE id=?
    ")->execute([$poster_small_path, $poster_big_path, $id]);

    // =================== ТРЕЙЛЕР ===================
    $trailer_path = null;

    if (isset($_FILES['trailer_file']) && !empty($_FILES['trailer_file']['tmp_name'])) {

        $uploadDirT = $_SERVER['DOCUMENT_ROOT'] . "/uploads/trailers/";
        if (!is_dir($uploadDirT)) mkdir($uploadDirT, 0777, true);

        $extT   = pathinfo($_FILES['trailer_file']['name'], PATHINFO_EXTENSION);
        $fnameT = 'trailer_' . $id . '_' . time() . ($extT ? '.' . $extT : '');
        $targetT = $uploadDirT . $fnameT;

        if (move_uploaded_file($_FILES['trailer_file']['tmp_name'], $targetT)) {
            $trailer_path = "/uploads/trailers/" . $fnameT;
            $trailer = null; // приоритет файла
        }
    }

    DB::pdo()->prepare("
        UPDATE videos SET trailer_path=?, trailer_url=? WHERE id=?
    ")->execute([$trailer_path, $trailer ?: null, $id]);


    // =================== ВИДЕО-ФАЙЛ from new_video (edit case) ===================
    if (isset($_FILES['new_video']) && !empty($_FILES['new_video']['tmp_name'])) {

        $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/videos/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext   = pathinfo($_FILES['new_video']['name'], PATHINFO_EXTENSION);
        $fname = 'video_' . $id . '_' . time() . ($ext ? '.' . $ext : '');
        $target = $uploadDir . $fname;

        if (move_uploaded_file($_FILES['new_video']['tmp_name'], $target)) {
            $video_url = "/uploads/videos/" . $fname;
            DB::pdo()->prepare("UPDATE videos SET video_path=? WHERE id=?")->execute([$video_url, $id]);
        }
    }

    // =================== ВИДЕО-ФАЙЛ from video_temp (upload_video) ===================
    if (!empty($_POST['video_temp'])) {
        DB::pdo()->prepare("UPDATE videos SET video_path=? WHERE id=?")->execute([$_POST['video_temp'], $id]);
    }


    // TYPE
    if (!empty($_POST['types'])) {
        foreach ((array)$_POST['types'] as $tid) {
            DB::pdo()->prepare("INSERT INTO video_types (video_id, type_id) VALUES (?, ?)")->execute([$id, $tid]);
        }
    }

    // GENRES
    if (!empty($_POST['genres'])) {
        foreach ((array)$_POST['genres'] as $gid) {
            DB::pdo()->prepare("INSERT INTO video_genres (video_id, genre_id) VALUES (?, ?)")->execute([$id, $gid]);
        }
    }

    // ACTORS
    if (!empty($_POST['actors'])) {
        foreach ((array)$_POST['actors'] as $actorName) {
            $actorName = trim($actorName);
            if ($actorName === '') continue;

            $p = DB::pdo()->prepare("SELECT id FROM people WHERE name=? LIMIT 1");
            $p->execute([$actorName]);
            $row = $p->fetch();

            if ($row) {
                $pid = (int)$row['id'];
            } else {
                $personSlug = $this->slugFromTitle($actorName);
                DB::pdo()->prepare("INSERT INTO people (name, slug) VALUES (?, ?)")->execute([$actorName, $personSlug]);
                $pid = (int)DB::pdo()->lastInsertId();
            }

            DB::pdo()->prepare("INSERT INTO video_people (video_id, person_id, role) VALUES (?, ?, 'actor')")
                     ->execute([$id, $pid]);
        }
    }

    // DIRECTOR
    if ($director !== '') {
        $p = DB::pdo()->prepare("SELECT id FROM people WHERE name=? LIMIT 1");
        $p->execute([$director]);
        $row = $p->fetch();

        if ($row) {
            $pid = (int)$row['id'];
        } else {
            $personSlug = $this->slugFromTitle($director);
            DB::pdo()->prepare("INSERT INTO people (name, slug) VALUES (?, ?)")->execute([$director, $personSlug]);
            $pid = (int)DB::pdo()->lastInsertId();
        }

        DB::pdo()->prepare("INSERT INTO video_people (video_id, person_id, role) VALUES (?, ?, 'director')")
                 ->execute([$id, $pid]);
    }

    header("Location: ?admin=1&action=videos");
    exit;
}



    /** Редактирование существующего видео */
    public function edit()
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) die('bad id');

        $st = DB::pdo()->prepare("SELECT * FROM videos WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $video = $st->fetch();
        if (!$video) die("Видео не найдено");

        $types  = DB::pdo()->query("SELECT id, name FROM types ORDER BY name")->fetchAll();
        $genres = DB::pdo()->query("SELECT id, name FROM genres ORDER BY name")->fetchAll();

        $sel_types = DB::pdo()->prepare("SELECT type_id FROM video_types WHERE video_id=?");
        $sel_types->execute([$id]);
        $sel_types = array_column($sel_types->fetchAll(\PDO::FETCH_ASSOC), 'type_id');

        $sel_genres = DB::pdo()->prepare("SELECT genre_id FROM video_genres WHERE video_id=?");
        $sel_genres->execute([$id]);
        $sel_genres = array_column($sel_genres->fetchAll(\PDO::FETCH_ASSOC), 'genre_id');

        // ACTORS
        $actors = DB::pdo()->prepare("
            SELECT p.name
            FROM people p
            JOIN video_people vp ON vp.person_id = p.id
            WHERE vp.video_id=? AND vp.role='actor'
        ");
        $actors->execute([$id]);
        $actors = array_column($actors->fetchAll(\PDO::FETCH_ASSOC), 'name');

        // DIRECTOR (один)
        $qDir = DB::pdo()->prepare("
            SELECT p.name
            FROM people p
            JOIN video_people vp ON vp.person_id = p.id
            WHERE vp.video_id=? AND vp.role='director'
            LIMIT 1
        ");
        $qDir->execute([$id]);
        $director = (string)($qDir->fetchColumn() ?: '');

        $title     = "Редактирование видео";
        $video_url = $video['video_path'];
        $video_id  = $video['id'];

        $this->renderAdmin(
            "admin/video-edit.php",
            compact('title', 'video_url', 'types', 'genres', 'video_id', 'video',
                    'sel_types', 'sel_genres', 'actors', 'director')
        );
    }

    /**
     * Обновление существующего видео — slug НЕ меняем
     * + поддержка замены видео/постера, трейлера, страны и рейтингов
     */
   public function update_video()
{
    Auth::requireAdmin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?admin=1'); exit;
    }

    $id = (int)($_POST['video_id'] ?? 0);
    if ($id <= 0) die('bad id');

    // slug страхуем
    $rowSlug = DB::pdo()->prepare("SELECT slug, title FROM videos WHERE id=? LIMIT 1");
    $rowSlug->execute([$id]);
    $cur = $rowSlug->fetch(\PDO::FETCH_ASSOC);
    if (!$cur) die('video not found');

    if ($cur['slug'] === null || $cur['slug'] === '') {
        $fallbackTitle = trim($_POST['title'] ?? $cur['title'] ?? ('video-'.$id));
        $fixedSlug = $this->slugFromTitle($fallbackTitle);
        DB::pdo()->prepare("UPDATE videos SET slug=? WHERE id=?")->execute([$fixedSlug, $id]);
    }

    // собираем поля
    $title    = trim($_POST['title'] ?? '');
    if ($title === '') {
        $q = DB::pdo()->prepare("SELECT title FROM videos WHERE id=? LIMIT 1");
        $q->execute([$id]);
        $r = $q->fetch();
        $title = $r ? $r['title'] : ('video-'.time());
    }

    $year     = (int)($_POST['year'] ?? 2000);
    $desc     = trim($_POST['description'] ?? '');
    $country  = trim($_POST['country'] ?? '');
    $trailer  = trim($_POST['trailer_url'] ?? '');
    $director = trim($_POST['director'] ?? '');

    $kp_input   = trim($_POST['kp_rating'] ?? '');
    $imdb_input = trim($_POST['imdb_rating'] ?? '');
    $kp_rating   = ($kp_input === '') ? null : max(0.0, min(10.0, round((float)$kp_input, 1)));
    $imdb_rating = ($imdb_input === '') ? null : max(0.0, min(10.0, round((float)$imdb_input, 1)));

    // ==== UPDATE БЕЗ ПОСТЕРОВ ==== 
    DB::pdo()->prepare("
        UPDATE videos
        SET title=:title, description=:desc, year=:year, country=:country,
            trailer_url=:trailer_url, kp_rating=:kp_rating, imdb_rating=:imdb_rating,
            updated_at=NOW()
        WHERE id=:id
    ")->execute([
        ':title'       => $title,
        ':desc'        => $desc ?: null,
        ':year'        => $year,
        ':country'     => $country ?: null,
        ':trailer_url' => $trailer ?: null,
        ':kp_rating'   => $kp_rating,
        ':imdb_rating' => $imdb_rating,
        ':id'          => $id
    ]);

    // ==== НОВЫЕ ДВА ПОСТЕРА ====
    $qCur = DB::pdo()->prepare("SELECT poster_small_path, poster_big_path FROM videos WHERE id=? LIMIT 1");
    $qCur->execute([$id]);
    $oldPosters = $qCur->fetch(\PDO::FETCH_ASSOC);

    $poster_small_path = $this->savePoster($id, 'poster_small', $oldPosters['poster_small_path'] ?? null);
    $poster_big_path   = $this->savePoster($id, 'poster_big',   $oldPosters['poster_big_path'] ?? null);

    DB::pdo()->prepare("
        UPDATE videos
        SET poster_small_path=?, poster_big_path=?
        WHERE id=?
    ")->execute([$poster_small_path, $poster_big_path, $id]);


    // ==== ЗАМЕНА ВИДЕО (если загружен) ====
    
    
    // ==== ТРЕЙЛЕР ====
$qT = DB::pdo()->prepare("SELECT trailer_path, trailer_url FROM videos WHERE id=? LIMIT 1");
$qT->execute([$id]);
$oldTrailer = $qT->fetch(\PDO::FETCH_ASSOC);

$trailer_path = $oldTrailer['trailer_path'] ?? null;
$trailer_url_db = $oldTrailer['trailer_url'] ?? null;

// если был выбран файл ТРЕЙЛЕРА
if (isset($_FILES['trailer_file']) && !empty($_FILES['trailer_file']['tmp_name'])) {

    // удаляем старый если был
    if ($trailer_path && file_exists($_SERVER['DOCUMENT_ROOT'].$trailer_path)) {
        @unlink($_SERVER['DOCUMENT_ROOT'].$trailer_path);
    }

    $uploadDirT = $_SERVER['DOCUMENT_ROOT'] . "/uploads/trailers/";
    if (!is_dir($uploadDirT)) mkdir($uploadDirT, 0777, true);

    $extT   = pathinfo($_FILES['trailer_file']['name'], PATHINFO_EXTENSION);
    $fnameT = 'trailer_' . $id . '_' . time() . ($extT ? '.' . $extT : '');
    $targetT = $uploadDirT . $fnameT;

    if (move_uploaded_file($_FILES['trailer_file']['tmp_name'], $targetT)) {
        $trailer_path = "/uploads/trailers/" . $fnameT;
        $trailer_url  = null; // приоритет файла
    }
}

// обновляем какие бы данные не были
DB::pdo()->prepare("
    UPDATE videos
    SET trailer_path=?, trailer_url=?
    WHERE id=?
")->execute([$trailer_path, $trailer ?: null, $id]);

    
    
    if (isset($_FILES['new_video']) && !empty($_FILES['new_video']['tmp_name'])) {
        $old = DB::pdo()->prepare("SELECT video_path FROM videos WHERE id=? LIMIT 1");
        $old->execute([$id]);
        $old_path = $old->fetchColumn();
        if ($old_path && file_exists($_SERVER['DOCUMENT_ROOT'].$old_path)) {
            @unlink($_SERVER['DOCUMENT_ROOT'].$old_path);
        }

        $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/videos/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext   = pathinfo($_FILES['new_video']['name'], PATHINFO_EXTENSION);
        $fname = 'video_' . $id . '_' . time() . ($ext ? '.' . $ext : '');
        $target = $uploadDir . $fname;

        if (move_uploaded_file($_FILES['new_video']['tmp_name'], $target)) {
            $video_url = "/uploads/videos/" . $fname;
            DB::pdo()->prepare("UPDATE videos SET video_path=? WHERE id=?")->execute([$video_url, $id]);
        }
    }

    // ==== TYPES ====
    DB::pdo()->prepare("DELETE FROM video_types WHERE video_id=?")->execute([$id]);
    if (!empty($_POST['types'])) {
        foreach ((array)$_POST['types'] as $tid) {
            DB::pdo()->prepare("INSERT INTO video_types (video_id, type_id) VALUES (?, ?)")->execute([$id, $tid]);
        }
    }

    // ==== GENRES ====
    DB::pdo()->prepare("DELETE FROM video_genres WHERE video_id=?")->execute([$id]);
    if (!empty($_POST['genres'])) {
        foreach ((array)$_POST['genres'] as $gid) {
            DB::pdo()->prepare("INSERT INTO video_genres (video_id, genre_id) VALUES (?, ?)")->execute([$id, $gid]);
        }
    }

    // ==== ACTORS ====
    DB::pdo()->prepare("DELETE FROM video_people WHERE video_id=? AND role='actor'")->execute([$id]);
    if (!empty($_POST['actors'])) {
        foreach ((array)$_POST['actors'] as $actorName) {
            $actorName = trim($actorName);
            if ($actorName === '') continue;

            $p = DB::pdo()->prepare("SELECT id FROM people WHERE name=? LIMIT 1");
            $p->execute([$actorName]);
            $row = $p->fetch();

            if ($row) {
                $pid = (int)$row['id'];
            } else {
                $personSlug = $this->slugFromTitle($actorName);
                DB::pdo()->prepare("INSERT INTO people (name, slug) VALUES (?, ?)")->execute([$actorName, $personSlug]);
                $pid = (int)DB::pdo()->lastInsertId();
            }

            DB::pdo()->prepare("INSERT INTO video_people (video_id, person_id, role) VALUES (?, ?, 'actor')")
                     ->execute([$id, $pid]);
        }
    }

    // ==== DIRECTOR ====
    DB::pdo()->prepare("DELETE FROM video_people WHERE video_id=? AND role='director'")->execute([$id]);
    if ($director !== '') {
        $p = DB::pdo()->prepare("SELECT id FROM people WHERE name=? LIMIT 1");
        $p->execute([$director]);
        $row = $p->fetch();

        if ($row) {
            $pid = (int)$row['id'];
        } else {
            $personSlug = $this->slugFromTitle($director);
            DB::pdo()->prepare("INSERT INTO people (name, slug) VALUES (?, ?)")->execute([$director, $personSlug]);
            $pid = (int)DB::pdo()->lastInsertId();
        }

        DB::pdo()->prepare("INSERT INTO video_people (video_id, person_id, role) VALUES (?, ?, 'director')")
                 ->execute([$id, $pid]);
    }

    header("Location: ?admin=1");
    exit;
}


/** импорт CSV */
public function import_csv()
{
    include __DIR__ . '/../Views/admin/videos_import.php';
}

public function import_csv_process()
{
    require_once __DIR__ . '/../Core/TmdbCsvImporter.php';
    $importer = new \App\Core\TmdbCsvImporter();
    $result = $importer->run($_FILES['csv_file']['tmp_name']);
    include __DIR__ . '/../Views/admin/videos_import_result.php';
}







    /** Удаление видео + очистка файлов по маске */
    public function delete()
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) die('bad id');

        // удалить текущие файлы из записи
        $q = DB::pdo()->prepare("SELECT video_path, poster_path FROM videos WHERE id=? LIMIT 1");
        $q->execute([$id]);
        $row = $q->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            if (!empty($row['video_path']) && file_exists($_SERVER['DOCUMENT_ROOT'].$row['video_path'])) {
                @unlink($_SERVER['DOCUMENT_ROOT'].$row['video_path']);
            }
            if (!empty($row['poster_path']) && file_exists($_SERVER['DOCUMENT_ROOT'].$row['poster_path'])) {
                @unlink($_SERVER['DOCUMENT_ROOT'].$row['poster_path']);
            }
        }

        // удалить все версии по маске
        foreach (glob($_SERVER['DOCUMENT_ROOT'] . "/uploads/videos/video_{$id}_*") as $f) { @unlink($f); }
        foreach (glob($_SERVER['DOCUMENT_ROOT'] . "/uploads/posters/poster_{$id}_*") as $f) { @unlink($f); }

        // база как и была
        DB::pdo()->prepare("DELETE FROM video_types  WHERE video_id=?")->execute([$id]);
        DB::pdo()->prepare("DELETE FROM video_genres WHERE video_id=?")->execute([$id]);
        DB::pdo()->prepare("DELETE FROM video_people WHERE video_id=?")->execute([$id]);
        DB::pdo()->prepare("DELETE FROM videos       WHERE id=?")->execute([$id]);

        header("Location: ?admin=1");
        exit;
    }
}

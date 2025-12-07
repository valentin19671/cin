<?php
namespace App\Core;

use App\Core\DB;

class TmdbCsvImporter
{
    /**
     * Импорт из CSV.
     * $videoTypeId — ID типа для таблицы video_types (например: 1=фильм, 2=сериал, 3=мультфильм).
     */
    public function run(string $csvPath, int $videoTypeId = 1): array
    {
        $added   = 0;
        $skipped = 0;
        $bad     = 0;
        $details = [];

        if (!file_exists($csvPath)) {
            return ['error' => 'Файл не найден: ' . $csvPath];
        }
        $f = fopen($csvPath, 'r');
        if (!$f) return ['error' => 'Не удалось открыть файл: ' . $csvPath];

        // заголовок
        $header = fgetcsv($f);
        if (!$header) return ['error' => 'Пустой или некорректный CSV'];
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }
        $map = $this->buildHeaderMap($header);

        // проверяем нужные колонки
        foreach (['id','title_ru','overview_ru','year','genres','countries','runtime','director','cast_main','poster_url','backdrop_url','rating'] as $need) {
            if (!array_key_exists($need, $map)) {
                return ['error' => "В CSV отсутствует обязательная колонка: {$need}"];
            }
        }

        // какие pivot есть в БД
        $pivotGenres  = $this->tableExists('video_genres')  ? 'video_genres'  : null;
        $pivotPersons = $this->tableExists('video_people')  ? 'video_people'  : null;

        while (($row = fgetcsv($f)) !== false) {
            $movie = $this->rowToAssoc($row, $map);

            $id          = trim((string)($movie['id'] ?? ''));
            $title       = trim((string)($movie['title_ru'] ?? ''));
            $overview    = trim((string)($movie['overview_ru'] ?? ''));
            $yearRaw     = trim((string)($movie['year'] ?? ''));
            $genresCsv   = trim((string)($movie['genres'] ?? ''));
            $countries   = trim((string)($movie['countries'] ?? ''));
            $runtimeRaw  = trim((string)($movie['runtime'] ?? ''));
            $directorCsv = trim((string)($movie['director'] ?? ''));
            $castCsv     = trim((string)($movie['cast_main'] ?? ''));
            $posterUrl   = trim((string)($movie['poster_url'] ?? ''));
            $backdropUrl = trim((string)($movie['backdrop_url'] ?? ''));
            $ratingRaw   = trim((string)($movie['rating'] ?? ''));

            // базовая валидация + сбор причин пропусков
            if ($title === '' || !preg_match('/\S/u', $title)) {
                $bad++;
                $details[] = ['title' => '(без названия)', 'overview' => $overview, 'reason' => '❌ пустое название'];
                continue;
            }
            if ($this->hasCJK($title)) {
                $skipped++;
                $details[] = ['title' => $title, 'overview' => $overview, 'reason' => '💡 нечитабельное (CJK)'];
                continue;
            }
            if ($overview === '') {
                // не выходим — импортируем, но фиксируем причину
                $bad++;
                $details[] = ['title' => $title, 'overview' => '', 'reason' => 'ℹ️ без описания'];
            }

            // нормализуем год СРАЗУ (используем для slug)
            $year = $this->normalizeYear($yearRaw) ?? null;

            // проверяем дубликат (по id или по slug(title+year))
            $dup = $this->findDuplicate($id, $title, $year);
            if ($dup) {
                $skipped++;
                $exist = $dup['row'];
                $details[] = [
                    'title'    => $title,
                    'overview' => $overview,
                    'reason'   => sprintf(
                        "⚠️ дубликат → #%s «%s» (slug: %s) по %s",
                        (string)$exist['id'],
                        (string)$exist['title'],
                        (string)$exist['slug'],
                        $dup['by'] === 'id' ? 'ID' : 'slug'
                    )
                ];
                continue;
            }

            $slug         = $this->slug($title, $year);
            $imdbRating   = $this->normalizeRating($ratingRaw);
            $durationSec  = $this->normalizeRuntimeToSeconds($runtimeRaw);
            $countryStrRu = $this->translateCountriesToRu($countries);

            // постеры: используем уже скачанные Python-скриптом файлы
            [$posterSmallPath, $posterBigPath] = $this->resolvePosters($posterUrl, $backdropUrl, $id);

            // SEO
            $seoTitle       = $this->trim255(sprintf('%s (%s) смотреть онлайн бесплатно в хорошем качестве', $title, $year ?: 'Фильм'));
            $seoDescription = $this->trim255($overview !== '' ? $overview : $title);
            $seoKeywords    = $title . ', смотреть онлайн, ' . ($year ?: '') . ', бесплатно, HD';

            // INSERT videos
            $sql = "
                INSERT INTO videos (
                    id, title, slug, description, year, country, duration_sec,
                    poster_small_path, poster_big_path, imdb_rating,
                    seo_title, seo_description, seo_keywords, published, created_at, updated_at
                ) VALUES (
                    :id, :title, :slug, :description, :year, :country, :duration_sec,
                    :poster_small, :poster_big, :imdb_rating,
                    :seo_title, :seo_descr, :seo_keys, 1, NOW(), NOW()
                )
            ";
            try {
                DB::pdo()->prepare($sql)->execute([
                    ':id'            => $this->safeIntOrNull($id),
                    ':title'         => $title,
                    ':slug'          => $slug,
                    ':description'   => $overview !== '' ? $overview : null,
                    ':year'          => $year,
                    ':country'       => $countryStrRu,
                    ':duration_sec'  => $durationSec,
                    ':poster_small'  => $posterSmallPath,
                    ':poster_big'    => $posterBigPath,
                    ':imdb_rating'   => $imdbRating,
                    ':seo_title'     => $seoTitle,
                    ':seo_descr'     => $seoDescription,
                    ':seo_keys'      => $seoKeywords,
                ]);
            } catch (\PDOException $e) {
                $bad++;
                $details[] = ['title' => $title, 'overview' => $overview, 'reason' => '❌ SQL: ' . $e->getMessage()];
                error_log("CSV импорт — ошибка вставки videos (ID={$id}): " . $e->getMessage());
                continue;
            }

            // id текущей записи
            $videoId = $this->lastIdOr($id);

            // тип (фильм/сериал/мультфильм…)
            $this->attachVideoType($videoId, $videoTypeId);

            // жанры
            if ($pivotGenres && $genresCsv !== '') {
                try { $this->attachGenres((int)$videoId, $genresCsv, $pivotGenres); }
                catch (\Throwable $e) { error_log("CSV импорт — жанры (ID={$id}): " . $e->getMessage()); }
            }

            // персоны (реж/актеры)
            if ($pivotPersons && ($directorCsv !== '' || $castCsv !== '')) {
                try { $this->attachPersons((int)$videoId, $directorCsv, $castCsv, $pivotPersons); }
                catch (\Throwable $e) { error_log("CSV импорт — персоны (ID={$id}): " . $e->getMessage()); }
            }

            $added++;
        }

        fclose($f);
        return compact('added','skipped','bad','details');
    }

    // ================= helpers =================

    private function buildHeaderMap(array $header): array {
        $map = [];
        foreach ($header as $i => $name) {
            $map[mb_strtolower(trim((string)$name))] = $i;
        }
        return $map;
    }

    private function rowToAssoc(array $row, array $map): array {
        $out = [];
        foreach ($map as $name => $idx) { $out[$name] = $row[$idx] ?? ''; }
        return $out;
    }

    private function tableExists(string $table): bool {
        try {
            $q = DB::pdo()->query("SHOW TABLES LIKE " . DB::pdo()->quote($table));
            return (bool)$q->fetchColumn();
        } catch (\Throwable $e) { return false; }
    }

    /**
     * Возвращает NULL если дубликата нет,
     * либо ['by' => 'id'|'slug', 'row' => ['id'=>..., 'title'=>..., 'slug'=>...]]
     */
    private function findDuplicate($id, string $title, ?int $year): ?array
{
    $pdo = DB::pdo();

    // 1) Дубликат по ID
    if (is_numeric($id)) {
        $q = $pdo->prepare("SELECT id, title, slug, year FROM videos WHERE id=? LIMIT 1");
        $q->execute([(int)$id]);
        if ($row = $q->fetch(\PDO::FETCH_ASSOC)) {
            return ['by' => 'id', 'row' => $row];
        }
    }

    // 2) Дубликат по названию + году
    if ($year !== null) {
        $q2 = $pdo->prepare("
            SELECT id, title, slug, year
            FROM videos
            WHERE title = ? AND year = ?
            LIMIT 1
        ");
        $q2->execute([$title, $year]);
        if ($row = $q2->fetch(\PDO::FETCH_ASSOC)) {
            return ['by' => 'title+year', 'row' => $row];
        }
    }

    // 3) Дубликат по slug
    $slug = $this->slug($title, $year);
    $q3 = $pdo->prepare("SELECT id, title, slug, year FROM videos WHERE slug=? LIMIT 1");
    $q3->execute([$slug]);
    if ($row = $q3->fetch(\PDO::FETCH_ASSOC)) {
        return ['by' => 'slug', 'row' => $row];
    }

    return null;
}


    private function lastIdOr($id) { return is_numeric($id) ? (int)$id : (int)DB::pdo()->lastInsertId(); }
    private function safeIntOrNull($v) { return is_numeric($v) ? (int)$v : null; }

    /**
     * Генерирует slug из названия и, при наличии, добавляет год (снижает ложные коллизии).
     */
    private function slug(string $title, ?int $year = null): string {
        $title = mb_strtolower($title);
        $trans = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
            'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
            'х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya'
        ];
        $s = strtr($title, $trans);
        $s = preg_replace('/[^a-z0-9]+/u', '-', $s);
        $s = preg_replace('/-+/', '-', $s);
        $s = trim($s, '-');
        if ($s === '') $s = 'item-' . substr(md5($title), 0, 8);
        if ($year) $s .= '-' . $year;
        return $s;
    }

    private function normalizeYear(string $yearRaw): ?int {
        $y = preg_replace('/[^0-9]/', '', $yearRaw);
        if ($y === '') return null;
        $yy = (int)$y;
        $limit = (int)date('Y') + 1;
        return ($yy >= 1888 && $yy <= $limit) ? $yy : null;
    }

    private function normalizeRating(string $value): ?float {
        $v = str_replace(',', '.', $value);
        if (!is_numeric($v)) return null;
        $num = (float)$v;
        $num = min(max($num, 0), 10);
        return round($num, 1);
    }

    private function normalizeRuntimeToSeconds(string $runtimeRaw): int {
        if ($runtimeRaw === '') return 0;
        if (preg_match('/^\d+$/', $runtimeRaw)) return ((int)$runtimeRaw) * 60;
        if (preg_match('/(?:(\d+)\s*h)?\s*(?:(\d+)\s*m)?/i', $runtimeRaw, $m)) {
            $h = isset($m[1]) ? (int)$m[1] : 0;
            $min = isset($m[2]) ? (int)$m[2] : 0;
            return $h * 3600 + $min * 60;
        }
        return 0;
    }

    private function translateCountriesToRu(string $countriesCsv): ?string {
        if ($countriesCsv === '') return null;
        $parts = array_map('trim', explode(',', $countriesCsv));
        $map = [
            'United States of America'=>'США','United Kingdom'=>'Великобритания','Canada'=>'Канада','France'=>'Франция',
            'Germany'=>'Германия','Italy'=>'Италия','Spain'=>'Испания','Japan'=>'Япония','South Korea'=>'Южная Корея',
            'China'=>'Китай','Hong Kong'=>'Гонконг','Taiwan'=>'Тайвань','Thailand'=>'Таиланд','Philippines'=>'Филиппины',
            'India'=>'Индия','Australia'=>'Австралия','New Zealand'=>'Новая Зеландия','Mexico'=>'Мексика','Brazil'=>'Бразилия',
            'Argentina'=>'Аргентина','Chile'=>'Чили','Colombia'=>'Колумбия','Peru'=>'Перу','Venezuela'=>'Венесуэла',
            'Cuba'=>'Куба','Dominican Republic'=>'Доминиканская Республика','Puerto Rico'=>'Пуэрто-Рико','Costa Rica'=>'Коста-Рика',
            'Panama'=>'Панама','Guatemala'=>'Гватемала','Uruguay'=>'Уругвай','Paraguay'=>'Парагвай','Bolivia'=>'Боливия',
            'Ecuador'=>'Эквадор','Russia'=>'Россия','Ukraine'=>'Украина','Belarus'=>'Беларусь','Poland'=>'Польша',
            'Czech Republic'=>'Чехия','Slovakia'=>'Словакия','Hungary'=>'Венгрия','Romania'=>'Румыния','Bulgaria'=>'Болгария',
            'Serbia'=>'Сербия','Croatia'=>'Хорватия','Slovenia'=>'Словения','Bosnia and Herzegovina'=>'Босния и Герцеговина',
            'Montenegro'=>'Черногория','North Macedonia'=>'Северная Македония','Greece'=>'Греция','Turkey'=>'Турция','Cyprus'=>'Кипр',
            'Israel'=>'Израиль','Iran'=>'Иран','Iraq'=>'Ирак','Lebanon'=>'Ливан','Syria'=>'Сирия','United Arab Emirates'=>'ОАЭ',
            'Saudi Arabia'=>'Саудовская Аравия','Qatar'=>'Катар','Kuwait'=>'Кувейт','Egypt'=>'Египет','Morocco'=>'Марокко',
            'Tunisia'=>'Тунис','Algeria'=>'Алжир','South Africa'=>'ЮАР','Nigeria'=>'Нигерия','Kenya'=>'Кения','Ethiopia'=>'Эфиопия',
            'Ghana'=>'Гана','Senegal'=>'Сенегал','Finland'=>'Финляндия','Sweden'=>'Швеция','Norway'=>'Норвегия','Denmark'=>'Дания',
            'Iceland'=>'Исландия','Belgium'=>'Бельгия','Netherlands'=>'Нидерланды','Switzerland'=>'Швейцария','Austria'=>'Австрия',
            'Ireland'=>'Ирландия','Portugal'=>'Португалия','Luxembourg'=>'Люксембург','Estonia'=>'Эстония','Latvia'=>'Латвия',
            'Lithuania'=>'Литва','Georgia'=>'Грузия','Armenia'=>'Армения','Azerbaijan'=>'Азербайджан','Kazakhstan'=>'Казахстан',
            'Uzbekistan'=>'Узбекистан','Singapore'=>'Сингапур','Malaysia'=>'Малайзия','Indonesia'=>'Индонезия','Vietnam'=>'Вьетнам',
            'Pakistan'=>'Пакистан','Bangladesh'=>'Бангладеш','Sri Lanka'=>'Шри-Ланка','Nepal'=>'Непал','Bhutan'=>'Бутан',
            'Maldives'=>'Мальдивы','Mongolia'=>'Монголия','Laos'=>'Лаос','Cambodia'=>'Камбоджа','Myanmar'=>'Мьянма',
            'Brunei Darussalam'=>'Бруней','Afghanistan'=>'Афганистан','Jordan'=>'Иордания','Oman'=>'Оман','Yemen'=>'Йемен',
            'Bahrain'=>'Бахрейн','Palestine'=>'Палестина','Madagascar'=>'Мадагаскар','Ivory Coast'=>'Кот-д’Ивуар',
            'Cameroon'=>'Камерун','Tanzania'=>'Танзания','Uganda'=>'Уганда','Zimbabwe'=>'Зимбабве','Zambia'=>'Замбия',
            'Mozambique'=>'Мозамбик','Namibia'=>'Намибия','Botswana'=>'Ботсвана','Rwanda'=>'Руанда','Burundi'=>'Бурунди',
            'Angola'=>'Ангола','Eritrea'=>'Эритрея','Somalia'=>'Сомали','Libya'=>'Ливия','Sudan'=>'Судан','South Sudan'=>'Южный Судан',
            'Ethiopia'=>'Эфиопия','Gabon'=>'Габон','Republic of the Congo'=>'Республика Конго','Democratic Republic of the Congo'=>'ДР Конго',
            'Guinea'=>'Гвинея','Guinea-Bissau'=>'Гвинея-Бисау','Sierra Leone'=>'Сьерра-Леоне','Liberia'=>'Либерия',
            'Niger'=>'Нигер','Mali'=>'Мали','Burkina Faso'=>'Буркина-Фасо','Benin'=>'Бенин','Togo'=>'Того','Gambia'=>'Гамбия',
            'Cape Verde'=>'Кабо-Верде','Mauritania'=>'Мавритания','Morocco'=>'Марокко','Albania'=>'Албания','Kosovo'=>'Косово',
            'Andorra'=>'Андорра','Monaco'=>'Монако','San Marino'=>'Сан-Марино','Liechtenstein'=>'Лихтенштейн','Malta'=>'Мальта'
        ];
        $ru = [];
        foreach ($parts as $p) { $ru[] = $map[$p] ?? $p; }
        return mb_substr(implode(', ', $ru), 0, 255);
    }

    private function trim255(?string $s): ?string { return $s === null ? null : mb_substr($s, 0, 255); }

    // ---------- постеры: ищем уже скачанные Python-файлы ----------
    private function resolvePosters(string $posterUrl, string $backdropUrl, $id): array
    {
        if ($posterUrl === '' && $backdropUrl === '') {
            return ['/assets/img/poster.png', null];
        }
        $posterName   = $this->extractFileName($posterUrl);
        $backdropName = $this->extractFileName($backdropUrl);

        $root = '/var/www/developk/data/www/sas47.ru';
        $posterSmallPath = $posterName   ? "/uploads/posters/{$posterName}"       : '';
        $posterBigPath   = $backdropName ? "/uploads/posters_big/{$backdropName}" : '';

        $existsSmall = $posterName   && file_exists("{$root}{$posterSmallPath}");
        $existsBig   = $backdropName && file_exists("{$root}{$posterBigPath}");

        // small приоритетно; если нет — используем big; иначе заглушка
        if ($existsSmall) {
            $small = $posterSmallPath;
        } elseif ($existsBig) {
            $small = $posterBigPath;
        } else {
            $small = '/assets/img/poster.png';
        }
        $big = $existsBig ? $posterBigPath : null;

        return [$small, $big];
    }

    private function extractFileName(string $url): ?string
    {
        if ($url === '') return null;
        $path = parse_url($url, PHP_URL_PATH);
        if (!$path) return null;
        $file = basename($path);
        return preg_replace('/\?.*$/', '', $file);
    }

    // ---------- жанры / персоны ----------

    private function attachGenres(int $videoId, string $genresCsv, string $pivotTable): void
    {
        $names = array_filter(array_map('trim', explode(',', $genresCsv)));
        if (!$names) return;

        foreach ($names as $name) {
            $nameRu  = $this->ucFirstMb($name);
            $genreId = $this->upsertGenre($nameRu);
            DB::pdo()->prepare("INSERT IGNORE INTO {$pivotTable} (video_id, genre_id) VALUES (?, ?)")->execute([$videoId, $genreId]);
        }
    }

    private function upsertGenre(string $nameRu): int
    {
        $q = DB::pdo()->prepare("SELECT id FROM genres WHERE name=? LIMIT 1");
        $q->execute([$nameRu]);
        $id = $q->fetchColumn();
        if ($id) return (int)$id;

        DB::pdo()->prepare("INSERT INTO genres (name) VALUES (?)")->execute([$nameRu]);
        return (int)DB::pdo()->lastInsertId();
    }

    private function attachPersons(int $videoId, string $directorCsv, string $castCsv, string $pivotTable): void
    {
        // режиссёры
        $directors = array_filter(array_map('trim', explode(',', $directorCsv)));
        foreach ($directors as $name) {
            $pid = $this->upsertPerson($name);
            DB::pdo()->prepare("INSERT IGNORE INTO {$pivotTable} (video_id, person_id, role) VALUES (?, ?, 'director')")->execute([$videoId, $pid]);
        }
        // актёры
        $actors = array_filter(array_map('trim', explode(',', $castCsv)));
        foreach ($actors as $name) {
            $pid = $this->upsertPerson($name);
            DB::pdo()->prepare("INSERT IGNORE INTO {$pivotTable} (video_id, person_id, role) VALUES (?, ?, 'actor')")->execute([$videoId, $pid]);
        }
    }

    private function upsertPerson(string $name): int
    {
        $name = trim($name);
        if ($name === '') return 0;

        $q = DB::pdo()->prepare("SELECT id FROM people WHERE name=? LIMIT 1");
        $q->execute([$name]);
        $id = $q->fetchColumn();
        if ($id) return (int)$id;

        $slug = $this->slug($name, null);
        $slugFree = true;
        if ($slug) {
            $q2 = DB::pdo()->prepare("SELECT id FROM people WHERE slug=? LIMIT 1");
            $q2->execute([$slug]);
            if ($q2->fetchColumn()) $slugFree = false;
        }

        if ($slugFree) {
            DB::pdo()->prepare("INSERT INTO people (name, slug) VALUES (?, ?)")->execute([$name, $slug]);
        } else {
            DB::pdo()->prepare("INSERT INTO people (name) VALUES (?)")->execute([$name]);
        }
        return (int)DB::pdo()->lastInsertId();
    }

    private function ucFirstMb(string $s): string
    {
        if ($s === '') return $s;
        $first = mb_substr($s, 0, 1);
        $rest  = mb_substr($s, 1);
        return mb_strtoupper($first) . $rest;
    }

    // детектор CJK/тай/араб/инд и т.п.
    private function hasCJK(string $s): bool
    {
        return (bool)preg_match(
            '/[\x{3040}-\x{30FF}\x{31F0}-\x{31FF}\x{4E00}-\x{9FFF}\x{AC00}-\x{D7AF}' .
            '\x{0E00}-\x{0E7F}\x{0600}-\x{06FF}\x{0900}-\x{097F}]/u',
            $s
        );
    }

    // тип видео (video_types)
    private function attachVideoType(int $videoId, int $typeId): void
    {
        try {
            DB::pdo()->prepare("
                INSERT IGNORE INTO video_types (video_id, type_id)
                VALUES (?, ?)
            ")->execute([$videoId, $typeId]);
        } catch (\Throwable $e) {
            error_log("Ошибка video_types: video_id={$videoId}, type_id={$typeId}: " . $e->getMessage());
        }
    }
}

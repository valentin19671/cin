<h2>Импорт TMDB из CSV</h2>

<form method="post" enctype="multipart/form-data" action="?admin=1&controller=videos&action=import_csv_process" style="max-width:600px; line-height:1.6;">
  <label>
    <strong>CSV-файл:</strong><br>
    <input type="file" name="csv_file" accept=".csv" required style="margin-top:4px;">
  </label>

  <br><br>

  <label>
    <strong>Тип контента:</strong><br>
    <select name="video_type_id" required style="padding:6px; width:100%; max-width:300px;">
      <option value="1">🎬 Фильмы</option>
      <option value="2">📺 Сериалы</option>
      <option value="3">🐭 Мультфильмы</option>
      <option value="4">📹 ТВ-шоу</option>
      <option value="5">🎥 Документальные</option>
    </select>
  </label>

  <br><br>

  <button type="submit" style="padding:10px 20px; background:#c0392b; color:#fff; border:none; border-radius:6px; cursor:pointer; font-size:16px;">
    🚀 Импортировать
  </button>
</form>

<p style="margin-top:20px; font-size:13px; color:#666;">
  * CSV должен содержать поля: <code>id, title_ru, overview_ru, year, genres, countries, runtime, director, cast_main, poster_url, backdrop_url, rating</code>.<br>
  * Постеры должны быть заранее скачаны скриптом Python в папки <code>/uploads/posters</code> и <code>/uploads/posters_big</code>.
</p>

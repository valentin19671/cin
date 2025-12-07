<?php
$is_edit = isset($video);
?>
<h2><?= $is_edit ? 'Редактирование видео' : 'Добавление видео' ?></h2>

<form method="post"
      action="?admin=1&action=<?= $is_edit ? 'update_video' : 'save' ?>"
      enctype="multipart/form-data"
      style="display:grid;gap:12px;max-width:900px;">

  <?php if($is_edit): ?>
    <input type="hidden" name="video_id" value="<?= (int)$video_id ?>">
  <?php endif; ?>

  <!-- если было загружено через upload_video -->
  <?php if(!empty($_GET['video_temp'])): ?>
    <input type="hidden" name="video_temp" value="<?= htmlspecialchars($_GET['video_temp']) ?>">
  <?php endif; ?>

  <?php if(!empty($_GET['video_temp'])): ?>
    <video src="<?= htmlspecialchars($_GET['video_temp']) ?>" controls style="max-width:600px;margin-bottom:20px;background:#000"></video>
  <?php elseif($is_edit && !empty($video['video_path'])): ?>
    <video src="<?= htmlspecialchars($video['video_path']) ?>" controls style="max-width:600px;margin-bottom:20px;background:#000"></video>
  <?php endif; ?>

  <?php if($is_edit): ?>
    <label>Заменить видеофайл (если нужно):</label>
    <input type="file" name="new_video" accept="video/*">
  <?php endif; ?>


  <label>Название:</label>
  <input name="title" required value="<?= $is_edit ? htmlspecialchars($video['title']) : '' ?>">

  <label>Год выпуска:</label>
  <select name="year">
    <?php for($y = 2025; $y >= 1900; $y--): ?>
      <option value="<?= $y ?>" <?= ($is_edit && (int)$video['year'] === $y) ? 'selected' : '' ?>><?= $y ?></option>
    <?php endfor; ?>
  </select>

  <label>Описание:</label>
  <textarea name="description" rows="6"><?= $is_edit ? htmlspecialchars($video['description']) : '' ?></textarea>

  <label>Страна:</label>
  <input name="country" value="<?= $is_edit ? htmlspecialchars($video['country'] ?? '') : '' ?>">

  <div style="display:flex; gap:16px; align-items:center;">
    <div>
      <label>Рейтинг Кинопоиск (0–10):</label>
      <input type="number" name="kp_rating" min="0" max="10" step="0.1"
             value="<?= $is_edit && $video['kp_rating'] !== null ? htmlspecialchars($video['kp_rating']) : '' ?>">
    </div>
    <div>
      <label>IMDB (0–10):</label>
      <input type="number" name="imdb_rating" min="0" max="10" step="0.1"
             value="<?= $is_edit && $video['imdb_rating'] !== null ? htmlspecialchars($video['imdb_rating']) : '' ?>">
    </div>
  </div>

  <label>Режиссёр:</label>
  <input name="director" value="<?= $is_edit ? htmlspecialchars($director ?? '') : '' ?>">

  <label>Актёры:</label>
  <div id="actorsWrap">
    <?php if($is_edit && !empty($actors)): foreach($actors as $a): ?>
      <input name="actors[]" value="<?= htmlspecialchars($a) ?>">
    <?php endforeach; endif; ?>
    <input name="actors[]" placeholder="Имя актёра">
  </div>
  <button type="button" onclick="addActorField()">+ добавить актёра</button>

  <script>
  function addActorField(){
    const w = document.getElementById('actorsWrap');
    const i = document.createElement('input');
    i.name = 'actors[]';
    i.placeholder = 'Имя актёра';
    w.appendChild(i);
  }
  </script>

  <label>Типы:</label>
  <?php foreach($types as $t): ?>
    <?php $chk = ($is_edit && in_array($t['id'],$sel_types ?? [])) ? 'checked' : ''; ?>
    <label><input type="checkbox" name="types[]" value="<?= $t['id'] ?>" <?= $chk ?>> <?= htmlspecialchars($t['name']) ?></label>
  <?php endforeach; ?>

  <label>Жанры:</label>
  <?php foreach($genres as $g): ?>
    <?php $chk = ($is_edit && in_array($g['id'],$sel_genres ?? [])) ? 'checked' : ''; ?>
    <label><input type="checkbox" name="genres[]" value="<?= $g['id'] ?>" <?= $chk ?>> <?= htmlspecialchars($g['name']) ?></label>
  <?php endforeach; ?>


  <fieldset style="border:1px solid #ddd;padding:12px;border-radius:8px;">
    <legend>Постеры</legend>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
      <div>
        <label>Маленький постер</label>
        <?php if($is_edit && !empty($video['poster_small_path'])): ?>
          <div><img src="<?= htmlspecialchars($video['poster_small_path']) ?>" alt="" style="max-width:160px;height:auto;border-radius:6px"></div>
        <?php endif; ?>
        <input type="file" name="poster_small" accept="image/*">
      </div>
      <div>
        <label>Большой постер</label>
        <?php if($is_edit && !empty($video['poster_big_path'])): ?>
          <div><img src="<?= htmlspecialchars($video['poster_big_path']) ?>" alt="" style="max-width:160px;height:auto;border-radius:6px"></div>
        <?php endif; ?>
        <input type="file" name="poster_big" accept="image/*">
      </div>
    </div>
  </fieldset>


  <fieldset style="border:1px solid #ddd;padding:12px;border-radius:8px;">
    <legend>Трейлер (выберите что-то одно)</legend>

    <label>Загрузить файл трейлера</label>
    <input type="file" name="trailer_file" accept="video/*">

    <div style="text-align:center;opacity:.6;margin:6px 0;">— или —</div>

    <label>Ссылка на трейлер (YouTube / VK / Rutube)</label>
    <input type="url" name="trailer_url"
           value="<?= htmlspecialchars($video['trailer_url'] ?? '') ?>"
           placeholder="https://...">
  </fieldset>


  <button style="padding:14px;font-size:17px;">СОХРАНИТЬ</button>

  <?php if($is_edit): ?>
    <br><br>
    <a href="?admin=1&action=delete&id=<?= (int)$video['id'] ?>"
       onclick="return confirm('Удалить видео полностью?')"
       style="display:inline-block;padding:10px 16px;background:#c00;color:#fff;border-radius:6px;text-decoration:none;">
       Удалить полностью
    </a>
  <?php endif; ?>

</form>

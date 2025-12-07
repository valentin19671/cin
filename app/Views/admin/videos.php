<h2>Видео</h2>

<div style="margin:15px 0;">
  <a href="?admin=1&action=upload_video" style="padding:10px 16px;background:#333;color:#fff;text-decoration:none;border-radius:6px;">Добавить видео</a>
  <a href="?admin=1&controller=videos&action=import_csv" class="btn btn-secondary">
  📁 Импорт из CSV (TMDB)
</a>

</div>

<table class="table">
  <thead>
    <tr>
      <th>ID</th>
      <th>Название</th>
      <th>Ссылка</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= htmlspecialchars($r['title']) ?></td>
        <td><?= htmlspecialchars($r['slug']) ?></td>
        <td><a href="?admin=1&action=edit&id=<?= (int)$r['id'] ?>">Редактировать</a></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<h2>Результаты импорта TMDB</h2>

<ul>
  <li>✅ Добавлено: <?= $result['added'] ?></li>
  <li>⚠️ Пропущено (дубликаты/нечитабельные/без описания): <?= $result['skipped'] + $result['bad'] ?></li>
</ul>

<?php if (!empty($result['details'])): ?>
  <h3>📋 Детали пропущенных фильмов</h3>
  <table border="1" cellspacing="0" cellpadding="6" style="border-collapse:collapse; font-size:14px;">
    <thead style="background:#f2f2f2;">
      <tr>
        <th>#</th>
        <th>Название</th>
        <th>Описание</th>
        <th>Причина пропуска</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($result['details'] as $i => $item): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= htmlspecialchars($item['title']) ?></td>
        <td style="max-width:400px;"><?= htmlspecialchars($item['overview'] ?? '') ?></td>
        <td style="color:#c0392b;"><strong><?= htmlspecialchars($item['reason']) ?></strong></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<p style="margin-top:20px;">
  <a href="?admin=1&controller=videos" style="text-decoration:none;">← Вернуться к списку фильмов</a>
</p>

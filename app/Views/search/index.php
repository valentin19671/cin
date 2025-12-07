<h2>Поиск</h2>

<form method="get" class="search-form">
  <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Название, актёр..." required>
  <button>Найти</button>
</form>

<?php if ($q !== ''): ?>
  <p style="margin-top:10px;">Результаты для запроса: <b><?= htmlspecialchars($q) ?></b></p>
<?php endif; ?>

<div class="search-grid">
  <?php if ($videos): ?>
    <?php foreach ($videos as $v): ?>
      <a href="/video/<?= htmlspecialchars($v['slug']) ?>" class="search-card">
        <img src="<?= htmlspecialchars($v['poster_small_path'] ?: '/assets/img/poster.png') ?>" alt="<?= htmlspecialchars($v['title']) ?>">
        <div class="title"><?= htmlspecialchars($v['title']) ?></div>
        <div class="meta">
          <?= (int)$v['year'] ?: '—' ?> · ⭐ <?= htmlspecialchars($v['imdb_rating'] ?: '—') ?>
        </div>
      </a>
    <?php endforeach; ?>
  <?php else: ?>
    <div>Нет результатов</div>
  <?php endif; ?>
</div>

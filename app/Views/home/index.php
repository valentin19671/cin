<h2>Новинки</h2>

<div class="grid">
<?php foreach ($videos as $v): ?>
  <a class="movie-card" href="/video/<?= htmlspecialchars($v['slug']) ?>">

    <?php
      $poster = $v['poster_small_path']
                ?: ($v['poster_big_path'] ?: '/assets/img/poster.png');
    ?>

    <div class="poster-wrap">
        <img src="<?= htmlspecialchars($poster) ?>" alt="" class="poster-img">

        <div class="gradient"></div>

        <div class="info">
            <div class="title"><?= htmlspecialchars($v['title']) ?></div>

            <div class="bottom">
                <div class="rating-circle" data-rating="<?= htmlspecialchars($v['imdb_rating']) ?>">
                    <svg viewBox="0 0 48 48">
                        <circle class="bg" cx="24" cy="24" r="22"></circle>
                        <circle class="progress" cx="24" cy="24" r="22"></circle>
                        <text x="50%" y="50%" text-anchor="middle" dominant-baseline="middle">
                            <?= htmlspecialchars($v['imdb_rating']) ?>
                        </text>
                    </svg>
                </div>

                <div class="year"><?= (int)$v['year'] ?></div>
            </div>
        </div>

        <div class="play-icon"><i class="fa-solid fa-play"></i></div>
    </div>

</a>
<?php endforeach; ?>
</div>

<?php if (isset($pages) && $pages > 1): ?>
  <?php
    $page = (int)($page ?? 1);
    $pages = (int)$pages;

    $window = 3; // сколько страниц показывать до/после текущей
    $start = max(1, $page - $window);
    $end   = min($pages, $page + $window);

    if ($end - $start < $window * 2) {
        $end = min($pages, $start + $window * 2);
    }
  ?>

  <div class="pagination">
    <?php if ($page > 1): ?>
      <a class="page" href="/?page=<?= $page - 1 ?>">← Назад</a>
    <?php endif; ?>

    <?php if ($start > 1): ?>
      <a class="page" href="/?page=1">1</a>
      <?php if ($start > 2): ?><span class="dots">…</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($i = $start; $i <= $end; $i++): ?>
      <?php if ((int)$i === (int)$page): ?>
        <span class="page current"><?= $i ?></span>
      <?php else: ?>
        <a class="page" href="/?page=<?= $i ?>"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>

    <?php if ($end < $pages): ?>
      <?php if ($end < $pages - 1): ?><span class="dots">…</span><?php endif; ?>
      <a class="page" href="/?page=<?= $pages ?>"><?= $pages ?></a>
    <?php endif; ?>

    <?php if ($page < $pages): ?>
      <a class="page" href="/?page=<?= $page + 1 ?>">Вперёд →</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

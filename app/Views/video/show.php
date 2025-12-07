<?php
function formatDuration($seconds) {
    if (!$seconds) return null;
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    return $h > 0 ? "{$h} ч {$m} мин" : "{$m} мин";
}

// 1) Сначала пробуем готовый poster_display (как в старом шаблоне)
if (!empty($video['poster_display'])) {
    $backdrop = $video['poster_display'];
} else {
    // 2) Если вдруг его нет — пробуем поля из БД
    $big   = !empty($video['poster_big_path'])   ? $video['poster_big_path']   : null;
    $small = !empty($video['poster_small_path']) ? $video['poster_small_path'] : null;
    $backdrop = $big ?: ($small ?: '/assets/img/poster.png');
}
?>




<div class="video-page">

  <!-- BACKDROP -->
<div class="backdrop">
    <img src="<?= htmlspecialchars($backdrop) ?>" alt="">
    <div class="backdrop-gradient"></div>
</div>



  <!-- CONTENT -->
  <div class="video-content">

    <!-- TITLE -->
    <h1 class="video-title">
        <?= htmlspecialchars($video['title']) ?>
    </h1>

    <!-- META -->
    <div class="video-meta">

      <!-- РЕЙТИНГ -->
      <div class="rating-circle" data-rating="<?= htmlspecialchars($video['imdb_rating']) ?>">
          <svg viewBox="0 0 48 48">
              <circle class="bg" cx="24" cy="24" r="22"></circle>
              <circle class="progress" cx="24" cy="24" r="22"></circle>
              <text 
                  x="50%" 
                  y="50%" 
                  text-anchor="middle"
                  dominant-baseline="middle">
                  <?= htmlspecialchars($video['imdb_rating']) ?>
              </text>
          </svg>
      </div>

      <div class="meta-text">
          <?php if (!empty($video['year'])): ?>
              <span><?= (int)$video['year'] ?></span>
          <?php endif; ?>

          <?php if (!empty($genres)): ?>
              <span><?= htmlspecialchars(implode(', ', $genres)) ?></span>
          <?php endif; ?>

          <?php if (!empty($video['country'])): ?>
              <span><?= htmlspecialchars($video['country']) ?></span>
          <?php endif; ?>

          <?php if (!empty($video['duration_sec'])): ?>
              <span><?= formatDuration($video['duration_sec']) ?></span>
          <?php endif; ?>
      </div>

    </div>

    <!-- SEO TITLE -->
    <?php if (!empty($video['seo_title'])): ?>
      <h2 class="seo-title"><?= htmlspecialchars($video['seo_title']) ?></h2>
    <?php endif; ?>

    <!-- DESCRIPTION -->
    <?php if (!empty($video['description'])): ?>
      <p class="video-description"><?= nl2br(htmlspecialchars($video['description'])) ?></p>
    <?php endif; ?>

    <!-- DIRECTOR -->
    <?php if (!empty($director)): ?>
      <div class="director">
          <strong>Режиссёр:</strong> <?= htmlspecialchars($director) ?>
      </div>
    <?php endif; ?>

    <!-- ACTORS -->
    <?php if (!empty($actors)): ?>
      <div class="actors">
          <strong>Актёры:</strong> <?= htmlspecialchars(implode(', ', $actors)) ?>
      </div>
    <?php endif; ?>

    <!-- BUTTONS -->
    <div class="video-buttons">

      <!-- WATCH -->
      <?php if (!empty($video['video_path'])): ?>
        <a href="<?= htmlspecialchars($video['video_path']) ?>" class="btn-watch">Смотреть бесплатно</a>
      <?php endif; ?>

      <!-- FAVORITE -->
      <button class="btn-fav">
        <svg width="24" height="24" fill="currentColor" viewBox="0 0 32 32">
            <path d="M16 4.976c-1.456-1.485-3.363-2.31-5.342-2.31a7.3 7.3 0 0 0-3.051.68 7.95 7.95 0 0 0-2.582 1.926c-3.146 3.502-3.144 8.98.003 12.466l9.803 10.866c.227.443.665.73 1.17.73a1.2 1.2 0 0 0 .594-.164 1.4 1.4 0 0 0 .464-.443l9.914-10.989c3.147-3.488 3.147-8.964-.002-12.472a7.95 7.95 0 0 0-2.58-1.922 7.3 7.3 0 0 0-3.048-.677c-1.979 0-3.886.824-5.343 2.309"/>
        </svg>
      </button>

      <!-- SHARE -->
      <div class="share-wrapper">
        <button class="btn-share">
          <svg width="24" height="24" fill="currentColor" viewBox="0 0 32 32">
              <path d="M17.34 9.4V5.333A1.333 1.333 0 0 1 18.672 4c.35.001.685.14.933.387l9.333 9.333a1.333 1.333 0 0 1 0 1.893l-9.333 9.334A1.334 1.334 0 0 1 17.339 24v-4.133h-1.133a14.52 14.52 0 0 0-11.147 4.96 1.33 1.33 0 0 1-1.48.466A1.33 1.33 0 0 1 2.673 24c0-12.16 10.773-14.24 14.666-14.6"/>
          </svg>
        </button>

        <div class="share-panel">
          <a onclick="navigator.clipboard.writeText(window.location.href)">Скопировать ссылку</a>
          <a href="https://t.me/share/url?url=<?=urlencode('https://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'])?>">Telegram</a>
          <a href="https://vk.com/share.php?url=<?=urlencode('https://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'])?>">ВКонтакте</a>
          <a href="https://api.whatsapp.com/send?text=<?=urlencode('https://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'])?>">WhatsApp</a>
          <a href="#">Одноклассники</a>
          <a href="#">Viber</a>
        </div>
      </div>

    </div>

  </div>
</div>

<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <?= $seo ?? '' ?>
    <title><?= htmlspecialchars($title ?? 'Cinemax') ?></title>

    <!-- GLOBAL CSS -->
 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/search.css">
    <link rel="stylesheet" href="/assets/css/video_show.css">
    <link rel="stylesheet" href="/assets/css/theme_toggle.css?v=1">

    <!-- GLOBAL JS -->
    <script src="/assets/js/video_show.js" defer></script>
    <script src="/assets/js/app.js" defer></script>
    <script src="/assets/js/theme_toggle.js" defer></script>

</head>
<body>

<header class="header">

  <div class="logo">Cinemax</div>

  <div class="search">
    <form method="get" action="/search">
      <input type="text" name="q" placeholder="Поиск...">
    </form>
  </div>

  <!-- Toggle theme -->
  <?php include __DIR__ . '/partials/theme-toggle.php'; ?>

  <div style="margin-left:auto">
    <?php if(\App\Core\Auth::check()): ?>
      <a href="/profile">Профиль</a> · <a href="/logout">Выход</a>
    <?php else: ?>
      <a href="/login">Вход</a> · <a href="/register">Регистрация</a>
    <?php endif; ?>
  </div>

</header>

<div class="layout">
  <aside class="sidebar">
    <nav>
      <a href="/">Главная</a>
      <a href="/search">Каталог</a>
      <a href="/profile">Профиль</a>
      <a href="/?admin=1">Админ</a>
    </nav>
  </aside>

  <main>
    <?php include __DIR__ . '/../' . $view; ?>
  </main>
</div>

<footer class="footer">Cinemax demo</footer>
</body>
</html>

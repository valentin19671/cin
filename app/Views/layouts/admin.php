<?php $title = $title ?? 'Admin'; ?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<link rel="stylesheet" href="/assets/css/admin.css">
<script defer src="/assets/js/app.js"></script>
<script defer src="/assets/js/admin.js"></script>
</head><body>
<header class="header">
  <div class="logo">Admin</div>
  <div class="admin-toolbar"><a href="/admin/users">Пользователи</a><a href="/admin/videos">Видео</a><a href="/admin/comments">Комментарии</a>&nbsp;&nbsp; <a href="/" style="font-weight:bold;">На сайт ↗</a>
</div>
  <button data-theme-toggle>🌓</button>
</header>
<div class="layout" style="grid-template-columns:1fr;">
  <main>
    <?php include __DIR__ . '/../' . $view; ?>
  </main>
</div>
</body></html>

<h2>Регистрация</h2>
<?php if(!empty($_SESSION['flash'])){ echo '<div style="color:#ff6767">'.htmlspecialchars($_SESSION['flash']).'</div>'; unset($_SESSION['flash']); } ?>
<form method="post" action="/register" style="max-width:380px;display:grid;gap:10px;">
  <input name="nickname" placeholder="Ник" required>
  <input name="email" type="email" placeholder="Email" required>
  <input name="password" type="password" placeholder="Пароль" required>
  <button>Создать аккаунт</button>
</form>

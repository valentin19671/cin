<h2>Добавить видео</h2>

<form method="post" action="?admin=1&action=save_video" enctype="multipart/form-data" style="display:grid;gap:12px;max-width:500px;">
  <input name="title" placeholder="Название" required>
  <input name="slug" placeholder="slug (латиницей)" required>
  <input name="year" placeholder="Год" value="2024" required>
  <textarea name="description" placeholder="Описание"></textarea>

  <label>Видео файл:</label>
  <input type="file" name="video" required>

  <button style="padding:10px 16px;">Сохранить</button>
</form>

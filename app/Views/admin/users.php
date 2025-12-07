<h2>Пользователи</h2>
<table class="table">
  <thead><tr><th>ID</th><th>Email</th><th>Ник</th><th>Роль</th><th>Очки</th></tr></thead>
  <tbody>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= htmlspecialchars($r['email']) ?></td>
        <td><?= htmlspecialchars($r['nickname']) ?></td>
        <td><?= htmlspecialchars($r['role']) ?></td>
        <td><?= (int)$r['points'] ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

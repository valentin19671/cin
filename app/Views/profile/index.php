<h2>Профиль: <?= htmlspecialchars($u['nickname']) ?></h2>
<p>Очки: <b><?= (int)$points ?></b> · Уровень: <b><?= (int)$lvl['level'] ?></b></p>
<div class="progress-bar" title="До следующего уровня">
  <span style="width: <?= (int)round($lvl['progress']*100) ?>%"></span>
</div>
<p>До следующего уровня осталось: <?= max(0, $lvl['next'] - $points) ?> очков</p>

<?php
require_once __DIR__ . '/lib.php';
$rows = db()->query('SELECT name, position, goals, assists, appearances FROM players
                     ORDER BY goals DESC, assists DESC, name')->fetchAll();
$max = max(1, (int)($rows[0]['goals'] ?? 0));
layout_start('Tabela strzelców', 'strzelcy.php');
?>
<div class="page-head"><h1>Tabela strzelców</h1></div>
<?php if (count($rows) >= 3): ?>
<div class="podium">
  <?php foreach ([1, 0, 2] as $i): $r = $rows[$i]; ?>
    <div class="step p<?= $i + 1 ?>">
      <span class="medal"><?= ['🥇', '🥈', '🥉'][$i] ?></span>
      <b><?= e($r['name']) ?></b>
      <span class="g"><?= (int)$r['goals'] ?></span><small>goli</small>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="table-scroll"><table class="data-table" data-search="Szukaj zawodnika…">
  <thead><tr><th class="num" data-type="num">#</th><th>Zawodnik</th><th>Pozycja</th><th class="num" data-type="num">Gole</th><th class="nosort"></th><th class="num" data-type="num">Asysty</th><th class="num" data-type="num">Występy</th></tr></thead>
  <tbody>
  <?php $place = 0; $prev = null; foreach ($rows as $i => $r):
        $g = (int)$r['goals'];
        if ($g !== $prev) { $place = $i + 1; $prev = $g; } ?>
  <tr><td class="num"><?= $place ?></td><td><b><?= e($r['name']) ?></b></td><td><?= e($r['position']) ?></td>
      <td class="num"><b><?= $g ?></b></td><td class="wbar"><?= bar($g, $max) ?></td>
      <td class="num"><?= (int)$r['assists'] ?></td><td class="num"><?= (int)$r['appearances'] ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">Brak danych.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<p class="muted empty" hidden data-empty>Brak wyników dla podanych filtrów.</p>
<?php layout_end();

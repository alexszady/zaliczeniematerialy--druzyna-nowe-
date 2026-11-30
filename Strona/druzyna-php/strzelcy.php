<?php
require_once __DIR__ . '/lib.php';
$rows = db()->query('SELECT name, position, goals, assists, appearances FROM players
                     ORDER BY goals DESC, assists DESC, name')->fetchAll();
layout_start('Tabela strzelców', 'strzelcy.php');
?>
<h1>Tabela strzelców</h1>
<div class="table-scroll"><table>
  <tr><th class="num">#</th><th>Zawodnik</th><th>Pozycja</th><th class="num">Gole</th><th class="num">Asysty</th><th class="num">Występy</th></tr>
  <?php $place = 0; $prev = null; foreach ($rows as $i => $r):
        if ($r['goals'] !== $prev) { $place = $i + 1; $prev = $r['goals']; } ?>
  <tr><td class="num"><?= $place ?></td><td><?= e($r['name']) ?></td><td><?= e($r['position']) ?></td>
      <td class="num"><b><?= (int)$r['goals'] ?></b></td><td class="num"><?= (int)$r['assists'] ?></td>
      <td class="num"><?= (int)$r['appearances'] ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">Brak danych.</td></tr><?php endif; ?>
</table></div>
<?php layout_end();

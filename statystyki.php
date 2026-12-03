<?php
require_once __DIR__ . '/lib.php';
$pdo = db();
$t = $pdo->query('SELECT COUNT(*) n, COALESCE(SUM(goals),0) g, COALESCE(SUM(assists),0) a,
                  COALESCE(SUM(appearances),0) ap FROM players')->fetch();
$topGoal = $pdo->query('SELECT name, goals FROM players ORDER BY goals DESC, name LIMIT 1')->fetch();
$topAssist = $pdo->query('SELECT name, assists FROM players ORDER BY assists DESC, name LIMIT 1')->fetch();
$played = (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE result <> '-'")->fetchColumn();
$upcoming = (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE result = '-'")->fetchColumn();
$byPos = $pdo->query('SELECT position, COUNT(*) n, SUM(goals) g, SUM(assists) a FROM players GROUP BY position ORDER BY n DESC')->fetchAll();
$rows = $pdo->query('SELECT * FROM players ORDER BY (goals + assists) DESC, name')->fetchAll();

layout_start('Statystyki', 'statystyki.php');
?>
<h1>Statystyki</h1>
<div class="stats">
  <div class="stat"><b><?= (int)$t['n'] ?></b><span>zawodników</span></div>
  <div class="stat"><b><?= (int)$t['g'] ?></b><span>goli łącznie</span></div>
  <div class="stat"><b><?= (int)$t['a'] ?></b><span>asyst łącznie</span></div>
  <div class="stat"><b><?= $topGoal ? e($topGoal['name']) : '—' ?></b><span>najlepszy strzelec (<?= (int)($topGoal['goals'] ?? 0) ?>)</span></div>
  <div class="stat"><b><?= $topAssist ? e($topAssist['name']) : '—' ?></b><span>najwięcej asyst (<?= (int)($topAssist['assists'] ?? 0) ?>)</span></div>
  <div class="stat"><b><?= $played ?> / <?= $upcoming ?></b><span>mecze rozegrane / zaplanowane</span></div>
</div>

<h2>Według pozycji</h2>
<div class="table-scroll"><table>
  <tr><th>Pozycja</th><th class="num">Zawodnicy</th><th class="num">Gole</th><th class="num">Asysty</th></tr>
  <?php foreach ($byPos as $p): ?>
  <tr><td><?= e($p['position']) ?></td><td class="num"><?= (int)$p['n'] ?></td>
      <td class="num"><?= (int)$p['g'] ?></td><td class="num"><?= (int)$p['a'] ?></td></tr>
  <?php endforeach; ?>
</table></div>

<h2>Statystyki zawodników</h2>
<div class="table-scroll"><table>
  <tr><th>Zawodnik</th><th class="num">Występy</th><th class="num">Gole</th><th class="num">Asysty</th>
      <th class="num">G+A</th><th class="num">Gole / mecz</th></tr>
  <?php foreach ($rows as $r): $ap = (int)$r['appearances']; ?>
  <tr><td><?= e($r['name']) ?></td><td class="num"><?= $ap ?></td>
      <td class="num"><?= (int)$r['goals'] ?></td><td class="num"><?= (int)$r['assists'] ?></td>
      <td class="num"><?= (int)$r['goals'] + (int)$r['assists'] ?></td>
      <td class="num"><?= $ap > 0 ? number_format($r['goals'] / $ap, 2, ',', '') : '—' ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php layout_end();

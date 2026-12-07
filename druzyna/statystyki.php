<?php
require_once __DIR__ . '/lib.php';
$pdo = db();
$t = $pdo->query('SELECT COUNT(*) n, COALESCE(SUM(goals),0) g, COALESCE(SUM(assists),0) a FROM players')->fetch();
$byPos = $pdo->query('SELECT position, COUNT(*) n, SUM(goals) g, SUM(assists) a FROM players GROUP BY position')->fetchAll();
usort($byPos, fn($x, $y) => array_search($x['position'], POSITIONS) <=> array_search($y['position'], POSITIONS));
$rows = $pdo->query('SELECT * FROM players ORDER BY (goals + assists) DESC, name')->fetchAll();
$s = team_stats(matches_all());
$n = $s['n'];
$maxGA = max(1, ...array_map(fn($r) => (int)$r['goals'] + (int)$r['assists'], $rows ?: [['goals' => 0, 'assists' => 0]]));
$maxPosG = max(1, ...array_map(fn($p) => (int)$p['g'], $byPos ?: [['g' => 0]]));
$best = $rows[0] ?? null;

layout_start('Statystyki', 'statystyki.php');
?>
<div class="page-head"><h1>Statystyki</h1></div>

<h2 class="first">Drużyna</h2>
<div class="stats">
  <div class="stat"><b><?= $s['points'] ?></b><span>punkty (<?= $s['w'] ?>Z · <?= $s['d'] ?>R · <?= $s['l'] ?>P)</span></div>
  <div class="stat"><b><?= $n ? number_format($s['gf'] / $n, 2, ',', '') : '—' ?></b><span>goli strzelonych na mecz</span></div>
  <div class="stat"><b><?= $n ? number_format($s['ga'] / $n, 2, ',', '') : '—' ?></b><span>goli straconych na mecz</span></div>
  <div class="stat"><b><?= ($s['gf'] - $s['ga'] > 0 ? '+' : '') . ($s['gf'] - $s['ga']) ?></b><span>różnica bramek</span></div>
  <div class="stat"><b><?= (int)$t['g'] ?> / <?= (int)$t['a'] ?></b><span>goli / asyst zawodników</span></div>
  <div class="stat"><b><?= $best ? e($best['name']) : '—' ?></b><span>najlepszy w klasyfikacji G+A<?= $best ? ' (' . ((int)$best['goals'] + (int)$best['assists']) . ')' : '' ?></span></div>
</div>

<div class="cols two">
  <section class="card"><h2 class="flush">Wyniki meczów</h2>
    <?php if (!$s['played']): ?><p class="muted">Brak rozegranych meczów.</p><?php endif; ?>
    <ul class="list">
      <?php foreach (array_reverse($s['played']) as $m): $r = parse_result($m['result']); ?>
        <li><span><b><?= e($m['opponent']) ?></b><small><?= e(fmt_date($m['match_date'])) ?></small></span>
          <span class="score"><?= pill(outcome($m)) ?> <?= e($m['result']) ?></span></li>
      <?php endforeach; ?>
    </ul></section>

  <section class="card"><h2 class="flush">Gole według pozycji</h2>
    <ul class="list">
      <?php foreach ($byPos as $p): ?>
        <li class="rank"><span class="grow"><?= e($p['position']) ?> <small class="inl">(<?= (int)$p['n'] ?> zaw. · <?= (int)$p['a'] ?> asyst)</small>
          <?= bar((int)$p['g'], $maxPosG) ?></span><b><?= (int)$p['g'] ?></b></li>
      <?php endforeach; ?>
    </ul></section>
</div>

<h2>Zawodnicy – gole i asysty</h2>
<div class="table-scroll"><table class="data-table" data-search="Szukaj zawodnika…">
  <thead><tr><th>Zawodnik</th><th class="num" data-type="num">Występy</th><th class="num" data-type="num">Gole</th><th class="num" data-type="num">Asysty</th>
      <th class="num" data-type="num">G+A</th><th class="num" data-type="num">G / mecz</th><th class="nosort">Wkład</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $ap = (int)$r['appearances']; $ga = (int)$r['goals'] + (int)$r['assists']; ?>
  <tr><td><b><?= e($r['name']) ?></b></td><td class="num"><?= $ap ?></td>
      <td class="num"><?= (int)$r['goals'] ?></td><td class="num"><?= (int)$r['assists'] ?></td>
      <td class="num"><b><?= $ga ?></b></td>
      <td class="num" data-sort="<?= $ap > 0 ? $r['goals'] / $ap : -1 ?>"><?= $ap > 0 ? number_format($r['goals'] / $ap, 2, ',', '') : '—' ?></td>
      <td class="wbar"><?= bar($ga, $maxGA) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<p class="muted empty" hidden data-empty>Brak wyników dla podanych filtrów.</p>
<?php layout_end();

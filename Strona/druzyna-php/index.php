<?php
require_once __DIR__ . '/lib.php';
$pdo = db();
$players = (int)$pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
$matches = (int)$pdo->query('SELECT COUNT(*) FROM matches')->fetchColumn();
$next = $pdo->query("SELECT * FROM matches WHERE result = '-' ORDER BY match_date, match_time LIMIT 1")->fetch();

layout_start('Start', 'index.php');
?>
<h1>System zarządzania drużyną piłkarską</h1>
<div class="stats">
  <div class="stat"><b><?= $players ?></b><span>zawodników</span></div>
  <div class="stat"><b><?= $matches ?></b><span>meczów w terminarzu</span></div>
  <div class="stat"><b><?= $next ? e(substr($next['match_date'], 0, 10)) : '—' ?></b>
    <span>najbliższy mecz<?= $next ? ': ' . e($next['opponent']) : '' ?></span></div>
</div>
<h2>Menu</h2>
<div class="card">
  <p><a class="btn" href="zawodnicy.php">Zawodnicy</a>
     <a class="btn" href="statystyki.php">Statystyki</a>
     <a class="btn" href="strzelcy.php">Tabela strzelców</a>
     <a class="btn" href="terminarz.php">Terminarz</a></p>
</div>
<?php layout_end();

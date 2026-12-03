<?php
require_once __DIR__ . '/lib.php';
$pdo = db();
$players = (int)$pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
$all = $pdo->query('SELECT opponent, match_date, result FROM matches ORDER BY match_date, match_time')->fetchAll();

// Wynik zapisany jako "nasze:przeciwnika"
$w = $d = $l = $gf = $ga = 0;
$played = $upcoming = [];
$today = date('Y-m-d');
foreach ($all as $m) {
    if (preg_match('/^(\d+):(\d+)$/', (string)$m['result'], $x)) {
        $gf += (int)$x[1];
        $ga += (int)$x[2];
        if ((int)$x[1] > (int)$x[2]) $w++;
        elseif ((int)$x[1] === (int)$x[2]) $d++;
        else $l++;
        $played[] = $m;
    } elseif ($m['match_date'] >= $today) {
        $upcoming[] = $m;
    }
}
$top = $pdo->query('SELECT name, goals FROM players ORDER BY goals DESC, name LIMIT 3')->fetchAll();

function match_list(array $list, string $empty): void
{
    if (!$list) {
        echo '<p class="muted">' . e($empty) . '</p>';
        return;
    }
    echo '<ul class="list">';
    foreach ($list as $m) {
        echo '<li><span>' . e($m['match_date']) . ' · ' . e($m['opponent']) . '</span><b>'
            . ($m['result'] === '-' ? '' : e($m['result'])) . '</b></li>';
    }
    echo '</ul>';
}

layout_start('Start', 'index.php');
?>
<h1>System zarządzania drużyną piłkarską</h1>
<div class="stats">
  <div class="stat"><b><?= $players ?></b><span>zawodników</span></div>
  <div class="stat"><b><?= count($played) ?></b><span>meczów rozegranych</span></div>
  <div class="stat"><b><?= "$w-$d-$l" ?></b><span>wygrane-remisy-porażki</span></div>
  <div class="stat"><b><?= "$gf:$ga" ?></b><span>bilans bramek</span></div>
</div>
<div class="cols">
  <section class="card"><h2>Najbliższe mecze</h2>
    <?php match_list(array_slice($upcoming, 0, 3), 'Brak zaplanowanych meczów.'); ?></section>
  <section class="card"><h2>Ostatnie wyniki</h2>
    <?php match_list(array_slice(array_reverse($played), 0, 3), 'Brak wyników.'); ?></section>
  <section class="card"><h2>Najlepsi strzelcy</h2>
    <?php if (!$top): ?><p class="muted">Brak zawodników.</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($top as $p): ?><li><span><?= e($p['name']) ?></span><b><?= (int)$p['goals'] ?></b></li><?php endforeach; ?>
    </ul></section>
</div>
<?php layout_end();

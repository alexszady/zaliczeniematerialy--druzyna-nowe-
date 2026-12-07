<?php
require_once __DIR__ . '/lib.php';
$pdo = db();
$players = (int)$pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
$s = team_stats(matches_all());
$top = $pdo->query('SELECT name, goals FROM players ORDER BY goals DESC, name LIMIT 5')->fetchAll();
$assist = $pdo->query('SELECT name, assists FROM players ORDER BY assists DESC, name LIMIT 1')->fetch();
$next = $s['upcoming'][0] ?? null;
$form = array_slice(array_reverse($s['played']), 0, 5);
$maxGoals = max(1, (int)($top[0]['goals'] ?? 0));

layout_start('Start', 'index.php');
?>
<section class="hero">
  <div>
    <p class="eyebrow">Następny mecz</p>
    <?php if ($next): ?>
      <h1>vs <?= e($next['opponent']) ?></h1>
      <p class="hero-sub"><?= e(weekday($next['match_date'])) ?>, <?= e(fmt_date($next['match_date'])) ?>
        <?= $next['match_time'] ? '· ' . e($next['match_time']) : '' ?>
        <?= $next['location'] ? '· ' . e($next['location']) : '' ?></p>
      <p class="countdown" data-countdown="<?= e($next['match_date'] . 'T' . ($next['match_time'] ?: '12:00') . ':00') ?>">&nbsp;</p>
    <?php else: ?>
      <h1>Brak zaplanowanych meczów</h1>
      <p class="hero-sub">Dodaj kolejne spotkania w terminarzu.</p>
    <?php endif; ?>
  </div>
  <div class="form-box">
    <p class="eyebrow">Forma (ostatnie <?= count($form) ?>)</p>
    <div class="pills"><?php foreach (array_reverse($form) as $m) echo pill(outcome($m)); ?>
      <?php if (!$form) echo '<span class="muted">brak rozegranych meczów</span>'; ?></div>
    <p class="hero-sub"><?= $s['points'] ?> pkt · <?= $s['w'] ?>Z <?= $s['d'] ?>R <?= $s['l'] ?>P</p>
  </div>
</section>

<div class="stats">
  <div class="stat"><b><?= $players ?></b><span>zawodników</span></div>
  <div class="stat"><b><?= $s['n'] ?></b><span>rozegranych meczów</span></div>
  <div class="stat"><b><?= $s['gf'] ?>:<?= $s['ga'] ?></b><span>bilans bramek</span></div>
  <div class="stat"><b><?= $s['winrate'] ?>%</b><span>skuteczność zwycięstw</span></div>
</div>

<?php if ($s['pending']): ?>
  <div class="flash warn">Masz <?= count($s['pending']) ?> mecz(e) bez wyniku, których data już minęła.
    <?php if (is_admin()): ?><a href="terminarz.php">Uzupełnij wyniki →</a><?php endif; ?></div>
<?php endif; ?>

<div class="cols">
  <section class="card"><h2>Najbliższe mecze</h2>
    <?php if (!$s['upcoming']): ?><p class="muted">Brak zaplanowanych meczów.</p><?php endif; ?>
    <ul class="list">
      <?php foreach (array_slice($s['upcoming'], 0, 4) as $m): ?>
        <li><span><b><?= e($m['opponent']) ?></b><small><?= e(fmt_date($m['match_date'])) ?><?= $m['match_time'] ? ' · ' . e($m['match_time']) : '' ?></small></span></li>
      <?php endforeach; ?>
    </ul>
    <a class="more" href="terminarz.php">Cały terminarz →</a></section>

  <section class="card"><h2>Ostatnie wyniki</h2>
    <?php if (!$form): ?><p class="muted">Brak wyników.</p><?php endif; ?>
    <ul class="list">
      <?php foreach (array_slice($form, 0, 4) as $m): ?>
        <li><span><b><?= e($m['opponent']) ?></b><small><?= e(fmt_date($m['match_date'])) ?></small></span>
          <span class="score"><?= pill(outcome($m)) ?> <?= e($m['result']) ?></span></li>
      <?php endforeach; ?>
    </ul></section>

  <section class="card"><h2>Najlepsi strzelcy</h2>
    <?php if (!$top): ?><p class="muted">Brak zawodników.</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($top as $i => $p): ?>
        <li class="rank"><span class="n"><?= $i + 1 ?></span><span class="grow"><?= e($p['name']) ?><?= bar((int)$p['goals'], $maxGoals) ?></span><b><?= (int)$p['goals'] ?></b></li>
      <?php endforeach; ?>
    </ul>
    <a class="more" href="strzelcy.php">Pełna tabela →</a></section>
</div>
<?php layout_end();

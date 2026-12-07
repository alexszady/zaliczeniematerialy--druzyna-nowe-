<?php
require_once __DIR__ . '/lib.php';
$pdo = db();

function match_input(): array
{
    $opp = trim($_POST['opponent'] ?? '');
    $date = $_POST['match_date'] ?? '';
    $time = trim($_POST['match_time'] ?? '');
    $loc = trim($_POST['location'] ?? '');
    $gf = trim((string)($_POST['gf'] ?? ''));
    $ga = trim((string)($_POST['ga'] ?? ''));
    $err = null;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if ($opp === '' || mb_strlen($opp) > 100) $err = 'Podaj przeciwnika (maks. 100 znaków).';
    elseif (!$d || $d->format('Y-m-d') !== $date) $err = 'Podaj poprawną datę.';
    elseif ($time !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $err = 'Godzina w formacie GG:MM.';
    elseif (mb_strlen($loc) > 150) $err = 'Miejsce jest za długie.';
    elseif (($gf === '') !== ($ga === '')) $err = 'Wpisz oba wyniki (nasze i przeciwnika) albo zostaw oba puste.';
    elseif ($gf !== '' && (!ctype_digit($gf) || !ctype_digit($ga) || (int)$gf > 99 || (int)$ga > 99)) $err = 'Wynik to liczby od 0 do 99.';
    return [$err, [
        'opponent' => $opp, 'match_date' => $date,
        'match_time' => $time === '' ? null : $time . ':00',
        'location' => $loc === '' ? null : $loc,
        'result' => $gf === '' ? '-' : (int)$gf . ':' . (int)$ga,
    ]];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM matches WHERE id = ?')->execute([$id]);
        flash('Mecz usunięty.');
    } elseif ($action === 'add' || $action === 'edit') {
        [$err, $d] = match_input();
        if ($err) {
            flash($err, 'err');
            redirect($action === 'edit' ? 'terminarz.php?edit=' . $id : 'terminarz.php');
        }
        if ($action === 'add') {
            $pdo->prepare('INSERT INTO matches (opponent, match_date, match_time, location, result)
                           VALUES (:opponent, :match_date, :match_time, :location, :result)')->execute($d);
            flash('Mecz dodany.');
        } else {
            $d['id'] = $id;
            $pdo->prepare('UPDATE matches SET opponent=:opponent, match_date=:match_date, match_time=:match_time,
                           location=:location, result=:result WHERE id=:id')->execute($d);
            flash('Mecz zaktualizowany.');
        }
    }
    redirect('terminarz.php');
}

$rows = matches_all();
$edit = null;
$editScore = [null, null];
if (is_admin() && isset($_GET['edit'])) {
    foreach ($rows as $r) if ((int)$r['id'] === (int)$_GET['edit']) $edit = $r;
    if ($edit) $editScore = parse_result($edit['result']) ?? [null, null];
}
$today = date('Y-m-d');

layout_start('Terminarz', 'terminarz.php');
?>
<div class="page-head"><h1>Terminarz <small class="count"><?= count($rows) ?></small></h1>
  <span class="btn-row">
    <a class="btn sec" href="export.php?type=matches">⬇ CSV</a>
    <a class="btn sec" href="export.php?type=ics">📅 Kalendarz (.ics)</a>
  </span></div>

<?php if (is_admin()): ?>
<div class="card">
  <h2 class="flush"><?= $edit ? 'Edytuj mecz' : 'Dodaj mecz' ?></h2>
  <form method="post" class="grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label class="wide">Przeciwnik<input name="opponent" required maxlength="100" value="<?= e($edit['opponent'] ?? '') ?>"></label>
    <label>Data<input type="date" name="match_date" required value="<?= e($edit['match_date'] ?? '') ?>"></label>
    <label>Godzina<input type="time" name="match_time" value="<?= e($edit['match_time'] ?? '') ?>"></label>
    <label class="wide">Miejsce<input name="location" maxlength="150" value="<?= e($edit['location'] ?? '') ?>"></label>
    <label>Gole (my)<input type="number" name="gf" min="0" max="99" placeholder="—" value="<?= e((string)($editScore[0] ?? '')) ?>"></label>
    <label>Gole (rywal)<input type="number" name="ga" min="0" max="99" placeholder="—" value="<?= e((string)($editScore[1] ?? '')) ?>"></label>
    <div class="actions">
      <button><?= $edit ? 'Zapisz zmiany' : 'Dodaj mecz' ?></button>
      <?php if ($edit): ?><a class="btn sec" href="terminarz.php">Anuluj</a><?php endif; ?>
    </div>
  </form>
  <p class="muted hint">Wyniku nie wpisuj dla meczów, które się jeszcze nie odbyły.</p>
</div>
<?php endif; ?>

<div class="toolbar" data-filter-target="matches">
  <span class="chips" data-chips>
    <button type="button" class="chip on" data-val="">Wszystkie</button>
    <button type="button" class="chip" data-val="zaplanowany">Zaplanowane</button>
    <button type="button" class="chip" data-val="rozegrany">Rozegrane</button>
  </span>
</div>
<div class="table-scroll"><table class="data-table" id="matches" data-search="Szukaj przeciwnika lub miejsca…" data-sort-col="0">
  <thead><tr><th data-type="date">Data</th><th>Godz.</th><th>Przeciwnik</th><th>Miejsce</th><th class="num">Wynik</th><th>Status</th><?php if (is_admin()): ?><th class="nosort"></th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
      $o = outcome($r);
      $status = $o ? 'rozegrany' : ($r['match_date'] < $today ? 'brak wyniku' : 'zaplanowany'); ?>
  <tr data-group="<?= $o ? 'rozegrany' : ($status === 'zaplanowany' ? 'zaplanowany' : 'rozegrany') ?>">
    <td data-sort="<?= e($r['match_date']) ?>"><b><?= e(fmt_date($r['match_date'])) ?></b><small class="block"><?= e(weekday($r['match_date'])) ?></small></td>
    <td><?= e($r['match_time'] ?: '—') ?></td>
    <td><b><?= e($r['opponent']) ?></b></td>
    <td><?= e($r['location'] ?: '—') ?></td>
    <td class="num" data-sort="<?= $o ? 1 : 0 ?>"><?= $o ? pill($o) . ' <b>' . e($r['result']) . '</b>' : '<span class="muted">—</span>' ?></td>
    <td><span class="badge <?= $o ? 'played' : ($status === 'brak wyniku' ? 'warn' : 'upcoming') ?>"><?= e($status) ?></span></td>
    <?php if (is_admin()): ?>
    <td class="actions">
      <a class="btn sec sm" href="terminarz.php?edit=<?= (int)$r['id'] ?>#main">Edytuj</a>
      <form method="post" data-confirm="Usunąć mecz z <?= e($r['opponent']) ?>?">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="danger sm">Usuń</button>
      </form>
    </td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<p class="muted empty" hidden data-empty>Brak wyników dla podanych filtrów.</p>
<?php layout_end();

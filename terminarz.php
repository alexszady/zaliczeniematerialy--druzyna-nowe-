<?php
require_once __DIR__ . '/lib.php';
$pdo = db();

function match_input(): array
{
    $opp = trim($_POST['opponent'] ?? '');
    $date = $_POST['match_date'] ?? '';
    $time = trim($_POST['match_time'] ?? '');
    $loc = trim($_POST['location'] ?? '');
    $res = trim($_POST['result'] ?? '') ?: '-';
    $err = null;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if ($opp === '' || mb_strlen($opp) > 100) $err = 'Podaj przeciwnika (maks. 100 znaków).';
    elseif (!$d || $d->format('Y-m-d') !== $date) $err = 'Podaj poprawną datę.';
    elseif ($time !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $err = 'Godzina w formacie GG:MM.';
    elseif ($res !== '-' && !preg_match('/^\d{1,2}:\d{1,2}$/', $res)) $err = 'Wynik w formacie 3:1 lub "-".';
    elseif (mb_strlen($loc) > 150) $err = 'Miejsce jest za długie.';
    return [$err, [
        'opponent' => $opp, 'match_date' => $date,
        'match_time' => $time === '' ? null : $time . ':00',
        'location' => $loc === '' ? null : $loc, 'result' => $res,
    ]];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM matches WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('Mecz usunięty.');
    } elseif ($action === 'add' || $action === 'edit') {
        [$err, $d] = match_input();
        if ($err) {
            flash($err, 'err');
            redirect($action === 'edit' ? 'terminarz.php?edit=' . (int)$_POST['id'] : 'terminarz.php');
        }
        if ($action === 'add') {
            $pdo->prepare('INSERT INTO matches (opponent, match_date, match_time, location, result)
                           VALUES (:opponent, :match_date, :match_time, :location, :result)')->execute($d);
            flash('Mecz dodany.');
        } else {
            $d['id'] = (int)$_POST['id'];
            $pdo->prepare('UPDATE matches SET opponent=:opponent, match_date=:match_date, match_time=:match_time,
                           location=:location, result=:result WHERE id=:id')->execute($d);
            flash('Mecz zaktualizowany.');
        }
    }
    redirect('terminarz.php');
}

$edit = null;
if (is_admin() && isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT id, opponent, match_date, TIME_FORMAT(match_time,'%H:%i') AS match_time, location, result
                         FROM matches WHERE id = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query("SELECT id, opponent, match_date, TIME_FORMAT(match_time,'%H:%i') AS match_time, location, result
                     FROM matches ORDER BY match_date, match_time")->fetchAll();

layout_start('Terminarz', 'terminarz.php');
?>
<h1>Terminarz</h1>

<?php if (is_admin()): ?>
<div class="card">
  <h2 style="margin-top:0"><?= $edit ? 'Edytuj mecz' : 'Dodaj mecz' ?></h2>
  <form method="post" class="grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label>Przeciwnik<input name="opponent" required maxlength="100" value="<?= e($edit['opponent'] ?? '') ?>"></label>
    <label>Data<input type="date" name="match_date" required value="<?= e($edit['match_date'] ?? '') ?>"></label>
    <label>Godzina<input type="time" name="match_time" value="<?= e($edit['match_time'] ?? '') ?>"></label>
    <label>Miejsce<input name="location" maxlength="150" value="<?= e($edit['location'] ?? '') ?>"></label>
    <label>Wynik (np. 3:1)<input name="result" maxlength="10" value="<?= e(($edit['result'] ?? '-')) ?>"></label>
    <div class="actions">
      <button><?= $edit ? 'Zapisz' : 'Dodaj' ?></button>
      <?php if ($edit): ?><a class="btn sec" href="terminarz.php">Anuluj</a><?php endif; ?>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="table-scroll"><table>
  <tr><th>Data</th><th>Godzina</th><th>Przeciwnik</th><th>Miejsce</th><th>Wynik</th><th>Status</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr>
  <?php foreach ($rows as $r): $played = $r['result'] !== '-'; ?>
  <tr>
    <td><?= e($r['match_date']) ?></td>
    <td><?= e($r['match_time'] ?? '—') ?></td>
    <td><?= e($r['opponent']) ?></td>
    <td><?= e($r['location'] ?? '—') ?></td>
    <td><b><?= e($r['result']) ?></b></td>
    <td><span class="badge <?= $played ? 'played' : 'upcoming' ?>"><?= $played ? 'rozegrany' : 'zaplanowany' ?></span></td>
    <?php if (is_admin()): ?>
    <td class="actions">
      <a class="btn sec" href="terminarz.php?edit=<?= (int)$r['id'] ?>">Edytuj</a>
      <form method="post" onsubmit="return confirm('Usunąć mecz?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="danger">Usuń</button>
      </form>
    </td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">Brak meczów.</td></tr><?php endif; ?>
</table></div>
<?php layout_end();

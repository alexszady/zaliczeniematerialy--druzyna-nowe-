<?php
require_once __DIR__ . '/lib.php';
$pdo = db();

function player_input(): array
{
    $name = trim($_POST['name'] ?? '');
    $position = $_POST['position'] ?? '';
    $number = filter_var($_POST['number'] ?? '', FILTER_VALIDATE_INT);
    $stats = [];
    foreach (['goals', 'assists', 'appearances'] as $k) {
        $v = filter_var($_POST[$k] ?? 0, FILTER_VALIDATE_INT);
        $stats[$k] = ($v === false || $v < 0) ? false : $v;
    }
    $err = null;
    if ($name === '' || mb_strlen($name) > 100) $err = 'Podaj imię i nazwisko (maks. 100 znaków).';
    elseif ($number === false || $number < 1 || $number > 99) $err = 'Numer musi być liczbą od 1 do 99.';
    elseif (!in_array($position, POSITIONS, true)) $err = 'Wybierz poprawną pozycję.';
    elseif (in_array(false, $stats, true)) $err = 'Statystyki muszą być liczbami nieujemnymi.';
    return [$err, ['name' => $name, 'number' => $number, 'position' => $position] + $stats];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM players WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('Zawodnik usunięty.');
    } elseif ($action === 'add' || $action === 'edit') {
        [$err, $d] = player_input();
        if ($err) {
            flash($err, 'err');
            redirect($action === 'edit' ? 'zawodnicy.php?edit=' . (int)$_POST['id'] : 'zawodnicy.php');
        }
        if ($action === 'add') {
            $pdo->prepare('INSERT INTO players (name, number, position, goals, assists, appearances)
                           VALUES (:name, :number, :position, :goals, :assists, :appearances)')->execute($d);
            flash('Zawodnik dodany.');
        } else {
            $d['id'] = (int)$_POST['id'];
            $pdo->prepare('UPDATE players SET name=:name, number=:number, position=:position,
                           goals=:goals, assists=:assists, appearances=:appearances WHERE id=:id')->execute($d);
            flash('Zawodnik zaktualizowany.');
        }
    }
    redirect('zawodnicy.php');
}

$edit = null;
if (is_admin() && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM players WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM players ORDER BY number')->fetchAll();

layout_start('Zawodnicy', 'zawodnicy.php');
?>
<h1>Zawodnicy</h1>

<?php if (is_admin()): ?>
<div class="card">
  <h2 style="margin-top:0"><?= $edit ? 'Edytuj zawodnika' : 'Dodaj zawodnika' ?></h2>
  <form method="post" class="grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label>Imię i nazwisko<input name="name" required maxlength="100" value="<?= e($edit['name'] ?? '') ?>"></label>
    <label>Numer<input type="number" name="number" min="1" max="99" required value="<?= e((string)($edit['number'] ?? '')) ?>"></label>
    <label>Pozycja
      <select name="position">
        <?php foreach (POSITIONS as $p): ?>
          <option <?= ($edit['position'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option>
        <?php endforeach; ?>
      </select></label>
    <label>Gole<input type="number" name="goals" min="0" value="<?= (int)($edit['goals'] ?? 0) ?>"></label>
    <label>Asysty<input type="number" name="assists" min="0" value="<?= (int)($edit['assists'] ?? 0) ?>"></label>
    <label>Występy<input type="number" name="appearances" min="0" value="<?= (int)($edit['appearances'] ?? 0) ?>"></label>
    <div class="actions">
      <button><?= $edit ? 'Zapisz' : 'Dodaj' ?></button>
      <?php if ($edit): ?><a class="btn sec" href="zawodnicy.php">Anuluj</a><?php endif; ?>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="table-scroll"><table>
  <tr><th class="num">Nr</th><th>Zawodnik</th><th>Pozycja</th><th class="num">Gole</th><th class="num">Asysty</th><th class="num">Występy</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td class="num"><?= (int)$r['number'] ?></td>
    <td><?= e($r['name']) ?></td>
    <td><?= e($r['position']) ?></td>
    <td class="num"><?= (int)$r['goals'] ?></td>
    <td class="num"><?= (int)$r['assists'] ?></td>
    <td class="num"><?= (int)$r['appearances'] ?></td>
    <?php if (is_admin()): ?>
    <td class="actions">
      <a class="btn sec" href="zawodnicy.php?edit=<?= (int)$r['id'] ?>">Edytuj</a>
      <form method="post" onsubmit="return confirm('Usunąć zawodnika?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="danger">Usuń</button>
      </form>
    </td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">Brak zawodników.</td></tr><?php endif; ?>
</table></div>
<?php layout_end();

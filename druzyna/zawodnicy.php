<?php
require_once __DIR__ . '/lib.php';
$pdo = db();

function player_input(PDO $pdo, int $id = 0): array
{
    $name = trim($_POST['name'] ?? '');
    $position = $_POST['position'] ?? '';
    $number = filter_var($_POST['number'] ?? '', FILTER_VALIDATE_INT);
    $stats = [];
    foreach (['goals', 'assists', 'appearances'] as $k) {
        $v = filter_var($_POST[$k] ?? 0, FILTER_VALIDATE_INT);
        $stats[$k] = ($v === false || $v < 0 || $v > 999) ? false : $v;
    }
    $err = null;
    if ($name === '' || mb_strlen($name) > 100) $err = 'Podaj imię i nazwisko (maks. 100 znaków).';
    elseif ($number === false || $number < 1 || $number > 99) $err = 'Numer musi być liczbą od 1 do 99.';
    elseif (!in_array($position, POSITIONS, true)) $err = 'Wybierz poprawną pozycję.';
    elseif (in_array(false, $stats, true)) $err = 'Statystyki muszą być liczbami od 0 do 999.';
    else {
        $st = $pdo->prepare('SELECT name FROM players WHERE number = ? AND id <> ?');
        $st->execute([$number, $id]);
        if ($who = $st->fetchColumn()) $err = "Numer $number ma już zawodnik: $who.";
    }
    return [$err, ['name' => $name, 'number' => $number, 'position' => $position] + $stats];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM players WHERE id = ?')->execute([$id]);
        flash('Zawodnik usunięty.');
    } elseif ($action === 'add' || $action === 'edit') {
        [$err, $d] = player_input($pdo, $action === 'edit' ? $id : 0);
        if ($err) {
            flash($err, 'err');
            redirect($action === 'edit' ? 'zawodnicy.php?edit=' . $id : 'zawodnicy.php');
        }
        if ($action === 'add') {
            $pdo->prepare('INSERT INTO players (name, number, position, goals, assists, appearances)
                           VALUES (:name, :number, :position, :goals, :assists, :appearances)')->execute($d);
            flash('Zawodnik dodany.');
        } else {
            $d['id'] = $id;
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
<div class="page-head"><h1>Zawodnicy <small class="count"><?= count($rows) ?></small></h1>
  <a class="btn sec" href="export.php?type=players">⬇ Eksport CSV</a></div>

<?php if (is_admin()): ?>
<div class="card">
  <h2 class="flush"><?= $edit ? 'Edytuj zawodnika' : 'Dodaj zawodnika' ?></h2>
  <form method="post" class="grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label class="wide">Imię i nazwisko<input name="name" required maxlength="100" value="<?= e($edit['name'] ?? '') ?>"></label>
    <label>Numer<input type="number" name="number" min="1" max="99" required value="<?= e((string)($edit['number'] ?? '')) ?>"></label>
    <label>Pozycja
      <select name="position">
        <?php foreach (POSITIONS as $p): ?>
          <option <?= ($edit['position'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option>
        <?php endforeach; ?>
      </select></label>
    <label>Gole<input type="number" name="goals" min="0" max="999" value="<?= (int)($edit['goals'] ?? 0) ?>"></label>
    <label>Asysty<input type="number" name="assists" min="0" max="999" value="<?= (int)($edit['assists'] ?? 0) ?>"></label>
    <label>Występy<input type="number" name="appearances" min="0" max="999" value="<?= (int)($edit['appearances'] ?? 0) ?>"></label>
    <div class="actions">
      <button><?= $edit ? 'Zapisz zmiany' : 'Dodaj zawodnika' ?></button>
      <?php if ($edit): ?><a class="btn sec" href="zawodnicy.php">Anuluj</a><?php endif; ?>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="toolbar" data-filter-target="players">
  <span class="chips" data-chips>
    <button type="button" class="chip on" data-val="">Wszyscy</button>
    <?php foreach (POSITIONS as $p): ?><button type="button" class="chip" data-val="<?= e($p) ?>"><?= e($p) ?></button><?php endforeach; ?>
  </span>
</div>
<div class="table-scroll"><table class="data-table" id="players" data-search="Szukaj zawodnika…">
  <thead><tr><th class="num" data-type="num">Nr</th><th>Zawodnik</th><th>Pozycja</th><th class="num" data-type="num">Gole</th><th class="num" data-type="num">Asysty</th><th class="num" data-type="num">Występy</th><th class="num" data-type="num">G+A</th><?php if (is_admin()): ?><th class="nosort"></th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr data-group="<?= e($r['position']) ?>">
    <td class="num"><span class="shirt"><?= (int)$r['number'] ?></span></td>
    <td><b><?= e($r['name']) ?></b></td>
    <td><span class="badge pos-<?= array_search($r['position'], POSITIONS, true) ?>"><?= e($r['position']) ?></span></td>
    <td class="num"><?= (int)$r['goals'] ?></td>
    <td class="num"><?= (int)$r['assists'] ?></td>
    <td class="num"><?= (int)$r['appearances'] ?></td>
    <td class="num"><b><?= (int)$r['goals'] + (int)$r['assists'] ?></b></td>
    <?php if (is_admin()): ?>
    <td class="actions">
      <a class="btn sec sm" href="zawodnicy.php?edit=<?= (int)$r['id'] ?>#main">Edytuj</a>
      <form method="post" data-confirm="Usunąć zawodnika <?= e($r['name']) ?>?">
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

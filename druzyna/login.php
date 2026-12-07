<?php
require_once __DIR__ . '/lib.php';
if (is_admin()) redirect('index.php');
$pdo = db();
$setup = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0;
// Pierwsze konto można założyć tylko z komputera, na którym działa serwer
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$lock = max(0, (int)($_SESSION['lock_until'] ?? 0) - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    if ($lock > 0) {
        flash("Za dużo prób. Spróbuj za $lock s.", 'err');
        redirect('login.php');
    }
    if ($setup) {
        if (!$local) {
            flash('Konto administratora można utworzyć tylko na serwerze (localhost).', 'err');
            redirect('login.php');
        }
        if ($user === '' || mb_strlen($user) > 50 || strlen($pass) < 8) {
            flash('Podaj login (maks. 50 znaków) i hasło (min. 8 znaków).', 'err');
            redirect('login.php');
        }
        $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')
            ->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
    }
    $st = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
    $st->execute([$user]);
    $admin = $st->fetch();
    if ($admin && password_verify($pass, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = (int)$admin['id'];
        unset($_SESSION['fails'], $_SESSION['lock_until']);
        flash('Zalogowano.');
        redirect('index.php');
    }
    $_SESSION['fails'] = (int)($_SESSION['fails'] ?? 0) + 1;
    if ($_SESSION['fails'] >= 5) {
        $_SESSION['lock_until'] = time() + 60;
        $_SESSION['fails'] = 0;
    }
    flash('Błędny login lub hasło.', 'err');
    redirect('login.php');
}

layout_start('Logowanie', 'login.php');
?>
<div class="auth">
<h1><?= $setup ? 'Utwórz konto administratora' : 'Logowanie administratora' ?></h1>
<p class="muted"><?= $setup ? 'To jednorazowa konfiguracja. Konto pozwoli dodawać i edytować dane.' : 'Goście mogą tylko przeglądać dane.' ?></p>
<div class="card">
<?php if ($setup && !$local): ?>
  <p>Konto administratora nie zostało jeszcze utworzone. Otwórz tę stronę na serwerze przez <code>localhost</code>.</p>
<?php elseif ($lock > 0): ?>
  <p>Zbyt wiele nieudanych prób. Odczekaj <?= $lock ?> s i odśwież stronę.</p>
<?php else: ?>
  <form method="post" class="narrow">
    <?= csrf_field() ?>
    <label>Login<input name="username" required maxlength="50" autocomplete="username" autofocus></label>
    <label>Hasło<?= $setup ? ' (min. 8 znaków)' : '' ?><input type="password" name="password" required <?= $setup ? 'minlength="8" autocomplete="new-password"' : 'autocomplete="current-password"' ?>></label>
    <div><button><?= $setup ? 'Utwórz konto' : 'Zaloguj' ?></button></div>
  </form>
<?php endif; ?>
</div></div>
<?php layout_end();

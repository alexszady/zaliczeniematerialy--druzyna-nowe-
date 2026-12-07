<?php
require_once __DIR__ . '/lib.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = (string)($_POST['old'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    $st = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $st->execute([$_SESSION['admin']]);
    if (!password_verify($old, (string)$st->fetchColumn())) {
        flash('Obecne hasło jest błędne.', 'err');
    } elseif (strlen($new) < 8) {
        flash('Nowe hasło musi mieć min. 8 znaków.', 'err');
    } else {
        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin']]);
        flash('Hasło zmienione.');
    }
    redirect('konto.php');
}

layout_start('Konto', 'konto.php');
?>
<div class="auth">
<h1>Zmiana hasła</h1>
<div class="card">
  <form method="post" class="narrow">
    <?= csrf_field() ?>
    <label>Obecne hasło<input type="password" name="old" required autocomplete="current-password"></label>
    <label>Nowe hasło (min. 8 znaków)<input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
    <div><button>Zmień hasło</button></div>
  </form>
</div></div>
<?php layout_end();

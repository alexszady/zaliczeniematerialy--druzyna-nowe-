<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
session_start();

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die('Brak połączenia z bazą. Uruchom MySQL w XAMPP i zaimportuj baza.sql. (' . e($e->getMessage()) . ')');
        }
    }
    return $pdo;
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Nieprawidłowy token formularza.');
    }
}

function is_admin(): bool
{
    return !empty($_SESSION['admin']);
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('Zaloguj się jako administrator.', 'err');
        redirect('login.php');
    }
}

// Tworzy tabelę kont przy pierwszym użyciu (bez ponownego importu bazy)
function admins_table(): void
{
    db()->exec('CREATE TABLE IF NOT EXISTS admins (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        username      VARCHAR(50)  NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_polish_ci');
}

const POSITIONS = ['Bramkarz', 'Obrońca', 'Pomocnik', 'Napastnik'];

function layout_start(string $title, string $active): void
{
    $menu = [
        'index.php'      => 'Start',
        'zawodnicy.php'  => 'Zawodnicy',
        'statystyki.php' => 'Statystyki',
        'strzelcy.php'   => 'Tabela strzelców',
        'terminarz.php'  => 'Terminarz',
    ];
    echo '<!DOCTYPE html><html lang="pl"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' – Drużyna</title>';
    echo '<link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<header><div class="wrap"><span class="logo">⚽ Drużyna</span><nav>';
    foreach ($menu as $file => $label) {
        $cls = $file === $active ? ' class="active"' : '';
        echo '<a href="' . $file . '"' . $cls . '>' . e($label) . '</a>';
    }
    if (is_admin()) {
        $cls = $active === 'konto.php' ? ' class="active"' : '';
        echo '<a href="konto.php"' . $cls . '>Konto</a>';
        echo '<form method="post" action="logout.php">' . csrf_field() . '<button>Wyloguj</button></form>';
    } else {
        $cls = $active === 'login.php' ? ' class="active"' : '';
        echo '<a href="login.php"' . $cls . '>Zaloguj</a>';
    }
    echo '</nav></div></header><main class="wrap">';
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash ' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

function layout_end(): void
{
    echo '</main><footer class="wrap">System zarządzania drużyną piłkarską · PHP + MySQL</footer><script src="assets/app.js"></script></body></html>';
}

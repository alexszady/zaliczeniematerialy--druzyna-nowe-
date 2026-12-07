<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

// ---------- Sesja i nagłówki bezpieczeństwa ----------
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'");

const POSITIONS = ['Bramkarz', 'Obrońca', 'Pomocnik', 'Napastnik'];
const PL_DAYS = ['niedziela', 'poniedziałek', 'wtorek', 'środa', 'czwartek', 'piątek', 'sobota'];
const PL_MONTHS = ['', 'sty', 'lut', 'mar', 'kwi', 'maj', 'cze', 'lip', 'sie', 'wrz', 'paź', 'lis', 'gru'];

// ---------- Baza danych ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    try {
        if (DB_DRIVER === 'sqlite') {
            $dir = __DIR__ . '/data';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $pdo = new PDO('sqlite:' . $dir . '/druzyna.sqlite', null, null, $opts);
            $pdo->exec('PRAGMA journal_mode = WAL');
        } else {
            try {
                $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
            } catch (PDOException $e) {
                if ((int)$e->getCode() !== 1049) throw $e; // baza nie istnieje -> utwórz
                $tmp = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
                $tmp->exec('CREATE DATABASE `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_polish_ci');
                $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
            }
        }
    } catch (PDOException $e) {
        http_response_code(500);
        die('<h1>Brak połączenia z bazą</h1><p>Uruchom MySQL w XAMPP (lub ustaw DRUZYNA_DB=sqlite). Szczegóły: '
            . htmlspecialchars($e->getMessage()) . '</p>');
    }
    ensure_schema($pdo);
    return $pdo;
}

// Tworzy tabele i dane startowe przy pierwszym uruchomieniu (import baza.sql nie jest już konieczny)
function ensure_schema(PDO $pdo): void
{
    try {
        $pdo->query('SELECT 1 FROM players LIMIT 1');
        $pdo->query('SELECT 1 FROM admins LIMIT 1');
        return;
    } catch (PDOException) {
        // brak tabel – tworzymy
    }
    $sqlite = DB_DRIVER === 'sqlite';
    $pk = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_polish_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id $pk, username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL)$tail");
    $fresh = true;
    try { $pdo->query('SELECT 1 FROM players LIMIT 1'); $fresh = false; } catch (PDOException) {}
    if (!$fresh) return;
    $pdo->exec("CREATE TABLE players (
        id $pk, name VARCHAR(100) NOT NULL, number INT NOT NULL, position VARCHAR(50) NOT NULL,
        goals INT DEFAULT 0, assists INT DEFAULT 0, appearances INT DEFAULT 0)$tail");
    $pdo->exec("CREATE TABLE matches (
        id $pk, opponent VARCHAR(100) NOT NULL, match_date DATE NOT NULL, match_time TIME NULL,
        location VARCHAR(150) NULL, result VARCHAR(10) DEFAULT '-')$tail");

    $ins = $pdo->prepare('INSERT INTO players (name, number, position, goals, assists, appearances) VALUES (?,?,?,?,?,?)');
    foreach ([
        ['Jan Kowalski', 1, 'Bramkarz', 0, 0, 8], ['Tomasz Mazur', 12, 'Bramkarz', 0, 0, 1],
        ['Adam Nowak', 4, 'Obrońca', 1, 1, 8], ['Piotr Wiśniewski', 5, 'Obrońca', 0, 2, 7],
        ['Szymon Dąbrowski', 3, 'Obrońca', 1, 0, 6], ['Kamil Wójcik', 8, 'Pomocnik', 4, 5, 8],
        ['Michał Kamiński', 10, 'Pomocnik', 7, 4, 8], ['Bartosz Krawczyk', 6, 'Pomocnik', 2, 3, 7],
        ['Jakub Lewandowski', 11, 'Napastnik', 11, 3, 8], ['Mateusz Zieliński', 9, 'Napastnik', 8, 2, 7],
        ['Oskar Szymański', 17, 'Napastnik', 3, 1, 5],
    ] as $r) $ins->execute($r);

    $m = $pdo->prepare('INSERT INTO matches (opponent, match_date, match_time, location, result) VALUES (?,?,?,?,?)');
    $d = fn(int $days) => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days'));
    foreach ([
        ['FC Orzeł', $d(-35), '18:00:00', 'Stadion Miejski', '3:1'],
        ['KS Victoria', $d(-28), '17:30:00', 'Stadion Victorii', '1:1'],
        ['LKS Sokół', $d(-21), '19:00:00', 'Stadion Miejski', '2:0'],
        ['Orlęta Wrocław', $d(-14), '16:00:00', 'Orlik Wrocław', '0:2'],
        ['Zryw Opole', $d(-7), '18:00:00', 'Stadion Miejski', '4:2'],
        ['Piast Młody', $d(5), '18:00:00', 'Stadion Miejski', '-'],
        ['Gwardia 1920', $d(12), '17:00:00', 'Arena Gwardii', '-'],
        ['Błękitni', $d(19), '19:00:00', 'Stadion Miejski', '-'],
    ] as $r) $m->execute($r);
}

// ---------- Narzędzia ----------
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
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        die('Nieprawidłowy token formularza. Wróć i odśwież stronę.');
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

function fmt_date(string $ymd): string
{
    $t = strtotime($ymd);
    return date('j', $t) . ' ' . PL_MONTHS[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function weekday(string $ymd): string
{
    return PL_DAYS[(int)date('w', strtotime($ymd))];
}

// "3:1" -> [3,1]; "-" -> null
function parse_result(?string $r): ?array
{
    return preg_match('/^(\d+):(\d+)$/', (string)$r, $x) ? [(int)$x[1], (int)$x[2]] : null;
}

// Z/R/P dla rozegranego meczu
function outcome(array $m): ?string
{
    $r = parse_result($m['result'] ?? null);
    if (!$r) return null;
    return $r[0] > $r[1] ? 'W' : ($r[0] === $r[1] ? 'D' : 'L');
}

// Zbiorcze statystyki drużyny z listy meczów (posortowanej rosnąco po dacie)
function team_stats(array $matches): array
{
    $s = ['w' => 0, 'd' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'played' => [], 'upcoming' => [], 'pending' => []];
    $today = date('Y-m-d');
    foreach ($matches as $m) {
        $r = parse_result($m['result']);
        if ($r) {
            $s['gf'] += $r[0];
            $s['ga'] += $r[1];
            $s[strtolower(outcome($m))]++;
            $s['played'][] = $m;
        } elseif ($m['match_date'] >= $today) {
            $s['upcoming'][] = $m;
        } else {
            $s['pending'][] = $m; // data minęła, brak wyniku
        }
    }
    $n = count($s['played']);
    $s['points'] = $s['w'] * 3 + $s['d'];
    $s['n'] = $n;
    $s['winrate'] = $n ? round($s['w'] / $n * 100) : 0;
    return $s;
}

function matches_all(): array
{
    return db()->query("SELECT id, opponent, match_date, substr(match_time,1,5) AS match_time, location, result
                        FROM matches ORDER BY match_date, match_time, id")->fetchAll();
}

function pill(?string $o): string
{
    $map = ['W' => ['Z', 'Wygrana'], 'D' => ['R', 'Remis'], 'L' => ['P', 'Porażka']];
    if (!$o) return '';
    return '<span class="pill ' . $o . '" title="' . $map[$o][1] . '">' . $map[$o][0] . '</span>';
}

function bar(int|float $value, int|float $max, string $cls = ''): string
{
    $pct = $max > 0 ? max(2, min(100, round($value / $max * 100))) : 0;
    if ($value <= 0) $pct = 0;
    return '<span class="bar ' . $cls . '"><i style="width:' . $pct . '%"></i></span>';
}

// ---------- Układ strony ----------
function layout_start(string $title, string $active): void
{
    $menu = [
        'index.php' => 'Start', 'zawodnicy.php' => 'Zawodnicy', 'statystyki.php' => 'Statystyki',
        'strzelcy.php' => 'Strzelcy', 'terminarz.php' => 'Terminarz',
    ];
    echo '<!DOCTYPE html><html lang="pl"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="color-scheme" content="light dark">';
    echo '<title>' . e($title) . ' – ' . e(TEAM_NAME) . '</title>';
    echo '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27%3E%3Ctext y=%27.9em%27 font-size=%2790%27%3E⚽%3C/text%3E%3C/svg%3E">';
    echo '<link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<a class="skip" href="#main">Przejdź do treści</a>';
    echo '<header class="top"><div class="wrap bar-top"><a class="logo" href="index.php"><span>⚽</span> ' . e(TEAM_NAME) . '</a>';
    echo '<button class="burger" type="button" aria-label="Menu" aria-expanded="false" data-burger><span></span><span></span><span></span></button>';
    echo '<nav id="nav">';
    foreach ($menu as $file => $label) {
        echo '<a href="' . $file . '"' . ($file === $active ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '<span class="sp"></span>';
    echo '<button class="icon" type="button" data-theme-toggle aria-label="Przełącz motyw">◐</button>';
    if (is_admin()) {
        echo '<a href="konto.php"' . ($active === 'konto.php' ? ' class="active"' : '') . '>Konto</a>';
        echo '<form method="post" action="logout.php">' . csrf_field() . '<button class="ghost">Wyloguj</button></form>';
    } else {
        echo '<a href="login.php"' . ($active === 'login.php' ? ' class="active"' : '') . '>Zaloguj</a>';
    }
    echo '</nav></div></header><main id="main" class="wrap">';
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash ' . e($f['type']) . '" role="status">' . e($f['msg']) . '</div>';
    }
}

function layout_end(): void
{
    echo '</main><footer class="wrap"><span>' . e(TEAM_NAME) . ' · system zarządzania drużyną piłkarską</span>';
    echo '<span>' . (is_admin() ? 'Tryb administratora' : 'Tryb podglądu') . '</span></footer>';
    echo '<script src="assets/app.js" defer></script></body></html>';
}

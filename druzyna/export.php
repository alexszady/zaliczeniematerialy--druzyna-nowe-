<?php
require_once __DIR__ . '/lib.php';
$type = $_GET['type'] ?? '';
$pdo = db();

function csv_out(string $file, array $head, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF"); // BOM – Excel poprawnie czyta polskie znaki
    fputcsv($o, $head, ';');
    foreach ($rows as $r) {
        // ochrona przed wstrzyknięciem formuł w Excelu
        fputcsv($o, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) && !is_numeric($v) ? "'" . $v : $v, array_values($r)), ';');
    }
    exit;
}

if ($type === 'players') {
    csv_out('zawodnicy.csv', ['Numer', 'Zawodnik', 'Pozycja', 'Gole', 'Asysty', 'Wystepy'],
        $pdo->query('SELECT number, name, position, goals, assists, appearances FROM players ORDER BY number')->fetchAll());
}
if ($type === 'matches') {
    csv_out('terminarz.csv', ['Data', 'Godzina', 'Przeciwnik', 'Miejsce', 'Wynik'],
        array_map(fn($m) => [$m['match_date'], $m['match_time'], $m['opponent'], $m['location'], $m['result']], matches_all()));
}
if ($type === 'ics') {
    $esc = fn($s) => str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], (string)$s);
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="terminarz.ics"');
    echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Druzyna//PL\r\nCALSCALE:GREGORIAN\r\n";
    foreach (matches_all() as $m) {
        if (parse_result($m['result'])) continue; // tylko mecze do rozegrania
        $start = str_replace('-', '', $m['match_date']) . 'T' . str_replace(':', '', $m['match_time'] ?: '12:00') . '00';
        $end = date('Ymd\THis', strtotime($m['match_date'] . ' ' . ($m['match_time'] ?: '12:00') . ' +2 hours'));
        echo "BEGIN:VEVENT\r\nUID:mecz-{$m['id']}@druzyna\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
        echo "DTSTART:$start\r\nDTEND:$end\r\nSUMMARY:" . $esc(TEAM_NAME . ' – ' . $m['opponent']) . "\r\n";
        if ($m['location']) echo 'LOCATION:' . $esc($m['location']) . "\r\n";
        echo "END:VEVENT\r\n";
    }
    echo "END:VCALENDAR\r\n";
    exit;
}
http_response_code(404);
echo 'Nieznany typ eksportu.';

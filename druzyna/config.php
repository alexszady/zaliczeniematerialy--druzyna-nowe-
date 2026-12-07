<?php
// ======== USTAWIENIA ========
// Nazwa drużyny widoczna w nagłówku
define('TEAM_NAME', 'Drużyna');

// Sterownik bazy: 'mysql' (XAMPP, domyślnie) albo 'sqlite' (zero konfiguracji, plik w /data)
define('DB_DRIVER', getenv('DRUZYNA_DB') ?: 'mysql');

// Połączenie MySQL (domyślne dla XAMPP)
define('DB_HOST', 'localhost');
define('DB_NAME', 'druzyna');
define('DB_USER', 'root');
define('DB_PASS', '');

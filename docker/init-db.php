<?php
/**
 * Runs when the container starts. Waits for the database, and if it has no tables yet,
 * imports database/schema.sql and database/seed.sql (demo data).
 * Set SKIP_SEED=1 to create the tables without the demo data.
 */

require '/var/www/html/config/config.php';

[$host, $port] = array_pad(explode(';port=', DB_HOST), 2, '3306');
mysqli_report(MYSQLI_REPORT_OFF);

$db = null;
for ($try = 1; $try <= 30; $try++) {
    $db = @new mysqli($host, DB_USER, DB_PASS, DB_NAME, (int) $port);
    if (!$db->connect_errno) break;
    fwrite(STDERR, "init-db: waiting for database ($try/30): {$db->connect_error}\n");
    sleep(2);
}
if ($db->connect_errno) { fwrite(STDERR, "init-db: no database, giving up\n"); exit(1); }

$tables = (int) $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")->fetch_row()[0];
if ($tables > 0) { echo "init-db: database already has $tables tables, nothing to do\n"; exit(0); }

// Same rules as MariaDB/XAMPP while importing.
$db->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
$db->query("SET time_zone = '" . (new DateTime('now', new DateTimeZone(APP_TIMEZONE)))->format('P') . "'");

$files = ['/var/www/html/database/schema.sql'];
if (!getenv('SKIP_SEED')) $files[] = '/var/www/html/database/seed.sql';

foreach ($files as $file) {
    $sql = file_get_contents($file);
    // The SQL files are written for XAMPP: drop their own CREATE DATABASE / USE lines.
    $sql = preg_replace('/^\s*CREATE DATABASE[^;]*;/mi', '', $sql);
    $sql = preg_replace('/^\s*USE\s+\S+\s*;/mi', '', $sql);

    if (!$db->multi_query($sql)) { fwrite(STDERR, "init-db: " . basename($file) . ": {$db->error}\n"); exit(1); }
    do { if ($r = $db->store_result()) $r->free(); } while ($db->more_results() && $db->next_result());
    if ($db->errno) { fwrite(STDERR, "init-db: " . basename($file) . ": {$db->error}\n"); exit(1); }
    echo "init-db: imported " . basename($file) . "\n";
}

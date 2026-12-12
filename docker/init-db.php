<?php
/**
 * Runs when the container starts. Waits for the database, then:
 *  - if it has no tables yet: imports database/schema.sql and database/seed.sql (demo data);
 *  - otherwise: runs the files in database/migrations/ that this database hasn't had yet.
 * Which migrations have run is kept in the schema_migrations table.
 * Set SKIP_SEED=1 to create the tables without the demo data.
 */

require '/var/www/html/config/config.php';

const SQL_DIR = '/var/www/html/database';
// Databases set up before migrations were tracked here came from a schema.sql that already
// included migrations 001-014, so those count as done.
const BASELINE = 14;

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

// Same rules as MariaDB/XAMPP while importing.
$db->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
$db->query("SET time_zone = '" . (new DateTime('now', new DateTimeZone(APP_TIMEZONE)))->format('P') . "'");

/** Runs one of the project's SQL files (written for XAMPP/MariaDB) on MySQL. */
function run_sql_file(mysqli $db, string $file): bool
{
    $sql = file_get_contents($file);
    // Drop the files' own CREATE DATABASE / USE lines: Railway's database has its own name.
    $sql = preg_replace('/^\s*CREATE DATABASE[^;]*;/mi', '', $sql);
    $sql = preg_replace('/^\s*USE\s+\S+\s*;/mi', '', $sql);
    // MySQL 8 refuses ON DELETE CASCADE on a column that a STORED generated column is built from
    // (chat_conversations.support_owner uses passenger_id). A VIRTUAL column keeps the same
    // one-support-chat-per-passenger rule and is allowed.
    $sql = preg_replace('/(AS\s*\(IF\(type\s*=\s*\'support\',\s*passenger_id,\s*NULL\)\))\s*STORED/i', '$1 VIRTUAL', $sql);

    $ok = $db->multi_query($sql);
    if ($ok) {
        do { if ($r = $db->store_result()) $r->free(); } while ($db->more_results() && $db->next_result());
        $ok = !$db->errno;
    }
    if (!$ok) fwrite(STDERR, "init-db: " . basename($file) . ": {$db->error}\n");
    return $ok;
}

$hasTable = fn(string $t) => (int) $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$t'")->fetch_row()[0] > 0;
$migrations = glob(SQL_DIR . '/migrations/*.sql');
sort($migrations);

$db->query("CREATE TABLE IF NOT EXISTS schema_migrations (
  name        VARCHAR(100) PRIMARY KEY,
  applied_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
$record = $db->prepare("INSERT IGNORE INTO schema_migrations (name) VALUES (?)");

// schema.sql creates wallet_topups last, so if it exists the schema went in completely.
// (A half-finished import is simply redone: schema.sql drops its tables first.)
$seeded = getenv('SKIP_SEED') || ($hasTable('passengers') && (int) $db->query("SELECT COUNT(*) FROM passengers")->fetch_row()[0] > 0);

if (!$hasTable('wallet_topups') || !$seeded) {
    $files = [SQL_DIR . '/schema.sql'];
    if (!getenv('SKIP_SEED')) $files[] = SQL_DIR . '/seed.sql';
    foreach ($files as $file) {
        if (!run_sql_file($db, $file)) exit(1);
        echo "init-db: imported " . basename($file) . "\n";
    }
    // schema.sql already contains every migration.
    $db->query("DELETE FROM schema_migrations");
    foreach ($migrations as $file) { $name = basename($file); $record->bind_param('s', $name); $record->execute(); }
    exit(0);
}

// Existing database: set the starting point once, then run whatever is new.
if ((int) $db->query("SELECT COUNT(*) FROM schema_migrations")->fetch_row()[0] === 0) {
    foreach ($migrations as $file) {
        $name = basename($file);
        if ((int) $name <= BASELINE) { $record->bind_param('s', $name); $record->execute(); }
    }
}

$done = array_column($db->query("SELECT name FROM schema_migrations")->fetch_all(), 0);
$ran = 0;
foreach ($migrations as $file) {
    $name = basename($file);
    if (in_array($name, $done, true)) continue;
    if (!run_sql_file($db, $file)) { fwrite(STDERR, "init-db: stopped at $name, later migrations not run\n"); exit(1); }
    $record->bind_param('s', $name);
    $record->execute();
    echo "init-db: ran migration $name\n";
    $ran++;
}
if ($ran === 0) echo "init-db: database is up to date\n";

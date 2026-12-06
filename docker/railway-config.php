<?php
/**
 * Crab — config for Docker / Railway. Copied to config/config.php by the Dockerfile.
 *
 * Database: set MYSQL_URL (on Railway: ${{MySQL.MYSQL_URL}}), e.g.
 *   mysql://user:password@host:3306/database
 * or the separate MYSQLHOST / MYSQLPORT / MYSQLUSER / MYSQLPASSWORD / MYSQLDATABASE variables.
 */

$url = getenv('MYSQL_URL');
$db  = $url ? parse_url($url) : [];

$host = $db['host'] ?? getenv('MYSQLHOST') ?: 'localhost';
$port = $db['port'] ?? getenv('MYSQLPORT') ?: '3306';

// db.php builds "mysql:host=" . DB_HOST . ";dbname=...", so the port rides along with the host.
define('DB_HOST', $host . ';port=' . $port);
define('DB_NAME', isset($db['path']) ? ltrim($db['path'], '/') : (getenv('MYSQLDATABASE') ?: 'crab_db'));
define('DB_USER', isset($db['user']) ? urldecode($db['user']) : (getenv('MYSQLUSER') ?: 'root'));
define('DB_PASS', isset($db['pass']) ? urldecode($db['pass']) : (getenv('MYSQLPASSWORD') ?: ''));

// The site is served from the root of its domain.
define('BASE_URL', getenv('BASE_URL') ?: '');

define('APP_NAME', 'Crab');
define('APP_TIMEZONE', 'Asia/Kuala_Lumpur');
define('CURRENCY', 'RM');

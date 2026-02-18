<?php
$config = require __DIR__ . '/../config.php';

date_default_timezone_set($config['timezone'] ?? 'UTC');

session_name($config['session_name'] ?? 'dash_session');
session_start();

$baseDir = dirname(__DIR__);
define('BASE_DIR', $baseDir);
define('DATA_DIR', $baseDir . '/data');
define('SITES_DIR', $baseDir . '/data/sites');
define('SITES_INDEX', $baseDir . '/data/sites.json');

if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}
if (!is_dir(SITES_DIR)) {
    mkdir(SITES_DIR, 0755, true);
}
if (!file_exists(SITES_INDEX)) {
    file_put_contents(SITES_INDEX, "{}");
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/site.php';

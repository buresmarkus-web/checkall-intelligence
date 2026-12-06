<?php
// Temporäre Diagnoseseite – nach der Einrichtung wieder löschen.
header('Content-Type: text/html; charset=utf-8');
$root = dirname(realpath(__DIR__) ?: __DIR__);
$checks = [
    'PHP-Version' => PHP_VERSION,
    '__DIR__' => __DIR__,
    'realpath(__DIR__)' => (string) realpath(__DIR__),
    'Projektwurzel' => $root,
    'open_basedir' => (string) ini_get('open_basedir') ?: '(nicht gesetzt)',
    'user_ini/PHP-ini' => (string) php_ini_loaded_file(),
    'Dateien im Wurzelordner' => (string) @implode(', ', array_slice((array) @scandir($root), 0, 25)) ?: 'nicht lesbar',
    'letzter PHP-Fehler' => json_encode(error_get_last()),
    'vendor/autoload.php' => is_file($root.'/vendor/autoload.php') ? 'ja' : 'NEIN',
    '.env vorhanden' => is_file($root.'/.env') ? 'ja' : 'NEIN',
    'storage beschreibbar' => is_writable($root.'/storage') ? 'ja' : 'NEIN',
    'bootstrap/cache beschreibbar' => is_writable($root.'/bootstrap/cache') ? 'ja' : 'NEIN',
    'pdo_mysql' => extension_loaded('pdo_mysql') ? 'ja' : 'NEIN',
];
echo '<!doctype html><meta charset="utf-8"><title>Test</title><body style="font:17px -apple-system,sans-serif;padding:32px">';
echo '<h1 style="font-size:44px;margin:0 0 20px">CHECKALL – Testseite OK (PHP)</h1><table cellpadding="6">';
foreach ($checks as $k => $v) { echo '<tr><td>'.htmlspecialchars($k).'</td><td><b>'.htmlspecialchars((string)$v).'</b></td></tr>'; }
echo '</table>';

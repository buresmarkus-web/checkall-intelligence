<?php
// TEMPORÄR: zeigt Startfehler im Klartext. Nach der Fehlersuche löschen.
if (($_GET['k'] ?? '') !== '72da11f9ba82e0c6') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1'); error_reporting(E_ALL);
$root = dirname(realpath(__DIR__) ?: __DIR__);
set_error_handler(function ($no, $str, $file, $line) { echo "PHP-Warnung: $str @ ".basename($file).":$line\n"; return true; });
try {
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle(Illuminate\Http\Request::create('/', 'GET'));
    echo 'Antwort-Status: '.$response->getStatusCode()."\n";
} catch (Throwable $e) {
    echo get_class($e).': '.substr($e->getMessage(), 0, 400)."\n".str_replace($root, '', $e->getFile()).':'.$e->getLine()."\n";
    foreach (array_slice($e->getTrace(), 0, 6) as $t) { echo '  - '.str_replace($root, '', $t['file'] ?? '?').':'.($t['line'] ?? '?')."\n"; }
}

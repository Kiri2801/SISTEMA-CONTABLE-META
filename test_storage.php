<?php
define('LARAVEL_START', microtime(true));
require __DIR__.'/bootstrap/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
echo "storage_path: " . storage_path('ventas/ple') . "\n";
echo "base_path: " . base_path() . "\n";
echo "ZipArchive: " . (class_exists('ZipArchive') ? 'YES' : 'NO') . "\n";
echo "Dir exists: " . (is_dir(storage_path('ventas/ple')) ? 'YES' : 'NO') . "\n";
$testfile = storage_path('ventas/ple/test_write.txt');
$fh = @fopen($testfile, 'a');
echo "fopen: " . ($fh ? 'OK' : 'FAILED') . "\n";
if ($fh) { fclose($fh); unlink($testfile); }

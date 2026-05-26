<?php
$path = __DIR__ . '/../storage/ventas/ple/LE2060274027820260300140100001111.txt';
echo "Path: " . $path . "\n";
echo "Dir exists: " . (is_dir(dirname($path)) ? "YES" : "NO") . "\n";
echo "Dir path: " . realpath(dirname($path)) . "\n";
echo "Dir writable: " . (is_writable(dirname($path)) ? "YES" : "NO") . "\n";
try {
    $f = fopen($path, 'a');
    if ($f) {
        echo "Fopen success!\n";
        fclose($f);
        unlink($path);
    } else {
        echo "Fopen failed!\n";
    }
} catch (\Exception $e) {
    echo "Fopen Exception: " . $e->getMessage() . "\n";
}

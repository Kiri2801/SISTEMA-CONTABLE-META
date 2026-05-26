<?php
require __DIR__.'/bootstrap/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->boot();
echo "storage_path: " . storage_path() . "\n";
echo "storage_path('ventas/ple/file.txt'): " . storage_path('ventas/ple/file.txt') . "\n";


<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$colsAsientos = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'asientos'");
echo "COLUMNS IN WEB.asientos:\n";
foreach($colsAsientos as $c) {
    echo "- " . $c->COLUMN_NAME . "\n";
}

$colsMov = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'asientomovimientos'");
echo "\nCOLUMNS IN WEB.asientomovimientos:\n";
foreach($colsMov as $c) {
    echo "- " . $c->COLUMN_NAME . "\n";
}

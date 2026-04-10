<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $columns = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'asientos' AND TABLE_SCHEMA = 'web'");
    foreach($columns as $col) {
        echo $col->COLUMN_NAME . "\n";
    }
} catch (\Exception $e) {
    echo $e->getMessage();
}

<?php
include 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();
$columns = DB::getSchemaBuilder()->getColumnListing('WEB_DATOS_BAN_CAJ');
echo implode(',', $columns) . "\n";
$first = DB::table('WEB_DATOS_BAN_CAJ')->first();
print_r($first);

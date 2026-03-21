<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$res1 = \DB::select("SELECT TOP 1 * FROM V_ASIENTO_SIC");
print_r($res1);
$res2 = \DB::select("SELECT TOP 1 * FROM V_OSIRIS_BANCO");
print_r($res2);

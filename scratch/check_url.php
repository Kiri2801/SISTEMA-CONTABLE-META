<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "url(/): " . url('/') . "\n";
echo "url(''): " . url('') . "\n";
echo "config app.url: " . config('app.url') . "\n";

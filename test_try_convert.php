<?php
require __DIR__.'/bootstrap/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

try {
    $id = DB::table("WEB.activosfijos")
        ->select(DB::raw('max(TRY_CONVERT(int,SUBSTRING(item_ple,4,7))) as item_ple'))
        ->first();
    echo "Max item_ple with TRY_CONVERT:\n";
    print_r($id);
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage();
}

<?php
require __DIR__.'/bootstrap/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

try {
    $id = DB::table("WEB.activosfijos")
        ->where('item_ple', 'like', 'IM%')
        ->select(DB::raw('max(convert(int,SUBSTRING(item_ple,3,8))) as item_ple'))
        ->first();
    echo "Max item_ple with filter:\n";
    print_r($id);
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage();
}

<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $sp_text = DB::select("EXEC sp_helptext 'WEB.OBTENER_REPORTE_ADMINISTRACION'");
    echo "SP DEFINITION:\n";
    foreach ($sp_text as $row) {
        echo $row->Text;
    }
} catch (\Exception $e) {
    echo "Error reading SP: " . $e->getMessage() . "\n";
}

try {
    $view_text = DB::select("EXEC sp_helptext 'WEB_DATOS_SF'");
    echo "\nVIEW DEFINITION:\n";
    foreach ($view_text as $row) {
        echo $row->Text;
    }
} catch (\Exception $e) {
    echo "Error reading View: " . $e->getMessage() . "\n";
}

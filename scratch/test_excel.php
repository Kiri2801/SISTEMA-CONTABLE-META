<?php
ini_set('memory_limit', '-1');
set_time_limit(0);

require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

try {
    // Mock session data
    $empresaObj = new stdClass();
    $empresaObj->COD_EMPR = 'IACHEM0000007086';
    $empresaObj->NOM_EMPR = 'INDUAMERICA CHICLAYO S.A.C.';
    Session::put('empresas_meta', $empresaObj);

    $fecha_fin = '2025-05-31';
    $tc_venta = 0.00;
    $tc_compra = 0.00;
    $cod_empresa = 'IACHEM0000007086';

    echo "Running stored procedure with named bindings...\n";
    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] 
                            @FEC_HABILITACION = :fecha_fin, 
                            @TC_VENTA = :tc_venta, 
                            @TC_COMPRA = :tc_compra, 
                            @COD_EMPR = :cod_empresa');
    
    $stmt->execute([
        ':fecha_fin' => $fecha_fin,
        ':tc_venta' => $tc_venta,
        ':tc_compra' => $tc_compra,
        ':cod_empresa' => $cod_empresa
    ]);

    $tablas = [];
    do {
        if ($stmt->columnCount() > 0) {
            $tablas[] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } while ($stmt->nextRowset());

    $tabla1 = isset($tablas[0]) ? $tablas[0] : [];
    $tabla2 = isset($tablas[1]) ? $tablas[1] : [];

    echo "Data fetched. Table 1 rows: " . count($tabla1) . ", Table 2 rows: " . count($tabla2) . "\n";
    if (count($tabla1) > 0) {
        echo "Table 1 first row keys: " . implode(', ', array_keys($tabla1[0])) . "\n";
        echo "Table 1 first row sample: \n";
        print_r($tabla1[0]);
    }

    echo "Creating Excel file...\n";
    $titulo = 'Test-Reporte-Comparativa-Nava-SIC';
    
    // Ensure exports directory exists
    $exportPath = storage_path('exports');
    if (!file_exists($exportPath)) {
        mkdir($exportPath, 0777, true);
    }

    Excel::create($titulo, function ($excel) use ($tabla1, $tabla2, $fecha_fin, $tc_venta, $tc_compra) {
        $excel->sheet('Comparativa Nava SIC', function ($sheet) use ($tabla1, $fecha_fin, $tc_venta, $tc_compra) {
            $sheet->setStyle(array(
                'font' => array(
                    'name'      =>  'Calibri',
                    'size'      =>  9
                )
            ));
            $sheet->setColumnFormat(array(
                'E' => '#,##0.00',
                'F' => '#,##0.00',
                'G' => '#,##0.00'
            ));
            $sheet->loadView('reporte/excel/contenedorcomparativanavasictabla1')
                ->with('listareporte', $tabla1)
                ->with('fecha_fin', $fecha_fin)
                ->with('tc_venta', $tc_venta)
                ->with('tc_compra', $tc_compra);
        });

        $excel->sheet('Detalle Saldos', function ($sheet) use ($tabla2, $fecha_fin, $tc_venta, $tc_compra) {
            $sheet->setStyle(array(
                'font' => array(
                    'name'      =>  'Calibri',
                    'size'      =>  9
                )
            ));
            $sheet->setColumnFormat(array(
                'A' => '0',
                'D' => 'yyyy-mm-dd',
                'G' => '0.0000',
                'T' => 'yyyy-mm-dd',
                'U' => '0.0000',
                'X' => '#,##0.00',
                'Y' => '#,##0.00',
                'Z' => '#,##0.00',
                'AA' => '#,##0.00',
                'AB' => '#,##0.00',
                'AC' => '0.00',
                'AD' => '#,##0.00'
            ));
            $sheet->loadView('reporte/excel/contenedorcomparativanavasictabla2')
                ->with('listareporte', $tabla2)
                ->with('fecha_fin', $fecha_fin)
                ->with('tc_venta', $tc_venta)
                ->with('tc_compra', $tc_compra);
        });
    })->store('xlsx', $exportPath);

    echo "Excel file successfully created and saved to storage/exports/Test-Reporte-Comparativa-Nava-SIC.xlsx\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Trace: \n" . $e->getTraceAsString() . "\n";
}

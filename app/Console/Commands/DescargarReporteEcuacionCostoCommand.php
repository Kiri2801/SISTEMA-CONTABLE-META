<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DateTime;
use Excel;
use PDO;

use App\Traits\GeneralesTraits;
use App\Traits\EcuacionCostoVentaTraits;
use App\Traits\CostoProduccionValidacionTraits;
use App\Traits\HojaCostoTraits;

class DescargarReporteEcuacionCostoCommand extends Command
{
    use GeneralesTraits;
    use EcuacionCostoVentaTraits;
    use CostoProduccionValidacionTraits;
    use HojaCostoTraits;

    /**
     * Nombre y firma del comando Artisan.
     *
     * @var string
     */
    protected $signature = 'kardex:descargar-reporte-ecuacion-costo
                            {--desde= : Fecha inicio DD-MM-YYYY (opcional, default 01-01-2026)}
                            {--hasta= : Fecha fin DD-MM-YYYY (opcional, default 31-08-2026)}
                            {--empresa= : Código de empresa RUC/ID (opcional, por defecto procesa ambas empresas: Internacional y Comercial)}
                            {--centro= : Centro específico a filtrar (opcional)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}';

    /**
     * Descripción del comando.
     *
     * @var string
     */
    protected $description = 'Descarga masiva de reportes de Ecuación Costo Venta en Excel por Centro (ruta: /gestion-resumen-costo/oVK)';

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Lista de empresas a procesar.
     */
    public function getEmpresas()
    {
        return [
            'IACHEM0000010394' => 'Internacional',
            'IACHEM0000007086' => 'Comercial'
        ];
    }

    /**
     * Lista de centros / sedes.
     */
    public function getCentros()
    {
        return [
            'TOD'              => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA'
        ];
    }

    /**
     * Maneja la ejecución del comando.
     */
    public function handle()
    {
        ini_set('memory_limit', '-1');
        set_time_limit(0);
        DB::connection('sqlsrv')->disableQueryLog();

        $fecha_ini_input = $this->option('desde') ?: '01-01-' . date('Y');
        $fecha_fin_input = $this->option('hasta') ?: '31-08-' . date('Y');
        $empresaFilter   = $this->option('empresa');
        $centroFilter    = $this->option('centro');
        $outputFolder    = $this->option('output');

        $f_ini = date("Y-m-d", strtotime($fecha_ini_input));
        $f_fin = date("Y-m-d", strtotime($fecha_fin_input));

        if (empty($outputFolder)) {
            $outputFolder = storage_path('app/reportes_ecuacion_costo_venta/' . date('Ymd'));
        }

        if (!file_exists($outputFolder)) {
            mkdir($outputFolder, 0777, true);
        }

        $allEmpresas = $this->getEmpresas();
        if (!empty($empresaFilter)) {
            $empUpper = strtoupper(trim($empresaFilter));
            if ($empUpper === 'TOD' || $empUpper === 'TODOS') {
                $empresas = $allEmpresas;
            } else if (isset($allEmpresas[$empresaFilter])) {
                $empresas = [$empresaFilter => $allEmpresas[$empresaFilter]];
            } else {
                $empresas = [$empresaFilter => $empresaFilter];
            }
        } else {
            $empresas = $allEmpresas;
        }

        $allCentros = $this->getCentros();
        if (!empty($centroFilter)) {
            $centroUpper = strtoupper(trim($centroFilter));
            if ($centroUpper === 'TOD' || $centroUpper === 'TODOS') {
                $centros = $allCentros;
            } else if (isset($allCentros[$centroFilter])) {
                $centros = [$centroFilter => $allCentros[$centroFilter]];
            } else {
                $centros = [$centroFilter => $centroFilter];
            }
        } else {
            $centros = $allCentros;
        }

        $totalCombinaciones = count($empresas) * count($centros);
        $totalProcesados    = 0;
        $totalExitosos      = 0;
        $totalOmitidos      = 0;
        $totalErrores       = 0;

        $this->info("==========================================================================");
        $this->info(" INICIANDO DESCARGA MASIVA DE ECUACIÓN COSTO VENTA (EXCEL)");
        $this->info(" Ruta Origen : /gestion-resumen-costo/oVK (Ecuación Costo Venta)");
        $this->info(" Empresas    : " . implode(', ', array_values($empresas)));
        $this->info(" Rango Fecha : {$fecha_ini_input} al {$fecha_fin_input}");
        $this->info(" Total Combi : {$totalCombinaciones} (Empresas: " . count($empresas) . " x Centros: " . count($centros) . ")");
        $this->info(" Carpeta Out : {$outputFolder}");
        $this->info("==========================================================================");

        foreach ($empresas as $cod_empr => $nomEmpresa) {
            foreach ($centros as $codCentro => $nomCentro) {
                $totalProcesados++;
                $porcentaje = round(($totalProcesados / $totalCombinaciones) * 100);
                $this->line("");
                $this->info("--------------------------------------------------------------------------");
                $this->info("[{$totalProcesados}/{$totalCombinaciones}] ({$porcentaje}%) | Empresa: <comment>{$nomEmpresa}</comment> | Centro: <comment>{$nomCentro}</comment>");
                $this->line("   -> [1/2] Consultando base de datos y calculando Ecuación Costo Venta...");
                $startTime = microtime(true);

            try {
                $cod_centro_param = ($codCentro == 'TOD') ? '' : $codCentro;

                // 1. Obtener Data de Ecuación Costo Venta
                $data = $this->ObtenerDataEcuacionCostoVenta($f_ini, $f_fin, $cod_empr, $cod_centro_param);

                $tieneMovimientos = (!empty($data['dSaldoInicial']) || !empty($data['dSaldoFinal']) || !empty($data['total_proceso']) || !empty($data['materia_prima']) || !empty($data['mano_obra']));
                if (!$tieneMovimientos) {
                    $totalOmitidos++;
                    $duration = round(microtime(true) - $startTime, 2);
                    $this->warn("   -> ⚠️ Sin movimientos para [{$nomCentro}]. Omitiendo generación. ({$duration}s)");
                    continue;
                }

                $nomCentroClean  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomCentro);
                $nomEmpresaClean = ($cod_empr == 'IACHEM0000010394') ? 'Internacional' : (($cod_empr == 'IACHEM0000007086') ? 'Comercial' : preg_replace('/[^A-Za-z0-9_\-]/', '_', $cod_empr));
                $fileName        = 'Reporte_Ecuacion_Costo_Venta_' . $nomEmpresaClean . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($f_ini)) . '_' . date('Ymd', strtotime($f_fin));

                $this->line("   -> [2/2] Generando y guardando archivo Excel .xls...");

                // 2. Generar Excel
                $excelObj = Excel::create($fileName, function($excel) use ($data, $f_ini, $f_fin) {
                    $excel->sheet('Datos', function($sheet) use ($data, $f_ini, $f_fin) {
                        $sheet->setWidth('A', 10);
                        $sheet->setWidth('B', 25);
                        $sheet->setWidth('C', 15);
                        $sheet->setWidth('D', 15);
                        $sheet->setWidth('E', 15);
                        $sheet->setWidth('F', 15);
                        $sheet->setWidth('G', 15);
                        $sheet->setWidth('H', 15);
                        $sheet->setWidth('I', 15);
                        $sheet->setWidth('J', 15);
                        $sheet->setWidth('K', 15);
                        $sheet->setWidth('L', 15);
                        $sheet->setWidth('M', 15);
                        $sheet->setWidth('N', 15);
                        $sheet->loadView('costoproduccion/ecuacionCostoVenta')
                              ->with('dSaldoInicial', $data['dSaldoInicial'])
                              ->with('dSaldoFinal', $data['dSaldoFinal'])
                              ->with('procesos', $data['procesos'])
                              ->with('total_proceso', $data['total_proceso'])
                              ->with('materia_prima', $data['materia_prima'])
                              ->with('mano_obra', $data['mano_obra'])
                              ->with('cif', $data['cif'])
                              ->with('fecha_ini', $f_ini)
                              ->with('fecha_fin', $f_fin)
                              ->with('g_SalidaDeMaquila', $data['g_SalidaDeMaquila'])
                              ->with('g_IngresoDeMaquila', $data['g_IngresoDeMaquila']);
                    });
                });

                $excelObj->store('xls', $outputFolder, true);
                $totalExitosos++;
                $duration = round(microtime(true) - $startTime, 2);
                $this->info("   [✓] Guardado con éxito: {$fileName}.xls ({$duration}s)");

            } catch (\Exception $e) {
                $totalErrores++;
                $this->error("   [X] Error: " . $e->getMessage());
                Log::error("Error descargando ecuacion costo venta [{$nomCentro}]: " . $e->getMessage(), [
                    'exception' => $e
                ]);
            }
        }
    }

        $this->line("");
        $this->info("==========================================================================");
        $this->info(" DESCARGA MASIVA DE ECUACIÓN COSTO VENTA FINALIZADA");
        $this->info(" Total Solicitados : {$totalProcesados}");
        $this->info(" Exitosos          : {$totalExitosos}");
        $this->info(" Omitidos (Sin Data): {$totalOmitidos}");
        $this->info(" Con Errores       : {$totalErrores}");
        $this->info(" Archivos en       : {$outputFolder}");
        $this->info("==========================================================================");
    }
}

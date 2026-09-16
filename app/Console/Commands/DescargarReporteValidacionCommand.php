<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DateTime;
use Excel;

use App\Traits\GeneralesTraits;
use App\Traits\CostoProduccionValidacionTraits;
use App\Traits\HojaCostoTraits;
use App\Traits\CostoProduccionTraits;
use App\Traits\CostoProduccionRecalculoTraits;
use App\Traits\CostoProduccionRecalculoCostoServTraits;
use App\Traits\ResumenCostoProduccionTraits;
use App\Traits\ComparacionCostoProduccionTraits;
use App\Traits\CostoProduccionTraitsContable;
use App\Traits\CostoProducciondetalleMesTraits;
use App\Traits\KardexMatAuxiliaresTraits;

class DescargarReporteValidacionCommand extends Command
{
    use GeneralesTraits;
    use CostoProduccionValidacionTraits;
    use HojaCostoTraits;
    use CostoProduccionTraits;
    use CostoProduccionRecalculoTraits;
    use CostoProduccionRecalculoCostoServTraits;
    use ResumenCostoProduccionTraits;
    use ComparacionCostoProduccionTraits;
    use CostoProduccionTraitsContable;
    use CostoProducciondetalleMesTraits;
    use KardexMatAuxiliaresTraits;

    /**
     * Nombre y firma del comando Artisan.
     *
     * @var string
     */
    protected $signature = 'kardex:descargar-reporte-validacion
                            {--desde= : Fecha inicio DD-MM-YYYY (opcional, default 01-01-2026)}
                            {--hasta= : Fecha fin DD-MM-YYYY (opcional, default 31-08-2026)}
                            {--empresa= : Código de empresa RUC/ID (opcional, por defecto procesa ambas empresas: Internacional y Comercial)}
                            {--proceso= : Proceso específico a filtrar (opcional)}
                            {--centro= : Centro específico a filtrar (opcional)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}';

    /**
     * Descripción del comando.
     *
     * @var string
     */
    protected $description = 'Descarga masiva de reportes de Validación de Costo de Producción en Excel por cada Proceso y Centro (ruta: /gestion-ple-kardex-envases/9rx)';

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
     * Lista de procesos de Costo de Producción (CP).
     */
    public function getProcesosCP()
    {
        return [
            'AÑEJAMIENTO',
            'COMPACTADO',
            'EMBOLSADO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'PILADO',
            'REPROCESO'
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
        $procesoFilter   = $this->option('proceso');
        $centroFilter    = $this->option('centro');
        $outputFolder    = $this->option('output');

        $f_ini = date("Y-m-d", strtotime($fecha_ini_input));
        $f_fin = date("Y-m-d", strtotime($fecha_fin_input));

        if (empty($outputFolder)) {
            $outputFolder = storage_path('app/reportes_validacion_costo/' . date('Ymd'));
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

        $procesos = $this->getProcesosCP();
        if (!empty($procesoFilter)) {
            $procesos = [$procesoFilter];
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

        $totalCombinaciones = count($empresas) * count($procesos) * count($centros);
        $totalProcesados    = 0;
        $totalExitosos      = 0;
        $totalOmitidos      = 0;
        $totalErrores       = 0;

        $this->info("==========================================================================");
        $this->info(" INICIANDO DESCARGA MASIVA DE REPORTES DE VALIDACIÓN DE COSTO (EXCEL)");
        $this->info(" Ruta Origen : /gestion-ple-kardex-envases/9rx (Botón Validación)");
        $this->info(" Empresas    : " . implode(', ', array_values($empresas)));
        $this->info(" Rango Fecha : {$fecha_ini_input} al {$fecha_fin_input}");
        $this->info(" Total Combi : {$totalCombinaciones} (Empresas: " . count($empresas) . " x Procesos: " . count($procesos) . " x Centros: " . count($centros) . ")");
        $this->info(" Carpeta Out : {$outputFolder}");
        $this->info("==========================================================================");

        foreach ($empresas as $cod_empr => $nomEmpresa) {
            foreach ($procesos as $codProceso) {
                foreach ($centros as $codCentro => $nomCentro) {
                    $totalProcesados++;
                    $porcentaje = round(($totalProcesados / $totalCombinaciones) * 100);
                    $this->line("");
                    $this->info("--------------------------------------------------------------------------");
                    $this->info("[{$totalProcesados}/{$totalCombinaciones}] ({$porcentaje}%) | Empresa: <comment>{$nomEmpresa}</comment> | Proceso: <comment>{$codProceso}</comment> | Centro: <comment>{$nomCentro}</comment>");
                    $this->line("   -> [1/2] Consultando base de datos y calculando datos de validación...");
                    $startTime = microtime(true);

                try {
                    $cod_centro_param = ($codCentro == 'TOD') ? '' : $codCentro;

                    // 1. Obtener Data de Validación
                    $data = $this->ObtenerDataValidacion($f_ini, $f_fin, $cod_empr, $cod_centro_param, $codProceso);

                    $tieneMovimientos = (!empty($data['ls_Productos']) || !empty($data['ls_SaldoInicial']) || !empty($data['ls_Producido']) || !empty($data['ls_OtrosIngresos']));
                    if (!$tieneMovimientos) {
                        $totalOmitidos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->warn("   -> ⚠️ Sin movimientos para [{$codProceso} - {$nomCentro}]. Omitiendo generación. ({$duration}s)");
                        continue;
                    }

                    $nomCentroClean  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomCentro);
                    $nomEmpresaClean = ($cod_empr == 'IACHEM0000010394') ? 'Internacional' : (($cod_empr == 'IACHEM0000007086') ? 'Comercial' : preg_replace('/[^A-Za-z0-9_\-]/', '_', $cod_empr));
                    $fileName        = 'Reporte_Validacion_' . $nomEmpresaClean . '_' . $codProceso . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($f_ini)) . '_' . date('Ymd', strtotime($f_fin));

                    $this->line("   -> [2/2] Generando y guardando archivo Excel .xls...");

                    // 2. Generar Excel
                    $excelObj = Excel::create($fileName, function($excel) use ($data) {
                        $excel->sheet("Datos", function($sheet) use ($data) {
                            $sheet->setWidth('A', 40);
                            $sheet->setWidth('B', 15);
                            $sheet->setWidth('C', 15);
                            $sheet->setWidth('D', 15);
                            $sheet->setWidth('E', 15);
                            $sheet->setWidth('F', 15);
                            $sheet->setWidth('G', 15);
                            $sheet->setWidth('H', 15);
                            $sheet->setWidth('I', 15);
                            $sheet->setWidth('J', 15);
                            $sheet->setWidth('K', 15);
                            $sheet->setWidth('L', 20);
                            $sheet->setWidth('M', 20);
                            $sheet->setWidth('N', 20);
                            $sheet->setWidth('O', 20);
                            $sheet->setWidth('P', 20);
                            $sheet->setWidth('Q', 20);
                            $sheet->setWidth('R', 20);
                            $sheet->setWidth('S', 20);

                            $sheet->loadView('costoproduccion/validacionCostoProduccion', $data);
                        });
                    });

                    $excelObj->store('xls', $outputFolder, true);
                    $totalExitosos++;
                    $duration = round(microtime(true) - $startTime, 2);
                    $this->info("   [✓] Guardado con éxito: {$fileName}.xls ({$duration}s)");

                } catch (\Exception $e) {
                    $totalErrores++;
                    $this->error("   [X] Error: " . $e->getMessage());
                    Log::error("Error descargando reporte validacion [{$codProceso} - {$nomCentro}]: " . $e->getMessage(), [
                        'exception' => $e
                    ]);
                }
            }
        }
    }

        $this->line("");
        $this->info("==========================================================================");
        $this->info(" DESCARGA MASIVA DE VALIDACIÓN FINALIZADA");
        $this->info(" Total Solicitados : {$totalProcesados}");
        $this->info(" Exitosos          : {$totalExitosos}");
        $this->info(" Omitidos (Sin Data): {$totalOmitidos}");
        $this->info(" Con Errores       : {$totalErrores}");
        $this->info(" Archivos en       : {$outputFolder}");
        $this->info("==========================================================================");
    }
}

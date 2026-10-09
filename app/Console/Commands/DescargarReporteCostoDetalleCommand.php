<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DateTime;
use Excel;
use PDO;

use App\Traits\GeneralesTraits;
use App\Traits\CostoProducciondetalleMesTraits;
use App\Traits\HojaCostoTraits;
use App\Traits\CostoProduccionTraits;
use App\Traits\CostoProduccionValidacionTraits;
use App\Traits\CostoProduccionRecalculoTraits;
use App\Traits\CostoProduccionRecalculoCostoServTraits;
use App\Traits\ResumenCostoProduccionTraits;
use App\Traits\ComparacionCostoProduccionTraits;
use App\Traits\CostoProduccionTraitsContable;
use App\Traits\KardexMatAuxiliaresTraits;

class DescargarReporteCostoDetalleCommand extends Command
{
    use GeneralesTraits;
    use CostoProducciondetalleMesTraits;
    use HojaCostoTraits;
    use CostoProduccionTraits;
    use CostoProduccionValidacionTraits;
    use CostoProduccionRecalculoTraits;
    use CostoProduccionRecalculoCostoServTraits;
    use ResumenCostoProduccionTraits;
    use ComparacionCostoProduccionTraits;
    use CostoProduccionTraitsContable;
    use KardexMatAuxiliaresTraits;

    /**
     * Nombre y firma del comando Artisan.
     *
     * @var string
     */
    protected $signature = 'kardex:descargar-reporte-costo-detalle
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
    protected $description = 'Descarga masiva de reportes de Costo de Producción Detallado en Excel por cada Proceso y Centro (ruta: /gestion-ple-kardex-envases/9rx)';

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
            $outputFolder = storage_path('app/reportes_costo_detalle/' . date('Ymd'));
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
        $this->info(" INICIANDO DESCARGA MASIVA DE COSTO DE PRODUCCIÓN DETALLADO (EXCEL)");
        $this->info(" Ruta Origen : /gestion-ple-kardex-envases/9rx (Botón Costo Detalle)");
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
                    $this->line("   -> [1/2] Consultando base de datos y organizando filas/columnas...");
                    $startTime = microtime(true);

                try {
                    // 1. Obtener Data Detallada
                    if ($codCentro == 'TOD') {
                        $costosproduccion = [];
                        foreach (['CEN0000000000001', 'CEN0000000000004', 'CEN0000000000006', 'CEN0000000000002'] as $cId) {
                            $cRows = $this->ListarDetalleProduccion($cod_empr, $cId, $f_ini, $f_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
                            if (!empty($cRows)) {
                                $costosproduccion = array_merge($costosproduccion, $cRows);
                            }
                        }
                    } else {
                        $costosproduccion = $this->ListarDetalleProduccion($cod_empr, $codCentro, $f_ini, $f_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
                    }

                    if (empty($costosproduccion)) {
                        $totalOmitidos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->warn("   -> ⚠️ Sin movimientos para [{$codProceso} - {$nomCentro}]. Omitiendo generación. ({$duration}s)");
                        continue;
                    }
                    $nombresMeses = [
                        1  => 'ENERO',
                        2  => 'FEBRERO',
                        3  => 'MARZO',
                        4  => 'ABRIL',
                        5  => 'MAYO',
                        6  => 'JUNIO',
                        7  => 'JULIO',
                        8  => 'AGOSTO',
                        9  => 'SETIEMBRE',
                        10 => 'OCTUBRE',
                        11 => 'NOVIEMBRE',
                        12 => 'DICIEMBRE'
                    ];

                    $dataPorMes = [];

                    foreach ($costosproduccion as $item) {
                        if (isset($item['activo']) && (string)$item['activo'] === '0') {
                            continue;
                        }
                        $fecha  = $item["FEC_PRDC"] ?? '';
                        $nroMes = !empty($fecha) ? (int)date('m', strtotime($fecha)) : (isset($item['NRO_MES']) ? (int)$item['NRO_MES'] : 0);

                        if ($nroMes < 1 || $nroMes > 12) {
                            continue;
                        }

                        $nro_produccion = $item["NRO_PRDC_USU"] ?? '';
                        $col_key        = $nro_produccion . '|' . $fecha;

                        if (!isset($dataPorMes[$nroMes]['columnas'][$col_key])) {
                            $dataPorMes[$nroMes]['columnas'][$col_key] = [
                                'fecha'          => $fecha,
                                'nro_produccion' => $nro_produccion
                            ];
                        }

                        $tipo_det = $item["tipo_det"] ?? '';

                        if (($item["tipo"] ?? '') == 'CP') {
                            // Detectar si el producto es CASCARILLA (independiente del proceso)
                            $isCascarillaDetectada = (
                                ($item["producto_id"] ?? '') === 'PRD0000000002138' || 
                                str_contains(strtoupper($item["NOM_PRODUCTO"] ?? ''), 'CASCARILLA') ||
                                ($item["tipo_det"] ?? '') === 'CASCARILLA'
                            );
                            $esProcesoPilado = str_replace(' ', '', strtoupper($codProceso ?? '')) === 'PILADO';

                            // En PILADO: es descuento → negativo y renombrado
                            // En otros procesos (ej. COMPACTADO): es materia prima → positivo
                            $isCascarilla = $esProcesoPilado && $isCascarillaDetectada;

                            if ($tipo_det == "MPR" || $tipo_det == "CSV" || $isCascarillaDetectada) {
                                $detalle = $item["NOM_PRODUCTO"] ?? '';
                                // Solo en PILADO se muestra como "Consumo Cascarilla (Descuento)"
                                if ($isCascarilla && !str_contains(strtoupper($detalle), 'DESCUENTO')) {
                                    $detalle = 'Consumo Cascarilla (Descuento)';
                                }
                            } else {
                                $detalle = $item["producto_id"] ?? '';
                            }

                            if (!isset($dataPorMes[$nroMes]['filas'][$tipo_det][$detalle][$col_key])) {
                                $dataPorMes[$nroMes]['filas'][$tipo_det][$detalle][$col_key] = 0;
                            }

                            $valFloat = floatval($item["valor"] ?? 0);
                            if ($isCascarilla && $valFloat > 0) {
                                // En PILADO: forzar negativo (descuento)
                                $valFloat = -$valFloat;
                            } elseif ($isCascarillaDetectada && !$esProcesoPilado && $valFloat < 0) {
                                // En otros procesos (ej. COMPACTADO): forzar positivo (materia prima)
                                $valFloat = -$valFloat;
                            }

                            $dataPorMes[$nroMes]['filas'][$tipo_det][$detalle][$col_key] += $valFloat;
                        }
                    }

                    ksort($dataPorMes);

                    $nomCentroClean  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomCentro);
                    $nomEmpresaClean = ($cod_empr == 'IACHEM0000010394') ? 'Internacional' : (($cod_empr == 'IACHEM0000007086') ? 'Comercial' : preg_replace('/[^A-Za-z0-9_\-]/', '_', $cod_empr));
                    $fileName        = 'Reporte_Costo_Detalle_' . $nomEmpresaClean . '_' . $codProceso . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($f_ini)) . '_' . date('Ymd', strtotime($f_fin));

                    $this->line("   -> [2/2] Generando y guardando archivo Excel .xls con hojas por mes...");

                    // 2. Generar Excel con una hoja por cada mes
                    $excelObj = Excel::create($fileName, function($excel) use ($dataPorMes, $nombresMeses) {
                        if (empty($dataPorMes)) {
                            $excel->sheet('SIN DATA', function($sheet) {
                                $sheet->setWidth('A', 15)->setWidth('B', 40);
                                $sheet->loadView('costoproduccion/costoProduccionDetallado')
                                      ->with('columnas', [])
                                      ->with('filas', []);
                            });
                        } else {
                            foreach ($dataPorMes as $nroMes => $mesInfo) {
                                $nombreHoja = $nombresMeses[$nroMes] ?? ('MES ' . $nroMes);
                                $columnas   = $mesInfo['columnas'] ?? [];
                                $filas      = $mesInfo['filas'] ?? [];

                                $excel->sheet($nombreHoja, function($sheet) use ($columnas, $filas) {
                                    $sheet->setWidth('A', 15);
                                    $sheet->setWidth('B', 40);

                                    $letra = 'C';
                                    $totalColumnasFechas = count($columnas);
                                    for ($i = 0; $i < $totalColumnasFechas + 1; $i++) {
                                        $sheet->setWidth($letra, 20);
                                        $letra++;
                                    }

                                    $sheet->loadView('costoproduccion/costoProduccionDetallado')
                                          ->with('columnas', $columnas)
                                          ->with('filas', $filas);
                                });
                            }
                        }
                    });

                    $excelObj->store('xls', $outputFolder, true);
                    $totalExitosos++;
                    $duration = round(microtime(true) - $startTime, 2);
                    $this->info("   [✓] Guardado con éxito: {$fileName}.xls ({$duration}s)");

                } catch (\Exception $e) {
                    $totalErrores++;
                    $this->error("   [X] Error: " . $e->getMessage());
                    Log::error("Error descargando reporte costo detalle [{$codProceso} - {$nomCentro}]: " . $e->getMessage(), [
                        'exception' => $e
                    ]);
                }
            }
        }
    }

        $this->line("");
        $this->info("==========================================================================");
        $this->info(" DESCARGA MASIVA DE COSTO DETALLADO FINALIZADA");
        $this->info(" Total Solicitados : {$totalProcesados}");
        $this->info(" Exitosos          : {$totalExitosos}");
        $this->info(" Omitidos (Sin Data): {$totalOmitidos}");
        $this->info(" Con Errores       : {$totalErrores}");
        $this->info(" Archivos en       : {$outputFolder}");
        $this->info("==========================================================================");
    }
}

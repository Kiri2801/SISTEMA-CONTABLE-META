<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DateTime;
use Excel;

use App\Traits\GeneralesTraits;
use App\Traits\HojaCostoTraits;
use App\Traits\CostoProduccionTraits;
use App\Traits\CostoProduccionValidacionTraits;
use App\Traits\CostoProduccionRecalculoTraits;
use App\Traits\CostoProduccionRecalculoCostoServTraits;
use App\Traits\ResumenCostoProduccionTraits;
use App\Traits\ComparacionCostoProduccionTraits;
use App\Traits\CostoProduccionTraitsContable;
use App\Traits\CostoProducciondetalleMesTraits;
use App\Traits\KardexMatAuxiliaresTraits;

class DescargarReporteCostoCommand extends Command
{
    use GeneralesTraits;
    use HojaCostoTraits;
    use CostoProduccionTraits;
    use CostoProduccionValidacionTraits;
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
    protected $signature = 'kardex:descargar-reporte-costo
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
    protected $description = 'Descarga masiva de reportes de Costo de Producción (Hoja de Trabajo de Costo) en Excel por cada Proceso y Centro (ruta: /gestion-ple-kardex-envases/9rx)';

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
        $fecha_fin_input = $this->option('hasta') ?: '30-09-' . date('Y');
        $empresaFilter   = $this->option('empresa');
        $procesoFilter   = $this->option('proceso');
        $centroFilter    = $this->option('centro');
        $outputFolder    = $this->option('output');

        $f_ini = date("Y-m-d", strtotime($fecha_ini_input));
        $f_fin = date("Y-m-d", strtotime($fecha_fin_input));

        if (empty($outputFolder)) {
            $outputFolder = storage_path('app/reportes_costo_produccion/' . date('Ymd'));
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
        $this->info(" INICIANDO DESCARGA MASIVA DE REPORTES DE COSTO DE PRODUCCIÓN (EXCEL)");
        $this->info(" Ruta Origen : /gestion-ple-kardex-envases/9rx (Botón Reporte Costo)");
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
                    $this->line("   -> [1/2] Consultando base de datos y procesando datos...");
                $startTime = microtime(true);

                try {
                    $cod_centro_param = ($codCentro == 'TOD') ? '' : $codCentro;

                    // 1. Obtener Data para la Hoja de Trabajo de Costo (HOC)
                    $data = $this->ObtenerDataHojaTrabajoCosto($f_ini, $f_fin, $cod_empr, $cod_centro_param, $codProceso, 'HOC');
                    extract($data);

                    $tieneMovimientos = (!empty($g_producto) || !empty($g_productoCV) || !empty($man_obra) || !empty($data_PT));
                    if (!$tieneMovimientos) {
                        $totalOmitidos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->warn("   -> ⚠️ Sin movimientos para [{$codProceso} - {$nomCentro}]. Omitiendo generación. ({$duration}s)");
                        continue;
                    }

                    $nomCentroClean  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomCentro);
                    $nomEmpresaClean = ($cod_empr == 'IACHEM0000010394') ? 'Internacional' : (($cod_empr == 'IACHEM0000007086') ? 'Comercial' : preg_replace('/[^A-Za-z0-9_\-]/', '_', $cod_empr));
                    $fileName        = 'Reporte_Costo_' . $nomEmpresaClean . '_' . $codProceso . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($f_ini)) . '_' . date('Ymd', strtotime($f_fin));

                    $this->line("   -> [2/2] Generando y guardando archivo Excel .xls...");

                    // 2. Generar Excel
                    $excelObj = Excel::create($fileName, function($excel) use (
                        $g_producto, $f_ini, $f_fin, $g_productoCV, $g_ptsub, $g_venta, $data_PT, 
                        $cod_empr, $cod_centro_param, $codProceso, $energia_mes, $d_energia, 
                        $manobra_mes, $man_obra, $depreciacion_mes, $depreciacion, $manobracargo_mes, 
                        $mp_ind, $mp_uni, $mp_pt, $sumaProductoMes, $sumaTotalPorMes, $sumaTotalPorProducto, 
                        $sumaProductoMesCV, $sumaTotalPorMesCV, $sumaTotalPorProductoCV, $sumaTotalPorMesGeneral
                    ) {
                        $fecha = new DateTime($f_ini);
                        $mes = $fecha->format('m');
                        $anio = $fecha->format('Y');

                        $sumaProductoMes = [];
                        $sumaTotalPorMes = [];
                        $sumaTotalPorProducto = [];
                        $mp_ind = [];
                        $mp_uni = [];
                        $mp_pt = [];

                        foreach ($g_producto as $index => $item) {
                            $total_mes = 0;
                            foreach ($item as $centros) {
                                foreach ($centros as $det) {
                                    $nombre       = $det['NOM_PRODUCTO'];
                                    $precio_total = $det['CAN_PRECIO_TOTAL'];
                                    $nro_mes      = $det["NRO_MES"];
                                    $total_mes   += $precio_total;

                                    if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
                                        $sumaProductoMes[$nombre][$nro_mes] = 0;
                                    }
                                    $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

                                    if (!isset($sumaTotalPorMes[$nro_mes])) {
                                        $sumaTotalPorMes[$nro_mes] = 0;
                                    }
                                    $sumaTotalPorMes[$nro_mes] += $precio_total;

                                    $idx = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                                    if ($idx !== false) {
                                        $sumaTotalPorProducto[$idx]['total'] += $precio_total;
                                    } else {
                                        $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                                    }
                                    
                                    if (trim($det['TIPO_KX']) == "CASCARA") {
                                        if (!isset($mp_ind[$nombre][$nro_mes])) {
                                            $mp_ind[$nombre][$nro_mes] = 0;
                                        }
                                        $mp_ind[$nombre][$nro_mes] += $precio_total;
                                    } elseif (trim($det['TIPO_KX']) == "CASCARA_UNION" || strpos(strtoupper($nombre), 'ARROZ CASCARA VALOR') !== false) {
                                        if (!isset($mp_uni[$nombre][$nro_mes])) {
                                            $mp_uni[$nombre][$nro_mes] = 0;
                                        }
                                        $mp_uni[$nombre][$nro_mes] += $precio_total;
                                    } else {
                                        if (!isset($mp_pt[$nombre][$nro_mes])) {
                                            $mp_pt[$nombre][$nro_mes] = 0;
                                        }
                                        $mp_pt[$nombre][$nro_mes] += $precio_total;                         
                                    }
                                }
                            }
                        }

                        if (str_replace(' ', '', strtoupper($codProceso)) === 'PILADO') {
                            $cod_centro_query = !empty($cod_centro_param) ? $cod_centro_param : '';
                            $mes_ini = (int)date('m', strtotime($f_ini));
                            $mes_fin = (int)date('m', strtotime($f_fin));
                            $cascarilla_meses = DB::connection('sqlsrv')->select("
                                SELECT MONTH(FEC_EMISION) AS MES, ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                                FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                                WHERE TIPO_KX = 'CASCARILLA'
                                  AND TIPO = 'E'
                                  AND YEAR(FEC_EMISION) = ?
                                  AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                                  AND COD_EMPR = ? 
                                  AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                                  AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                                  AND COD_ACTIVO = 1
                                GROUP BY MONTH(FEC_EMISION)
                            ", [$anio, $mes_ini, $mes_fin, $cod_empr, $cod_centro_query, $cod_centro_query]);

                            $nombre_casc = 'Consumo Cascarilla (Descuento)';
                            foreach ($cascarilla_meses as $cRow) {
                                $nro_mes = (int)$cRow->MES;
                                $costo_casc = floatval($cRow->COSTO_CASCARILLA);
                                if ($costo_casc > 0) {
                                    $mp_pt[$nombre_casc][$nro_mes] = -$costo_casc;
                                    if (!isset($sumaProductoMes[$nombre_casc][$nro_mes])) {
                                        $sumaProductoMes[$nombre_casc][$nro_mes] = 0;
                                    }
                                    $sumaProductoMes[$nombre_casc][$nro_mes] -= $costo_casc;

                                    if (!isset($sumaTotalPorMes[$nro_mes])) {
                                        $sumaTotalPorMes[$nro_mes] = 0;
                                    }
                                    $sumaTotalPorMes[$nro_mes] -= $costo_casc;

                                    $idx_c = array_search($nombre_casc, array_column($sumaTotalPorProducto, 'producto'));
                                    if ($idx_c !== false) {
                                        $sumaTotalPorProducto[$idx_c]['total'] -= $costo_casc;
                                    } else {
                                        $sumaTotalPorProducto[] = ["producto" => $nombre_casc, "total" => -$costo_casc];
                                    }
                                }
                            }
                        }

                        $sumaProductoMesCV = [];
                        $sumaTotalPorMesCV = [];
                        $sumaTotalPorProductoCV = [];

                        foreach ($g_productoCV as $index => $item) {
                            $total_mes = 0;
                            foreach ($item as $centros) {            
                                foreach ($centros as $det) {
                                    $nombre       = mb_strtoupper($det['TXT_NOMBRE_SERVICIO'], 'UTF-8');
                                    $precio_total = $det['CAN_TOTAL_SERV'];

                                    if (trim($nombre) != "") {
                                        $nro_mes = $det["NRO_MES"];
                                        $total_mes += $precio_total;

                                        if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
                                            $sumaProductoMesCV[$nombre][$nro_mes] = 0;
                                        }
                                        $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

                                        if (!isset($sumaTotalPorMesCV[$nro_mes])) {
                                            $sumaTotalPorMesCV[$nro_mes] = 0;
                                        }
                                        $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                                        $idx = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                                        if ($idx !== false) {
                                            $sumaTotalPorProductoCV[$idx]['total'] += $precio_total;
                                        } else {
                                            $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                                        }
                                    }
                                }
                            }
                        }

                        for ($i = 1; $i <= 12; $i++) {
                            $monto = ($energia_mes[$i] ?? 0);
                            if ($monto <> 0) {
                                $nombre = "SERVICIO DE ELECTRICIDAD";
                                if (!isset($sumaTotalPorMesCV[$i])) {
                                    $sumaTotalPorMesCV[$i] = 0;
                                }
                                $sumaTotalPorMesCV[$i] += $monto;
                                if (!isset($sumaProductoMesCV[$nombre][$i])) {
                                    $sumaProductoMesCV[$nombre][$i] = 0;
                                }
                                $sumaProductoMesCV[$nombre][$i] += $monto;
                                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                            }
                        }

                        for ($i = 1; $i <= 12; $i++) {
                            $monto = ($depreciacion_mes[$i] ?? 0);
                            if ($monto <> 0) {
                                $nombre = "DEPRECIACIÓN";
                                if (!isset($sumaTotalPorMesCV[$i])) {
                                    $sumaTotalPorMesCV[$i] = 0;
                                }
                                $sumaTotalPorMesCV[$i] += $monto;
                                if (!isset($sumaProductoMesCV[$nombre][$i])) {
                                    $sumaProductoMesCV[$nombre][$i] = 0;
                                }
                                $sumaProductoMesCV[$nombre][$i] += $monto;
                                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                            }
                        }

                        $sumaTotalPorMesGeneral = [];
                        for ($i = 1; $i <= 12; $i++) {
                            $cv  = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
                            $mo  = isset($manobra_mes[$i]) ? $manobra_mes[$i] : 0;
                            $pt  = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;                            
                            $sumaTotalPorMesGeneral[$i] = $cv + $mo + $pt;
                        }

                        $excel->sheet('Materia Prima - Consumo Maquila', function($sheet) use ($g_producto) {                    
                            $sheet->setWidth('A', 30)->setWidth('B', 15)->setWidth('C', 25)->setWidth('D', 20)->setWidth('E', 30)->setWidth('F', 40)->setWidth('G', 15)->setWidth('H', 18)->setWidth('I', 20)->setWidth('J', 30)->setWidth('K', 15)->setWidth('L', 15)->setWidth('M', 15)->setWidth('N', 18);         
                            $sheet->loadView('costoproduccion/excel/materiaPrima')->with('datos_mp', $g_producto);
                        });

                        $excel->sheet('Mano Obra', function($sheet) use ($man_obra) {                    
                            $sheet->setWidth('A', 15)->setWidth('B', 15)->setWidth('C', 40)->setWidth('D', 30)->setWidth('E', 30)->setWidth('F', 20);         
                            $sheet->loadView('costoproduccion/excel/manoObra')->with('datos_mo', $man_obra);
                        });

                        $excel->sheet('Costos Indirectos', function($sheet) use ($d_energia, $g_productoCV, $depreciacion) {                    
                            $sheet->setWidth('A', 18)->setWidth('B', 10)->setWidth('C', 18)->setWidth('D', 18)->setWidth('E', 25)->setWidth('F', 18)->setWidth('G', 35)->setWidth('H', 60)->setWidth('I', 30)->setWidth('J', 20); 
                            $sheet->loadView('costoproduccion/excel/costosIndirectos')->with('datos_en', $d_energia)
                                                                                      ->with('datos_cv', $g_productoCV)
                                                                                      ->with('datos_de', $depreciacion);
                        });

                        $excel->sheet('Costo de Producción', function($sheet) use ($mp_ind, $mp_uni, $mp_pt, $sumaProductoMes, $sumaTotalPorMes, $sumaTotalPorProducto, $sumaTotalPorMesGeneral,
                                                                               $sumaProductoMesCV, $sumaTotalPorMesCV, $sumaTotalPorProductoCV, $manobra_mes, $manobracargo_mes) {                    
                            $sheet->setWidth('A', 10)->setWidth('B', 60)->setWidth('C', 15)->setWidth('D', 15)->setWidth('E', 15)->setWidth('F', 15)->setWidth('G', 15)->setWidth('H', 15)->setWidth('I', 15)->setWidth('J', 15)->setWidth('K', 15)->setWidth('L', 15)->setWidth('M', 15)->setWidth('N', 15)->setWidth('O', 15);
                            $sheet->loadView('kardex/ajax/hojaCostoProduccion')->with('mp_ind', $mp_ind)
                                                                                ->with('mp_uni', $mp_uni)
                                                                                ->with('mp_pt', $mp_pt)
                                                                                ->with('sumaProductoMes', $sumaProductoMes) 
                                                                                ->with('sumaTotalPorMes', $sumaTotalPorMes) 
                                                                                ->with('sumaTotalPorProducto', $sumaTotalPorProducto) 
                                                                                ->with('sumaProductoMesCV', $sumaProductoMesCV) 
                                                                                ->with('sumaTotalPorMesCV', $sumaTotalPorMesCV) 
                                                                                ->with('sumaTotalPorProductoCV', $sumaTotalPorProductoCV)
                                                                                ->with('sumaTotalPorMesGeneral', $sumaTotalPorMesGeneral)
                                                                                ->with('manobra_mes', $manobra_mes)
                                                                                ->with('manobracargo_mes', $manobracargo_mes)
                                                                                ->with('exportExcel', true);
                        });

                    });

                    $excelObj->store('xls', $outputFolder, true);
                    $totalExitosos++;
                    $duration = round(microtime(true) - $startTime, 2);
                    $this->info("   [✓] Guardado con éxito: {$fileName}.xls ({$duration}s)");

                } catch (\Exception $e) {
                    $totalErrores++;
                    $this->error("   [X] Error: " . $e->getMessage());
                    Log::error("Error descargando reporte costo [{$codProceso} - {$nomCentro}]: " . $e->getMessage(), [
                        'exception' => $e
                    ]);
                }
            }
        }
    }

        $this->line("");
        $this->info("==========================================================================");
        $this->info(" DESCARGA MASIVA FINALIZADA");
        $this->info(" Total Solicitados : {$totalProcesados}");
        $this->info(" Exitosos          : {$totalExitosos}");
        $this->info(" Omitidos (Sin Data): {$totalOmitidos}");
        $this->info(" Con Errores       : {$totalErrores}");
        $this->info(" Archivos en       : {$outputFolder}");
        $this->info("==========================================================================");
    }
}

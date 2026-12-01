<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DateTime;
use Excel;
use PDO;

use App\Modelos\ALMRegistroKardex;
use App\Modelos\ALMProducto;
use App\Traits\GeneralesTraits;

class DescargarReporteKardexCommand extends Command
{
    use GeneralesTraits;

    /**
     * Nombre y firma del comando Artisan.
     *
     * @var string
     */
    protected $signature = 'kardex:descargar-reporte-kardex
                            {--desde= : Fecha inicio DD-MM-YYYY (opcional, default 01-01-2026)}
                            {--hasta= : Fecha fin DD-MM-YYYY (opcional, default 31-08-2026)}
                            {--empresa= : Código de empresa RUC/ID (opcional, por defecto procesa ambas empresas: Internacional y Comercial)}
                            {--centro= : Centro específico a filtrar (opcional)}
                            {--proceso= : Proceso específico a filtrar (opcional, default todos)}
                            {--tipo=PRT : Tipo de Kardex (default PRT)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}';

    /**
     * Descripción del comando.
     *
     * @var string
     */
    protected $description = 'Descarga masiva de reportes de Kardex en Excel por cada Proceso y Centro (ruta: /gestion-kardex-cascara/mwO)';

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
     * Lista de procesos disponibles para Kardex.
     */
    public function getProcesos()
    {
        return [
            // 'AÑEJAMIENTO'         => 'AÑEJAMIENTO',
            // 'BOBINAS'             => 'BOBINAS',
            'CASCARA'             => 'CASCARA',
            'CASCARA_UNION'       => 'CASCARA_UNION',
            // 'CASCARA_CONSOLIDADO' => 'CASCARA CONSOLIDADO',
            // 'CASCARILLA'          => 'CASCARILLA',
            // 'COMERCIALIZACION'    => 'COMERCIALIZACION',
            // 'COMPRAS_ENVASES'     => 'COMPRAS_ENVASES',
            // 'COMPACTADO'          => 'COMPACTADO',
            // 'ENVASES'             => 'ENVASES',
            // 'EMBOLSADO'           => 'EMBOLSADO',
            // 'FERTILIZANTES'       => 'FERTILIZANTES',
            // 'IMPORTACION'         => 'IMPORTACION',
            // 'MEZCLAARTESANAL'     => 'MEZCLAARTESANAL',
            // 'MEZCLAINDUSTRIAL'    => 'MEZCLAINDUSTRIAL',
            // 'PILADO'              => 'PILADO',
            // 'REPROCESO'           => 'REPROCESO',
            // 'MATERIALESAUXILIARES' => 'MATERIALES AUXILIARES',
            // 'TEMPORAL'            => 'TEMPORAL',
            // 'TRANSITO'            => 'TRANSITO',
            // 'TRANSITO_CHICLAYO'   => 'TRANSITO_CHICLAYO',
            // 'TEMPORAL_CHICLAYO'   => 'TEMPORAL_CHICLAYO'
        ];
    }

    /**
     * Lista de centros / sedes.
     */
    public function getCentros()
    {
        return [
            // 'TOD'              => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA'
        ];
    }

    public function EsCascara($codProceso)
    {
        return ($codProceso == 'CASCARA' || $codProceso == 'CASCARA_UNION' || $codProceso == 'CASCARA_CONSOLIDADO');
    }

    public function NomCascara($codProceso)
    {
        return str_replace('_', ' ', $codProceso);
    }

    public function ListarPTInicial($cod_empr, $cod_centro, $codProceso, $fec_ini)
    {
        $procesosConsultar = [$codProceso];
        if ($codProceso === 'TEMPORAL_CHICLAYO') {
            $procesosConsultar = ['TEMPORAL_CHICLAYO', 'TEMPORAL'];
        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
            $procesosConsultar = ['TRANSITO_CHICLAYO', 'TRANSITO'];
        }

        $resultados = [];
        $clavesRegistradas = [];

        foreach ($procesosConsultar as $proc) {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC ALM.OBTENER_SALDO_KX @EMPRESA = ?, @CENTRO = ?, @FECHA = ?, @NOM_MAQ = ?');
            $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
            $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
            $stmt->bindParam(4, $proc, PDO::PARAM_STR);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                foreach ($rows as $r) {
                    $clave = ($r['COD_PRODUCTO'] ?? '') . '_' . ($r['COD_CENTRO'] ?? '');
                    if (!isset($clavesRegistradas[$clave])) {
                        $clavesRegistradas[$clave] = true;
                        $resultados[] = $r;
                    }
                }
            }
        }

        return $resultados;
    }

    public function ListarPTInicialCascara($cod_empr, $cod_centro, $codProceso, $fec_ini)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC ALM.OBTENER_SALDO_KX_CASCARA @EMPRESA = ?, @CENTRO = ?, @FECHA = ?, @NOM_MAQ = ?');
        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $codProceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ObtenerDataCascara($fecha_ini, $fecha_fin, $cod_empr, $cod_centro, $codProceso)
    {
        $modelo = new ALMRegistroKardex();
        $datos = $modelo->selectRaw("*, MONTH(FEC_EMISION) as NRO_MES,
                                        CASE OPERACION
                                            WHEN 'CONSUMO PILADO' THEN 'SPR'
                                            WHEN 'CONSUMO POR PRODUCCION' THEN 'SPR'
                                            WHEN 'CONSUMO POR UNIÓN DE LOTES' THEN 'SUN'
                                            WHEN 'SALIDA DE ARROZ CASCARA UNION' THEN 'SUN'
                                            WHEN 'INGRESO POR UNION DE LOTES' THEN 'IUN'
                                            WHEN 'INGRESO DE ARROZ CASCARA UNION' THEN 'IUN'
                                            WHEN 'FACTURA' THEN 'CLQ'
                                            WHEN 'INGRESO POR EXTORNO' THEN 'IOT'
                                            WHEN 'INGRESO POR TRANSFERENCIA' THEN 'IOT'
                                            WHEN 'LIQUIDACION COMPRA' THEN 'CLQ'
                                            WHEN 'INGRESO DE ARROZ CASCARA' THEN 'CLQ'
                                            WHEN 'COMPRAS ARROZ CASCARA' THEN 'CLQ'
                                            WHEN 'COMPRA' THEN 'CLQ'
                                            WHEN 'SALIDA POR EXTORNO' THEN 'SOT'
                                            WHEN 'SALIDA POR TRANSFERENCIA' THEN 'SOT'
                                            ELSE ''
                                        END AS TIP_MOV")
                    ->where('COD_ACTIVO', 1)
                    ->where('COD_EMPR', $cod_empr)
                    ->Centro($cod_centro)
                    ->whereRaw("CAST(FEC_EMISION AS DATE) >= ? AND CAST(FEC_EMISION AS DATE) <= ?", [$fecha_ini, $fecha_fin])
                    ->when($codProceso === 'CASCARA_CONSOLIDADO', function ($q) {
                        $q->whereIn('TIPO_KX', ['CASCARA', 'CASCARA_UNION']);
                    }, function ($q) use ($codProceso) {
                        $q->where('TIPO_KX', $codProceso);
                    })
                    ->orderBy('ID', 'asc')
                    ->get()
                    ->toArray();
        return $datos;
    }

    public function ObtenerSaldosDBResumen($cod_empr = '', $cod_centro = '', $codProceso = '', $fecha_ini = '')
    {
        $saldos_db = [];
        if (empty($fecha_ini)) {
            $fecha_ini = date('Y-01-01');
        }
        $anio = date('Y', strtotime($fecha_ini));
        if ($codProceso === 'CASCARA_CONSOLIDADO') {
            $procesos = ['CASCARA', 'CASCARA_UNION'];
        } elseif ($codProceso === 'TEMPORAL_CHICLAYO') {
            $procesos = ['TEMPORAL_CHICLAYO', 'TEMPORAL'];
        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
            $procesos = ['TRANSITO_CHICLAYO', 'TRANSITO'];
        } else {
            $procesos = [$codProceso ?: 'CASCARA'];
        }

        for ($m = 1; $m <= 12; $m++) {
            $fec_limite = date('Y-m-t', strtotime("$anio-" . sprintf('%02d', $m) . "-01"));

            $sql = "
                WITH RankedSaldos AS (
                    SELECT 
                        producto_id,
                        proceso,
                        cantidad,
                        total,
                        ROW_NUMBER() OVER (PARTITION BY producto_id, centro_id, proceso ORDER BY fecha DESC) as rn
                    FROM WEB.kardex_saldo WITH(NOLOCK)
                    WHERE (empresa_id = ? OR ? = '' OR ? IS NULL)
                      AND (centro_id = ? OR ? = '' OR ? IS NULL)
                      AND proceso IN (" . implode(',', array_fill(0, count($procesos), '?')) . ")
                      AND activo = 1
                      AND CAST(fecha AS DATE) <= ?
                )
                SELECT producto_id, SUM(cantidad) AS cantidad_total, SUM(total) AS total_soles
                FROM RankedSaldos
                WHERE rn = 1
                GROUP BY producto_id
            ";

            $params = array_merge([$cod_empr, $cod_empr, $cod_empr, $cod_centro, $cod_centro, $cod_centro], $procesos, [$fec_limite]);
            try {
                $rows = DB::select($sql, $params);
                foreach ($rows as $r) {
                    $saldos_db[$r->producto_id][$m]['KG']      = floatval($r->cantidad_total);
                    $saldos_db[$r->producto_id][$m]['SOLES']   = floatval($r->total_soles);
                    $saldos_db[$r->producto_id][$m]['RESUMEN'] = floatval($r->total_soles);
                }
            } catch (\Exception $e) {}
        }

        return $saldos_db;
    }

    public function AgregarHojaResumen($excel, $titulo, $g_producto, $datos, $mes, $cod_empr = '', $cod_centro = '', $codProceso = '', $fecha_ini = '', $fecha_fin = '')
    {
        $saldos_db = $this->ObtenerSaldosDBResumen($cod_empr, $cod_centro, $codProceso, $fecha_ini);

        $excel->sheet($titulo, function($sheet) use ($titulo, $g_producto, $mes, $datos, $saldos_db, $fecha_fin, $codProceso) {
            $sheet->setWidth('A', 28);
            $sheet->setWidth('B', 30);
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
            $sheet->loadView('kardex/ajax/reportekardexcascararesumenkg')->with('lsData', $g_producto)
                                                                         ->with('lsMov', $datos)
                                                                         ->with('mes', $mes)
                                                                         ->with('tip_rep', $titulo)
                                                                         ->with('saldos_db', $saldos_db)
                                                                         ->with('fecha_fin', $fecha_fin)
                                                                         ->with('codProceso', $codProceso);
        });
    }

    public function AgregarHojaResumenPT($excel, $titulo, $g_producto, $datos, $mes, $cod_empr = '', $cod_centro = '', $codProceso = '', $fecha_ini = '')
    {
        $saldos_db = $this->ObtenerSaldosDBResumen($cod_empr, $cod_centro, $codProceso, $fecha_ini);

        $excel->sheet($titulo, function($sheet) use ($titulo, $g_producto, $mes, $datos, $saldos_db) {
            $sheet->setWidth('A', 28);
            $sheet->setWidth('B', 30);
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
            $sheet->loadView('kardex/ajax/reportekardexptresumen')->with('lsData', $g_producto)
                                                                         ->with('lsMov', $datos)
                                                                         ->with('mes', $mes)
                                                                         ->with('tip_rep', ($titulo == 'RESUMEN' ? 'SOLES' : $titulo))
                                                                         ->with('saldos_db', $saldos_db);
        });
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
        $centroFilter    = $this->option('centro');
        $procesoFilter   = $this->option('proceso');
        $tipoKardex      = $this->option('tipo') ?: 'PRT';
        $outputFolder    = $this->option('output');

        $f_ini = date("Y-m-d", strtotime($fecha_ini_input));
        $f_fin = date("Y-m-d", strtotime($fecha_fin_input));

        if (empty($outputFolder)) {
            $outputFolder = storage_path('app/reportes_kardex/' . date('Ymd'));
        }

        if (!file_exists($outputFolder)) {
            mkdir($outputFolder, 0777, true);
        }

        $allEmpresas = $this->getEmpresas();
        if (!empty($empresaFilter)) {
            $empUpper = strtoupper(trim($empresaFilter));
            if ($empUpper === 'TOD' || $empUpper === 'TODOS') {
                $empresas = $allEmpresas;
            } else {
                $foundKey = null;
                foreach ($allEmpresas as $k => $v) {
                    if (strcasecmp($k, $empUpper) === 0 || strcasecmp($v, $empUpper) === 0) {
                        $foundKey = $k;
                        break;
                    }
                }
                if ($foundKey) {
                    $empresas = [$foundKey => $allEmpresas[$foundKey]];
                } else if (isset($allEmpresas[$empresaFilter])) {
                    $empresas = [$empresaFilter => $allEmpresas[$empresaFilter]];
                } else {
                    $empresas = [$empresaFilter => $empresaFilter];
                }
            }
        } else {
            $empresas = $allEmpresas;
        }

        $allProcesos = $this->getProcesos();
        if (!empty($procesoFilter)) {
            $procUpper = strtoupper(trim($procesoFilter));
            if ($procUpper === 'TOD' || $procUpper === 'TODOS') {
                $procesos = array_keys($allProcesos);
            } else if (isset($allProcesos[$procUpper])) {
                $procesos = [$procUpper];
            } else {
                $procesos = [$procUpper];
            }
        } else {
            $procesos = array_keys($allProcesos);
        }

        $allCentros = $this->getCentros();
        if (!empty($centroFilter)) {
            $centroUpper = strtoupper(trim($centroFilter));
            if ($centroUpper === 'TOD' || $centroUpper === 'TODOS') {
                $centros = $allCentros;
            } else {
                $foundKey = null;
                foreach ($allCentros as $k => $v) {
                    if (strcasecmp($k, $centroFilter) === 0 || strcasecmp($v, $centroFilter) === 0) {
                        $foundKey = $k;
                        break;
                    }
                }
                if ($foundKey) {
                    $centros = [$foundKey => $allCentros[$foundKey]];
                } else if (isset($allCentros[$centroFilter])) {
                    $centros = [$centroFilter => $allCentros[$centroFilter]];
                } else {
                    $centros = [$centroFilter => $centroFilter];
                }
            }
        } else {
            $centros = $allCentros;
        }

        $totalCombinaciones = count($empresas) * count($centros) * count($procesos);
        $totalProcesados    = 0;
        $totalExitosos      = 0;
        $totalOmitidos      = 0;
        $totalErrores       = 0;

        $this->info("==========================================================================");
        $this->info(" INICIANDO DESCARGA MASIVA DE REPORTES DE KARDEX (EXCEL)");
        $this->info(" Ruta Origen : /gestion-kardex-cascara/mwO (Kardex)");
        $this->info(" Empresas    : " . implode(', ', array_values($empresas)));
        $this->info(" Rango Fecha : {$fecha_ini_input} al {$fecha_fin_input}");
        $this->info(" Total Combi : {$totalCombinaciones} (Empresas: " . count($empresas) . " x Centros: " . count($centros) . " x Procesos: " . count($procesos) . ")");
        $this->info(" Carpeta Out : {$outputFolder}");
        $this->info("==========================================================================");

        foreach ($empresas as $cod_empr => $nomEmpresa) {
            foreach ($centros as $codCentro => $nomCentro) {
                foreach ($procesos as $codProceso) {
                    $totalProcesados++;
                    $porcentaje = round(($totalProcesados / $totalCombinaciones) * 100);
                    $this->line("");
                    $this->info("--------------------------------------------------------------------------");
                    $this->info("[{$totalProcesados}/{$totalCombinaciones}] ({$porcentaje}%) | Empresa: <comment>{$nomEmpresa}</comment> | Centro: <comment>{$nomCentro}</comment> | Proceso: <comment>{$codProceso}</comment>");
                    $this->line("   -> [1/2] Consultando saldos iniciales y movimientos de Kardex...");
                    $startTime = microtime(true);

                try {
                    $cod_centro_param = ($codCentro == 'TOD') ? '' : $codCentro;

                    // Regla Chiclayo: TRANSITO -> TRANSITO_CHICLAYO y TEMPORAL -> TEMPORAL_CHICLAYO
                    if ($codCentro == 'CEN0000000000001') {
                        if ($codProceso == 'TRANSITO') {
                            $codProceso = 'TRANSITO_CHICLAYO';
                        } elseif ($codProceso == 'TEMPORAL') {
                            $codProceso = 'TEMPORAL_CHICLAYO';
                        }
                    }

                    // 1. Obtener saldos iniciales y movimientos
                    $datos   = [];
                    $inicial = [];

                    if ($this->EsCascara($codProceso)) {
                        if ($codProceso == 'CASCARA_CONSOLIDADO') {
                            $inicial = array_merge(
                                $this->ListarPTInicial($cod_empr, $cod_centro_param, 'CASCARA', $f_ini),
                                $this->ListarPTInicial($cod_empr, $cod_centro_param, 'CASCARA_UNION', $f_ini)
                            );
                        } else {
                            $inicial = $this->ListarPTInicial($cod_empr, $cod_centro_param, $codProceso, $f_ini);
                        }
                        $datos = $this->ObtenerDataCascara($f_ini, $f_fin, $cod_empr, $cod_centro_param, $codProceso);
                    } else {
                        $inicial = $this->ListarPTInicial($cod_empr, $cod_centro_param, $codProceso, $f_ini);

                        $datos = $datosQuery = ALMRegistroKardex::Where('COD_ACTIVO', 1)
                                            ->Where('COD_EMPR', $cod_empr)
                                            ->Centro($cod_centro_param)
                                            ->whereRaw("CAST(FEC_EMISION AS DATE) >= ? and CAST(FEC_EMISION AS DATE) <= ?", [$f_ini, $f_fin]);

                        if ($codProceso === 'TEMPORAL_CHICLAYO') {
                            $datosQuery->whereIn('TIPO_KX', ['TEMPORAL_CHICLAYO', 'TEMPORAL']);
                        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
                            $datosQuery->whereIn('TIPO_KX', ['TRANSITO_CHICLAYO', 'TRANSITO']);
                        } else {
                            $datosQuery->Where('TIPO_KX', $codProceso);
                        }

                        $datos = $datosQuery->get()->toArray();

                        foreach ($datos as &$d) {
                            $d['NRO_MES'] = intval(date('m', strtotime($d['FEC_EMISION'])));
                            $op   = trim($d['OPERACION']);
                            $tipo = $d['TIPO'];

                            if ($tipo == 'E') {
                                if (in_array($op, ['PILADO', 'EMBOLSADO', 'AÑEJAMIENTO', 'MEZCLAINDUSTRIAL', 'MEZCLAARTESANAL', 'REPROCESO'])) {
                                    $d['TIP_MOV'] = 'IPR';
                                } elseif (in_array($op, ['INGRESO POR TRANSFERENCIA DE PRODUCTO TERMINADO', 'INGRESO POR TRANSFERENCIA LOCAL DE PROD. TERMINADO', 'INGRESO POR TRANSFERENCIA'])) {
                                    $d['TIP_MOV'] = 'ITR';
                                } elseif ($op == 'INGRESO POR UNION DE LOTES') {
                                    $d['TIP_MOV'] = 'IUN';
                                } else {
                                    $d['TIP_MOV'] = 'IOT';
                                }
                            } else {
                                if (in_array($op, ['SALIDA POR VENTAS', 'VENTA'])) {
                                    $d['TIP_MOV'] = 'VTA';
                                } elseif (in_array($op, ['CONSUMO PILADO', 'CONSUMO EMBOLSADO', 'CONSUMO AÑEJAMIENTO', 'CONSUMO MEZCLAINDUSTRIAL', 'CONSUMO MEZCLAARTESANAL', 'CONSUMO REPROCESO', 'CONSUMO COMPACTADO', 'SALIDA DE PRODUCTO TERMINADO A PROCESO'])) {
                                    $d['TIP_MOV'] = 'SPR';
                                } elseif (in_array($op, ['SALIDA POR TRANSFERENCIA ENTRE SEDES DE PROD. TERMINADO', 'SALIDA POR TRANSFERENCIA LOCAL DE PROD. TERMINADO', 'SALIDA POR TRANSFERENCIA'])) {
                                    $d['TIP_MOV'] = 'STR';
                                } elseif ($op == 'CONSUMO POR UNIÓN DE LOTES') {
                                    $d['TIP_MOV'] = 'SUN';
                                } else {
                                    $d['TIP_MOV'] = 'SOT';
                                }
                            }
                        }
                        unset($d);
                    }

                    // Agrupar productos por categoría
                    $g_producto = [];
                    foreach ($inicial as $item) {
                        $cod_pro = $item["COD_PRODUCTO"];
                        $cod_cen = $item["COD_CENTRO"];
                        $g_producto[$cod_pro][$cod_cen][] = $item;
                    }

                    $producto_agregar_ini = [];
                    $codigos = array_column($datos, 'COD_PRODUCTO');
                    $codigosUnicos = array_unique($codigos);

                    foreach ($codigosUnicos as $codigo) {
                        if (!array_key_exists($codigo, $g_producto)) {
                            $producto_agregar_ini[$codigo] = [
                                'COD_PRODUCTO' => $codigo,
                                'CAN_FIN_MAT' => 0,
                                'CAN_COSTO' => 0,
                                'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                            ];
                        }
                    }

                    foreach ($producto_agregar_ini as $item) {
                        $cod_pro = $item['COD_PRODUCTO'];
                        $cod_cen = $cod_centro_param;
                        $g_producto[$cod_pro][$cod_cen][] = $item;
                    }

                    if (empty($g_producto) && empty($datos)) {
                        $totalOmitidos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->warn("   -> ⚠️ Sin registros de Kardex para [{$nomCentro}] - [{$codProceso}]. Omitiendo. ({$duration}s)");
                        continue;
                    }

                    $nomCentroClean  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nomCentro);
                    $nomProcesoClean = preg_replace('/[^A-Za-z0-9_\-]/', '_', $codProceso);
                    $nomEmpresaClean = ($cod_empr == 'IACHEM0000010394') ? 'Internacional' : (($cod_empr == 'IACHEM0000007086') ? 'Comercial' : preg_replace('/[^A-Za-z0-9_\-]/', '_', $cod_empr));
                    $fileName        = 'Reporte_Kardex_' . $nomEmpresaClean . '_' . $nomCentroClean . '_' . $nomProcesoClean . '_' . date('Ymd', strtotime($f_ini)) . '_' . date('Ymd', strtotime($f_fin));

                    $this->line("   -> [2/2] Generando y guardando archivo Excel .xls...");

                    $cmdSelf = $this;
                    $excelObj = Excel::create($fileName, function($excel) use ($cmdSelf, $g_producto, $datos, $f_ini, $f_fin, $codProceso, $cod_empr, $cod_centro_param) {
                        $stck_ini = 0;
                        $fecha = new DateTime($f_ini);
                        $mes = $fecha->format('m');

                        foreach ($g_producto as $index => $item) {
                            $stck_ini = 0;
                            $cost_ini = 0;
                            $tota_cos = 0;
                            $nombre   = '';

                            foreach ($item as $centrosData) {
                                foreach ($centrosData as $det) {
                                    $stck_ini += (float) $det['CAN_FIN_MAT'];
                                    $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                                    $nombre    = $det['NOM_PRODUCTO'];
                                }
                            }

                            $npestania = str_replace("/", "%", substr($nombre, 0, 31));
                            $cost_ini  = ($stck_ini == 0) ? 0 : ($tota_cos / $stck_ini);

                            $saldo_inicial = [
                                "INICIAL" => "APERTURA",
                                "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($f_ini))),
                                "NOM_PRODUCTO" => $nombre,
                                "CAN_INICIAL" => $stck_ini,
                                "COS_INICIAL" => $cost_ini,
                                "TOT_INICIAL" => $stck_ini * $cost_ini,
                            ];

                            $ls_producto = array_filter($datos, function ($obj) use ($index) {
                                return $obj['COD_PRODUCTO'] === $index;
                            });

                            usort($ls_producto, function ($a, $b) use ($codProceso) {
                                // Ordenar prioritariamente por ID del registro kardex
                                if (isset($a['ID']) && isset($b['ID'])) {
                                    return ($a['ID'] <=> $b['ID']);
                                }
                                if ($codProceso === 'CASCARA_UNION') {
                                    $fA = substr($a['FEC_EMISION'] ?? '', 0, 10);
                                    $fB = substr($b['FEC_EMISION'] ?? '', 0, 10);
                                    $dateCompare = strcmp($fA, $fB);
                                    if ($dateCompare !== 0) {
                                        return $dateCompare;
                                    }

                                    $loteA = $a['COD_LOTE'] ?? '';
                                    $loteB = $b['COD_LOTE'] ?? '';
                                    if (!empty($loteA) && $loteA === $loteB && ($a['TIPO'] ?? '') !== ($b['TIPO'] ?? '')) {
                                        return ($a['TIPO'] === 'E') ? -1 : 1;
                                    }

                                    $invA = $a['COD_REGISTRO_INVENTARIO'] ?? '';
                                    $invB = $b['COD_REGISTRO_INVENTARIO'] ?? '';
                                    $invCompare = strcmp($invA, $invB);
                                    if ($invCompare !== 0) {
                                        return $invCompare;
                                    }

                                    return strcmp($a['TIPO'] ?? '', $b['TIPO'] ?? '');
                                } else {
                                    $dateCompare = strcmp($a['FEC_USUARIO_CREADO'] ?? '', $b['FEC_USUARIO_CREADO'] ?? '');
                                    if ($dateCompare === 0) {
                                        return strcmp($a['TIPO'] ?? '', $b['TIPO'] ?? '');
                                    }
                                    return $dateCompare;
                                }
                            });

                            $excel->sheet($npestania, function($sheet) use ($ls_producto, $saldo_inicial, $codProceso) {
                                $sheet->setWidth('A', 20);
                                $sheet->setWidth('B', 20);
                                $sheet->setWidth('C', 20);
                                $sheet->setWidth('D', 20);
                                $sheet->setWidth('E', 20);
                                $sheet->setWidth('F', 30);
                                $sheet->setWidth('G', 60);
                                $sheet->setWidth('H', 20);
                                $sheet->setWidth('I', 20);
                                $sheet->setWidth('J', 40);
                                $sheet->setWidth('K', 20);
                                $sheet->setWidth('L', 20);
                                $sheet->setWidth('M', 20);
                                $sheet->setWidth('N', 20);
                                $sheet->setWidth('O', 20);
                                $sheet->setWidth('P', 20);
                                $sheet->setWidth('Q', 20);
                                $sheet->setWidth('R', 20);
                                $sheet->setWidth('S', 20);
                                $sheet->setWidth('T', 20);

                                $sheet->loadView('kardex/ajax/reportekardexProductoTerminado')
                                      ->with('lskardex', $ls_producto)
                                      ->with('saldo_inicial', $saldo_inicial)
                                      ->with('codProceso', $codProceso);
                            });
                        }

                        if ($cmdSelf->EsCascara($codProceso)) {
                            $cmdSelf->AgregarHojaResumen($excel, 'SOLES', $g_producto, $datos, $mes, $cod_empr, $cod_centro_param, $codProceso, $f_ini, $f_fin);
                            $cmdSelf->AgregarHojaResumen($excel, 'KG', $g_producto, $datos, $mes, $cod_empr, $cod_centro_param, $codProceso, $f_ini, $f_fin);
                        } else {
                            $cmdSelf->AgregarHojaResumenPT($excel, 'RESUMEN', $g_producto, $datos, $mes, $cod_empr, $cod_centro_param, $codProceso, $f_ini);
                        }
                    });

                    $excelObj->store('xls', $outputFolder, true);
                    $totalExitosos++;
                    $duration = round(microtime(true) - $startTime, 2);
                    $this->info("   [✓] Guardado con éxito: {$fileName}.xls ({$duration}s)");

                } catch (\Exception $e) {
                    $totalErrores++;
                    $this->error("   [X] Error: " . $e->getMessage());
                    Log::error("Error descargando reporte de kardex [{$nomCentro} - {$codProceso}]: " . $e->getMessage(), [
                        'exception' => $e
                    ]);
                }
            }
        }
    }

        $this->line("");
        $this->info("==========================================================================");
        $this->info(" DESCARGA MASIVA DE REPORTES DE KARDEX FINALIZADA");
        $this->info(" Total Solicitados : {$totalCombinaciones}");
        $this->info(" Exitosos          : {$totalExitosos}");
        $this->info(" Omitidos (Sin Data): {$totalOmitidos}");
        $this->info(" Con Errores       : {$totalErrores}");
        $this->info(" Archivos en       : {$outputFolder}");
        $this->info("==========================================================================");
    }
}

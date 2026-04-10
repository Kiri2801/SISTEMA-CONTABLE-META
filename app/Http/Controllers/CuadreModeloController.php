<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Modelos\CONPeriodo;
use View;

class CuadreModeloController extends Controller
{
    public function actionListarCuadreModelo($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Cuadre Modelo');

        $anio = date('Y');
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        // Combo de años (reusa la lógica del módulo financiero)
        $array_anio = CONPeriodo::where('COD_EMPR', '=', $empresa_id)
            ->select('COD_ANIO')
            ->distinct()
            ->orderBy('COD_ANIO', 'desc')
            ->pluck('COD_ANIO', 'COD_ANIO')
            ->all();

        $combo_anio = ['' => 'Seleccione año'] + $array_anio;
        $sel_periodo = '';

        $combo_periodo = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresa_id)
            ->orderBy('COD_MES', 'ASC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->all();
        $combo_periodo = ['' => 'Seleccione periodo'] + $combo_periodo;

        return View::make('asientomodelo/cuadremodelo', [
            'idopcion' => $idopcion,
            'combo_anio' => $combo_anio,
            'combo_periodo' => $combo_periodo,
            'sel_periodo' => $sel_periodo,
        ]);
    }

    public function actionAjaxComboAsientoModelo(Request $request)
    {
        try {
            $anio = $request['anio'];
            $periodo_inicio_id = $request['periodo_inicio_id'];
            $periodo_fin_id = $request['periodo_fin_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
            $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

            $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
                ->where('COD_EMPR', '=', $empresa_id)
                ->where('COD_MES', '>=', $periodoinicio->COD_MES)
                ->where('COD_MES', '<=', $periodofin->COD_MES)
                ->pluck('COD_PERIODO')->toArray();

            if (empty($periodo_array)) {
                return '<option value="">Sin modelos</option>';
            }

            $placeholders = implode(',', array_fill(0, count($periodo_array), '?'));

            $sql = "
                SELECT 
                    MOD.id AS ASIENTO_MODELO_ID, 
                    MOD.nombre AS ASIENTO_MODELO_NOMBRE
                FROM web.asientos ASI
                INNER JOIN web.asientomodelos MOD ON MOD.id = ASI.COD_ASIENTO_MODELO
                WHERE ASI.COD_PERIODO IN ($placeholders)
                  AND ASI.COD_EMPR = ?
                  AND ASI.COD_ESTADO = 1
                GROUP BY MOD.id, MOD.nombre
                ORDER BY MOD.nombre ASC
            ";

            $params = array_merge($periodo_array, [$empresa_id]);
            $listamodeloasiento = DB::select($sql, $params);

            return View::make('asientomodelo/combo/casientomodelo', [
                'listamodeloasiento' => $listamodeloasiento,
                'ajax' => true,
            ]);

        } catch (\Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function actionAjaxValidarCuadreModelo(Request $request)
    {
        try {
            set_time_limit(0);
            ini_set("memory_limit", -1);

            $anio = $request['anio'];
            $periodo_inicio_id = $request['periodo_inicio_id'];
            $periodo_fin_id = $request['periodo_fin_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
            $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

            $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
                ->where('COD_EMPR', '=', $empresa_id)
                ->where('COD_MES', '>=', $periodoinicio->COD_MES)
                ->where('COD_MES', '<=', $periodofin->COD_MES)
                ->pluck('COD_PERIODO')->toArray();

            $placeholders = implode(',', array_fill(0, count($periodo_array), '?'));

            $sql = "
                SELECT 
                    MOD.id AS ASIENTO_MODELO_ID, 
                    MOD.nombre AS ASIENTO_MODELO_NOMBRE,
                    SUM(MOV.CAN_DEBE_MN) as TOTAL_DEBE,
                    SUM(MOV.CAN_HABER_MN) as TOTAL_HABER,
                    ROUND(SUM(MOV.CAN_DEBE_MN) - SUM(MOV.CAN_HABER_MN), 4) as DIFERENCIA
                FROM web.asientos ASI
                INNER JOIN web.asientomodelos MOD ON MOD.id = ASI.COD_ASIENTO_MODELO
                INNER JOIN web.asientomovimientos MOV ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
                WHERE ASI.COD_PERIODO IN ($placeholders)
                  AND ASI.COD_EMPR = ?
                  AND ASI.COD_ESTADO = 1
                  AND MOV.COD_ESTADO = 1
                GROUP BY MOD.id, MOD.nombre
                ORDER BY ABS(ROUND(SUM(MOV.CAN_DEBE_MN) - SUM(MOV.CAN_HABER_MN), 4)) DESC, MOD.nombre ASC
            ";

            $params = array_merge($periodo_array, [$empresa_id]);
            $listadatos = DB::select($sql, $params);

            return View::make('asientomodelo/ajax/avalidacuadremodelo', [
                'listadatos' => $listadatos,
                'ajax' => true,
            ]);

        } catch (\Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function actionAjaxListaCuadreModelo(Request $request)
    {
        try {
            set_time_limit(0);
            ini_set("memory_limit", -1);

            $anio = $request['anio'];
            $periodo_inicio_id = $request['periodo_inicio_id'];
            $periodo_fin_id = $request['periodo_fin_id'];
            $asiento_modelo_id = $request['asiento_modelo_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
            $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

            $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
                ->where('COD_EMPR', '=', $empresa_id)
                ->where('COD_MES', '>=', $periodoinicio->COD_MES)
                ->where('COD_MES', '<=', $periodofin->COD_MES)
                ->pluck('COD_PERIODO')->toArray();

            $placeholders = implode(',', array_fill(0, count($periodo_array), '?'));

            $sql = "
                SELECT 
                    CUE.nro_cuenta, 
                    CUE.nombre, 
                    SUM(MOV.CAN_DEBE_MN) as TOTAL_DEBE, 
                    SUM(MOV.CAN_HABER_MN) as TOTAL_HABER, 
                    MAX(MOV.IND_PRODUCTO) as MAX_IND_PRODUCTO
                FROM web.asientos ASI
                INNER JOIN web.asientomovimientos MOV ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
                INNER JOIN web.cuentacontables CUE ON CUE.id = MOV.COD_CUENTA_CONTABLE
                WHERE ASI.COD_PERIODO IN ($placeholders)
                  AND ASI.COD_EMPR = ?
                  AND ASI.COD_ASIENTO_MODELO = ?
                  AND ASI.COD_ESTADO = 1
                  AND MOV.COD_ESTADO = 1
                GROUP BY CUE.nro_cuenta, CUE.nombre
                ORDER BY MAX(MOV.IND_PRODUCTO) ASC, CUE.nro_cuenta ASC
            ";

            $params = array_merge($periodo_array, [$empresa_id, $asiento_modelo_id]);
            $listadatos = DB::select($sql, $params);

            return View::make('asientomodelo/ajax/alistacuadremodelo', [
                'listadatos' => $listadatos,
                'idopcion' => $request['idopcion'],
                'ajax' => true,
            ]);

        } catch (\Exception $e) {
            \Log::error("Error en cuadre modelo: " . $e->getMessage());
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionExportarCuadreModeloExcel(Request $request)
    {
        try {
            set_time_limit(0);
            ini_set("memory_limit", -1);

            $anio = $request['anio'];
            $periodo_inicio_id = $request['periodo_inicio_id'];
            $periodo_fin_id = $request['periodo_fin_id'];
            $asiento_modelo_id = $request['asiento_modelo_id'];
            $nro_cuenta = $request['nro_cuenta'] ?? null;
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
            $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

            $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
                ->where('COD_EMPR', '=', $empresa_id)
                ->where('COD_MES', '>=', $periodoinicio->COD_MES)
                ->where('COD_MES', '<=', $periodofin->COD_MES)
                ->pluck('COD_PERIODO')->toArray();

            $placeholders = implode(',', array_fill(0, count($periodo_array), '?'));

            // Si nro_cuenta está presente, exportamos el detalle
            if ($nro_cuenta) {
                $sql = "
                    SELECT 
                        ASI.COD_PERIODO,
                        ASI.COD_EMPR,
                        ASI.COD_ASIENTO,
                        ASI.TXT_EMPR_CLI,
                        ASI.TXT_CATEGORIA_TIPO_DOCUMENTO,
                        ASI.TXT_CATEGORIA_TIPO_ASIENTO,
                        ASI.FEC_ASIENTO,
                        ASI.TXT_CATEGORIA_MONEDA,
                        ASI.NRO_SERIE,
                        ASI.NRO_DOC,
                        MOD.id AS ASIENTO_MODELO_ID,
                        MOD.nombre AS ASIENTO_MODELO_NOMBRE,
                        MOD.alias AS ASIENTO_MODELO_ALIAS,
                        CUE.nro_cuenta,
                        CUE.nombre,
                        CUE.id AS CUENTA_ID,
                        MOV.COD_ASIENTO_MOVIMIENTO,
                        MOV.CAN_DEBE_MN,
                        MOV.CAN_HABER_MN,
                        MOV.IND_PRODUCTO
                    FROM web.asientos ASI
                    INNER JOIN web.asientomodelos MOD ON MOD.id = ASI.COD_ASIENTO_MODELO
                    INNER JOIN web.asientomovimientos MOV ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
                    INNER JOIN web.cuentacontables CUE ON CUE.id = MOV.COD_CUENTA_CONTABLE
                    WHERE ASI.COD_PERIODO IN ($placeholders)
                      AND ASI.COD_EMPR = ?
                      AND ASI.COD_ASIENTO_MODELO = ?
                      AND CUE.nro_cuenta = ?
                      AND ASI.COD_ESTADO = 1
                      AND MOV.COD_ESTADO = 1
                    ORDER BY ASI.FEC_ASIENTO ASC, ASI.COD_ASIENTO ASC
                ";
                $params = array_merge($periodo_array, [$empresa_id, $asiento_modelo_id, $nro_cuenta]);
                $titulo = "Detalle_Cuadre_Modelo_" . $nro_cuenta;
            } else {
                // Exportar consolidado
                $sql = "
                    SELECT 
                        CUE.nro_cuenta, 
                        CUE.nombre, 
                        SUM(MOV.CAN_DEBE_MN) as TOTAL_DEBE, 
                        SUM(MOV.CAN_HABER_MN) as TOTAL_HABER, 
                        MAX(MOV.IND_PRODUCTO) as MAX_IND_PRODUCTO
                    FROM web.asientos ASI
                    INNER JOIN web.asientomovimientos MOV ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
                    INNER JOIN web.cuentacontables CUE ON CUE.id = MOV.COD_CUENTA_CONTABLE
                    WHERE ASI.COD_PERIODO IN ($placeholders)
                      AND ASI.COD_EMPR = ?
                      AND ASI.COD_ASIENTO_MODELO = ?
                      AND ASI.COD_ESTADO = 1
                      AND MOV.COD_ESTADO = 1
                    GROUP BY CUE.nro_cuenta, CUE.nombre
                    ORDER BY MAX(MOV.IND_PRODUCTO) ASC, CUE.nro_cuenta ASC
                ";
                $params = array_merge($periodo_array, [$empresa_id, $asiento_modelo_id]);
                $titulo = "Consolidado_Cuadre_Modelo";
            }

            $listadatos = DB::select($sql, $params);

            // Exportar con estilo gerencial
            \Excel::create($titulo, function($excel) use ($listadatos, $titulo, $nro_cuenta) {
                $excel->sheet('Reporte', function($sheet) use ($listadatos, $titulo, $nro_cuenta) {
                    
                    // Convertir stdClass a array para facilitar manejo
                    $data = json_decode(json_encode($listadatos), true);
                    
                    if (empty($data)) {
                        $sheet->fromArray([['Sin datos para el rango seleccionado']]);
                        return;
                    }

                    // Títulos y encabezados
                    $headerRow = array_keys($data[0]);
                    $headerRowFormatted = array_map(function($h) {
                        return str_replace('_', ' ', strtoupper($h));
                    }, $headerRow);

                    // Insertar Título Principal
                    $sheet->mergeCells('A1:'.chr(64 + count($headerRow)).'1');
                    $sheet->setCellValue('A1', str_replace('_', ' ', strtoupper($titulo)));
                    $sheet->row(1, function($row) {
                        $row->setFontSize(16);
                        $row->setFontWeight('bold');
                        $row->setAlignment('center');
                        $row->setFontColor('#ffffff');
                        $row->setBackground('#1e3a8a'); // Azul oscuro empresarial
                    });

                    // Fecha de generación
                    $sheet->mergeCells('A2:'.chr(64 + count($headerRow)).'2');
                    $sheet->setCellValue('A2', 'Fecha de Generación: ' . date('d/m/Y H:i:s'));
                    $sheet->row(2, function($row) {
                        $row->setAlignment('right');
                        $row->setFontSize(9);
                        $row->setFontColor('#6b7280');
                    });

                    // Encabezados de tabla (Fila 4)
                    $sheet->fromArray([$headerRowFormatted], null, 'A4', false, false);
                    $sheet->row(4, function($row) {
                        $row->setBackground('#3b82f6'); // Azul profesional
                        $row->setFontColor('#ffffff');
                        $row->setFontWeight('bold');
                        $row->setAlignment('center');
                    });

                    // Datos (Desde Fila 5)
                    // Si el sistema está duplicando cabeceras, los datos podrían empezar en la 6.
                    // Vamos a ser más conservadores con los índices.
                    $sheet->fromArray($data, null, 'A5', false, false);

                    $numFilas = count($data);
                    // Para los bordes y formato, cubrimos un rango amplio por si hay cabeceras extra
                    $lastDataRow = $numFilas + 10; 
                    $lastCol = chr(64 + count($headerRow));
                    
                    $sheet->cells('A4:'.$lastCol.($numFilas + 6), function($cells) {
                        $cells->setBorder('thin', 'thin', 'thin', 'thin');
                        $cells->setAlignment('left');
                        $cells->setValignment('center');
                    });

                    // Formatear columnas numéricas
                    foreach($headerRow as $index => $colName) {
                        if (strpos($colName, 'CAN_') !== false || strpos($colName, 'TOTAL_') !== false) {
                            $colLetter = chr(64 + $index + 1);
                            $sheet->setColumnFormat([
                                $colLetter.'4:'.$colLetter.($numFilas + 10) => '#,##0.0000'
                            ]);
                            $sheet->cells($colLetter.'4:'.$colLetter.($numFilas + 10), function($cells) {
                                $cells->setAlignment('right');
                            });
                        }
                    }

                    // Totales (Dejamos una fila de espacio para seguridad y estética)
                    $totalRow = $numFilas + 7;
                    // Limpiar fila de totales antes de escribir por si acaso
                    $sheet->row($totalRow, array_fill(0, count($headerRow), ''));
                    $sheet->setCellValue('A'.$totalRow, 'TOTALES GENERALES');
                    
                    if (!$nro_cuenta) {
                        // Consolidado
                        $sheet->mergeCells('A'.$totalRow.':B'.$totalRow);
                        $totalDebe = array_sum(array_column($data, 'TOTAL_DEBE'));
                        $totalHaber = array_sum(array_column($data, 'TOTAL_HABER'));
                        $sheet->setCellValue('C'.$totalRow, $totalDebe);
                        $sheet->setCellValue('D'.$totalRow, $totalHaber);
                        $colFormato = 'C'.$totalRow.':D'.$totalRow;
                    } else {
                        // Detalle
                        $idxDebe = array_search('CAN_DEBE_MN', $headerRow);
                        $idxHaber = array_search('CAN_HABER_MN', $headerRow);
                        
                        if ($idxDebe !== false && $idxHaber !== false) {
                            $letraDebe = chr(64 + $idxDebe + 1);
                            $letraHaber = chr(64 + $idxHaber + 1);
                            
                            $totalDebe = array_sum(array_column($data, 'CAN_DEBE_MN'));
                            $totalHaber = array_sum(array_column($data, 'CAN_HABER_MN'));
                            
                            $sheet->setCellValue($letraDebe.$totalRow, $totalDebe);
                            $sheet->setCellValue($letraHaber.$totalRow, $totalHaber);
                            $colFormato = $letraDebe.$totalRow.':'.$letraHaber.$totalRow;
                        }
                    }

                    $sheet->row($totalRow, function($row) {
                        $row->setFontWeight('bold');
                        $row->setBackground('#e5e7eb');
                    });
                    
                    if (isset($colFormato)) {
                        $sheet->setColumnFormat([$colFormato => '#,##0.0000']);
                    }

                    $sheet->setAutoSize(true);
                });
            })->export('xls');

        } catch (\Exception $e) {
            return "Error al exportar: " . $e->getMessage();
        }
    }
}

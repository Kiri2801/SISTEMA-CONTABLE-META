<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use App\Modelos\CONPeriodo;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use View;
use Session;
use Maatwebsite\Excel\Facades\Excel;

class CajaBancoCuadreController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;

    public function actionValidarBancosCajas($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Validar Bancos Cajas');

        $anio = '';
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = array('' => 'Seleccione periodo');
        $sel_periodo = '';

        return View::make('cajaybanco.validarbancoscajas',
            [
                'idopcion'      => $idopcion,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio'          => $anio,
                'sel_periodo'   => $sel_periodo,
            ]);
    }

    public function actionAjaxBuscarValidarBancosCajas(Request $request)
    {
        DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
        $idopcion = $request['idopcion'];
        $agrupado = $this->get_data_reconciliacion($request);

        if (is_string($agrupado)) return $agrupado; // Error case

        return View::make('cajaybanco.ajax.avalidarbancoscajas', [
            'agrupado' => $agrupado,
            'idopcion' => $idopcion,
        ]);
    }

    private function get_data_reconciliacion($request)
    {
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        if (!$p_ini || !$p_fin) {
            return "Periodos no válidos.";
        }

        $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin = date('Ymd', strtotime($p_fin->FEC_FIN));

        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // 1. Consulta a la vista WEB_DATOS_BAN_CAJ
        $datos_view = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', $anio)
            ->where('empresa_id', $cod_empr)
            ->get();

        // 2. Ejecutar SP WEB_CUADRE_CAJA_BANCO
        $f_inicio_sp = date('Y-m-d', strtotime($p_ini->FEC_INICIO));
        $f_fin_sp    = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        $res_sp = DB::select("SET NOCOUNT ON; EXEC WEB_CUADRE_CAJA_BANCO ?, ?, ?, ?, ?", [
            $f_inicio_sp,
            $f_fin_sp,
            '',
            $cod_empr,
            ''
        ]);
        
        $agrupado_sp = collect($res_sp)->groupBy(function($item) {
            $item_arr = (array)$item;
            return trim($item_arr['CUENTA_CONTABLE'] ?? ($item_arr['cuenta_contable'] ?? ''));
        })->map(function($items) {
            return (float) $items->sum(function($i) {
                $i_arr = (array)$i;
                $saldo = (float) ($i_arr['CAN_SALDO'] ?? ($i_arr['can_saldo'] ?? 0));
                $moneda = $i_arr['COD_CATEGORIA_MONEDA'] ?? ($i_arr['cod_categoria_moneda'] ?? '');
                
                if($moneda == 'MON0000000000002') {
                    $tc = (float) ($i_arr['CAN_TIPO_CAMBIO'] ?? ($i_arr['can_tipo_cambio'] ?? 1));
                    $saldo = $saldo * $tc;
                }
                return $saldo;
            });
        });

        // 3. Agrupación jerárquica
        $saldo_func = function($item) { 
            return (float) ($item->CAN_DEBE_MN - $item->CAN_HABER_MN); 
        };

        return $datos_view->groupBy('nivel1')->map(function ($n1) use ($saldo_func, $agrupado_sp) {
            
            $grupos = $n1->groupBy('nivel2')->map(function ($n2) use ($saldo_func, $agrupado_sp) {
                
                $subgrupos = $n2->groupBy('nivel3')->map(function ($n3) use ($saldo_func, $agrupado_sp) {
                    
                    $empresas = $n3->groupBy('NOMBRE_CUENTA_CONTABLE')->map(function ($emp) use ($saldo_func, $agrupado_sp) {
                        $first = $emp->first();
                        $cod_cuenta = trim($first->COD_CUENTA_CONTABLE ?? '');
                        $saldo_gestion = $agrupado_sp->get($cod_cuenta, 0);

                        return [
                            'saldo' => (float) $emp->sum($saldo_func),
                            'saldo_gestion' => $saldo_gestion,
                            'cod_cuenta' => $cod_cuenta,
                        ];
                    });

                    return [
                        'total'    => (float) $n3->sum($saldo_func),
                        'saldo_sp' => (float) $empresas->sum('saldo_gestion'),
                        'empresas' => $empresas
                    ];
                });

                return [
                    'total'     => (float) $n2->sum($saldo_func),
                    'saldo_sp'  => (float) $subgrupos->sum('saldo_sp'),
                    'subgrupos' => $subgrupos
                ];
            });

            return [
                'total'    => (float) $n1->sum($saldo_func),
                'saldo_sp' => (float) $grupos->sum('saldo_sp'),
                'grupos'   => $grupos
            ];
        });
    }

    public function actionExcelValidarBancosCajas(Request $request, $idopcion)
    {
        DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        $agrupado = $this->get_data_reconciliacion($request);
        $empresa  = Session::get('empresas_meta')->NOM_EMPR;
        $titulo   = 'Validacion_Bancos_Cajas_' . date('Ymd_His');

        \Maatwebsite\Excel\Facades\Excel::create($titulo, function ($excel) use ($agrupado, $empresa) {
            $excel->sheet('Validación', function ($sheet) use ($agrupado, $empresa) {
                
                $sheet->mergeCells('A1:D1');
                $sheet->setCellValue('A1', 'VALIDACIÓN BANCOS CAJAS - ' . $empresa);
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

                $row = 3;
                $sheet->setCellValue('A'.$row, 'CONCEPTO');
                $sheet->setCellValue('B'.$row, 'SALDO CONTABLE');
                $sheet->setCellValue('C'.$row, 'SALDO GESTIÓN');
                $sheet->setCellValue('D'.$row, 'DIFERENCIA');
                $sheet->getStyle('A'.$row.':D'.$row)->getFont()->setBold(true);
                $sheet->getStyle('A'.$row.':D'.$row)->getFill()->setFillType(\PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('EFEFEF');
                
                $row++;

                foreach ($agrupado as $nivel1 => $data1) {
                    $sheet->setCellValue('A'.$row, $nivel1);
                    $sheet->setCellValue('B'.$row, $data1['total']);
                    $sheet->setCellValue('C'.$row, $data1['saldo_sp']);
                    $sheet->setCellValue('D'.$row, $data1['total'] - $data1['saldo_sp']);
                    $sheet->getStyle('A'.$row.':D'.$row)->getFont()->setBold(true);
                    $row++;

                    foreach ($data1['grupos'] as $nivel2 => $data2) {
                        $sheet->setCellValue('A'.$row, '  '.$nivel2);
                        $sheet->setCellValue('B'.$row, $data2['total']);
                        $sheet->setCellValue('C'.$row, $data2['saldo_sp']);
                        $sheet->setCellValue('D'.$row, $data2['total'] - $data2['saldo_sp']);
                        $row++;

                        foreach ($data2['subgrupos'] as $nivel3 => $data3) {
                            $sheet->setCellValue('A'.$row, '    '.$nivel3);
                            $sheet->setCellValue('B'.$row, $data3['total']);
                            $sheet->setCellValue('C'.$row, $data3['saldo_sp']);
                            $sheet->setCellValue('D'.$row, $data3['total'] - $data3['saldo_sp']);
                            $row++;

                            foreach ($data3['empresas'] as $empresa_name => $data_emp) {
                                $sheet->setCellValue('A'.$row, '      ['.$data_emp['cod_cuenta'].'] '.$empresa_name);
                                $sheet->setCellValue('B'.$row, $data_emp['saldo']);
                                $sheet->setCellValue('C'.$row, $data_emp['saldo_gestion']);
                                $sheet->setCellValue('D'.$row, $data_emp['saldo'] - $data_emp['saldo_gestion']);
                                $row++;
                            }
                        }
                    }
                }

                $sheet->getStyle('B4:D'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getColumnDimension('A')->setAutoSize(true);
                $sheet->getColumnDimension('B')->setAutoSize(true);
                $sheet->getColumnDimension('C')->setAutoSize(true);
                $sheet->getColumnDimension('D')->setAutoSize(true);

            });
        })->download('xls');
    }

    public function actionExcelDetalladoBancosCajas(\Illuminate\Http\Request $request, $idopcion)
    {
        DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        ini_set('memory_limit', '1024M');
        set_time_limit(0);
        if (ob_get_length()) ob_clean();

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin = date('Ymd', strtotime($p_fin->FEC_FIN));

        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // 1. Obtener todos los registros de la vista (mismos filtros que get_data_reconciliacion)
        $datos_view = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', $anio)
            ->where('empresa_id', $cod_empr)
            ->get();

        // Extraer códigos de asiento únicos de los resultados
        $codigos_asientos = $datos_view->pluck('COD_ASIENTO')->unique()->filter()->values()->toArray();


        // 2. Consulta detallada solicitada (Chunked to avoid SQL Server 2100 parameter limit)
        $detalles_arr = [];
        if(count($codigos_asientos) > 0) {
            $chunks = array_chunk($codigos_asientos, 1000);
            foreach($chunks as $chunk) {
                $res = DB::table(DB::raw('WEB.asientos as ASI WITH (NOLOCK)'))
                    ->join(DB::raw('WEB.asientomovimientos as ASIM WITH (NOLOCK)'), 'ASI.COD_ASIENTO', '=', 'ASIM.COD_ASIENTO')
                    ->select(
                        'ASI.COD_ASIENTO',
                        'ASI.TXT_CATEGORIA_TIPO_DOCUMENTO',
                        'ASI.TXT_EMPR_CLI',
                        'ASI.TXT_CATEGORIA_TIPO_ASIENTO',
                        'ASI.FEC_ASIENTO',
                        'ASI.TXT_CATEGORIA_MONEDA',
                        'ASI.TXT_REFERENCIA',
                        'ASI.CAN_TOTAL_DEBE',
                        'ASI.CAN_TOTAL_HABER',
                        'ASIM.TXT_CUENTA_CONTABLE',
                        DB::raw('ASIM.TXT_GLOSA as NOMBRE_CUENTA'),
                        'ASIM.CAN_DEBE_MN',
                        'ASIM.CAN_HABER_MN'
                    )
                    ->where('ASI.COD_ESTADO', 1)
                    ->where('ASIM.COD_ESTADO', 1)
                    ->whereIn('ASI.COD_ASIENTO', $chunk)
                    ->orderBy('ASI.COD_ASIENTO')
                    ->get();
                foreach($res as $r) {
                    $detalles_arr[] = $r;
                }
            }
        }
        $detalles = collect($detalles_arr);

        // 3. Ejecutar SP WEB_CUADRE_CAJA_BANCO para cruzar con COD_OPERACION
        $f_inicio_sp = date('Y-m-d', strtotime($p_ini->FEC_INICIO));
        $f_fin_sp    = date('Y-m-d', strtotime($p_fin->FEC_FIN));
        $res_sp = DB::select("SET NOCOUNT ON; EXEC WEB_CUADRE_CAJA_BANCO ?, ?, ?, ?, ?", [
            $f_inicio_sp, $f_fin_sp, '', $cod_empr, ''
        ]);
        // Indexar SP por COD_OPERACION para búsqueda rápida
        $sp_por_operacion = [];
        foreach($res_sp as $sp_row) {
            $sp_arr = (array)$sp_row;
            $cod_op = trim($sp_arr['COD_OPERACION'] ?? ($sp_arr['cod_operacion'] ?? ''));
            if($cod_op != '') {
                $sp_por_operacion[$cod_op] = $sp_arr;
            }
        }

        $empresa  = Session::get('empresas_meta')->NOM_EMPR;
        $titulo   = 'Excel_Detallado_Bancos_Cajas_' . date('Ymd_His');

        // Convertir resultados a formato horizontal dinámico
        $agrupado_asientos = $detalles->groupBy('COD_ASIENTO');
        $max_movimientos = 0;
        foreach($agrupado_asientos as $cod => $movs) {
            if(count($movs) > $max_movimientos) $max_movimientos = count($movs);
        }
        // Limitar columnas dinámicas (máximo 10 movimientos por asiento)
        if($max_movimientos > 10) $max_movimientos = 10;

        $data_export = [];
        // Crear cabecera dinámica
        $cabecera = [
            'COD_ASIENTO', 'TIPO DOCUMENTO', 'EMPRESA/CLIENTE', 'TIPO ASIENTO', 
            'FEC_ASIENTO', 'MONEDA', 'REFERENCIA', 'TOTAL DEBE', 'TOTAL HABER',
            'FLUJO_CAJA', 'ITEM_MOVIMIENTO', 'BANCO'
        ];
        for($i = 1; $i <= $max_movimientos; $i++) {
            $cabecera[] = 'CUENTA';
            $cabecera[] = 'NOMBRE';
            $cabecera[] = 'DEBE';
            $cabecera[] = 'HABER';
        }
        $data_export[] = $cabecera;

        foreach ($agrupado_asientos as $cod_asiento => $movimientos) {
            $first = $movimientos->first();
            $referencia = trim($first->TXT_REFERENCIA ?? '');
            $sp_match = $sp_por_operacion[$referencia] ?? null;
            $flujo_caja = $sp_match ? ($sp_match['FLUJO_CAJA'] ?? ($sp_match['flujo_caja'] ?? '')) : '';
            $item_mov   = $sp_match ? ($sp_match['ITEM_MOVIMIENTO'] ?? ($sp_match['item_movimiento'] ?? '')) : '';
            $txt_banco  = $sp_match ? ($sp_match['TXT_BANCO'] ?? ($sp_match['txt_banco'] ?? '')) : '';

            $fila = [
                $first->COD_ASIENTO,
                $first->TXT_CATEGORIA_TIPO_DOCUMENTO,
                $first->TXT_EMPR_CLI,
                $first->TXT_CATEGORIA_TIPO_ASIENTO,
                date('d/m/Y', strtotime($first->FEC_ASIENTO)),
                $first->TXT_CATEGORIA_MONEDA,
                $referencia,
                (float)$first->CAN_TOTAL_DEBE,
                (float)$first->CAN_TOTAL_HABER,
                $flujo_caja,
                $item_mov,
                $txt_banco
            ];
            
            $cont = 0;
            foreach($movimientos as $m) {
                if($cont >= $max_movimientos) break;
                $fila[] = $m->TXT_CUENTA_CONTABLE;
                $fila[] = $m->NOMBRE_CUENTA;
                $fila[] = (float)$m->CAN_DEBE_MN;
                $fila[] = (float)$m->CAN_HABER_MN;
                $cont++;
            }
            
            // Rellenar con vacíos si este asiento tiene menos movimientos que el máximo
            $faltantes = ($max_movimientos - $cont) * 4;
            for($j = 0; $j < $faltantes; $j++) {
                $fila[] = '';
            }

            $data_export[] = $fila;
        }


        //DD($data_export);
        \Maatwebsite\Excel\Facades\Excel::create($titulo, function ($excel) use ($data_export, $empresa, $max_movimientos) {
            $excel->sheet('Detalle Horizontal', function ($sheet) use ($data_export, $empresa, $max_movimientos) {
                
                $sheet->fromArray($data_export, null, 'A1', false, false);
                $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFont()->setBold(true);
                $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFill()->setFillType(\PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('EFEFEF');

                $lastrow = count($data_export);
                $sheet->freezePane('L2'); 

                $sheet->setWidth(array_fill_keys(
                    range('A', $sheet->getHighestColumn()), 18
                ));

                // Colores alternados para cada grupo de 4 columnas (CUENTA, NOMBRE, DEBE, HABER)
                $colores = ['DCE6F1', 'E2EFDA']; // Azul claro, Verde claro
                $col_inicio = 12; // Columna M = índice 12 (0-based)
                for($g = 0; $g < $max_movimientos; $g++) {
                    $color = $colores[$g % 2];
                    $col_from = $col_inicio + ($g * 4);
                    // Convertir índice a letra de columna
                    $letra_from = \PHPExcel_Cell::stringFromColumnIndex($col_from);
                    $letra_to   = \PHPExcel_Cell::stringFromColumnIndex($col_from + 3);
                    $rango = $letra_from.'1:'.$letra_to.$lastrow;
                    $sheet->getStyle($rango)->getFill()->setFillType(\PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB($color);
                }
            });
        })->export('xls');
    }

    public function actionAjaxModalListaAsientosBancosCajas(Request $request)
    {
        DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
        $nivel1      = $request['nivel1'];
        $nivel2      = $request['nivel2'];
        $nivel3      = $request['nivel3'];
        $nom_empresa = $request['nom_empresa'];
        $cod_cuenta  = $request['cod_cuenta'];
        $anio        = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id    = $request['periodo_fin_id'];
        $cod_empr    = Session::get('empresas_meta')->COD_EMPR;

        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin    = date('Ymd', strtotime($p_fin->FEC_FIN));

        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // 1. Obtener IDs únicos de asientos para este grupo
        $asientos_ids = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos)
            ->where('nivel1', $nivel1)
            ->where('nivel2', $nivel2)
            ->where('nivel3', $nivel3)
            ->where('COD_CUENTA_CONTABLE', $cod_cuenta)
            ->where('anio', $anio)
            ->distinct()
            ->pluck('COD_ASIENTO')
            ->toArray();

        // 2. Obtener cabeceras de asientos
        $lista_asientos = DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
            ->whereIn('COD_ASIENTO', $asientos_ids)
            ->get();

        return View::make('cajaybanco.modal.mlistaasientos', [
            'lista_asientos' => $lista_asientos,
            'nom_empresa'    => $nom_empresa,
            'idopcion'       => $request['idopcion']
        ]);
    }

    public function actionAjaxListaAsientosBancosCajas(Request $request)
    {
        DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
        $nivel1      = $request['nivel1'];
        $nivel2      = $request['nivel2'];
        $nivel3      = $request['nivel3'];
        $nom_empresa = $request['nom_empresa'];
        $cod_cuenta  = $request['cod_cuenta'];
        $anio        = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id    = $request['periodo_fin_id'];
        $cod_empr    = Session::get('empresas_meta')->COD_EMPR;

        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin    = date('Ymd', strtotime($p_fin->FEC_FIN));

        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // 1. Obtener IDs únicos de asientos para este grupo
        $asientos_ids = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos)
            ->where('nivel1', $nivel1)
            ->where('nivel2', $nivel2)
            ->where('nivel3', $nivel3)
            ->where('COD_CUENTA_CONTABLE', $cod_cuenta)
            ->where('anio', $anio)
            ->distinct()
            ->pluck('COD_ASIENTO')
            ->toArray();

        // 2. Obtener cabeceras de asientos (CONTABLE)
        $lista_asientos = DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
            ->whereIn('COD_ASIENTO', $asientos_ids)
            ->get();

        // 3. Obtener TODOS los datos de Gestión (SP) para el periodo/empresa
        $res_sp_raw = DB::select("SET NOCOUNT ON; EXEC WEB_CUADRE_CAJA_BANCO ?, ?, ?, ?, ?", [
            date('Y-m-d', strtotime($p_ini->FEC_INICIO)),
            date('Y-m-d', strtotime($p_fin->FEC_FIN)),
            '', // Traer todo según instrucción del usuario
            $cod_empr,
            ''
        ]);

        // Transformar moneda y filtrar en PHP por la cuenta seleccionada
        $res_sp = collect($res_sp_raw)->map(function($item) {
            $item_arr = (array)$item;
            $saldo = (float) ($item_arr['CAN_SALDO'] ?? ($item_arr['can_saldo'] ?? 0));
            $moneda = $item_arr['COD_CATEGORIA_MONEDA'] ?? ($item_arr['cod_categoria_moneda'] ?? '');
            
            if($moneda == 'MON0000000000002') {
                $tc = (float) ($item_arr['CAN_TIPO_CAMBIO'] ?? ($item_arr['can_tipo_cambio'] ?? 1));
                $saldo = $saldo * $tc;
            }

            if(is_object($item)) {
                $item->CAN_SALDO = $saldo;
                $item->can_saldo = $saldo;
            } else {
                $item['CAN_SALDO'] = $saldo;
                $item['can_saldo'] = $saldo;
            }
            return $item;
        })->filter(function($item) use ($cod_cuenta) {
            $item_arr = (array)$item;
            $cta = trim($item_arr['CUENTA_CONTABLE'] ?? ($item_arr['cuenta_contable'] ?? ''));
            return $cta == trim($cod_cuenta);
        });

        // 4. Lógica de cruce (Full Join por Referencia + Serie + Número)
        $contable = collect($lista_asientos)->map(function($item) {
            $item_arr = (array)$item;
            $serie = trim($item_arr['NRO_SERIE_REF'] ?? '');
            $doc   = trim($item_arr['NRO_DOC_REF'] ?? '');
            $ref   = trim($item_arr['TXT_REFERENCIA'] ?? '');
            $item->key_cruce = $ref . '|' . $serie . '|' . $doc;
            return $item;
        });

        $gestion = collect($res_sp)->map(function($item) {
            $item_arr = (array)$item;
            $serie = trim($item_arr['SERIE_ASOC'] ?? '');
            $doc   = trim($item_arr['DOC_ASOC'] ?? '');
            $ref   = trim($item_arr['COD_OPERACION'] ?? '');
            $item->key_cruce = $ref . '|' . $serie . '|' . $doc;
            return $item;
        });

        $keys_todas = $contable->pluck('key_cruce')->merge($gestion->pluck('key_cruce'))->unique();

        $conciliacion = $keys_todas->map(function($key) use ($contable, $gestion) {
            return [
                'contable' => $contable->where('key_cruce', $key)->first(),
                'gestion'  => $gestion->where('key_cruce', $key)->first()
            ];
        });

        return View::make('cajaybanco.ajax.alistasientos', [
            'conciliacion' => $conciliacion,
            'nom_empresa'  => $nom_empresa,
            'v_contable'   => $request['v_contable'],
            'v_gestion'    => $request['v_gestion'],
            'idopcion'     => $request['idopcion']
        ]);
    }

    public function actionAjaxModalDetalleAsientoBancosCajas(Request $request)
    {
        DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
        $cod_asiento = $request['cod_asiento'];



        $asiento = DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
            ->where('COD_ASIENTO', $cod_asiento)
            ->first();

        if (!$asiento) {
            return "Asiento no encontrado (ID: $cod_asiento)";
        }

        //dd($cod_asiento);    
        $detalle =      DB::table(DB::raw('WEB.asientomovimientos as T WITH (NOLOCK)'))
                        ->where('COD_ASIENTO', $cod_asiento)
                        ->where('COD_ESTADO', 1)
                        ->orderBy('NRO_LINEA', 'asc')
                        ->get();

        return View::make('cajaybanco.modal.mdetalleasiento', [
            'asiento' => $asiento,
            'detalle' => $detalle
        ]);
    }

    public function actionListaAsientosBancosCajas(Request $request)
    {
        DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
        $nivel1      = $request->get('nivel1', '');
        $nivel2      = $request->get('nivel2', '');
        $nivel3      = $request->get('nivel3', '');
        $nom_empresa = $request->get('nom_empresa', '');
        $anio        = $request->get('anio', '');
        $periodo_inicio_id = $request->get('periodo_inicio_id', '');
        $periodo_fin_id    = $request->get('periodo_fin_id', '');
        $idopcion    = $request->get('idopcion', '');
        $cod_empr    = Session::get('empresas_meta')->COD_EMPR;

        if(empty($periodo_inicio_id) || empty($periodo_fin_id)){
            return "Faltan parámetros de periodos para generar la lista.";
        }

        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        if (!$p_ini || !$p_fin) {
            return "Periodos no encontrados.";
        }

        $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin    = date('Ymd', strtotime($p_fin->FEC_FIN));

        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // 1. Obtener IDs únicos de asientos para este grupo
        $asientos_ids = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos)
            ->where('nivel1', $nivel1)
            ->where('nivel2', $nivel2)
            ->where('nivel3', $nivel3)
            ->where('nom_empresa', $nom_empresa)
            ->where('anio', $anio)
            ->distinct()
            ->pluck('COD_ASIENTO')
            ->toArray();

        // 2. Obtener cabeceras de asientos
        $lista_asientos = DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
            ->whereIn('COD_ASIENTO', $asientos_ids)
            ->get();

        View::share('titulo', 'Listado de Asientos');

        return View::make('cajaybanco.listadoasientosview', [
            'lista_asientos' => $lista_asientos,
            'nom_empresa'    => $nom_empresa,
            'idopcion'       => $idopcion
        ]);
    }

    public function actionListarCuadreCajaBanco($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/

        View::share('titulo','Cuadre Caja Banco');

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        
        $combo_periodo = CONPeriodo::where('COD_ANIO', '>=', 2026)
                                   ->where('COD_EMPR', '=', $empresa_id)
                                   ->orderBy('COD_ANIO', 'desc')
                                   ->orderBy('COD_MES', 'desc')
                                   ->pluck('TXT_NOMBRE', 'COD_PERIODO')
                                   ->all();

        return View::make('cajaybanco/cuadrecajebanco',
                         [
                            'idopcion'      => $idopcion,
                            'combo_periodo' => $combo_periodo,
                         ]);
    }

    public function actionAjaxComboCajaBancoPeriodo(Request $request)
    {
        try {
            $periodo_id = $request['periodo_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
            
            if (!$periodo) {
                return "Periodo no encontrado.";
            }

            // Formatear fechas a YYYYMMDD
            $fec_inicio = date('Ymd', strtotime($periodo->FEC_INICIO));
            $fec_fin = date('Ymd', strtotime($periodo->FEC_FIN));

            $fec_inicio = date('Ymd', strtotime($periodo->FEC_INICIO));
            $fec_fin = date('Ymd', strtotime($periodo->FEC_FIN));

            $cajabanco = DB::table('TES.CAJA_BANCO as CB')
                        ->leftJoin('WEB.cuentacontables as CC', 'CC.id', '=', 'CB.TXT_TIPO_REFERENCIA')
                        ->whereIn('CB.COD_CAJA_BANCO', function($query) use ($empresa_id, $fec_inicio, $fec_fin) {
                            $query->select('COD_CAJA_BANCO')
                                  ->from('TTCC')
                                  ->where('COD_EMPR', '=', $empresa_id)
                                  ->whereBetween('FEC_MOVIMIENTO_CAJABANCO', [$fec_inicio, $fec_fin]);
                        })
                        ->select('CB.COD_CAJA_BANCO', DB::raw("CB.TXT_BANCO + '//' + CB.TXT_CAJA_BANCO + '//' + COALESCE(NULLIF(RTRIM(CC.nro_cuenta), ''), RTRIM(CB.TXT_REFERENCIA)) as TXT_BANCO"))
                        ->pluck('TXT_BANCO', 'COD_CAJA_BANCO')
                        ->all();

            return View::make('general/combo/cajabancotitulo',
                             [
                                'combo_cajabanco' => $cajabanco,
                                'ajax'            => true,
                             ]);
        } catch (\Exception $e) {
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionAjaxListaCuadreCajaBanco(Request $request)
    {
        try {
            DB::statement("SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED");
            $periodo_id        = $request['periodo_id'];
            $caja_banco_id     = $request['caja_banco_id'];
            $idopcion          = $request['idopcion'];
            $filtro_estado     = $request['filtro_estado'] ?? 'todos'; // todos, pendientes, diferencia, cuadrados, sin_modelo
            $empresa_id        = Session::get('empresas_meta')->COD_EMPR;

            $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
            if (!$periodo) {
                return "Periodo no encontrado.";
            }

            $fec_ini = date('Ymd', strtotime($periodo->FEC_INICIO));
            $fec_fin = date('Ymd', strtotime($periodo->FEC_FIN));

            // Obtener la referencia (cuenta contable) de la caja/banco seleccionada
            // Nota: Para tarjetas de crédito (Visa), la cuenta real es 469906 / 469907 apuntada por TXT_TIPO_REFERENCIA
            $banco = DB::table('TES.CAJA_BANCO as CB')
                        ->leftJoin('WEB.cuentacontables as CC', 'CC.id', '=', 'CB.TXT_TIPO_REFERENCIA')
                        ->where('CB.COD_CAJA_BANCO', '=', $caja_banco_id)
                        ->select('CB.*', DB::raw("COALESCE(NULLIF(RTRIM(CC.nro_cuenta), ''), RTRIM(CB.TXT_REFERENCIA)) as CUENTA_RESUELTA"))
                        ->first();
            $cuenta_banco = $banco ? trim($banco->CUENTA_RESUELTA) : '';

            // 1. Saldo Inicial Operativo (anterior a fec_ini)
            $saldo_ini_op = (float) DB::selectOne("
                SELECT ISNULL(SUM(CAN_DEBE_MN - CAN_HABER_MN), 0) as SALDO
                FROM TES.OPERACION_CAJA (NOLOCK)
                WHERE COD_EMPR = ? AND COD_CAJA_BANCO = ? AND FEC_MOVIMIENTO_CAJABANCO < ? AND COD_ESTADO = 1
                  AND COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
            ", [$empresa_id, $caja_banco_id, $fec_ini])->SALDO;

            // 2. Saldo Inicial Contable (anterior a fec_ini en la cuenta contable de la caja/banco)
            $saldo_ini_ct = 0.0;
            if (!empty($cuenta_banco)) {
                $saldo_ini_ct = (float) DB::selectOne("
                    SELECT ISNULL(SUM(AM.CAN_DEBE_MN - AM.CAN_HABER_MN), 0) as SALDO
                    FROM WEB.asientomovimientos AM (NOLOCK)
                    JOIN WEB.asientos A (NOLOCK) ON A.COD_ASIENTO = AM.COD_ASIENTO
                    WHERE A.COD_EMPR = ? AND RTRIM(AM.TXT_CUENTA_CONTABLE) = ? AND A.FEC_ASIENTO < ? AND A.COD_ESTADO = 1 AND AM.COD_ESTADO = 1
                ", [$empresa_id, $cuenta_banco, $fec_ini])->SALDO;
            }

            // 3. Operaciones del periodo 1:1 desde TES.OPERACION_CAJA cruzadas con asientos y modelos
            $operaciones = DB::select("
                SELECT 
                    OC.COD_OPERACION_CAJA,
                    OC.FEC_MOVIMIENTO_CAJABANCO,
                    OC.COD_CATEGORIA_OPERACION_CAJA,
                    OC.TXT_CATEGORIA_OPERACION_CAJA,
                    OC.NRO_VOUCHER,
                    OC.TXT_GLOSA,
                    OC.CAN_DEBE_MN as OP_INGRESO,
                    OC.CAN_HABER_MN as OP_EGRESO,
                    OC.CAN_TIPO_CAMBIO,
                    OC.COD_CATEGORIA_MONEDA,
                    OC.COD_ITEM_MOVIMIENTO,
                    OC.TXT_ITEM_MOVIMIENTO,
                    AST.COD_ASIENTO,
                    AST.NRO_ASIENTO,
                    AST.FEC_ASIENTO,
                    AST.CANT_ASIENTOS,
                    ISNULL(AM_BANCO.CT_DEBE, 0) as CT_DEBE,
                    ISNULL(AM_BANCO.CT_HABER, 0) as CT_HABER,
                    MR.COD_ASIENTO_MODELO as MODELO_DISPONIBLE,
                    MR.TXT_ASIENTO_MODELO as NOM_MODELO_DISPONIBLE
                FROM TES.OPERACION_CAJA OC (NOLOCK)
                LEFT JOIN (
                    SELECT 
                        A.TXT_REFERENCIA,
                        COUNT(*) as CANT_ASIENTOS,
                        MAX(A.COD_ASIENTO) as COD_ASIENTO,
                        MAX(A.NRO_ASIENTO) as NRO_ASIENTO,
                        MAX(A.FEC_ASIENTO) as FEC_ASIENTO
                    FROM WEB.asientos A (NOLOCK)
                    WHERE A.COD_ESTADO = 1 AND A.COD_EMPR = ?
                    GROUP BY A.TXT_REFERENCIA
                ) AST ON AST.TXT_REFERENCIA = OC.COD_OPERACION_CAJA
                LEFT JOIN (
                    SELECT 
                        A.TXT_REFERENCIA,
                        SUM(AM.CAN_DEBE_MN) as CT_DEBE,
                        SUM(AM.CAN_HABER_MN) as CT_HABER
                    FROM WEB.asientomovimientos AM (NOLOCK)
                    JOIN WEB.asientos A (NOLOCK) ON A.COD_ASIENTO = AM.COD_ASIENTO
                    WHERE RTRIM(AM.TXT_CUENTA_CONTABLE) = ? AND A.COD_ESTADO = 1 AND AM.COD_ESTADO = 1 AND A.COD_EMPR = ?
                    GROUP BY A.TXT_REFERENCIA
                ) AM_BANCO ON AM_BANCO.TXT_REFERENCIA = OC.COD_OPERACION_CAJA
                OUTER APPLY (
                    SELECT TOP 1 MR.COD_ASIENTO_MODELO, MR.TXT_ASIENTO_MODELO
                    FROM WEB.modeloregistros MR (NOLOCK)
                    WHERE MR.COD_ITEM = OC.COD_ITEM_MOVIMIENTO AND MR.COD_EMPRESA = OC.COD_EMPR AND MR.COD_ESTADO = 1
                ) MR
                WHERE OC.COD_EMPR = ? 
                  AND OC.COD_CAJA_BANCO = ? 
                  AND OC.FEC_MOVIMIENTO_CAJABANCO BETWEEN ? AND ? 
                  AND OC.COD_ESTADO = 1
                  AND OC.COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
                ORDER BY OC.FEC_MOVIMIENTO_CAJABANCO, OC.COD_OPERACION_CAJA
            ", [$empresa_id, $cuenta_banco, $empresa_id, $empresa_id, $caja_banco_id, $fec_ini, $fec_fin]);

            $tot_ingreso_op   = 0.0;
            $tot_egreso_op    = 0.0;
            $tot_debe_ct      = 0.0;
            $tot_haber_ct     = 0.0;
            $cant_con_asiento = 0;
            $cant_sin_asiento = 0;
            $cant_diferencia  = 0;
            $cant_sin_modelo  = 0;

            foreach ($operaciones as &$op) {
                $ing_op = (float) $op->OP_INGRESO;
                $egr_op = (float) $op->OP_EGRESO;
                $deb_ct = (float) $op->CT_DEBE;
                $hab_ct = (float) $op->CT_HABER;

                $tot_ingreso_op += $ing_op;
                $tot_egreso_op  += $egr_op;
                $tot_debe_ct    += $deb_ct;
                $tot_haber_ct   += $hab_ct;

                $has_asiento = !empty($op->COD_ASIENTO);
                $dif = 0.0;

                if ($op->COD_CATEGORIA_OPERACION_CAJA == 'OPC0000000000001') { // INGRESO
                    $dif = $ing_op - $deb_ct;
                } else { // EGRESO
                    $dif = $egr_op - $hab_ct;
                }
                $op->DIFERENCIA = $dif;

                if ($has_asiento) {
                    $cant_con_asiento++;
                    if (abs($dif) > 0.01) {
                        $op->ESTADO_VALIDACION = 'DIFERENCIA';
                        $cant_diferencia++;
                    } else {
                        $op->ESTADO_VALIDACION = 'CUADRADO';
                    }
                } else {
                    $cant_sin_asiento++;
                    if (!empty($op->MODELO_DISPONIBLE)) {
                        $op->ESTADO_VALIDACION = 'SIN_ASIENTO_CON_MODELO';
                    } else {
                        $op->ESTADO_VALIDACION = 'SIN_ASIENTO_SIN_MODELO';
                        $cant_sin_modelo++;
                    }
                }
            }
            unset($op);

            $saldo_fin_op  = $saldo_ini_op + $tot_ingreso_op - $tot_egreso_op;
            $saldo_fin_ct  = $saldo_ini_ct + $tot_debe_ct - $tot_haber_ct;
            $dif_saldo_fin = $saldo_fin_op - $saldo_fin_ct;

            return View::make('cajaybanco/ajax/alistacuadrecajebanco', [
                'operaciones'      => $operaciones,
                'banco'            => $banco,
                'cuenta_banco'     => $cuenta_banco,
                'periodo'          => $periodo,
                'periodo_id'       => $periodo_id,
                'caja_banco_id'    => $caja_banco_id,
                'saldo_ini_op'     => $saldo_ini_op,
                'saldo_ini_ct'     => $saldo_ini_ct,
                'tot_ingreso_op'   => $tot_ingreso_op,
                'tot_egreso_op'    => $tot_egreso_op,
                'tot_debe_ct'      => $tot_debe_ct,
                'tot_haber_ct'     => $tot_haber_ct,
                'saldo_fin_op'     => $saldo_fin_op,
                'saldo_fin_ct'     => $saldo_fin_ct,
                'dif_saldo_fin'    => $dif_saldo_fin,
                'cant_total'       => count($operaciones),
                'cant_con_asiento' => $cant_con_asiento,
                'cant_sin_asiento' => $cant_sin_asiento,
                'cant_diferencia'  => $cant_diferencia,
                'cant_sin_modelo'  => $cant_sin_modelo,
                'idopcion'         => $idopcion,
                'ajax'             => true,
            ]);

        } catch (\Exception $e) {
            \Log::error("Error en lista cuadre caja: " . $e->getMessage());
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionAjaxGenerarAsientoCuadreCajaBanco(Request $request)
    {
        try {
            $cod_operacion = $request['cod_operacion'];
            $periodo_id    = $request['periodo_id'];
            $empresa_id    = Session::get('empresas_meta')->COD_EMPR;

            $periodo = CONPeriodo::where('COD_PERIODO', $periodo_id)->first();
            if (!$periodo) {
                return response()->json(['status' => 'error', 'mensaje' => 'Periodo no válido']);
            }

            $cod_anio = $periodo->COD_ANIO;
            $cod_mes  = str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT);

            // Ejecutar el procedimiento optimizado en modo individual
            DB::select("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO] 
                @COD_EMPR = ?, 
                @COD_ANIO = ?, 
                @COD_MES = ?, 
                @MODULO = 'GENERAL', 
                @COD_OPERACION = ?", 
                [$empresa_id, $cod_anio, $cod_mes, $cod_operacion]
            );

            // Verificar si el asiento existe en WEB.asientos
            $asiento = DB::table('WEB.asientos')
                ->where('TXT_REFERENCIA', $cod_operacion)
                ->where('COD_ESTADO', 1)
                ->first();

            if ($asiento) {
                return response()->json([
                    'status'      => 'success', 
                    'mensaje'     => 'Asiento generado correctamente: ' . $asiento->COD_ASIENTO . ' (Nro: ' . $asiento->NRO_ASIENTO . ')',
                    'cod_asiento' => $asiento->COD_ASIENTO
                ]);
            } else {
                return response()->json([
                    'status'  => 'warning', 
                    'mensaje' => 'El procedimiento finalizó pero no se generó asiento. Verifique si la operación tiene flujo/item configurado en Asiento Modelo.'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'mensaje' => 'Error al generar asiento: ' . $e->getMessage()]);
        }
    }

    public function actionAjaxGenerarAsientosPendientesLote(Request $request)
    {
        try {
            set_time_limit(0);
            ini_set("memory_limit", -1);
            $periodo_id = $request['periodo_id'];
            $caja_banco_id = $request['caja_banco_id'] ?? '';
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            $periodo = CONPeriodo::where('COD_PERIODO', $periodo_id)->first();
            if (!$periodo) {
                return response()->json(['status' => 'error', 'mensaje' => 'Periodo no válido']);
            }

            $cod_anio = $periodo->COD_ANIO;
            $cod_mes  = str_pad($periodo->COD_MES, 2, '0', STR_PAD_LEFT);

            // Ejecutar el procedimiento optimizado para todo el mes en modo GENERAL
            DB::select("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO] 
                @COD_EMPR = ?, 
                @COD_ANIO = ?, 
                @COD_MES = ?, 
                @MODULO = 'GENERAL'", 
                [$empresa_id, $cod_anio, $cod_mes]
            );

            return response()->json([
                'status'  => 'success', 
                'mensaje' => 'Proceso de generación masiva ejecutado exitosamente para el periodo ' . $periodo->TXT_NOMBRE
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'mensaje' => 'Error al procesar lote: ' . $e->getMessage()]);
        }
    }

    public function actionAjaxGuardarCambioCuenta(Request $request)
    {
        try {
            \Log::info("Datos recibidos en actionAjaxGuardarCambioCuenta: " . json_encode($request->all()));
            
            $cod_movimiento = $request['cod_movimiento'];
            $cuenta_id      = $request['cuenta_id'];
            $usuario_meta   = Session::get('usuario_meta');
            $usuario_id     = $usuario_meta ? $usuario_meta->id : null;

            // Obtener datos de la cuenta nueva
            $cuenta = DB::table('WEB.cuentacontables')
                        ->where('id', '=', $cuenta_id)
                        ->first();

            if (!$cuenta) {
                return "Error: Cuenta no encontrada.";
            }

            // Actualizar asientomovimientos
            DB::table('asientomovimientos')
                ->where('COD_ASIENTO_MOVIMIENTO', '=', $cod_movimiento)
                ->update([
                    'COD_CUENTA_CONTABLE'   => $cuenta->id,
                    'TXT_CUENTA_CONTABLE'   => $cuenta->nro_cuenta,
                    'TXT_GLOSA'             => $cuenta->nombre,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id
                ]);

            return "Cuenta actualizada correctamente a: " . $cuenta->nro_cuenta . " (" . $cuenta->nombre . ")";

        } catch (\Exception $e) {
            \Log::error("Error en cuadre de caja guardado: " . $e->getMessage());
            return "Error al actualizar (Ver logs): " . $e->getMessage();
        }
    }

    public function actionAjaxModalDetalleAsiento(Request $request)
    {
        try {
            $cod_asiento = $request['cod_asiento'];
            $cuenta_banco_sel = $request['cuenta_banco'];
            $periodo_id = $request['periodo_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            // Obtener el año del periodo
            $periodo = CONPeriodo::where('COD_PERIODO', $periodo_id)->first();
            $anio = $periodo ? $periodo->COD_ANIO : date('Y');

            $asiento = DB::table('asientos')->where('COD_ASIENTO', $cod_asiento)->first();
            $lista_movimientos = DB::table('asientomovimientos as AM')
                                ->leftJoin('WEB.cuentacontables as CC', function($join) use ($anio, $empresa_id) {
                                    $join->on('AM.COD_CUENTA_CONTABLE', '=', 'CC.id')
                                         ->where('CC.anio', '=', $anio)
                                         ->where('CC.empresa_id', '=', $empresa_id);
                                })
                                ->where('AM.COD_ASIENTO', $cod_asiento)
                                ->select('AM.*', 'CC.nro_cuenta as NRO_CUENTA_ORIGINAL')
                                ->orderBy('AM.COD_ASIENTO_MOVIMIENTO', 'asc')
                                ->get();

            // Combo de cuentas (000000 y la del banco)
            $combo_cuentas = DB::table('WEB.cuentacontables')
                               ->where('anio', '=', $anio)
                               ->where('empresa_id', '=', $empresa_id)
                               ->whereIn('nro_cuenta', ['000000', $cuenta_banco_sel])
                               ->select('id', DB::raw("nro_cuenta + ' - ' + nombre as txt_nombre"))
                               ->pluck('txt_nombre', 'id')
                               ->all();

            return View::make('cajaybanco/modal/mdetalleasiento',
                             [
                                'asiento'           => $asiento,
                                'lista_movimientos' => $lista_movimientos,
                                'combo_cuentas'     => $combo_cuentas,
                                'ajax'              => true,
                             ]);

        } catch (\Exception $e) {
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionDetalleAsientoCuadre($idopcion, $cod_asiento)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/

        $asiento = DB::table('asientos')->where('COD_ASIENTO', $cod_asiento)->first();
        $lista_movimientos = DB::table('asientomovimientos')
                            ->where('COD_ASIENTO', $cod_asiento)
                            ->orderBy('COD_ASIENTO_MOVIMIENTO', 'asc')
                            ->get();

        return View::make('cajaybanco/detalleasiento',
                         [
                            'idopcion'          => $idopcion,
                            'asiento'           => $asiento,
                            'lista_movimientos' => $lista_movimientos,
                         ]);
    }
}

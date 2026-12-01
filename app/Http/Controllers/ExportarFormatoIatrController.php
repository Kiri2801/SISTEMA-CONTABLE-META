<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Maatwebsite\Excel\Facades\Excel;

use View;
use Session;
use Hashids;

class ExportarFormatoIatrController extends Controller
{
    //

    public function reporteFormatoIATR($idopcion){

        /******************* validar url **********************/
		/* $validarurl = $this->funciones->getUrl($idopcion,'Ver');
	    if($validarurl <> 'true'){return $validarurl;} */
	    /******************************************************/

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        View::share('titulo','Reporte Activos Fijos');

        
		$combo_anios = DB::table('WEB.depreciacionesactivosfijos')->select("anio")->distinct("anio")->orderByDesc("anio")->pluck("anio","anio");
	 
		return View::make('logistica/reporte/iatr',
						 [
							'combo_anios' 			=> $combo_anios
						 ]);

    }

    public function exportarFormatoIATR(Request $request)
	{
		set_time_limit(0);

        $funcion = $this;   
        $anio = $request["anio"];
        $empresa = Session::get('empresas_meta')->NOM_EMPR;
        $centro = 'CEN0000000000001';                               
        $formato = $request["formato"];
        $extension = $request["extension"];
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $ruc_empresa = Session::get('empresas_meta')->NRO_DOCUMENTO;

        // Configuraciones que se usan una sola vez
        setlocale(LC_TIME, "es_ES");
        $meses_esp = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Setiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        if ($formato == 'iatr' || $formato == 'iach' || $formato == 'control_depreciacion') {
            // OPTIMIZACIÓN: Una sola consulta con todas las depreciaciones calculadas


            //dd("hola");

            $activosfijos = DB::table('WEB.activosfijos as af')
                ->join('WEB.depreciacionesactivosfijos as d_actual', function($join) use ($anio, $empresa_id) {
                    $join->on('af.id', '=', 'd_actual.activo_fijo_id')   
                        ->where('d_actual.anio', '=', $anio)
                        ->where('af.cod_empresa', '=', $empresa_id);
                })
                ->join('WEB.categoriaactivofijo as cat', 'af.categoria_activo_fijo_id', '=', 'cat.id')
                ->leftJoin('CMP.DOCUMENTO_CTBLE as doc', 'af.cod_documento_ctble', '=', 'doc.COD_DOCUMENTO_CTBLE')
                ->leftJoin('STD.EMPRESA as emp', 'doc.COD_EMPR_EMISOR', '=', 'emp.COD_EMPR')
                //->where('af.id','=','ACTF000000004383')
                // SUBQUERIES para calcular depreciaciones de una vez
                ->leftJoin(DB::raw("(
                    SELECT 
                        activo_fijo_id,
                        SUM(CASE WHEN anio < {$anio} THEN monto ELSE 0 END) as dep_acum_anterior,
                        SUM(CASE WHEN anio <= {$anio} THEN monto ELSE 0 END) as dep_acum_total,
                        SUM(CASE WHEN anio = {$anio} THEN monto ELSE 0 END) as dep_anio_actual
                    FROM WEB.depreciacionesactivosfijos 
                    GROUP BY activo_fijo_id
                ) as dep_calc"), 'af.id', '=', 'dep_calc.activo_fijo_id')
                ->select([
                    'af.*', 
                    'cat.nombre as categoria', 
                    'cat.cuenta_activo', 
                    'd_actual.mes', 
                    'd_actual.anio', 
                    'd_actual.tasa_depreciacion', 
                    'd_actual.monto',
                    'doc.NRO_SERIE', 
                    'doc.NRO_DOC', 
                    'doc.FEC_EMISION', 
                    'doc.CAN_TOTAL', 
                    'emp.NRO_DOCUMENTO', 
                    'emp.NOM_EMPR',
                    // Depreciaciones calculadas
                    DB::raw('ISNULL(dep_calc.dep_acum_anterior, 0) as depreciacion_acumulada_anio_anterior'),
                    DB::raw('ISNULL(dep_calc.dep_acum_total, 0) as depreciacion_acumulada_total'),
                    DB::raw('ISNULL(dep_calc.dep_anio_actual, 0) as depreciacion_anio')
                ])
                ->get();
                
        } else {
            // Para otros formatos
            $activosfijos = DB::table('WEB.activosfijos as af')
                ->join('WEB.categoriaactivofijo as cat', 'af.categoria_activo_fijo_id', '=', 'cat.id')
                ->leftJoin('WEB.asientoscompraactivosfijos as asientos', function($join) use ($anio) {
                    $join->on('af.id', '=', 'asientos.COD_ACTIVO_FIJO')
                        ->where('asientos.FEC_ASIENTO', '>=', $anio.'-01-01')
                        ->where('asientos.FEC_ASIENTO', '<=', $anio.'-12-31');
                })                                              
                ->leftJoin('CMP.DOCUMENTO_CTBLE as doc', 'af.cod_documento_ctble', '=', 'doc.COD_DOCUMENTO_CTBLE')
                ->leftJoin('STD.EMPRESA as emp', 'doc.COD_EMPR_EMISOR', '=', 'emp.COD_EMPR')
                // SUBQUERY para calcular todas las depreciaciones
                ->leftJoin(DB::raw("(
                    SELECT 
                        activo_fijo_id,
                        SUM(CASE WHEN anio < {$anio} THEN monto ELSE 0 END) as dep_acum_anterior,
                        SUM(CASE WHEN anio <= {$anio} THEN monto ELSE 0 END) as dep_acum_total,
                        SUM(CASE WHEN anio = {$anio} THEN monto ELSE 0 END) as dep_anio_actual
                    FROM WEB.depreciacionesactivosfijos 
                    GROUP BY activo_fijo_id
                ) as dep_calc"), 'af.id', '=', 'dep_calc.activo_fijo_id')
                ->select([
                    'af.*', 
                    'cat.nombre as categoria', 
                    'cat.cuenta_activo', 
                    'cat.tasa_depreciacion', 
                    'doc.NRO_SERIE', 
                    'doc.NRO_DOC', 
                    'doc.FEC_EMISION', 
                    'doc.CAN_TOTAL', 
                    'emp.NRO_DOCUMENTO', 
                    'emp.NOM_EMPR', 
                    'asientos.*',
                    // Depreciaciones calculadas
                    DB::raw('ISNULL(dep_calc.dep_acum_anterior, 0) as depreciacion_acumulada_anio_anterior'),
                    DB::raw('ISNULL(dep_calc.dep_acum_total, 0) as depreciacion_acumulada_total'),
                    DB::raw('ISNULL(dep_calc.dep_anio_actual, 0) as depreciacion_anio')
                ])
                ->get();                             
        }

        $mes = 0;
        $catalogo = [];
        $i = 0;

        foreach ($activosfijos as $item) {
            // Ya no necesitamos hacer consultas adicionales, todo está calculado
            $depreciacion_acumulada_anio_anterior = $item->depreciacion_acumulada_anio_anterior ?? 0;
            $depreciacion_acumulada_total = $item->depreciacion_acumulada_total ?? 0;
            $depreciacion_anio = $item->depreciacion_anio ?? 0;
            
            // Determinar el índice según el formato
            $index = ($formato == 'iatr' || $formato == 'iach' || $formato == 'control_depreciacion') ? $item->id : $i;
            
            // Calcular campos comunes una sola vez
            $saldo_inicial = $item->saldo_inicio_depreciacion_acumulada > 0 ? 
                            $item->saldo_inicio_depreciacion_acumulada : 
                            $item->base_de_calculo;
            
            $fecha_adquisicion = $item->fecha_emision ?? '';
            $mes_adquisicion = $fecha_adquisicion ? date("n", strtotime($fecha_adquisicion)) : '';
            $fecha_inicio_depreciacion = date("d/m/Y", strtotime($item->fecha_inicio_depreciacion));
            
            // Calcular días una sola vez
            $dias = $this->funciones->dias_mes(date("m", strtotime($item->fecha_inicio_depreciacion))) - 
                    date("d", strtotime($item->fecha_inicio_depreciacion)) + 1;
            
            // Para formatos iatr/iach/control_depreciacion
            if ($formato == 'iatr' || $formato == 'iach' || $formato == 'control_depreciacion') {
                if ($item->mes > $mes) {
                    $mes = $item->mes;
                }
                
                // Si ya existe el activo, solo agregar el mes adicional
                if (!isset($catalogo[$index])) {
                    $catalogo[$index] = [
                        "fecha_registro" => $item->fecha_registro,
                        "cuenta_activo" => !empty($item->cuenta) ? $item->cuenta : $item->cuenta_activo,
                        "periodo" => $anio . '0000',
                        "item_ple" => $item->item_ple,
                        "tipo_activo" => $item->tipo_activo,
                        "placa" => $item->placa,
                        "saldo_inicial" => !empty($item->saldo_inicial) ? (float)$item->saldo_inicial : (float)$saldo_inicial,
                        "adquisicion" => !empty($item->adiciones) ? (float)$item->adiciones : (float)$item->CAN_TOTAL,
                        "baja_ejercicios_anteriores" => (float)($item->baja_ejercicios_anteriores ?? 0),
                        "bajas" => (float)($item->bajas ?? 0),
                        "valor_residual" => (float)($item->valor_residual ?? 0),
                        "nombre" => $item->nombre,
                        "factura" => !empty($item->factura) ? $item->factura : ($item->NRO_SERIE . "-" . $item->NRO_DOC),
                        "empresa" => $item->NOM_EMPR,
                        "ruc" => !empty($item->ruc) ? $item->ruc : $item->NRO_DOCUMENTO,
                        "modelo" => $item->modelo,
                        "marca" => $item->marca,
                        "numero_serie" => $item->numero_serie,
                        "centro_costo" => $item->centro_costo,
                        "proceso" => $item->proceso,
                        "categoria" => $item->categoria,
                        "fecha_adquisicion" => !empty($item->fecha_adquision) ? $item->fecha_adquision : $fecha_adquisicion,
                        "mes_adquisicion" => $mes_adquisicion,
                        "fecha_baja" => $item->fecha_baja,
                        "base_de_calculo" => (float)$item->base_de_calculo,
                        "fecha_inicio_depreciacion" => $fecha_inicio_depreciacion,
                        "tasa_depreciacion" => (float)$item->tasa_depreciacion,
                        "depreciacion_acumulada_anio_anterior" => (float)$item->saldo_inicio_depreciacion_acumulada_data,
                        "dias" => $dias,
                        "Dias_depreciar_nuevo_mes" => (float)($item->Dias_depreciar_nuevo_mes ?? $dias),
                        "por_depreciar" => (float)$item->base_de_calculo - (float)$depreciacion_acumulada_anio_anterior,
                        "condicion" => $item->estado_depreciacion,
                        "depreciacion_acumulada_total" => (float)$item->depreciacion_acumulada_data,
                        "depreciacion_anio" => (float)$depreciacion_anio,
                        "saldo_final_depreciacion" => (float)$depreciacion_acumulada_total,
                        "saldo_a_depreciar" => (float)($item->saldo_depreciar ?? ((float)$item->base_de_calculo - (float)($item->depreciacion_acumulada_data ?? $depreciacion_acumulada_total))),
                        "mes" => $meses_esp,
                        "meses" => []
                    ];
                }
                
                // Agregar el monto del mes específico
                $catalogo[$index]["meses"][$item->mes] = $item->monto;
                
            } else {
                // Para otros formatos
                $catalogo[$i] = [
                    "fecha_registro" => $item->fecha_registro,
                    "cuenta_activo" => $item->cuenta_activo,
                    "periodo" => $anio . '0000',
                    "item_ple" => $item->item_ple,
                    "tipo_activo" => "",
                    "saldo_inicial" => $saldo_inicial,
                    "nombre" => $item->nombre,
                    "factura" => $item->NRO_SERIE . "-" . $item->NRO_DOC,
                    "empresa" => $item->NOM_EMPR,
                    "ruc" => $item->NRO_DOCUMENTO,
                    "modelo" => $item->modelo,
                    "marca" => $item->marca,
                    "numero_serie" => $item->numero_serie,
                    "categoria" => $item->categoria,
                    "fecha_adquisicion" => $fecha_adquisicion,
                    "mes_adquisicion" => $mes_adquisicion,
                    "adquisicion" => $item->CAN_TOTAL,
                    "fecha_baja" => $item->fecha_baja,
                    "base_de_calculo" => $item->base_de_calculo,
                    "fecha_inicio_depreciacion" => $fecha_inicio_depreciacion,
                    "tasa_depreciacion" => $item->tasa_depreciacion,
                    "depreciacion_acumulada_anio_anterior" => $depreciacion_acumulada_anio_anterior,
                    "dias" => $dias,
                    "por_depreciar" => $item->base_de_calculo - $depreciacion_acumulada_anio_anterior,
                    "condicion" => $item->estado_depreciacion,
                    "depreciacion_acumulada_total" => $depreciacion_acumulada_total,
                    "depreciacion_anio" => $depreciacion_anio,
                    "saldo_final_depreciacion" => $depreciacion_acumulada_total,
                    "saldo_a_depreciar" => $item->base_de_calculo - $depreciacion_acumulada_total,
                    "mes" => $meses_esp,
                    "cod_periodo" => $item->COD_PERIODO,
                    "nro_asiento" => $item->NRO_ASIENTO,
                    "cond_asiento" => $item->COND_ASIENTO
                ];
                
                $i++;
            }
        }
		//dd($catalogo);
        // Construir Resumen de Cuentas para el formato de Control y Resumen
        $resumen_cuentas = [];
        if ($formato == 'control_depreciacion') {
            $glosas_cuentas = [
                '322401' => 'Maquinaria-Leasing',
                '331111' => 'Terrenos',
                '332111' => 'Edificaciones',
                '333111' => 'Maquinaria y equipos de explotación',
                '334111' => 'Unidades de transporte',
                '335111' => 'Muebles y enseres',
                '336111' => 'Equipos diversos'
            ];
            foreach ($catalogo as $itemCat) {
                $cuenta = !empty($itemCat['cuenta_activo']) ? trim($itemCat['cuenta_activo']) : 'SIN_CUENTA';
                if (!isset($resumen_cuentas[$cuenta])) {
                    $resumen_cuentas[$cuenta] = [
                        'cuenta' => $cuenta,
                        'glosa' => isset($glosas_cuentas[$cuenta]) ? $glosas_cuentas[$cuenta] : (!empty($itemCat['tipo_activo']) ? $itemCat['tipo_activo'] : $itemCat['categoria']),
                        'saldo_inicial' => 0.0,
                        'meses' => array_fill(1, 12, 0.0),
                        'total' => 0.0
                    ];
                }
                $resumen_cuentas[$cuenta]['saldo_inicial'] += (float)$itemCat['saldo_inicial'];
                for ($m = 1; $m <= 12; $m++) {
                    if (isset($itemCat['meses'][$m])) {
                        $resumen_cuentas[$cuenta]['meses'][$m] += (float)$itemCat['meses'][$m];
                    }
                }
            }
            ksort($resumen_cuentas);
        }

        $pestana = 'IAIS';
        if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394'){
            $pestana = 'IAII';
        }

        switch ($formato) {
            case 'control_depreciacion':
                $view = 'logistica/excel/controlactivosfijos';
                $titulo = 'Control Activos Fijos y Depreciacion ' . $anio;
                break;
            case 'iatr':
                $view = 'logistica/excel/formatoiatr';
                $titulo = 'Formato Contable ' . $pestana;
                break;
            case 'iach':
                $view = 'logistica/excel/formatoiach';
                $titulo = 'Formato Contable ' . $pestana;
                break;
            case 'pleuno':
                $view = 'logistica/excel/formatopleuno';
                $titulo = 'Formato PLE 7.1';
                break;
            case 'pletres':
                $view = 'logistica/excel/formatopletres';
                $titulo = 'Formato PLE 7.3';
                break;            
            case 'plecuatro':
                $view = 'logistica/excel/formatoplecuatro';
                $titulo = 'Formato PLE 7.4';
                break;            
            default:
                $view = 'logistica/excel/formatoiatr';
                $titulo = 'Formato Contable IAII';
                break;
        }

        $ext = $extension == 'excel' ? 'xls' : 'csv';

        if ($formato == 'control_depreciacion') {
            Excel::create($titulo, function($excel) use ($catalogo, $resumen_cuentas, $titulo, $funcion, $empresa, $centro, $mes, $meses_esp, $anio, $ruc_empresa) {
                // Hoja 1: Control Detallado de Activos Fijos
                $excel->sheet('Regist Activo Fijo', function($sheet) use ($catalogo, $titulo, $funcion, $empresa, $centro, $mes, $meses_esp, $anio, $ruc_empresa) {
                    $sheet->loadView('logistica/excel/controlactivosfijos')
                        ->with('catalogo', $catalogo)
                        ->with('titulo', $titulo)
                        ->with('empresa', $empresa)
                        ->with('centro', $centro)
                        ->with('funcion', $funcion)
                        ->with('mes', 12)
                        ->with('meses_esp', $meses_esp)
                        ->with('ruc_empresa', $ruc_empresa)
                        ->with('anio', $anio);
                });

                // Hoja 2: Resumen Contable por Cuentas
                $excel->sheet('Resumen Activ.', function($sheet) use ($resumen_cuentas, $titulo, $funcion, $empresa, $centro, $meses_esp, $anio, $ruc_empresa) {
                    $sheet->loadView('logistica/excel/resumenactivoscuentas')
                        ->with('resumen_cuentas', $resumen_cuentas)
                        ->with('titulo', $titulo)
                        ->with('empresa', $empresa)
                        ->with('centro', $centro)
                        ->with('funcion', $funcion)
                        ->with('meses_esp', $meses_esp)
                        ->with('ruc_empresa', $ruc_empresa)
                        ->with('anio', $anio);
                });
            })->export($ext);
        } else {
	        Excel::create($titulo, function($excel) use ($catalogo,$titulo,$funcion,$empresa,$centro,$mes,$meses_esp,$anio,$view,$ruc_empresa,$pestana) {
	            $excel->sheet('Formato '.$pestana, function($sheet) use ($catalogo,$titulo,$funcion,$empresa,$centro,$mes,$meses_esp,$anio,$view,$ruc_empresa) {
	                $sheet->loadView($view)->with('catalogo',$catalogo)
	                                             		 ->with('titulo',$titulo)
	                                             		 ->with('empresa',$empresa)
	                                             		 ->with('centro',$centro)	                                         		 
	                                             		 ->with('funcion',$funcion)
	                                             		 ->with('mes',$mes)
                                                         ->with('meses_esp',$meses_esp)
                                                         ->with('ruc_empresa',$ruc_empresa)
                                                         ->with('anio_actual',$anio);	                                         		 
	            });
	        })->export($ext);
        }
	}
}

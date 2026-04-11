<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\GeneralesTraits;
use App\Traits\CuentaSaldosTraits;
use App\Traits\PlanContableTraits;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Session;
use View;

class SituacionFinancieraCuentaSaldoController extends Controller
{
    use GeneralesTraits;
    use CuentaSaldosTraits;
    use PlanContableTraits;

    private function getCachedReporteAdmin($cod_empr, $f_habilitacion, $force = false)
    {
        $cacheKey = 'pa_admin_' . $cod_empr . '_' . str_replace('-', '', $f_habilitacion);
        
        if ($force) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 30, function() use ($f_habilitacion, $cod_empr) {
            return DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION 
                @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
                @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
                [$f_habilitacion, $cod_empr]);
        });
    }

    public function actionDescargarSituacionFinancieraCuentaSaldoExcel(Request $request)
    {
        set_time_limit(0);
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        // Obtener el rango de periodos
        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin = date('Ymd', strtotime($p_fin->FEC_FIN));
        $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN)); 

        $lista_periodos_pluck = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // Subtítulo descriptivo para el Excel
        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8');
        $t_ini = Carbon::parse($p_ini->FEC_INICIO)->formatLocalized('%d de %B del %Y');
        $t_fin = Carbon::parse($p_fin->FEC_FIN)->formatLocalized('%d de %B del %Y');
        $subtitulo = "Del " . $t_ini . " Al " . $t_fin;
        $nombre_empresa = Session::get('empresas_meta')->NOM_EMPR;

        // 1. Consulta a la vista CONTABLE
        $datos_view = DB::table('WEB_DATOS_SF')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos_pluck)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', $anio)
            ->where('empresa_id', $cod_empr)
            ->get();

        // 2. Obtener datos Gestión (DESDE CACHE)
        $datos_pa_raw = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion);
        $pa_colec = collect($datos_pa_raw);

        // 3. Agrupación y Cruce de datos segregando por IND_CP
        $agrupado = $datos_view->groupBy('nivel1')->map(function ($n1) use ($pa_colec) {
            $nivel1_text = strtoupper($n1->first()->nivel1);
            $ind_cp_val = (strpos($nivel1_text, 'ACTIVO') !== false) ? 'C' : 'P';
            
            // Filtrar PA solo por la naturaleza de este grupo de Nivel 1
            $agrupado_pa_rel = $pa_colec->where('IND_CP', $ind_cp_val)->groupBy('NOM_CLIENTE')->map(function($items) {
                return $items->sum('CAN_SALDO');
            });

            return [
                'total' => $n1->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; }),
                'grupos' => $n1->groupBy('nivel2')->map(function ($n2) use ($agrupado_pa_rel) {
                    return [
                        'total' => $n2->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; }),
                        'subgrupos' => $n2->groupBy('nivel3')->map(function ($n3) use ($agrupado_pa_rel) {
                            return [
                                'total' => $n3->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; }),
                                'empresas' => $n3->groupBy('nom_empresa')->map(function ($emp) use ($agrupado_pa_rel) {
                                    $nom_empresa = $emp->first()->nom_empresa;
                                    $monto_view = $emp->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; });
                                    $monto_pa = isset($agrupado_pa_rel[$nom_empresa]) ? $agrupado_pa_rel[$nom_empresa] : 0;
                                    return [
                                        'monto_view' => $monto_view,
                                        'monto_pa' => $monto_pa,
                                        'diferencia' => $monto_view - $monto_pa
                                    ];
                                })
                            ];
                        })
                    ];
                })
            ];
        });

        $nombre_archivo = 'CUENTA_SALDO_COMPARATIVO_' . date('Ymd_His');

        return Excel::create($nombre_archivo, function ($excel) use ($nombre_empresa, $subtitulo, $agrupado) {
            $excel->sheet('Comparativo', function ($sheet) use ($nombre_empresa, $subtitulo, $agrupado) {
                $sheet->loadView('reporte.excel.asituacionfinancieracuentasaldo_excel')
                    ->with('titulo', $nombre_empresa)
                    ->with('subtitulo', $subtitulo)
                    ->with('agrupado', $agrupado);
            });
        })->export('xls');
    }

    public function actionDescargarDetalleComparativoEmpresaExcel(Request $request)
    {
        set_time_limit(0);
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $nom_empresa = $request['nom_empresa'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();
        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        $lista_periodos_pluck = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', date('Ymd', strtotime($p_ini->FEC_INICIO)))
            ->where('FEC_FIN', '<=', date('Ymd', strtotime($p_fin->FEC_FIN)))
            ->pluck('COD_PERIODO')->toArray();

        // 1. Datos Contables detallados
        $detalle_view = DB::table('WEB_DATOS_SF')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos_pluck)
            ->where('nom_empresa', $nom_empresa)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', $anio)
            ->where('empresa_id', $cod_empr)
            ->get();

        if($detalle_view->isEmpty()) return "No hay datos contables para esta empresa.";

        // Determinar IND_CP basado en nivel1 del primer registro
        $nivel1_v = strtoupper($detalle_view->first()->nivel1);
        $ind_cp_v = (strpos($nivel1_v, 'ACTIVO') !== false) ? 'C' : 'P';

        // 2. Obtener datos Gestión (DESDE CACHE) filtrando por nombre y Naturaleza (IND_CP)
        $datos_pa_all = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion);
        $detalle_pa = collect($datos_pa_all)
            ->where('NOM_CLIENTE', $nom_empresa)
            ->where('IND_CP', $ind_cp_v);

        // Cruce Maestro con Normalización de Llave
        $cruce = [];
        $view_map = [];
        foreach($detalle_view as $v) {
            // Normalizar llave contable: F083-00003248 (siempre 8 a la derecha)
            $serie = trim($v->nro_serie);
            $doc_full = str_pad(trim($v->nro_doc), 8, '0', STR_PAD_LEFT);
            $doc_8 = substr($doc_full, -8); // Asegurar solo 8 caracteres
            $key = $serie . '-' . $doc_8;
            $view_map[$key][] = $v;
        }

        $pa_map = [];
        foreach($detalle_pa as $p) {
            // Normalizar llave gestión: NroDocumento split and force 8 correlativo
            $key_raw = trim($p->NroDocumento);
            $parts = explode('-', $key_raw);
            if(count($parts) == 2) {
                $serie = trim($parts[0]);
                $doc_full = str_pad(trim($parts[1]), 8, '0', STR_PAD_LEFT);
                $doc_8 = substr($doc_full, -8); // Forzar solo 8 caracteres (ej: 0000011065 -> 00011065)
                $key_norm = $serie . '-' . $doc_8;
            } else {
                $key_norm = $key_raw;
            }
            $pa_map[$key_norm][] = $p;
        }

        $todas_las_llaves = array_unique(array_merge(array_keys($view_map), array_keys($pa_map)));

        foreach($todas_las_llaves as $key) {
            $views = isset($view_map[$key]) ? $view_map[$key] : [null];
            $pas = isset($pa_map[$key]) ? $pa_map[$key] : [null];
            
            $max = max(count($views), count($pas));
            for($i=0; $i<$max; $i++) {
                $cruce[] = [
                    'key' => $key,
                    'view' => isset($views[$i]) ? $views[$i] : null,
                    'pa' => isset($pas[$i]) ? $pas[$i] : null
                ];
            }
        }

        $nombre_archivo = 'DETALLE_COMPARATIVO_' . str_slug($nom_empresa) . '_' . date('Ymd');

        return Excel::create($nombre_archivo, function ($excel) use ($nom_empresa, $cruce) {
            $excel->sheet('Detalle', function ($sheet) use ($nom_empresa, $cruce) {
                $sheet->loadView('reporte.excel.adetallecomparativoempresa_excel')
                    ->with('nom_empresa', $nom_empresa)
                    ->with('cruce', $cruce);
            });
        })->export('xls');
    }

    public function actionAjaxBuscarSituacionFinancieraCuentaSaldo(Request $request)
    {
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin = date('Ymd', strtotime($p_fin->FEC_FIN));
        $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // 1. Consulta a la vista CONTABLE
        $datos_view = DB::table('WEB_DATOS_SF')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', $anio)
            ->where('empresa_id', $cod_empr)
            ->get();

        // 2. Obtener datos Gestión (FORZAR REFRESH en el buscar)
        $datos_pa_raw = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion, true);
        $pa_colec = collect($datos_pa_raw);

        // Agrupación y Cruce de datos segregando por IND_CP
        $agrupado = $datos_view->groupBy('nivel1')->map(function ($n1) use ($pa_colec) {
            $nivel1_text = strtoupper($n1->first()->nivel1);
            $ind_cp_val = (strpos($nivel1_text, 'ACTIVO') !== false) ? 'C' : 'P';
            
            // Filtrar PA solo por la naturaleza de este grupo de Nivel 1
            $agrupado_pa_rel = $pa_colec->where('IND_CP', $ind_cp_val)->groupBy('NOM_CLIENTE')->map(function($items) {
                return $items->sum('CAN_SALDO');
            });

            return [
                'total' => $n1->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; }),
                'grupos' => $n1->groupBy('nivel2')->map(function ($n2) use ($agrupado_pa_rel) {
                    return [
                        'total' => $n2->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; }),
                        'subgrupos' => $n2->groupBy('nivel3')->map(function ($n3) use ($agrupado_pa_rel) {
                            return [
                                'total' => $n3->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; }),
                                'empresas' => $n3->groupBy('nom_empresa')->map(function ($emp) use ($agrupado_pa_rel) {
                                    $nom_empresa = $emp->first()->nom_empresa;
                                    $monto_view = $emp->sum(function($item) { return $item->CAN_DEBE_MN - $item->CAN_HABER_MN; });
                                    $monto_pa = isset($agrupado_pa_rel[$nom_empresa]) ? $agrupado_pa_rel[$nom_empresa] : 0;
                                    
                                    return [
                                        'monto_view' => $monto_view,
                                        'monto_pa' => $monto_pa,
                                        'diferencia' => $monto_view - $monto_pa
                                    ];
                                })
                            ];
                        })
                    ];
                })
            ];
        });

        return View::make('reporte.ajax.asituacionfinancieracuentasaldo', [
            'agrupado' => $agrupado,
            'idopcion' => $idopcion,
        ]);
    }

    public function actionSituacionFinancieraCuentaSaldo($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        
        View::share('titulo', 'Cuenta Saldo');
        $sel_periodo = '';

        $anio = '';
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = array('' => 'Seleccione periodo');
        $funcion = $this;
        $lista_datos = array();

        return View::make('reporte.situacionfinancieracuentasaldo',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_datos' => $lista_datos,
            ]);
    }
}

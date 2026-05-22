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

    private function toFloat($val)
    {
        // Si el valor ya es numérico (viene como float desde SQL Server) no hace falta str_replace
        if (is_float($val) || is_int($val)) return (float) $val;
        return (float) str_replace(',', '.', $val);
    }

    /**
     * Pre-construye el mapa PA agrupado por IND_CP y NOM_CLIENTE en un solo pase.
     * Así evitamos recalcular por cada nivel1 dentro de buildAgrupado.
     */
    private function buildPaMap($pa_colec)
    {
        // Resultado: ['C' => ['NomEmpresaX' => 1234.50, ...], 'P' => [...]]
        $map = ['C' => [], 'P' => []];

        foreach ($pa_colec as $item) {
            $ind = $item->IND_CP;
            if (!isset($map[$ind])) $map[$ind] = [];

            $nom = $item->NOM_CLIENTE;
            $monto = $this->toFloat($item->CAN_SALDO);
            if ($item->COD_MONEDA == 'MON0000000000002') {
                $monto = $monto * $this->toFloat($item->Tcambio);
            }

            if (!isset($map[$ind][$nom])) {
                $map[$ind][$nom] = 0.0;
            }
            $map[$ind][$nom] += $monto;
        }

        return $map;
    }

    private function buildAgrupado($datos_view, $pa_colec)
    {
        // Pre-calcular el mapa PA UNA SOLA VEZ para todos los niveles
        $pa_map = $this->buildPaMap($pa_colec);

        $saldo = function($item) {
            return $this->toFloat($item->CAN_DEBE_MN) - $this->toFloat($item->CAN_HABER_MN);
        };

        return $datos_view->groupBy('nivel1')->map(function ($n1) use ($pa_map, $saldo) {
            $nivel1_text = strtoupper($n1->first()->nivel1);
            $ind_cp_val  = (strpos($nivel1_text, 'ACTIVO') !== false) ? 'C' : 'P';
            // Usar el mapa pre-calculado para este IND_CP
            $agrupado_pa_rel = $pa_map[$ind_cp_val] ?? [];

            return [
                'total' => (float) $n1->sum($saldo),
                'grupos' => $n1->groupBy('nivel2')->map(function ($n2) use ($agrupado_pa_rel, $saldo) {
                    return [
                        'total' => (float) $n2->sum($saldo),
                        'subgrupos' => $n2->groupBy('nivel3')->map(function ($n3) use ($agrupado_pa_rel, $saldo) {
                            return [
                                'total' => (float) $n3->sum($saldo),
                                'empresas' => $n3->groupBy('nom_empresa')->map(function ($emp) use ($agrupado_pa_rel, $saldo) {
                                    $nom_empresa = $emp->first()->nom_empresa;
                                    $txt_cuenta  = $emp->first()->TXT_CUENTA_CONTABLE ?? '';
                                    $monto_view  = (float) $emp->sum($saldo);
                                    $monto_pa    = (float) ($agrupado_pa_rel[$nom_empresa] ?? 0);
                                    return [
                                        'monto_view'          => $monto_view,
                                        'monto_pa'            => $monto_pa,
                                        'diferencia'          => (float) ($monto_view - $monto_pa),
                                        'txt_cuenta_contable' => $txt_cuenta,
                                    ];
                                })
                            ];
                        })
                    ];
                })
            ];
        });
    }

    public function actionDescargarSituacionFinancieraCuentaSaldoExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        // Obtener el rango de periodos (siempre necesario para el subtítulo)
        $p_ini = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_inicio_id)->first();
        $p_fin = DB::table('CON.Periodo')->where('COD_PERIODO', $periodo_fin_id)->first();

        // 1. Intentar obtener los datos desde la caché si coinciden los filtros
        $cacheKey = 'sf_cuenta_saldo_agrupado_' . $cod_empr . '_' . Session::getId();
        $cacheKeyFilters = 'sf_cuenta_saldo_filtros_' . $cod_empr . '_' . Session::getId();
        
        $cachedFilters = Cache::get($cacheKeyFilters);
        $agrupado = null;

        if ($cachedFilters && 
            $cachedFilters['anio'] == $anio && 
            $cachedFilters['periodo_inicio_id'] == $periodo_inicio_id && 
            $cachedFilters['periodo_fin_id'] == $periodo_fin_id) {
            $agrupado = Cache::get($cacheKey);
        }

        // 2. Fallback: Si no está en caché, realizar la búsqueda y guardarla
        if (!$agrupado) {
            $f_inicio = date('Ymd', strtotime($p_ini->FEC_INICIO));
            $f_fin = date('Ymd', strtotime($p_fin->FEC_FIN));
            $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN)); 

            $lista_periodos_pluck = DB::table('CON.Periodo')
                ->where('COD_EMPR', $cod_empr)
                ->where('FEC_INICIO', '>=', $f_inicio)
                ->where('FEC_FIN', '<=', $f_fin)
                ->pluck('COD_PERIODO')
                ->toArray();

            // Consulta a la vista CONTABLE
            $datos_view = DB::table('WEB_DATOS_SF')
                ->where('COD_EMPR', $cod_empr)
                ->whereIn('COD_PERIODO', $lista_periodos_pluck)
                ->where('anio_cuenta', $anio)
                ->where('empresa_id_cuenta', $cod_empr)
                ->where('anio', $anio)
                ->where('empresa_id', $cod_empr)
                ->get();

            // Obtener datos Gestión (DESDE CACHE)
            $datos_pa_raw = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion);
            $pa_colec = collect($datos_pa_raw);

            // Agrupación y Cruce de datos con float casting
            $agrupado = $this->buildAgrupado($datos_view, $pa_colec);

            // Guardar en caché para futuras descargas
            Cache::put($cacheKey, $agrupado, 120);
            Cache::put($cacheKeyFilters, [
                'anio' => $anio,
                'periodo_inicio_id' => $periodo_inicio_id,
                'periodo_fin_id' => $periodo_fin_id,
            ], 120);
        }

        // Subtítulo descriptivo para el Excel
        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8');
        $t_ini = Carbon::parse($p_ini->FEC_INICIO)->formatLocalized('%d de %B del %Y');
        $t_fin = Carbon::parse($p_fin->FEC_FIN)->formatLocalized('%d de %B del %Y');
        $subtitulo = "Del " . $t_ini . " Al " . $t_fin;
        $nombre_empresa = Session::get('empresas_meta')->NOM_EMPR;

        $nombre_archivo = 'CUENTA_SALDO_COMPARATIVO_' . date('Ymd_His');

        ob_end_clean();
        ob_start();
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
        ini_set('memory_limit', '512M');
        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $nom_empresa = $request['nom_empresa'];
        $nivel1 = $request['nivel1'];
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
            ->where('nivel1', $nivel1)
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
            ->where('IND_CP', $ind_cp_v)
            ->map(function($item) {
                $monto = $this->toFloat($item->CAN_SALDO);
                if($item->COD_MONEDA == 'MON0000000000002') {
                    $monto = $monto * $this->toFloat($item->Tcambio);
                }
                $item->CAN_SALDO = $monto;
                return $item;
            });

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

        ob_end_clean();
        ob_start();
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
        $anio              = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id    = $request['periodo_fin_id'];
        $idopcion          = $request['idopcion'];
        $cod_empr          = Session::get('empresas_meta')->COD_EMPR;

        // OPTIMIZACIÓN: Una sola query para obtener ambos periodos (inicio y fin)
        $periodos_obj = DB::table('CON.Periodo')
            ->whereIn('COD_PERIODO', [$periodo_inicio_id, $periodo_fin_id])
            ->get()
            ->keyBy('COD_PERIODO');

        $p_ini = $periodos_obj[$periodo_inicio_id];
        $p_fin = $periodos_obj[$periodo_fin_id];

        $f_inicio      = date('Ymd', strtotime($p_ini->FEC_INICIO));
        $f_fin         = date('Ymd', strtotime($p_fin->FEC_FIN));
        $f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN));

        // 1. Obtener lista de periodos en el rango
        $lista_periodos = DB::table('CON.Periodo')
            ->where('COD_EMPR', $cod_empr)
            ->where('FEC_INICIO', '>=', $f_inicio)
            ->where('FEC_FIN', '<=', $f_fin)
            ->pluck('COD_PERIODO')
            ->toArray();

        // 2. Consulta a la vista CONTABLE
        $datos_view = DB::table('WEB_DATOS_SF')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', $lista_periodos)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', $anio)
            ->where('empresa_id', $cod_empr)
            ->get();

        // 3. Obtener datos Gestión (DESDE CACHE - 30 min, sin forzar refresh innecesario)
        //    El SP es pesado; solo se re-ejecuta si el periodo cambió o si el caché expiró.
        $cacheKeyPa = 'pa_admin_' . $cod_empr . '_' . str_replace('-', '', $f_habilitacion);
        $cacheKeyFilters  = 'sf_cuenta_saldo_filtros_'  . $cod_empr . '_' . Session::getId();
        $cachedFilters    = Cache::get($cacheKeyFilters);

        // Forzar refresh del SP solo si el periodo de fin cambió desde la última búsqueda
        $force = !$cachedFilters || $cachedFilters['periodo_fin_id'] !== $periodo_fin_id;
        $datos_pa_raw = $this->getCachedReporteAdmin($cod_empr, $f_habilitacion, $force);
        $pa_colec = collect($datos_pa_raw);

        // 4. Agrupación y Cruce de datos
        $agrupado = $this->buildAgrupado($datos_view, $pa_colec);

        // 5. Guardar resultados y filtros en caché para la descarga de Excel
        $cacheKey = 'sf_cuenta_saldo_agrupado_' . $cod_empr . '_' . Session::getId();
        Cache::put($cacheKey, $agrupado, 120);
        Cache::put($cacheKeyFilters, [
            'anio'              => $anio,
            'periodo_inicio_id' => $periodo_inicio_id,
            'periodo_fin_id'    => $periodo_fin_id,
        ], 120);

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

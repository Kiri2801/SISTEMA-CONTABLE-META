<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsiento;
use View;
use PDO;
use Session;
use Hashids;
use Nexmo;
use Keygen;


trait PlanContableTraits
{


    public function sumar_total_resultado_naturaleza($tipo_cuenta_naturaleza_id, $periodo_array, $array_cuenta, $anio)
    {

        $total = 0.00;

        $cuentas = WEBCuentaContable::where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta)
            ->where('tipo_cuenta_naturaleza_id', '=', $tipo_cuenta_naturaleza_id)
            ->where('activo', '=', 1)
            ->get();

        $sumat = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->join('WEB.cuentacontables', 'WEB.cuentacontables.id', '=', 'WEB.asientomovimientos.COD_CUENTA_CONTABLE')
            ->join('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->join('CMP.CATEGORIA AS FTC', 'FTC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_naturaleza_id')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('FTC.COD_CATEGORIA', '=', $tipo_cuenta_naturaleza_id)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)
            ->selectRaw('WEB.asientomovimientos.*,
	    										 WEB.asientos.*,
	    										 CON.PERIODO.*,
	    										 SUBSTRING(WEB.asientomovimientos.TXT_CUENTA_CONTABLE, 1, 2) as GRUPO,
	    										 TC.NOM_CATEGORIA AS tipo_cuenta,
	    										 FTC.NOM_CATEGORIA AS tipo_cuenta_funcion,
	    										 TC.COD_CATEGORIA AS tipo_cuenta_id,
	    										 FTC.COD_CATEGORIA AS tipo_cuenta_naturaleza_id')
            ->get();


        $sfd = 0;
        $sfa = 0;
        foreach ($cuentas as $item) {
            $sum_debe = $sumat->where('TXT_CUENTA_CONTABLE', '=', $item->nro_cuenta)->sum('CAN_DEBE_MN');
            $sum_haber = $sumat->where('TXT_CUENTA_CONTABLE', '=', $item->nro_cuenta)->sum('CAN_HABER_MN');
            if ($sum_debe > $sum_haber) {
                $sfd = $sfd + ($sum_debe - $sum_haber);
            }
            if ($sum_haber > $sum_debe) {
                $sfa = $sfa + ($sum_haber - $sum_debe);
            }
        }

        $total = $sfd + $sfa;

        return $total;

    }


    public function sumar_total_resultado_funcion($tipo_cuenta_funcion_id, $periodo_array, $array_cuenta, $anio)
    {

        $total = 0.00;

        $cuentas = WEBCuentaContable::where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta)
            ->where('tipo_cuenta_funcion_id', '=', $tipo_cuenta_funcion_id)
            ->where('activo', '=', 1)
            ->get();

        $sumat = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->join('WEB.cuentacontables', 'WEB.cuentacontables.id', '=', 'WEB.asientomovimientos.COD_CUENTA_CONTABLE')
            ->join('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->join('CMP.CATEGORIA AS FTC', 'FTC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_funcion_id')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('FTC.COD_CATEGORIA', '=', $tipo_cuenta_funcion_id)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)
            ->selectRaw('WEB.asientomovimientos.*,
	    										 WEB.asientos.*,
	    										 CON.PERIODO.*,
	    										 SUBSTRING(WEB.asientomovimientos.TXT_CUENTA_CONTABLE, 1, 2) as GRUPO,
	    										 TC.NOM_CATEGORIA AS tipo_cuenta,
	    										 FTC.NOM_CATEGORIA AS tipo_cuenta_funcion,
	    										 TC.COD_CATEGORIA AS tipo_cuenta_id,
	    										 FTC.COD_CATEGORIA AS tipo_cuenta_funcion_id')
            ->get();


        $sfd = 0;
        $sfa = 0;
        foreach ($cuentas as $item) {
            $sum_debe = $sumat->where('TXT_CUENTA_CONTABLE', '=', $item->nro_cuenta)->sum('CAN_DEBE_MN');
            $sum_haber = $sumat->where('TXT_CUENTA_CONTABLE', '=', $item->nro_cuenta)->sum('CAN_HABER_MN');
            if ($sum_debe > $sum_haber) {
                $sfd = $sfd + ($sum_debe - $sum_haber);
            }
            if ($sum_haber > $sum_debe) {
                $sfa = $sfa + ($sum_haber - $sum_debe);
            }
        }

        $total = $sfd + $sfa;

        return $total;

    }


    private function pc_lista_cuentas_contable_funcion_detallado_array_cuenta($empresa_id, $anio, $array_cuenta)
    {


        $array_cuenta_dos = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta)
            ->where('activo', '=', 1)
            ->select(DB::raw('SUBSTRING(nro_cuenta, 1, 2) as nro_cuenta_dos'))
            ->pluck('nro_cuenta_dos')->toArray();

        $array_id_dos = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta_dos)
            ->where('activo', '=', 1)
            ->pluck('nro_cuenta')->toArray();

        $resultado = array_merge($array_cuenta, $array_id_dos);


        $listacuentacontable = WEBCuentaContable::leftJoin('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA AS TCF', 'TCF.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_funcion_id')
            ->where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $resultado)
            ->whereIn('nivel', ['2', '6'])
            ->where('WEB.cuentacontables.tipo_cuenta_funcion_id', '<>', '')
            ->select('TCF.NOM_CATEGORIA',
                'TCF.COD_CATEGORIA',
                'TCF.NRO_ORDEN',
                'TCF.CODIGO_SUNAT',
                'TCF.TXT_REFERENCIA',
                'TCF.IND_GEN_ASIENTO')
            ->where('activo', '=', 1)
            ->groupBy('TCF.COD_CATEGORIA')
            ->groupBy('TCF.NOM_CATEGORIA')
            ->groupBy('TCF.NRO_ORDEN')
            ->groupBy('TCF.CODIGO_SUNAT')
            ->groupBy('TCF.TXT_REFERENCIA')
            ->groupBy('TCF.IND_GEN_ASIENTO')
            ->orderBy('TCF.NRO_ORDEN', 'asc')
            ->get();

        return $listacuentacontable;

    }


    private function pc_lista_cuentas_contable_naturaleza_detallado_array_cuenta($empresa_id, $anio, $array_cuenta)
    {


        $array_cuenta_dos = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta)
            ->where('activo', '=', 1)
            ->select(DB::raw('SUBSTRING(nro_cuenta, 1, 2) as nro_cuenta_dos'))
            ->pluck('nro_cuenta_dos')->toArray();

        $array_id_dos = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta_dos)
            ->where('activo', '=', 1)
            ->pluck('nro_cuenta')->toArray();

        $resultado = array_merge($array_cuenta, $array_id_dos);


        $listacuentacontable = WEBCuentaContable::leftJoin('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA AS TCF', 'TCF.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_naturaleza_id')
            ->where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $resultado)
            ->whereIn('nivel', ['2', '6'])
            ->where('WEB.cuentacontables.tipo_cuenta_naturaleza_id', '<>', '')
            ->select('TCF.NOM_CATEGORIA',
                'TCF.COD_CATEGORIA',
                'TCF.NRO_ORDEN',
                'TCF.CODIGO_SUNAT',
                'TCF.TXT_REFERENCIA',
                'TCF.IND_GEN_ASIENTO')
            ->where('activo', '=', 1)
            ->groupBy('TCF.COD_CATEGORIA')
            ->groupBy('TCF.NOM_CATEGORIA')
            ->groupBy('TCF.NRO_ORDEN')
            ->groupBy('TCF.CODIGO_SUNAT')
            ->groupBy('TCF.TXT_REFERENCIA')
            ->groupBy('TCF.IND_GEN_ASIENTO')
            ->orderBy('TCF.NRO_ORDEN', 'asc')
            ->get();

        return $listacuentacontable;

    }

    private function generar_estado_situacion_financiera($codempresa, $periodos, $indicador)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR
                                                            @CADENA_PERIODO = ?,
                                                            @COD_EMPRESA = ?,
                                                            @TIPO_REPORTE = ?');
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codempresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function generar_estado_situacion_financiera_operativo($codempresa, $periodos, $indicador)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_REPORTE_OPERATIVO
                                                            @CADENA_PERIODO = ?,
                                                            @COD_EMPR = ?,
                                                            @TIPO_REPORTE = ?');
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codempresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

    private function generar_estado_resultado($codempresa, $periodos, $clase, $indicador)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ESTADO_DE_RESULTADOS
                                                            @CADENA_PERIODO = ?,
                                                            @COD_EMPRESA = ?,
                                                            @CLASE_REPORTE = ?,
                                                            @TIPO_REPORTE = ?');
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codempresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $clase, PDO::PARAM_STR);
        $stmt->bindParam(4, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        $rows = [];
        do {
            if ($stmt->columnCount() > 0) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res) {
                    $rows = $res;
                    break;
                }
            }
        } while ($stmt->nextRowset());

        if (empty($rows)) {
            try {
                $raw_periodos = str_replace("'", "", $periodos);
                $arr_periodos = array_filter(explode(',', $raw_periodos));
                if (!empty($arr_periodos)) {
                    $first_p = \App\Modelos\CONPeriodo::whereIn('COD_PERIODO', $arr_periodos)->first();
                    if ($first_p) {
                        $cod_anio = (int)$first_p->COD_ANIO;
                        $cadena_clean = implode(',', $arr_periodos);

                        DB::statement("EXEC WEB.CREAR_ESTADO_DE_RESULTADOS_V2 
                            @CADENA_PERIODO = ?,
                            @COD_EMPRESA = ?,
                            @CLASE_REPORTE = 'ALL',
                            @TIPO_REPORTE = 'ALL',
                            @COD_ANIO = ?", [
                            $cadena_clean,
                            $codempresa,
                            $cod_anio
                        ]);

                        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ESTADO_DE_RESULTADOS
                                                                            @CADENA_PERIODO = ?,
                                                                            @COD_EMPRESA = ?,
                                                                            @CLASE_REPORTE = ?,
                                                                            @TIPO_REPORTE = ?');
                        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
                        $stmt->bindParam(2, $codempresa, PDO::PARAM_STR);
                        $stmt->bindParam(3, $clase, PDO::PARAM_STR);
                        $stmt->bindParam(4, $indicador, PDO::PARAM_STR);
                        $stmt->execute();

                        do {
                            if ($stmt->columnCount() > 0) {
                                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                if ($res) {
                                    $rows = $res;
                                    break;
                                }
                            }
                        } while ($stmt->nextRowset());
                    }
                }
            } catch (\Exception $e) {
                // Fallback silencioso si ocurre excepción
            }
        }

        return $rows;
    }

    private function obtener_tabla_compras_arroz_blanco($fechaini, $fechafin, $codempresa)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_COMPRAS_ARROZ_BLANCO
                                                            @FECHA_INI = ?,
                                                            @FECHA_FIN = ?,
                                                            @COD_EMPR = ?');
        $stmt->bindParam(1, $fechaini, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechafin, PDO::PARAM_STR);
        $stmt->bindParam(3, $codempresa, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function obtener_tabla_reporte_caja($tipo_operacion, $codempresa, $cod_centro, $fechaini, $fechafin, $tipo_movimiento, $ind_caja, $ind_banco, $cod_caja_banco)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[REPORTE_CAJA_CONTABILIDAD]
                                                                             @TIPO_OPERACION = ?,
                                                                             @COD_EMPR = ?,
                                                                             @COD_CENTRO = ?,
                                                                             @PERIODO_INI = ?,
                                                                             @PERIODO_FIN = ?,
                                                                             @COD_CONCEPTO_CUENTA = ?,
                                                                             @IND_CAJA = ?,
                                                                             @IND_BANCO = ?,
                                                                             @COD_CAJA_BANCO = ?');
        $stmt->bindParam(1, $tipo_operacion, PDO::PARAM_STR);
        $stmt->bindParam(2, $codempresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(4, $fechaini, PDO::PARAM_STR);
        $stmt->bindParam(5, $fechafin, PDO::PARAM_STR);
        $stmt->bindParam(6, $tipo_movimiento, PDO::PARAM_STR);
        $stmt->bindParam(7, $ind_caja, PDO::PARAM_STR);
        $stmt->bindParam(8, $ind_banco, PDO::PARAM_STR);
        $stmt->bindParam(9, $cod_caja_banco, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function pc_lista_cuentas_contable_balance_detallado_array_cuenta($empresa_id, $anio, $array_cuenta)
    {


        $array_cuenta_dos = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta)
            ->where('activo', '=', 1)
            ->select(DB::raw('SUBSTRING(nro_cuenta, 1, 2) as nro_cuenta_dos'))
            ->pluck('nro_cuenta_dos')->toArray();

        $array_id_dos = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta_dos)
            ->where('activo', '=', 1)
            ->pluck('nro_cuenta')->toArray();

        $resultado = array_merge($array_cuenta, $array_id_dos);

        $listacuentacontable = WEBCuentaContable::leftJoin('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA AS BTC', 'BTC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_balance_id')
            ->where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $resultado)
            ->whereIn('nivel', ['2', '6'])
            ->where('WEB.cuentacontables.tipo_cuenta_balance_id', '<>', '')
            ->select('WEB.cuentacontables.*',
                'TC.NOM_CATEGORIA AS tipo_cuenta',
                'BTC.NOM_CATEGORIA AS tipo_cuenta_balance',
                'TC.COD_CATEGORIA AS tipo_cuenta_id',
                'BTC.COD_CATEGORIA AS tipo_cuenta_balance_id')
            ->where('activo', '=', 1)
            ->orderBy('orden', 'asc')
            ->get();

        //dd($listacuentacontable);

        return $listacuentacontable;

    }


    private function pc_lista_cuentas_contable_array_cuenta($empresa_id, $anio, $array_cuenta)
    {
        $listacuentacontable = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', $array_cuenta)
            // ->whereIn('id', $array_cuenta)
            ->where('activo', '=', 1)
            ->orderBy('orden', 'asc')
            ->get();

        return $listacuentacontable;

    }

    private function pc_lista_cuentas_contable($empresa_id, $anio)
    {

        $listacuentacontable = WEBCuentaContable::leftJoin('CMP.CATEGORIA as clase', 'clase.COD_CATEGORIA', '=', 'WEB.cuentacontables.clase_categoria_id')
            ->leftJoin('CMP.CATEGORIA as tiposaldo', 'tiposaldo.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_saldo_categoria_id')
            ->leftJoin('CMP.CATEGORIA as tipocuenta', 'tipocuenta.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA as tipobalance', 'tipobalance.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_balance_id')
            ->leftJoin('CMP.CATEGORIA as tipofuncion', 'tipofuncion.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_funcion_id')
            ->leftJoin('CMP.CATEGORIA as tiponaturaleza', 'tiponaturaleza.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_naturaleza_id')
            ->leftJoin('CMP.CATEGORIA as tipoflujo', 'tipoflujo.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_flujo_efectivo_id')
            ->where('WEB.cuentacontables.empresa_id', '=', $empresa_id)
            ->where('WEB.cuentacontables.anio', '=', $anio)
            ->where('WEB.cuentacontables.activo', '=', 1)
            ->select('WEB.cuentacontables.*', 'clase.NOM_CATEGORIA as nclase',
                'tiposaldo.NOM_CATEGORIA as ntiposaldo',
                'tipocuenta.NOM_CATEGORIA as ntipocuenta',
                'tipobalance.NOM_CATEGORIA as ntipobalance',
                'tipofuncion.NOM_CATEGORIA as ntipofuncion',
                'tiponaturaleza.NOM_CATEGORIA as ntiponaturaleza',
                'tipoflujo.NOM_CATEGORIA as ntipoflujo')
            ->orderBy('WEB.cuentacontables.orden', 'asc')
            ->get();

        return $listacuentacontable;

    }

    private function pc_array_anio_cuentas_contable($empresa_id)
    {
        $array_anio_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->pluck('anio', 'anio')
            ->toArray();

        return $array_anio_pc;

    }

    private function pc_array_nivel_cuentas_contable($empresa_id, $anio)
    {

        $array_nivel_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('activo', '=', 1)
            ->orderBy('WEB.cuentacontables.nivel', 'asc')
            ->groupBy('nivel')
            ->pluck('nivel', 'nivel')
            ->toArray();

        return $array_nivel_pc;

    }

    private function pc_array_nro_cuentas_nombre_xnivel($empresa_id, $nivel, $anio)
    {

        $array_nro_cuenta_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('nivel', '=', $nivel)
            ->where('activo', '=', 1)
            ->orderBy('id', 'asc')
            ->select(DB::raw("nro_cuenta + ' - ' + nombre as nro_cuenta_nombre, id"))
            ->pluck('nro_cuenta_nombre', 'id')
            ->toArray();

        return $array_nro_cuenta_pc;

    }

    private function pc_array_nro_cuentas_nombre_sinnivel($empresa_id, $anio)
    {

        $array_nro_cuenta_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->orderBy('id', 'asc')
            ->select(DB::raw("nro_cuenta + ' ' + nombre as nro_cuenta_nombre, id"))
            ->pluck('nro_cuenta_nombre', 'id')
            ->toArray();

        return $array_nro_cuenta_pc;

    }


    private function pc_array_nro_cuentas_nombre_xnivel_caja($empresa_id, $nivel, $anio)
    {

        $array_nro_cuenta_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('nivel', '=', $nivel)
            ->where('nro_cuenta', '=', '101101')
            ->where('activo', '=', 1)
            ->orderBy('id', 'asc')
            ->select(DB::raw("nro_cuenta + ' ' + nombre as nro_cuenta_nombre, id"))
            ->pluck('nro_cuenta_nombre', 'id')
            ->toArray();

        return $array_nro_cuenta_pc;

    }


    private function pc_array_nro_cuentas_nombre_xnivel_banco($empresa_id, $nivel, $anio)
    {

        $array_nro_cuenta_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('nivel', '=', $nivel)
            ->where('nro_cuenta', 'like', '1041%')
            ->where('activo', '=', 1)
            ->orderBy('id', 'asc')
            ->select(DB::raw("nro_cuenta + ' ' + nombre as nro_cuenta_nombre, id"))
            ->pluck('nro_cuenta_nombre', 'id')
            ->toArray();

        return $array_nro_cuenta_pc;

    }

    private function pc_array_nro_cuentas_nombre($empresa_id, $anio)
    {

        $array_nro_cuenta_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->orderBy('id', 'asc')
            ->select(DB::raw("nro_cuenta + ' ' + nombre as nro_cuenta_nombre, id"))
            ->pluck('nro_cuenta_nombre', 'id')
            ->toArray();

        return $array_nro_cuenta_pc;

    }

    private function pc_array_nro_cuenta_nro_cuenta($empresa_id, $anio)
    {

        $array_nro_cuenta_pc = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->orderBy('orden', 'asc')
            ->select(DB::raw("nro_cuenta + ' ' + nombre as nro_cuenta_nombre, nro_cuenta"))
            ->pluck('nro_cuenta_nombre', 'nro_cuenta')
            ->toArray();

        return $array_nro_cuenta_pc;

    }


    public function pc_color_fila($data_plancontable)
    {
        $background = 'primary';
        if ($data_plancontable->nivel == 6) {
            $background = '';
        }
        return $background;
    }

    private function generar_balance_general($cod_anio, $cod_empresa, $cod_periodo_ini, $cod_periodo_fin, $envio, $nivel)
    {
        $lista_balance = array();

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA 
                                            @COD_ANIO = ?,
											@COD_EMPRESA = ?,
											@COD_PERIODO_INI = ?,
											@COD_PERIODO_FIN = ?,
											@ENVIO = ?');

        $stmt->bindParam(1, $cod_anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_periodo_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_periodo_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $envio, PDO::PARAM_STR);
        $stmt->execute();

        $data = $stmt->fetchAll();

        // Si no existen datos previamente generados para este rango de periodos, generarlos automáticamente
        if (empty($data)) {
            try {
                DB::statement("EXEC WEB.GENERAR_BALANCE_GENERAL_V2 
                    @COD_ANIO = ?, 
                    @COD_EMPRESA = ?, 
                    @COD_PERIODO_INI = ?, 
                    @COD_PERIODO_FIN = ?, 
                    @ENVIO = 'ALL'", [
                    (string)$cod_anio,
                    (string)$cod_empresa,
                    (string)$cod_periodo_ini,
                    (string)$cod_periodo_fin
                ]);

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA 
                                                    @COD_ANIO = ?,
                                                    @COD_EMPRESA = ?,
                                                    @COD_PERIODO_INI = ?,
                                                    @COD_PERIODO_FIN = ?,
                                                    @ENVIO = ?');
                $stmt->bindParam(1, $cod_anio, PDO::PARAM_STR);
                $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $cod_periodo_ini, PDO::PARAM_STR);
                $stmt->bindParam(4, $cod_periodo_fin, PDO::PARAM_STR);
                $stmt->bindParam(5, $envio, PDO::PARAM_STR);
                $stmt->execute();
                $data = $stmt->fetchAll();
            } catch (\Exception $e) {
                // Si ocurre una excepción, continuar con data vacía
            }
        }

        if ($envio === 'F') {
            return $data;
        } else {
            if ($nivel != 1) {
                foreach ($data as $row) {
                    if (strlen(trim($row[0])) == intval($nivel)) {
                        array_push($lista_balance, $row);
                    }
                }
                return $lista_balance;
            } else {
                return $data;
            }
        }
    }

    private function reordenar_plan_contable($cod_anio, $cod_empresa)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.REORDENAR_PLAN_CONTABLE 
											@COD_ANIO = ?,
											@COD_EMPRESA = ?');

        $stmt->bindParam(1, $cod_anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->execute();

        return 1;
    }


}

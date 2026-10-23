<?php

namespace App\Traits;

use App\Modelos\WEBHistorialMigrar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBViewMigrarCompras;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;

use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\CMPOrden;
use App\Modelos\STDEmpresa;
use App\Modelos\WEBCuentaDetraccion;
use App\Modelos\CMPCategoria;
use App\Modelos\WEBCuentaContable;
use App\Modelos\FeDocumentoGeolocalizacion;

use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use PDO;

trait ComprasTraits
{

    private function con_datos_de_la_pc($device,$fedocumento,$accion) {

        // Capturar información del dispositivo desde JavaScript
        $deviceInfo = [];
        if ($device) {
            $deviceInfo = json_decode($device, true);
            $documento                              =   new FeDocumentoGeolocalizacion;
            $documento->ID_DOCUMENTO                =   $fedocumento->ID_DOCUMENTO;
            $documento->ITEM                        =   1;
            $documento->FECHA                       =   date_format(date_create(date('Ymd h:i:s')), 'Ymd h:i:s');
            $usuario_meta = Session::get('usuario_meta');
            $documento->USUARIO_ID                  =   $usuario_meta ? $usuario_meta->id : '';
            $documento->USUARIO_NOMBRE              =   $usuario_meta ? $usuario_meta->nombre : '';
            $documento->ACCION                      =   $accion;
            $documento->ID                          =   $deviceInfo['fingerprint'];
            $documento->IP                          =   $deviceInfo['ip'];
            $documento->NAVEGADOR                   =   $deviceInfo['navegador'];
            $documento->RESOLUCION                  =   $deviceInfo['resolucion'];
            $documento->MEMORIA                     =   $deviceInfo['memoria'];
            $documento->NUCLEO                      =   $deviceInfo['nucleos'];
            $documento->GPU                         =   $deviceInfo['gpu'];
            $documento->TIMEZONE                    =   $deviceInfo['timezone'];
            $documento->IDIOMA                      =   $deviceInfo['idioma'];
            $documento->PLATAFORMA                  =   $deviceInfo['plataforma'];
            $documento->DISPOSITIVO                 =   $deviceInfo['tipo_dispositivo'];
            $documento->SISTEMA_OPERATIVO           =   $deviceInfo['sistema_operativo'];
            $documento->ES_TACTIL                   =   $deviceInfo['es_tactil'];
            $documento->save();
        }

    }

    public function co_detalle_asiento_reversion($cuentas_id, $asientos_igv, $periodo, $empresa_id, $moneda_id, $moneda, $monto_total, $tipo_cambio, $cuenta_igv_rev, $monto_total_nc)
    {

        $array_detalle_asiento = array();
        $linea = 1;
        $cuentacontable = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $periodo->COD_ANIO)
            ->where('nro_cuenta', '=', $cuenta_igv_rev)
            ->where('activo', '=', 1)
            ->first();

        $monto_total_debe = 0;
        $monto_total_haber = $monto_total;
        $monto_total_dolar_debe = 0;
        $monto_total_dola_haber = $monto_total * $tipo_cambio->CAN_COMPRA_SBS;


        $array_nuevo_asiento = array();
        $array_nuevo_asiento = array(
            "linea" => $linea,
            "cuenta_id" => $cuentacontable->id,
            "cuenta_nrocuenta" => $cuentacontable->nro_cuenta,
            "glosa" => $cuentacontable->nombre,
            "fecha" => substr($periodo->FEC_FIN, 0, 10),
            "empresa_id" => $empresa_id,
            "moneda_id" => $moneda_id,
            "moneda" => $moneda,

            "total_debe" => $monto_total_debe,
            "total_haber" => $monto_total_haber,
            "total_debe_dolar" => $monto_total_dolar_debe,
            "total_haber_dolar" => $monto_total_dola_haber,
            "asientoreversion_id" => '',
            "asientoreversiondetalle_id" => '',

            "COD_EMPR_CLI_REF" => '',
            "TXT_EMPR_CLI_REF" => '',
            "DOCUMENTO_REF" => '',

        );


        array_push($array_detalle_asiento, $array_nuevo_asiento);


        if ($monto_total_nc > 0) {

            $linea = $linea + 1;
            $cuentacontable = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
                ->where('anio', '=', $periodo->COD_ANIO)
                ->where('nro_cuenta', '=', $cuenta_igv_rev)
                ->where('activo', '=', 1)
                ->first();

            $monto_total_debe = $monto_total_nc;
            $monto_total_haber = 0;
            $monto_total_dolar_debe = $monto_total_nc * $tipo_cambio->CAN_COMPRA_SBS;
            $monto_total_dola_haber = 0;

            $array_nuevo_asiento = array();
            $array_nuevo_asiento = array(
                "linea" => $linea,
                "cuenta_id" => $cuentacontable->id,
                "cuenta_nrocuenta" => $cuentacontable->nro_cuenta,
                "glosa" => $cuentacontable->nombre,
                "fecha" => substr($periodo->FEC_FIN, 0, 10),
                "empresa_id" => $empresa_id,
                "moneda_id" => $moneda_id,
                "moneda" => $moneda,

                "total_debe" => $monto_total_debe,
                "total_haber" => $monto_total_haber,
                "total_debe_dolar" => $monto_total_dolar_debe,
                "total_haber_dolar" => $monto_total_dola_haber,
                "asientoreversion_id" => '',
                "asientoreversiondetalle_id" => '',

                "COD_EMPR_CLI_REF" => '',
                "TXT_EMPR_CLI_REF" => '',
                "DOCUMENTO_REF" => '',


            );

            array_push($array_detalle_asiento, $array_nuevo_asiento);

        }


        $listacuentas = WEBAsiento::whereIn('COD_ASIENTO', $asientos_igv)
            ->orderby('COD_ASIENTO', 'asc')
            ->get();

        $linea = $linea + 1;
        $CAN_TOTAL = 0;

        foreach ($listacuentas as $indexa => $itema) {

            $listacuentasdetallle = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $itema->COD_ASIENTO)
                ->where('COD_ESTADO', '=', 1)
                ->whereNotIn('COD_CUENTA_CONTABLE', $cuentas_id)
                ->where('TXT_CUENTA_CONTABLE', 'not like', '4%')
                ->where('IND_PRODUCTO', '<>', '2')
                ->orderby('COD_ASIENTO', 'asc')
                ->orderby('NRO_LINEA', 'asc')
                ->get();
            $detallemovimient_igv = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $itema->COD_ASIENTO)
                ->whereIn('COD_CUENTA_CONTABLE', $cuentas_id)
                ->first();

            $CAN_TOTAL = $itema->CAN_TOTAL_DEBE;

            $COD_EMPR_CLI_REF = $itema->COD_EMPR_CLI;
            $TXT_EMPR_CLI_REF = $itema->TXT_EMPR_CLI;
            $DOCUMENTO_REF = $itema->NRO_SERIE . '-' . $itema->NRO_DOC;


            $monto_total_igv = ($detallemovimient_igv->CAN_DEBE_MN + $detallemovimient_igv->CAN_HABER_MN);
            $monto_total_sum = 0;

            foreach ($listacuentasdetallle as $index => $item) {

                $monto_total = 0;
                $monto_total_dolar = 0;
                $partida = 'H';

                if (count($detallemovimient_igv) > 0) {
                    $monto_total = number_format((($item->CAN_DEBE_MN + $item->CAN_HABER_MN) * 0.18), 4, '.', '');
                    $monto_total_sum = $monto_total_sum + $monto_total;

                }

                if (count($listacuentasdetallle) == ($index + 1)) {
                    if ($monto_total_igv <> $monto_total_sum) {
                        if ($monto_total_igv > $monto_total_sum) {
                            $monto_total = $monto_total + ($monto_total_igv - $monto_total_sum);
                        }
                        if ($monto_total_igv < $monto_total_sum) {
                            $monto_total = $monto_total - ($monto_total_sum - $monto_total_igv);
                        }

                    }
                }

                $cuentacontable = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
                    ->where('anio', '=', $periodo->COD_ANIO)
                    ->where('nro_cuenta', '=', $item->TXT_CUENTA_CONTABLE)
                    ->where('activo', '=', 1)
                    ->first();

                $glosa = trim($itema->TXT_CATEGORIA_TIPO_DOCUMENTO) . ' (' . $itema->NRO_SERIE . '-' . $itema->NRO_DOC . ' ) // ' . $item->TXT_GLOSA;

                if ($item->CAN_DEBE_MN > 0) {
                    $partida = 'D';
                }

                if ($partida == 'D') {
                    $monto_total_debe = $monto_total;
                    $monto_total_haber = 0;
                    $monto_total_dolar_debe = $monto_total * $tipo_cambio->CAN_COMPRA_SBS;
                    $monto_total_dola_haber = 0;

                } else {
                    $monto_total_debe = 0;
                    $monto_total_haber = $monto_total;
                    $monto_total_dolar_debe = 0;
                    $monto_total_dola_haber = $monto_total * $tipo_cambio->CAN_COMPRA_SBS;

                }

                $array_nuevo_asiento = array();
                $array_nuevo_asiento = array(
                    "linea" => $linea,
                    "cuenta_id" => $cuentacontable->id,
                    "cuenta_nrocuenta" => $cuentacontable->nro_cuenta,
                    "glosa" => $glosa,
                    "fecha" => substr($periodo->FEC_FIN, 0, 10),
                    "empresa_id" => $empresa_id,
                    "moneda_id" => $moneda_id,
                    "moneda" => $moneda,
                    "total_debe" => $monto_total_debe,
                    "total_haber" => $monto_total_haber,
                    "total_debe_dolar" => $monto_total_dolar_debe,
                    "total_haber_dolar" => $monto_total_dola_haber,
                    "asientoreversion_id" => $itema->COD_ASIENTO,
                    "asientoreversiondetalle_id" => $item->COD_ASIENTO_MOVIMIENTO,

                    "COD_EMPR_CLI_REF" => $COD_EMPR_CLI_REF,
                    "TXT_EMPR_CLI_REF" => $TXT_EMPR_CLI_REF,
                    "DOCUMENTO_REF" => $DOCUMENTO_REF,

                );

                array_push($array_detalle_asiento, $array_nuevo_asiento);
                $linea = $linea + 1;

            }

        }

        return $array_detalle_asiento;

    }


    private function co_array_cuentas_asiento_reversion_igv($anio, $empresa_id)
    {

        $array_cuentas = WEBCuentaContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->whereIn('nro_cuenta', ['401111', '401161'])
            ->pluck('id')
            ->toArray();
        return $array_cuentas;

    }


    private function co_array_asientos_igv_reversion_igv($anio, $empresa_id, $periodo_id, $cuentas_id)
    {

        $array_asientos = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientos.COD_ASIENTO', '=', 'WEB.asientomovimientos.COD_ASIENTO')
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientomovimientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->whereIn('WEB.asientomovimientos.COD_CUENTA_CONTABLE', $cuentas_id)
            ->groupBy('WEB.asientomovimientos.COD_ASIENTO')
            ->select('WEB.asientomovimientos.COD_ASIENTO')
            ->pluck('COD_ASIENTO')
            ->toArray();
        return $array_asientos;
    }

    private function co_reversion_monto_total_asiento($cuentas_id, $asientos_igv)
    {
        $monto_total = 0;

        $l_monto_total = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientos.COD_ASIENTO', '=', 'WEB.asientomovimientos.COD_ASIENTO')
            ->whereIn('WEB.asientomovimientos.COD_ASIENTO', $asientos_igv)
            ->whereIn('WEB.asientomovimientos.COD_CUENTA_CONTABLE', $cuentas_id)
            ->where('WEB.asientomovimientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_DOCUMENTO', '<>', 'TDO0000000000007')
            ->select(DB::raw('  SUM(WEB.asientomovimientos.CAN_DEBE_MN) AS CAN_DEBE_MN,
                                                            SUM(WEB.asientomovimientos.CAN_HABER_MN) AS CAN_HABER_MN'))
            ->first();

        if (count($monto_total) > 0) {
            $monto_total = $l_monto_total->CAN_DEBE_MN + $l_monto_total->CAN_HABER_MN;
        }

        return $monto_total;

    }

    private function co_reversion_monto_total_nc_asiento($cuentas_id, $asientos_igv)
    {
        $monto_total = 0;

        $l_monto_total = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientos.COD_ASIENTO', '=', 'WEB.asientomovimientos.COD_ASIENTO')
            ->whereIn('WEB.asientomovimientos.COD_ASIENTO', $asientos_igv)
            ->whereIn('WEB.asientomovimientos.COD_CUENTA_CONTABLE', $cuentas_id)
            ->where('WEB.asientomovimientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_DOCUMENTO', '=', 'TDO0000000000007')
            ->select(DB::raw('  SUM(WEB.asientomovimientos.CAN_DEBE_MN) AS CAN_DEBE_MN,
                                                            SUM(WEB.asientomovimientos.CAN_HABER_MN) AS CAN_HABER_MN'))
            ->first();

        if (count($monto_total) > 0) {
            $monto_total = $l_monto_total->CAN_DEBE_MN + $l_monto_total->CAN_HABER_MN;
        }

        return $monto_total;

    }


    public function co_existe_asiento_reversion($empresa_id, $asiento)
    {

        $ind_existe = 0;

        $asiento = WEBAsiento::where('TXT_REFERENCIA', '=', $asiento->COD_ASIENTO)
            ->where('COD_ESTADO', '=', 1)
            ->first();


        if (count($asiento) > 0) {
            $ind_existe = 1;
        }


        return $ind_existe;

    }


    public function co_cabecera_asiento($periodo, $empresa_id, $monto_total, $glosa, $moneda_id, $moneda, $tipo_cambio, $tipo_referencia, $referencia)
    {

        $array_detalle_asiento = array();

        $array_nuevo_asiento = array();
        $array_nuevo_asiento = array(
            "periodo_id" => $periodo->COD_PERIODO,
            "nombre_periodo" => $periodo->TXT_NOMBRE,
            "fecha" => substr($periodo->FEC_FIN, 0, 10),
            "empresa_id" => $empresa_id,
            "glosa" => $glosa,
            "tipo_referencia" => $tipo_referencia,
            "referencia" => $referencia,
            "tipo_cambio" => $tipo_cambio,
            "moneda_id" => $moneda_id,
            "moneda" => $moneda,
            "total_debe" => $monto_total,
            "total_haber" => $monto_total,
        );

        array_push($array_detalle_asiento, $array_nuevo_asiento);
        return $array_detalle_asiento;

    }


    public function co_detalle_asiento($asiento_id, $periodo, $empresa_id, $moneda_id, $moneda, $tipo_cambio, $asiento)
    {

        $array_detalle_asiento = array();


        ///////////////////////////////// (4) //////////////////////////////////////
        $detalle_4 = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            ->where('TXT_CUENTA_CONTABLE', 'like', '4%')
            ->first();

        $detalle_6 = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            ->where('TXT_CUENTA_CONTABLE', 'like', '6%')
            ->first();

        $array_nuevo_asiento = array();
        $array_nuevo_asiento = array(
            "linea" => 1,
            "cuenta_id" => $detalle_4->COD_CUENTA_CONTABLE,
            "cuenta_nrocuenta" => $detalle_4->TXT_CUENTA_CONTABLE,
            "glosa" => $detalle_4->TXT_GLOSA,
            "empresa_id" => $empresa_id,
            "moneda_id" => $moneda_id,
            "moneda" => $moneda,
            "total_debe" => $detalle_6->CAN_DEBE_MN,
            "total_haber" => $detalle_6->CAN_HABER_MN,
            "total_debe_dolar" => $detalle_6->CAN_DEBE_ME,
            "total_haber_dolar" => $detalle_6->CAN_HABER_ME
        );

        array_push($array_detalle_asiento, $array_nuevo_asiento);

        ///////////////////////////////// (401111 IGV) //////////////////////////////////////

        $detalle_16 = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            ->where('TXT_CUENTA_CONTABLE', 'like', '16%')
            ->first();

        $cuenta = WEBCuentaContable::where('anio', '=', $periodo->COD_ANIO)
            ->where('empresa_id', '=', $empresa_id)
            ->where('nro_cuenta', '=', '401111')
            ->first();

        $array_nuevo_asiento = array();
        $array_nuevo_asiento = array(
            "linea" => 2,
            "cuenta_id" => $cuenta->id,
            "cuenta_nrocuenta" => $cuenta->nro_cuenta,
            "glosa" => $cuenta->nombre,
            "empresa_id" => $empresa_id,
            "moneda_id" => $moneda_id,
            "moneda" => $moneda,
            "total_debe" => $detalle_16->CAN_DEBE_MN,
            "total_haber" => $detalle_16->CAN_HABER_MN,
            "total_debe_dolar" => $detalle_16->CAN_DEBE_ME,
            "total_haber_dolar" => $detalle_16->CAN_HABER_ME
        );

        array_push($array_detalle_asiento, $array_nuevo_asiento);


        ///////////////////////////////// (401111 IGV) //////////////////////////////////////

        $nro_cuenta_construido = substr($detalle_4->TXT_CUENTA_CONTABLE, 0, 2) . '12' . substr($detalle_4->TXT_CUENTA_CONTABLE, -2);

        $cuenta = WEBCuentaContable::where('anio', '=', $periodo->COD_ANIO)
            ->where('empresa_id', '=', $empresa_id)
            ->where('nro_cuenta', '=', $nro_cuenta_construido)
            ->first();

        $array_nuevo_asiento = array();
        $array_nuevo_asiento = array(
            "linea" => 3,
            "cuenta_id" => $cuenta->id,
            "cuenta_nrocuenta" => $cuenta->nro_cuenta,
            "glosa" => $cuenta->nombre,
            "empresa_id" => $empresa_id,
            "moneda_id" => $moneda_id,
            "moneda" => $moneda,
            "total_debe" => $detalle_4->CAN_DEBE_MN,
            "total_haber" => $detalle_4->CAN_HABER_MN,
            "total_debe_dolar" => $detalle_4->CAN_DEBE_ME,
            "total_haber_dolar" => $detalle_4->CAN_HABER_ME
        );

        array_push($array_detalle_asiento, $array_nuevo_asiento);

        return $array_detalle_asiento;

    }


    public function co_detalle_asiento_compra($asiento_id, $periodo, $empresa_id, $moneda_id, $moneda, $tipo_cambio, $asiento)
    {

        $array_detalle_asiento = array();


        ///////////////////////////////// (4) //////////////////////////////////////
        $detalle_4 = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            ->where('TXT_CUENTA_CONTABLE', 'like', '4%')
            ->first();

        $detalle_16 = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            ->where('TXT_CUENTA_CONTABLE', 'like', '16%')
            ->first();

        $array_nuevo_asiento = array();
        $array_nuevo_asiento = array(
            "linea" => 1,
            "cuenta_id" => $detalle_4->COD_CUENTA_CONTABLE,
            "cuenta_nrocuenta" => $detalle_4->TXT_CUENTA_CONTABLE,
            "glosa" => $detalle_4->TXT_GLOSA,
            "empresa_id" => $empresa_id,
            "moneda_id" => $moneda_id,
            "moneda" => $moneda,
            "total_debe" => $detalle_16->CAN_DEBE_MN,
            "total_haber" => $detalle_16->CAN_HABER_MN,
            "total_debe_dolar" => $detalle_16->CAN_DEBE_ME,
            "total_haber_dolar" => $detalle_16->CAN_HABER_ME
        );

        array_push($array_detalle_asiento, $array_nuevo_asiento);

        ///////////////////////////////// (4) //////////////////////////////////////

        $detalle_16 = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            ->where('TXT_CUENTA_CONTABLE', 'like', '16%')
            ->first();

        $array_nuevo_asiento = array();
        $array_nuevo_asiento = array(
            "linea" => 2,
            "cuenta_id" => $detalle_16->COD_CUENTA_CONTABLE,
            "cuenta_nrocuenta" => $detalle_16->TXT_CUENTA_CONTABLE,
            "glosa" => $detalle_16->TXT_GLOSA,
            "empresa_id" => $empresa_id,
            "moneda_id" => $moneda_id,
            "moneda" => $moneda,
            "total_debe" => $detalle_16->CAN_HABER_MN,
            "total_haber" => $detalle_16->CAN_DEBE_MN,
            "total_debe_dolar" => $detalle_16->CAN_HABER_ME,
            "total_haber_dolar" => $detalle_16->CAN_DEBE_ME
        );

        array_push($array_detalle_asiento, $array_nuevo_asiento);

        return $array_detalle_asiento;

    }

    private function ejecutarAsientosIUDConSalida(
        $IND_TIPO_OPERACION = 'I',
        $COD_ASIENTO = '',
        $COD_EMPR = '',
        $COD_CENTRO = '',
        $COD_PERIODO = '',
        $COD_CATEGORIA_TIPO_ASIENTO = '',
        $TXT_CATEGORIA_TIPO_ASIENTO = '',
        $NRO_ASIENTO = '',
        $FEC_ASIENTO = '1901-01-01',
        $TXT_GLOSA = '',
        $COD_CATEGORIA_ESTADO_ASIENTO = '',
        $TXT_CATEGORIA_ESTADO_ASIENTO = '',
        $COD_CATEGORIA_MONEDA = '',
        $TXT_CATEGORIA_MONEDA = '',
        $CAN_TIPO_CAMBIO = 0,
        $CAN_TOTAL_DEBE = 0,
        $CAN_TOTAL_HABER = 0,
        $COD_ASIENTO_EXTORNO = '',
        $COD_ASIENTO_EXTORNADO = '',
        $IND_EXTORNO = 0,
        $COD_ASIENTO_MODELO = '',
        $TXT_TIPO_REFERENCIA = '',
        $TXT_REFERENCIA = '',
        $COD_ESTADO = 0,
        $COD_USUARIO_REGISTRO = '',
        $COD_MOTIVO_EXTORNO = '',
        $GLOSA_EXTORNO = '',
        $COD_EMPR_CLI = '',
        $TXT_EMPR_CLI = '',
        $COD_CATEGORIA_TIPO_DOCUMENTO = '',
        $TXT_CATEGORIA_TIPO_DOCUMENTO = '',
        $NRO_SERIE = '',
        $NRO_DOC = '',
        $FEC_DETRACCION = '1901-01-01',
        $NRO_DETRACCION = '',
        $CAN_DESCUENTO_DETRACCION = 0,
        $CAN_TOTAL_DETRACCION = 0,
        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = '',
        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '',
        $NRO_SERIE_REF = '',
        $NRO_DOC_REF = '',
        $FEC_VENCIMIENTO = '1901-01-01',
        $IND_AFECTO = 0,
        $COD_CATEGORIA_MONEDA_CONVERSION = '',
        $TXT_CATEGORIA_MONEDA_CONVERSION = ''
    ) {
        $pdo = DB::connection()->getPdo();

        $PREFIJO = 'ASTSIC';

        // OJO: ejecutamos el proc y capturamos la salida
        $sql = "
        DECLARE @COD_ASIENTO_OUT CHAR(16) = :COD_ASIENTO;

        EXEC [WEB].[ASIENTOS_IUD_PREFIJO]
            @IND_TIPO_OPERACION = :IND_TIPO_OPERACION,
            @COD_ASIENTO = @COD_ASIENTO_OUT OUTPUT,
            @COD_EMPR = :COD_EMPR,
            @COD_CENTRO = :COD_CENTRO,
            @COD_PERIODO = :COD_PERIODO,
            @COD_CATEGORIA_TIPO_ASIENTO = :COD_CATEGORIA_TIPO_ASIENTO,
            @TXT_CATEGORIA_TIPO_ASIENTO = :TXT_CATEGORIA_TIPO_ASIENTO,
            @NRO_ASIENTO = :NRO_ASIENTO,
            @FEC_ASIENTO = :FEC_ASIENTO,
            @TXT_GLOSA = :TXT_GLOSA,
            @COD_CATEGORIA_ESTADO_ASIENTO = :COD_CATEGORIA_ESTADO_ASIENTO,
            @TXT_CATEGORIA_ESTADO_ASIENTO = :TXT_CATEGORIA_ESTADO_ASIENTO,
            @COD_CATEGORIA_MONEDA = :COD_CATEGORIA_MONEDA,
            @TXT_CATEGORIA_MONEDA = :TXT_CATEGORIA_MONEDA,
            @CAN_TIPO_CAMBIO = :CAN_TIPO_CAMBIO,
            @CAN_TOTAL_DEBE = :CAN_TOTAL_DEBE,
            @CAN_TOTAL_HABER = :CAN_TOTAL_HABER,
            @COD_ASIENTO_EXTORNO = :COD_ASIENTO_EXTORNO,
            @COD_ASIENTO_EXTORNADO = :COD_ASIENTO_EXTORNADO,
            @IND_EXTORNO = :IND_EXTORNO,
            @COD_ASIENTO_MODELO = :COD_ASIENTO_MODELO,
            @TXT_TIPO_REFERENCIA = :TXT_TIPO_REFERENCIA,
            @TXT_REFERENCIA = :TXT_REFERENCIA,
            @COD_ESTADO = :COD_ESTADO,
            @COD_USUARIO_REGISTRO = :COD_USUARIO_REGISTRO,
            @COD_MOTIVO_EXTORNO = :COD_MOTIVO_EXTORNO,
            @GLOSA_EXTORNO = :GLOSA_EXTORNO,
            @COD_EMPR_CLI = :COD_EMPR_CLI,
            @TXT_EMPR_CLI = :TXT_EMPR_CLI,
            @COD_CATEGORIA_TIPO_DOCUMENTO = :COD_CATEGORIA_TIPO_DOCUMENTO,
            @TXT_CATEGORIA_TIPO_DOCUMENTO = :TXT_CATEGORIA_TIPO_DOCUMENTO,
            @NRO_SERIE = :NRO_SERIE,
            @NRO_DOC = :NRO_DOC,
            @FEC_DETRACCION = :FEC_DETRACCION,
            @NRO_DETRACCION = :NRO_DETRACCION,
            @CAN_DESCUENTO_DETRACCION = :CAN_DESCUENTO_DETRACCION,
            @CAN_TOTAL_DETRACCION = :CAN_TOTAL_DETRACCION,
            @COD_CATEGORIA_TIPO_DOCUMENTO_REF = :COD_CATEGORIA_TIPO_DOCUMENTO_REF,
            @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = :TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
            @NRO_SERIE_REF = :NRO_SERIE_REF,
            @NRO_DOC_REF = :NRO_DOC_REF,
            @FEC_VENCIMIENTO = :FEC_VENCIMIENTO,
            @IND_AFECTO = :IND_AFECTO,
            @COD_CATEGORIA_MONEDA_CONVERSION = :COD_CATEGORIA_MONEDA_CONVERSION,
            @TXT_CATEGORIA_MONEDA_CONVERSION = :TXT_CATEGORIA_MONEDA_CONVERSION,
            @PREFIJO = :PREFIJO;
        SELECT @COD_ASIENTO_OUT AS COD_ASIENTO;
    ";

        $stmt = $pdo->prepare($sql);

        // BIND DEL NUEVO PARÁMETRO
        $stmt->bindValue(':COD_ASIENTO', $COD_ASIENTO);
        // Bind de parámetros (los mismos que ya tienes)
        $stmt->bindValue(':IND_TIPO_OPERACION', $IND_TIPO_OPERACION);
        $stmt->bindValue(':COD_EMPR', $COD_EMPR);
        $stmt->bindValue(':COD_CENTRO', $COD_CENTRO);
        $stmt->bindValue(':COD_PERIODO', $COD_PERIODO);
        $stmt->bindValue(':COD_CATEGORIA_TIPO_ASIENTO', $COD_CATEGORIA_TIPO_ASIENTO);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_ASIENTO', $TXT_CATEGORIA_TIPO_ASIENTO);
        $stmt->bindValue(':NRO_ASIENTO', $NRO_ASIENTO);
        $stmt->bindValue(':FEC_ASIENTO', $FEC_ASIENTO);
        $stmt->bindValue(':TXT_GLOSA', $TXT_GLOSA);
        $stmt->bindValue(':COD_CATEGORIA_ESTADO_ASIENTO', $COD_CATEGORIA_ESTADO_ASIENTO);
        $stmt->bindValue(':TXT_CATEGORIA_ESTADO_ASIENTO', $TXT_CATEGORIA_ESTADO_ASIENTO);
        $stmt->bindValue(':COD_CATEGORIA_MONEDA', $COD_CATEGORIA_MONEDA);
        $stmt->bindValue(':TXT_CATEGORIA_MONEDA', $TXT_CATEGORIA_MONEDA);
        $stmt->bindValue(':CAN_TIPO_CAMBIO', $CAN_TIPO_CAMBIO);
        $stmt->bindValue(':CAN_TOTAL_DEBE', $CAN_TOTAL_DEBE);
        $stmt->bindValue(':CAN_TOTAL_HABER', $CAN_TOTAL_HABER);
        $stmt->bindValue(':COD_ASIENTO_EXTORNO', $COD_ASIENTO_EXTORNO);
        $stmt->bindValue(':COD_ASIENTO_EXTORNADO', $COD_ASIENTO_EXTORNADO);
        $stmt->bindValue(':IND_EXTORNO', $IND_EXTORNO);
        $stmt->bindValue(':COD_ASIENTO_MODELO', $COD_ASIENTO_MODELO);
        $stmt->bindValue(':TXT_TIPO_REFERENCIA', $TXT_TIPO_REFERENCIA);
        $stmt->bindValue(':TXT_REFERENCIA', $TXT_REFERENCIA);
        $stmt->bindValue(':COD_ESTADO', $COD_ESTADO);
        $stmt->bindValue(':COD_USUARIO_REGISTRO', $COD_USUARIO_REGISTRO);
        $stmt->bindValue(':COD_MOTIVO_EXTORNO', $COD_MOTIVO_EXTORNO);
        $stmt->bindValue(':GLOSA_EXTORNO', $GLOSA_EXTORNO);
        $stmt->bindValue(':COD_EMPR_CLI', $COD_EMPR_CLI);
        $stmt->bindValue(':TXT_EMPR_CLI', $TXT_EMPR_CLI);
        $stmt->bindValue(':COD_CATEGORIA_TIPO_DOCUMENTO', $COD_CATEGORIA_TIPO_DOCUMENTO);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_DOCUMENTO', $TXT_CATEGORIA_TIPO_DOCUMENTO);
        $stmt->bindValue(':NRO_SERIE', $NRO_SERIE);
        $stmt->bindValue(':NRO_DOC', $NRO_DOC);
        $stmt->bindValue(':FEC_DETRACCION', $FEC_DETRACCION);
        $stmt->bindValue(':NRO_DETRACCION', $NRO_DETRACCION);
        $stmt->bindValue(':CAN_DESCUENTO_DETRACCION', $CAN_DESCUENTO_DETRACCION);
        $stmt->bindValue(':CAN_TOTAL_DETRACCION', $CAN_TOTAL_DETRACCION);
        $stmt->bindValue(':COD_CATEGORIA_TIPO_DOCUMENTO_REF', $COD_CATEGORIA_TIPO_DOCUMENTO_REF);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_DOCUMENTO_REF', $TXT_CATEGORIA_TIPO_DOCUMENTO_REF);
        $stmt->bindValue(':NRO_SERIE_REF', $NRO_SERIE_REF);
        $stmt->bindValue(':NRO_DOC_REF', $NRO_DOC_REF);
        $stmt->bindValue(':FEC_VENCIMIENTO', $FEC_VENCIMIENTO);
        $stmt->bindValue(':IND_AFECTO', $IND_AFECTO);
        $stmt->bindValue(':COD_CATEGORIA_MONEDA_CONVERSION', $COD_CATEGORIA_MONEDA_CONVERSION);
        $stmt->bindValue(':TXT_CATEGORIA_MONEDA_CONVERSION', $TXT_CATEGORIA_MONEDA_CONVERSION);
        $stmt->bindValue(':PREFIJO', $PREFIJO);
        // Ejecutamos
        $stmt->execute();

        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {}

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Devolvemos el código generado
        return $row ? $row['COD_ASIENTO'] : null;
    }

    private function ejecutarAsientosMovimientosIUDConSalida(array $params)
    {
        $pdo = DB::connection()->getPdo();

        $PREFIJO = 'MOVSIC';

        $sql = "
    DECLARE @COD_ASIENTO_MOVIMIENTO_OUT CHAR(16) = :asientoMovimiento;

    EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
        @IND_TIPO_OPERACION       = :op,
        @COD_ASIENTO_MOVIMIENTO   = @COD_ASIENTO_MOVIMIENTO_OUT OUTPUT,
        @COD_EMPR                 = :empresa,
        @COD_CENTRO               = :centro,
        @COD_ASIENTO              = :asiento,
        @COD_CUENTA_CONTABLE      = :cuenta,
        @TXT_CUENTA_CONTABLE      = :txtCuenta,
        @TXT_GLOSA                = :glosa,
        @CAN_DEBE_MN              = :debeMN,
        @CAN_HABER_MN             = :haberMN,
        @CAN_DEBE_ME              = :debeME,
        @CAN_HABER_ME             = :haberME,
        @NRO_LINEA                = :linea,
        @COD_CUO                  = :codCuo,
        @IND_EXTORNO              = :indExtorno,
        @TXT_TIPO_REFERENCIA      = :txtTipoReferencia,
        @TXT_REFERENCIA           = :txtReferencia,
        @COD_ESTADO               = :codEstado,
        @COD_USUARIO_REGISTRO     = :codUsuario,
        @COD_DOC_CTBLE_REF        = :codDocCtableRef,
        @COD_ORDEN_REF            = :codOrdenRef,
        @IND_PRODUCTO             = :indProducto,
        @COD_PRODUCTO             = :codProducto,
        @TXT_NOMBRE_PRODUCTO      = :txtNombreProducto,
        @COD_LOTE                 = :codLote,
        @NRO_LINEA_PRODUCTO       = :nroLineaProducto,
        @COD_EMPR_CLI_REF         = :codEmprCliRef,
        @TXT_EMPR_CLI_REF         = :txtEmprCliRef,
        @DOCUMENTO_REF            = :documentoRef,
        @PREFIJO                  = :prefijo;
    SELECT @COD_ASIENTO_MOVIMIENTO_OUT AS COD_ASIENTO_MOVIMIENTO;
    ";

        $stmt = $pdo->prepare($sql);

        // 1. Forzamos el bind del prefijo primero o lo añadimos al array
        $params['prefijo'] = $PREFIJO;

        // Bind automático usando foreach
        foreach ($params as $key => $value) {
            // 2. Bind manual o mediante foreach con validación
            foreach ($params as $key => $value) {
                // Importante: PDO necesita saber si el parámetro existe en el string SQL
                if (strpos($sql, ":$key") !== false) {
                    $stmt->bindValue(":$key", $value);
                }
            }
        }

        $stmt->execute();

        // Avanzar hasta obtener el SELECT final
        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {}

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $row['COD_ASIENTO_MOVIMIENTO'] : null;

    }

    private function co_existe_asiento_diario_compra($cod_contable, $tipo_asiento, $objeto)
    {

        $asiento = WEBAsiento::where('TXT_REFERENCIA', '=', $cod_contable)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento)
            ->where('COD_OBJETO_ORIGEN', '=', $objeto)
            ->where('COD_CATEGORIA_ESTADO_ASIENTO', '<>', 'IACHTE0000000024')
            ->first();


        return $asiento;
    }

    private function generar_destinos_compras($anio, $empresa, $cod_asiento, $cod_asiento_movimiento, $cod_usuario)
    {

        $stmt2 = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS 
											@ANIO = ?,
											@EMPRESA = ?,
											@COD_ASIENTO_R = ?,
											@COD_ASIENTO_MOVIMIENTO_R = ?,
											@COD_USUARIO = ?');

        $stmt2->bindParam(1, $anio, PDO::PARAM_STR);
        $stmt2->bindParam(2, $empresa, PDO::PARAM_STR);
        $stmt2->bindParam(3, $cod_asiento, PDO::PARAM_STR);
        $stmt2->bindParam(4, $cod_asiento_movimiento, PDO::PARAM_STR);
        $stmt2->bindParam(5, $cod_usuario, PDO::PARAM_STR);
        $stmt2->execute();

    }

    private function calcular_totales_compras($cod_asiento)
    {

        $stmt2 = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ACTUALIZAR_ASIENTO_COMPRAS_TOTALES 
											@COD_ASIENTO = ?');

        $stmt2->bindParam(1, $cod_asiento, PDO::PARAM_STR);
        $stmt2->execute();

    }

    private function co_asignar_asiento_diario_compra($anio, $empresa, $cod_contable, $tipo_asiento, $documento_anulado, $asiento_modelo_id)
    {

        $existe = '1';

        $stmt2 = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.APLICAR_ASIENTO_MODELO 
											@anio = ?,
											@empresa = ?,
											@cod_contable = ?,
											@cod_tipo_asiento = ?,
											@asiento_modelo_id = ?,
											@ind_anulado = ?');

        $stmt2->bindParam(1, $anio, PDO::PARAM_STR);
        $stmt2->bindParam(2, $empresa, PDO::PARAM_STR);
        $stmt2->bindParam(3, $cod_contable, PDO::PARAM_STR);
        $stmt2->bindParam(4, $tipo_asiento, PDO::PARAM_STR);
        $stmt2->bindParam(5, $asiento_modelo_id, PDO::PARAM_STR);
        $stmt2->bindParam(6, $documento_anulado, PDO::PARAM_STR);
        $stmt2->execute();


        $asiento = WEBAsiento::where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000007')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000032')
            ->where('WEB.asientos.COD_OBJETO_ORIGEN', '=', 'COMPRA-DIARIOCOMPRA')
            ->where('WEB.asientos.TXT_REFERENCIA', '=', $cod_contable)
            ->where('WEB.asientos.COD_ESTADO', '=', 1)
            ->first();

        $COD_ASIENTO = $asiento->COD_ASIENTO;


        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.APLICAR_ASIENTO_MODELO_DIARIO 
											@anio = ?,
											@empresa = ?,
											@cod_contable = ?,
											@cod_tipo_asiento = ?,
											@asiento_modelo_id = ?,
											@ind_anulado = ?,
											@COD_ASIENTO = ?');

        $stmt->bindParam(1, $anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_contable, PDO::PARAM_STR);
        $stmt->bindParam(4, $tipo_asiento, PDO::PARAM_STR);
        $stmt->bindParam(5, $asiento_modelo_id, PDO::PARAM_STR);
        $stmt->bindParam(6, $documento_anulado, PDO::PARAM_STR);
        $stmt->bindParam(7, $COD_ASIENTO, PDO::PARAM_STR);
        $stmt->execute();

        return $existe;
    }

    private function co_buscar_asiento_diario_compra($anio, $empresa, $cod_contable, $tipo_asiento, $documento_anulado)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.BUSCAR_ASIENTO_MODELO 
											@anio = ?,
											@empresa = ?,
											@cod_contable = ?,
											@cod_tipo_asiento = ?,
											@ind_anulado = ?');

        $stmt->bindParam(1, $anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_contable, PDO::PARAM_STR);
        $stmt->bindParam(4, $tipo_asiento, PDO::PARAM_STR);
        $stmt->bindParam(5, $documento_anulado, PDO::PARAM_STR);
        $stmt->execute();

        $array_respuesta = array();
        while ($row = $stmt->fetch()) {
            $codigo = $row['codigo'];
            $mensaje = $row['mensaje'];
            $asiento_modelo_id = $row['asiento_modelo_id'];

            $array = array();
            $array = array(
                "codigo" => $codigo,
                "mensaje" => $mensaje,
                "asiento_modelo_id" => $asiento_modelo_id
            );
            array_push($array_respuesta, $array);

        }


        return $array_respuesta;

    }


    private function co_reversion_compra($asiento_id)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.APLICAR_REVERSION_ASIENTO_MODELO 
							@cod_asiento = ?');

        $stmt->bindParam(1, $asiento_id, PDO::PARAM_STR);
        $stmt->execute();


        return $stmt;

    }

    public function co_crear_nombre_compra_detraccion($anio, $mes)
    {
        $identificador = 'D';
        $ruc = Session::get('empresas_meta')->NRO_DOCUMENTO;
        $anio = substr($anio, -2);
        $dd = '00';
        $nombre_archivo = $identificador . $ruc . $anio . $dd . $mes;
        return $nombre_archivo;
    }


    public function co_archivo_ple_compras($anio, $mes, $listadetracciones, $nombre, $path, $periodo_id, $empresa_id)
    {

        if (file_exists($path)) {
            unlink("storage/compras/detraccion/" . $nombre);
        }
        $datos = fopen("storage/compras/detraccion/" . $nombre, "a");
        //llenado de datalle

        $sum_total_detraccion = WEBAsiento::where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientos.CAN_TOTAL_DETRACCION', '>', 0)
            ->sum('CAN_TOTAL_DETRACCION');


        $ruc = Session::get('empresas_meta')->NRO_DOCUMENTO;
        $nombre_empresa = Session::get('empresas_meta')->NOM_EMPR;
        $nombre_empresa = str_pad($nombre_empresa, 35, " ", STR_PAD_RIGHT);
        $anio = substr($anio, -2);
        $dd = '00';
        $mes = str_pad($mes, 2, "0", STR_PAD_LEFT);
        $total = intval($sum_total_detraccion);
        $total = str_pad($total, 15, "0", STR_PAD_LEFT);

        fwrite($datos, '*');
        fwrite($datos, $ruc);
        fwrite($datos, $nombre_empresa);
        fwrite($datos, $anio . $dd . $mes);
        fwrite($datos, $total . PHP_EOL);


        foreach ($listadetracciones as $index => $item) {

            $tipo_documento_pro = $item['tipo_documento_pro'];
            $nro_documento = $item['nro_documento'];
            $nombre_proveedor = $item['nombre_proveedor'];
            $plataforma = $item['plataforma'];
            $codigobienservicio = $item['codigobienservicio'];
            $nro_cuenta = $item['nro_cuenta'];
            $importe = str_pad($item['importe'], 13, "0", STR_PAD_LEFT);
            if ($importe == '') {
                $importe = '0000000000000';
            }
            $tipo_operacion = $item['tipo_operacion'];

            $periodo = $item['periodo'];


            $nro_serie = $item['nro_serie'];
            $nro_correlativo = $item['nro_correlativo'];
            $tipo_documento = $item['tipo_documento'];


            fwrite($datos, $tipo_documento_pro);
            fwrite($datos, $nro_documento);
            fwrite($datos, $nombre_proveedor);
            fwrite($datos, $plataforma);
            fwrite($datos, $codigobienservicio);
            fwrite($datos, $nro_cuenta);
            fwrite($datos, $importe);
            fwrite($datos, $tipo_operacion);
            fwrite($datos, $periodo);

            fwrite($datos, $tipo_documento);
            fwrite($datos, $nro_serie);

            fwrite($datos, $nro_correlativo . PHP_EOL);

        }
        fclose($datos);


        return true;

    }

    private function co_lista_compras_detracciones($anio, $periodo_id, $empresa_id)
    {

        $lista_asiento = WEBAsiento::where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientos.CAN_TOTAL_DETRACCION', '>', 0)
            ->orderby('WEB.asientos.FEC_ASIENTO', 'asc')
            ->get();

        $array_detracciones = array();


        foreach ($lista_asiento as $index => $item) {

            $empresa = STDEmpresa::where('COD_EMPR', '=', $item->COD_EMPR_CLI)->first();
            $cuentadetraccion = WEBCuentaDetraccion::where('DOCUMENTO', '=', $empresa->NRO_DOCUMENTO)->first();
            $categoria = CMPCategoria::where('COD_CATEGORIA', '=', $item->COD_CATEGORIA_TIPO_DOCUMENTO)->first();


            $nro_documento = $empresa->NRO_DOCUMENTO;
            $plataforma = '';
            $codigobienservicio = '';
            $nombre_proveedor = '';
            $tipo_documento_pro = intval($empresa->tipo_documento->CODIGO_SUNAT);
            $nro_cuenta = '';
            $tipo_operacion = '';
            $mes = substr($item->FEC_ASIENTO, 5, 2);
            $mes_01 = str_pad($mes, 2, "0", STR_PAD_LEFT);
            $periodo = $item->periodo->COD_ANIO . $mes_01;
            $tipo_documento = intval($categoria->CODIGO_SUNAT);
            $nro_serie = $item->NRO_SERIE;
            $nro_correlativo = $item->NRO_DOC;


            if (count($cuentadetraccion) > 0) {

                $codigobienservicio = $cuentadetraccion->TIPO_BIEN_SERVICIO;
                $nro_cuenta = $cuentadetraccion->NRO_CUENTA;
                $nro_cuenta = str_pad($nro_cuenta, 11, "0", STR_PAD_LEFT);
                $tipo_operacion = $cuentadetraccion->TIPO_OPERACION;

                if ($codigobienservicio == '40' and $tipo_documento_pro <> '06') {
                    $nombre_proveedor = $empresa->NOM_EMPR;
                }

            }

            $importe = intval($item->CAN_TOTAL_DETRACCION);
            if ($plataforma == '') {
                $plataforma = '0000000000';
            }
            if ($nombre_proveedor == '') {
                $nombre_proveedor = str_pad($nombre_proveedor, 35, " ", STR_PAD_LEFT);
            }
            if ($nro_cuenta == '') {
                $nro_cuenta = str_pad($nro_cuenta, 11, "0", STR_PAD_LEFT);
            }
            $codigobienservicio = str_pad($codigobienservicio, 2, "0", STR_PAD_LEFT);
            $tipo_operacion = str_pad($tipo_operacion, 4, "0", STR_PAD_LEFT);
            $tipo_documento = str_pad($tipo_documento, 2, "0", STR_PAD_LEFT);
            $nro_correlativo = str_pad($nro_correlativo, 8, "0", STR_PAD_LEFT);

            $array_nuevo = array();
            $array_nuevo = array(
                "tipo_documento_pro" => $tipo_documento_pro,
                "nro_documento" => $nro_documento,
                "nombre_proveedor" => $nombre_proveedor,
                "plataforma" => $plataforma,
                "codigobienservicio" => $codigobienservicio,
                "nro_cuenta" => $nro_cuenta,
                "importe" => $importe,
                "tipo_operacion" => $tipo_operacion,
                "periodo" => $periodo,
                "tipo_documento" => $tipo_documento,
                "nro_serie" => $nro_serie,
                "nro_correlativo" => $nro_correlativo,
            );

            array_push($array_detracciones, $array_nuevo);
        }


        return $array_detracciones;

    }

    /**
     * Ejecuta un procedimiento almacenado que devuelve múltiples tablas
     */
    public static function ejecutarSP($sql, $params = [])
    {
        $pdo = DB::connection()->getPdo();

        $stmt = $pdo->prepare($sql);

        // Vincular parámetros dinámicamente
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();

        $resultados = [];
        do {
//            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
//            if ($rows) {
//                $resultados[] = $rows;
//            }
            // consumir aunque no tenga columnas
            if ($stmt->columnCount() > 0) {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    $resultados[] = $rows;
                }
            }
        } while ($stmt->nextRowset());

        return $resultados; // Array de tablas
    }

    private function co_orden_compra_tipo_descuento($orden)
    {

        $sel_tipo_descuento = '';

        //dd(count(trim($orden)));
        if (isset($orden->CAN_DETRACCION)) {
            if ($orden->CAN_DETRACCION > 0) {
                $sel_tipo_descuento = 'DCT0000000000002';
            } else {
                if ($orden->CAN_RETENCION > 0) {
                    $sel_tipo_descuento = 'DCT0000000000001';
                } else {
                    if ($orden->CAN_PERCEPCION > 0) {
                        $sel_tipo_descuento = 'DCT0000000000004';
                    }
                }
            }
        }
        return $sel_tipo_descuento;
    }


    private function co_orden_xdocumento_contable($cod_documento_ctble)
    {

        $orden = '';
        $referencia = CMPReferecenciaAsoc::where('COD_TABLA', '=', $cod_documento_ctble)
            ->where('COD_ESTADO', '=', 1)
            ->where('TXT_TABLA_ASOC', '=', 'CMP.ORDEN')
            ->first();

        if (count($referencia) > 0) {
            $orden = CMPOrden::where('COD_ORDEN', '=', $referencia->COD_TABLA_ASOC)->first();
        }

        return $orden;
    }


    private function co_lista_compras_migrar($anio, $periodo_id, $empresa_id, $serie, $documento)
    {

        $lista_compras = WEBViewMigrarCompras::where('WEB.viewmigrarcompras.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.viewmigrarcompras.COD_EMPR', '=', $empresa_id)
            ->NroSerie($serie)
            ->NroDocumento($documento)
            ->select(DB::raw('WEB.viewmigrarcompras.NRO_SERIE,
													  WEB.viewmigrarcompras.NRO_DOC,
													  WEB.viewmigrarcompras.FEC_EMISION,
													  WEB.viewmigrarcompras.NOM_TIPO_DOC,
													  WEB.viewmigrarcompras.NOM_PROVEEDOR,
													  WEB.viewmigrarcompras.NOM_MONEDA,
													  sum(WEB.viewmigrarcompras.CAN_SUB_TOTAL) as CAN_SUB_TOTAL,
													  sum(WEB.viewmigrarcompras.CAN_IMPUESTO_VTA) as CAN_IMPUESTO_VTA,
													  sum(WEB.viewmigrarcompras.CAN_TOTAL) as CAN_TOTAL,
													  WEB.viewmigrarcompras.NOM_ESTADO,
													  WEB.viewmigrarcompras.COD_DOCUMENTO_CTBLE'))
            ->groupBy('WEB.viewmigrarcompras.NRO_SERIE')
            ->groupBy('WEB.viewmigrarcompras.NRO_DOC')
            ->groupBy('WEB.viewmigrarcompras.FEC_EMISION')
            ->groupBy('WEB.viewmigrarcompras.NOM_TIPO_DOC')
            ->groupBy('WEB.viewmigrarcompras.NOM_PROVEEDOR')
            ->groupBy('WEB.viewmigrarcompras.NOM_MONEDA')
            ->groupBy('WEB.viewmigrarcompras.NOM_ESTADO')
            ->groupBy('WEB.viewmigrarcompras.COD_DOCUMENTO_CTBLE')
            ->get();

        return $lista_compras;

    }


    private function co_lista_compras_asiento($anio, $periodo_id, $empresa_id, $serie, $documento, $array_terminado_diario)
    {

        $lista_compras = WEBAsiento::join('CMP.DOCUMENTO_CTBLE', function ($join) use ($periodo_id, $empresa_id) {
            $join->on('WEB.asientos.TXT_REFERENCIA', '=', 'CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE');
        })
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->NroSerie($serie)
            ->NroDocumento($documento)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000032')
            ->whereNotIn('WEB.asientos.TXT_REFERENCIA', $array_terminado_diario)
            ->select(DB::raw('WEB.asientos.*, 0 AS IND_MERGE'))
            ->orderby('CMP.DOCUMENTO_CTBLE.TXT_EMPR_EMISOR', 'asc')
            ->get();

        foreach ($lista_compras as $index => $item) {
            $submit = DB::select("EXEC WEB.BUSCAR_ORIGEN_DOCUMENTO ?", array($item->TXT_REFERENCIA));
            $item->IND_MERGE = $submit[0]->RESPUESTA;
        }

        return $lista_compras;

    }


    private function co_array_terminado_diario($periodo_id, $empresa_id)
    {

        $lista_compras = WEBAsiento::where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->pluck('TXT_REFERENCIA')
            ->toArray();

        $lista_diario = WEBAsiento::where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000007')
            ->whereIn('TXT_REFERENCIA', $lista_compras)
            ->where('COD_CATEGORIA_ESTADO_ASIENTO', '<>', 'IACHTE0000000024')
            ->where('COD_CATEGORIA_ESTADO_ASIENTO', '<>', 'IACHTE0000000032')
            ->pluck('TXT_REFERENCIA')
            ->toArray();


        return $lista_diario;

    }

    private function co_lista_compras_terminado_asiento($anio, $periodo_id, $empresa_id, $serie, $documento, $array_terminado_diario)
    {

        $lista_compras = WEBAsiento::join('CMP.DOCUMENTO_CTBLE', function ($join) use ($periodo_id, $empresa_id) {
            $join->on('WEB.asientos.TXT_REFERENCIA', '=', 'CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE');
        })
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->NroSerie($serie)
            ->NroDocumento($documento)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->select(DB::raw('WEB.asientos.*, 0 AS IND_MERGE'))
            ->orderby('FEC_USUARIO_MODIF_AUD', 'asc')
            ->get();

        foreach ($lista_compras as $index => $item) {
            $submit = DB::select("EXEC WEB.BUSCAR_ORIGEN_DOCUMENTO ?", array($item->TXT_REFERENCIA));
            $item->IND_MERGE = $submit[0]->RESPUESTA;
        }


        // $lista_compras 			= 	WEBAsiento::join('CMP.DOCUMENTO_CTBLE', function ($join) use ($periodo_id,$empresa_id){
        // 		            $join->on('WEB.asientos.TXT_REFERENCIA', '=', 'CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE');
        // 		        })
        // 							->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
        // 							->where('WEB.asientos.COD_EMPR','=',$empresa_id)
        // 							->NroSerie($serie)
        // 							->NroDocumento($documento)
        // 							->whereIn('WEB.asientos.TXT_REFERENCIA',$array_terminado_diario)
        // 							->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO','=','TAS0000000000007')
        // 							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
        // 				->select(DB::raw('WEB.asientos.*'))
        // 				->union($lista_compras1)
        // 				->orderby('FEC_USUARIO_MODIF_AUD','asc')
        // 							->get();


        return $lista_compras;

    }


    private function co_lista_diarios_terminado_asiento($anio, $periodo_id, $empresa_id, $serie, $documento, $array_terminado_diario)
    {


        $lista_compras = WEBAsiento::join('CMP.DOCUMENTO_CTBLE', function ($join) use ($periodo_id, $empresa_id) {
            $join->on('WEB.asientos.TXT_REFERENCIA', '=', 'CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE');
        })
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', $empresa_id)
            ->NroSerie($serie)
            ->NroDocumento($documento)
            ->whereIn('WEB.asientos.TXT_REFERENCIA', $array_terminado_diario)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000007')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->select(DB::raw('WEB.asientos.*, 0 AS IND_MERGE'))
            //->union($lista_compras1)
            ->orderby('FEC_USUARIO_MODIF_AUD', 'asc')
            ->get();

        foreach ($lista_compras as $index => $item) {
            $submit = DB::select("EXEC WEB.BUSCAR_ORIGEN_DOCUMENTO ?", array($item->TXT_REFERENCIA));
            $item->IND_MERGE = $submit[0]->RESPUESTA;
        }

        return $lista_compras;

    }


    public function co_data_view_compras($cod_documento_ctble)
    {

        $data_compra = WEBViewMigrarCompras::where('WEB.viewmigrarcompras.COD_DOCUMENTO_CTBLE', '=', $cod_documento_ctble)
            ->select(DB::raw('WEB.viewmigrarcompras.NRO_SERIE,
													  WEB.viewmigrarcompras.NRO_DOC,
													  WEB.viewmigrarcompras.FEC_EMISION,
													  WEB.viewmigrarcompras.NOM_TIPO_DOC,
													  WEB.viewmigrarcompras.NOM_PROVEEDOR,
													  WEB.viewmigrarcompras.NOM_MONEDA,
													  sum(WEB.viewmigrarcompras.CAN_SUB_TOTAL) as CAN_SUB_TOTAL,
													  sum(WEB.viewmigrarcompras.CAN_IMPUESTO_VTA) as CAN_IMPUESTO_VTA,
													  sum(WEB.viewmigrarcompras.CAN_TOTAL) as CAN_TOTAL,
													  WEB.viewmigrarcompras.NOM_ESTADO,
													  WEB.viewmigrarcompras.COD_DOCUMENTO_CTBLE'))
            ->groupBy('WEB.viewmigrarcompras.NRO_SERIE')
            ->groupBy('WEB.viewmigrarcompras.NRO_DOC')
            ->groupBy('WEB.viewmigrarcompras.FEC_EMISION')
            ->groupBy('WEB.viewmigrarcompras.NOM_TIPO_DOC')
            ->groupBy('WEB.viewmigrarcompras.NOM_PROVEEDOR')
            ->groupBy('WEB.viewmigrarcompras.NOM_MONEDA')
            ->groupBy('WEB.viewmigrarcompras.NOM_ESTADO')
            ->groupBy('WEB.viewmigrarcompras.COD_DOCUMENTO_CTBLE')
            ->get();

        return $data_compra;

    }


    private function co_documento_compra($documento_ctble_id)
    {
        $compra = WEBViewMigrarCompras::where('COD_DOCUMENTO_CTBLE', '=', $documento_ctble_id)->first();
        return $compra;
    }

    private function co_detalle_compra($documento_ctble_id)
    {
        $listadetallecompra = WEBViewMigrarCompras::where('COD_DOCUMENTO_CTBLE', '=', $documento_ctble_id)->get();
        return $listadetallecompra;
    }


    private function co_asiento_modelo($tipo_asiento_id, $empresa_id, $relacionado, $cod_moneda, $atributo)
    {

        $icono = 'mdi-close-circle';

        //tipo de cliente
        if ($atributo == 'tipo_cliente') {
            $check = WEBAsientoModelo::where('tipo_asiento_id', '=', $tipo_asiento_id)
                ->where('empresa_id', '=', $empresa_id)
                ->where('activo', '=', 1)
                ->where($atributo, '=', $relacionado)
                ->get();
        }

        if ($atributo == 'moneda_id') {
            $check = WEBAsientoModelo::where('tipo_asiento_id', '=', $tipo_asiento_id)
                ->where('empresa_id', '=', $empresa_id)
                ->where('activo', '=', 1)
                ->where('tipo_cliente', '=', $relacionado)
                ->where($atributo, '=', $relacionado)
                ->get();
        }


        if (count($check) > 0) {
            $icono = 'mdi-check-circle';
        }


        return $icono;
    }

    public function obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, $cod_empresa, $ind_reporte)
    {
        $array_lista_formato = array();

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS
                                                            @FECHA_INICIO = ?,
                                                            @FECHA_FIN = ?,
                                                            @COD_EMPRESA = ?,
                                                            @IND_REPORTE = ?');

        $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
        $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(4, $ind_reporte, PDO::PARAM_STR);
        $stmt->execute();

        while ($row = $stmt->fetch()) {
            //$submit = DB::select("EXEC WEB.BUSCAR_ORIGEN_DOCUMENTO ?", array( $row->TXT_REFERENCIA ));
            //$row->ESTADO_INDICE = $submit[0]->RESPUESTA;
            array_push($array_lista_formato, $row);
            //dd($row);
        }

        return $array_lista_formato;
    }

    public function anular_extornar_asiento($tipo_operacion, $cod_empr, $cod_contable, $usuario_anulacion, $fecha_anulacion)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ANULAR_EXTORNAR_ASIENTO @TIPO_OPERACION = ?,
                                                @COD_EMPR = ?,
                                                @COD_CONTABLE = ?,
                                                @USUARIO_ANULACION = ?,
                                                @FEC_ANULACION_AUX = ?');

        $stmt->bindParam(1, $tipo_operacion, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_contable, PDO::PARAM_STR);
        $stmt->bindParam(4, $usuario_anulacion, PDO::PARAM_STR);
        $stmt->bindParam(5, $fecha_anulacion, PDO::PARAM_STR);
        $stmt->execute();

        return true;
    }

    public function recalcular_asiento_ivap_igv($tipo_ivap, $tipo_igv, $cod_empr, $cod_contable, $tipo_doc, $fec_asiento)
    {
        //dd($tipo_ivap, $tipo_igv, $cod_empr, $cod_contable, $tipo_doc, $fec_asiento);
        if ($tipo_doc <> 'TDO0000000000007') {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[APLICAR_ASIENTO_VENTA_EMITIDO_MASIVO] @COD_EMPRESA = ?,
                                                              @FECHA_INICIO = ?,
                                                              @FECHA_FIN = ?,
                                                              @COD_DOCUMENTO_RECALCULAR = ?,
                                                              @IND_RECALCULAR_IGV = ?,
                                                              @IND_RECALCULAR_IVAP = ?');
        } else {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[APLICAR_ASIENTO_VENTA_NC_MASIVO] @COD_EMPRESA = ?,
                                                              @FECHA_INICIO = ?,
                                                              @FECHA_FIN = ?,
                                                              @COD_DOCUMENTO_RECALCULAR = ?,
                                                              @IND_RECALCULAR_IGV = ?,
                                                              @IND_RECALCULAR_IVAP = ?');

        }
        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $fec_asiento, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_asiento, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_contable, PDO::PARAM_STR);
        $stmt->bindParam(5, $tipo_igv, PDO::PARAM_STR);
        $stmt->bindParam(6, $tipo_ivap, PDO::PARAM_STR);
        $stmt->execute();
        return true;
    }

    public function recalcular_asiento_compra($cod_empr, $cod_anio, $cod_mes, $cod_categoria, $cod_cantable)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[GENERAR_ASIENTOS_COMPRAS_EMITIDAS_ANULADAS] @COD_EMPR = ?,
                                                                    @COD_ANIO = ?,
                                                                    @COD_MES = ?,
                                                                    @COD_CATEGORIA_TIPO_ASIENTO = ?,
                                                                    @COD_CONTABLE_RECALCULAR = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_anio, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_mes, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_categoria, PDO::PARAM_STR);
        $stmt->bindParam(5, $cod_cantable, PDO::PARAM_STR);
        $stmt->execute();

        return true;
    }

    public function recalcular_asiento_retencion($cod_empr, $cod_contable)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO] 
                                                                    @COD_EMPR = ?,
                                                                    @COD_DOCUMENTO = ?,
                                                                    @REGENERAR = 1');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_contable, PDO::PARAM_STR);
        $stmt->execute();

        return true;
    }

    public function obetener_compras_igv($cod_empresa, $tipo_asiento, $cod_periodo)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC WEB.OBTENER_COMPRAS_REVERSION 
                                                @COD_TIPO_ASIENTO = ?,
                                                @COD_EMPR = ?,
                                                @COD_PERIODO = ?');

        $stmt->bindParam(1, $tipo_asiento, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_periodo, PDO::PARAM_STR);
        $stmt->execute();


        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtener_documentos_retencion($cod_empresa, $fecha_ini, $fecha_fin, $serie, $numero)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC WEB.LISTAR_DOCUMENTOS_RETENCION 
                                                @COD_EMPRESA = ?,
                                                @FECHA_INI = ?,
                                                @FECHA_FIN = ?,
                                                @SERIE = ?,
                                                @NUMERO = ?');

        $stmt->bindParam(1, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(2, $fecha_ini, PDO::PARAM_STR);
        $stmt->bindParam(3, $fecha_fin, PDO::PARAM_STR);
        $stmt->bindParam(4, $serie, PDO::PARAM_STR);
        $stmt->bindParam(5, $numero, PDO::PARAM_STR);
        $stmt->execute();


        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function revertir_igv_compra($cod_asiento)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[APLICAR_REVERSION_COMPRA_IGV]
                                                @cod_asiento = ?');

        $stmt->bindParam(1, $cod_asiento, PDO::PARAM_STR);
        $stmt->execute();

        return true;

    }

    public function anular_reversion($cod_asiento)
    {
        $tipoa_anulacion = 'REV_IGV';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[ANULAR_ASIENTO]
                                                @cod_asiento = ?, @tipo_anulacion = ?');

        $stmt->bindParam(1, $cod_asiento, PDO::PARAM_STR);
        $stmt->bindParam(2, $tipoa_anulacion, PDO::PARAM_STR);
        $stmt->execute();

        return true;
    }


}

<?php

namespace App\Http\Controllers;

use App\Modelos\CMPCategoria;
use App\Modelos\CMPTipoCambio;
use App\Modelos\STDTipoDocumento;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;

use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBCuentaDetraccion;
use App\Modelos\CONPeriodo;
use App\Modelos\STDEmpresa;
use App\Modelos\WEBHistorialMigrar;
use App\Modelos\SGDUsuario;


use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ComprasTraits;
use App\Traits\MovilidadTraits;
use App\Traits\MigrarCompraTraits;

use Maatwebsite\Excel\Facades\Excel;
use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use PDO;
use Validator;
use Carbon\Carbon;

use Illuminate\Support\Facades\Storage;
use Yajra\Datatables\Datatables;

class ComprasController extends Controller
{

    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;
    use ComprasTraits;
    use MovilidadTraits;
    use MigrarCompraTraits;


    public function actionAjaxReversionDiario(Request $request)
    {
        $tipo_asiento_id = 'TAS0000000000004';
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];

        /*
        $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.TXT_TIPO_REFERENCIA', '=', 'REVERSION_IGV_COMPRA')
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
            ->OrdFecha($tipo_asiento_id)
            ->get();*/
        $listaasiento = $this->obetener_compras_igv(Session::get('empresas_meta')->COD_EMPR, $tipo_asiento_id, $periodo_id);
        //dd($listaasiento);

        $sum_igv = 0.00;
        foreach ($listaasiento as $asiento) {
            $sum_igv = $sum_igv + $asiento["TOTAL_IGV"];
        }

        $funcion = $this;

        //return View::make('registrodiario/ajax/alistaregistrodiario',
        return View::make('compras/ajax/alistareversion',
            [
                'listaasiento' => $listaasiento,
                'funcion' => $funcion,
                'ajax' => true,
                'sum_igv' => $sum_igv
            ]);
    }


    public function actionGuardarReversionCuentaContable($idopcion, Request $request)
    {
        $cabecera = json_decode($request['cabecera'], false);
        $detalle = json_decode($request['detalle'], false);
        $periodo_id = $request['periodog_id'];
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $centro_id = 'CEN0000000000001';
        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $tipo_asiento_id = 'TAS0000000000007';
        $tipo_referencia = 'REVERSION_IGV_COMPRA';

        //dd($detalle);

        //CABECERA
        foreach ($cabecera as $index => $item) {


            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO = '';
            $COD_EMPR = $empresa_id;
            $COD_CENTRO = $centro_id;
            $COD_PERIODO = $periodo->COD_PERIODO;
            $COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007';
            $TXT_CATEGORIA_TIPO_ASIENTO = 'DIARIO';
            $NRO_ASIENTO = '';
            $FEC_ASIENTO = substr($periodo->FEC_FIN, 0, 10);
            $TXT_GLOSA = $item->glosa;

            $COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
            $TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
            $COD_CATEGORIA_MONEDA = $item->moneda_id;
            $TXT_CATEGORIA_MONEDA = $item->moneda;
            $CAN_TIPO_CAMBIO = $item->tipo_cambio;
            $CAN_TOTAL_DEBE = $item->total_debe;
            $CAN_TOTAL_HABER = $item->total_haber;
            $COD_ASIENTO_EXTORNO = '';
            $COD_ASIENTO_EXTORNADO = '';
            $IND_EXTORNO = '0';

            $COD_ASIENTO_MODELO = '';
            $TXT_TIPO_REFERENCIA = $item->tipo_referencia;
            $TXT_REFERENCIA = '';
            $COD_ESTADO = '1';
            $COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
            $COD_MOTIVO_EXTORNO = '';
            $GLOSA_EXTORNO = '';
            $COD_EMPR_CLI = '';
            $TXT_EMPR_CLI = '';
            $COD_CATEGORIA_TIPO_DOCUMENTO = '';

            $TXT_CATEGORIA_TIPO_DOCUMENTO = '';
            $NRO_SERIE = '';
            $NRO_DOC = '';
            $FEC_DETRACCION = '';
            $NRO_DETRACCION = '';
            $CAN_DESCUENTO_DETRACCION = '0';
            $CAN_TOTAL_DETRACCION = '0';
            $COD_CATEGORIA_TIPO_DOCUMENTO_REF = '';
            $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '';
            $NRO_SERIE_REF = '';
            $NRO_DOC_REF = '';
            $FEC_VENCIMIENTO = '';
            $IND_AFECTO = '0';

            $asiento_id = $this->gn_encontrar_cod_asiento($empresa_id, $centro_id,
                $periodo_id, $tipo_asiento_id, $item->tipo_referencia);

            $anular_asiento = $this->movilidad_anular_asiento($asiento_id,
                Session::get('usuario_meta')->name, $this->fechaactual);

            $asientocontable = $this->gn_crear_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_PERIODO,
                $COD_CATEGORIA_TIPO_ASIENTO,
                $TXT_CATEGORIA_TIPO_ASIENTO,
                $NRO_ASIENTO,
                $FEC_ASIENTO,
                $TXT_GLOSA,

                $COD_CATEGORIA_ESTADO_ASIENTO,
                $TXT_CATEGORIA_ESTADO_ASIENTO,
                $COD_CATEGORIA_MONEDA,
                $TXT_CATEGORIA_MONEDA,
                $CAN_TIPO_CAMBIO,
                $CAN_TOTAL_DEBE,
                $CAN_TOTAL_HABER,
                $COD_ASIENTO_EXTORNO,
                $COD_ASIENTO_EXTORNADO,
                $IND_EXTORNO,

                $COD_ASIENTO_MODELO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_MOTIVO_EXTORNO,
                $GLOSA_EXTORNO,
                $COD_EMPR_CLI,
                $TXT_EMPR_CLI,
                $COD_CATEGORIA_TIPO_DOCUMENTO,

                $TXT_CATEGORIA_TIPO_DOCUMENTO,
                $NRO_SERIE,
                $NRO_DOC,
                $FEC_DETRACCION,
                $NRO_DETRACCION,
                $CAN_DESCUENTO_DETRACCION,
                $CAN_TOTAL_DETRACCION,
                $COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                $TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                $NRO_SERIE_REF,

                $NRO_DOC_REF,
                $FEC_VENCIMIENTO,
                $IND_AFECTO);

        }


        //DETALLE

        foreach ($detalle as $index => $item) {

            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO_MOVIMIENTO = '';
            $COD_EMPR = $empresa_id;
            $COD_CENTRO = $centro_id;
            $COD_ASIENTO = $asientocontable;
            $COD_CUENTA_CONTABLE = $item->cuenta_id;
            $TXT_CUENTA_CONTABLE = $item->cuenta_nrocuenta;
            $TXT_GLOSA = $item->glosa;
            $CAN_DEBE_MN = $item->total_debe;
            $CAN_HABER_MN = $item->total_haber;

            $CAN_DEBE_ME = $item->total_debe_dolar;
            $CAN_HABER_ME = $item->total_haber_dolar;
            $NRO_LINEA = $item->linea;
            $COD_CUO = '';
            $IND_EXTORNO = '0';
            $TXT_TIPO_REFERENCIA = 'web.asientomovimientos';
            $TXT_REFERENCIA = $item->asientoreversiondetalle_id;
            $COD_ESTADO = '1';
            $COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
            $COD_DOC_CTBLE_REF = '';

            $COD_ORDEN_REF = '';

            $COD_EMPR_CLI_REF = $item->COD_EMPR_CLI_REF;
            $TXT_EMPR_CLI_REF = $item->TXT_EMPR_CLI_REF;
            $DOCUMENTO_REF = $item->DOCUMENTO_REF;


            $detalle = $this->gn_crear_detalle_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO_MOVIMIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_ASIENTO,
                $COD_CUENTA_CONTABLE,
                $TXT_CUENTA_CONTABLE,
                $TXT_GLOSA,
                $CAN_DEBE_MN,
                $CAN_HABER_MN,

                $CAN_DEBE_ME,
                $CAN_HABER_ME,
                $NRO_LINEA,
                $COD_CUO,
                $IND_EXTORNO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_DOC_CTBLE_REF,

                $COD_ORDEN_REF,

                $COD_EMPR_CLI_REF,
                $TXT_EMPR_CLI_REF,
                $DOCUMENTO_REF
            );

        }


        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asientocontable)
            ->first();

        $listaasientomovimientodes = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento->COD_ASIENTO)
            ->where('COD_ESTADO', '=', '1')
            ->where('IND_PRODUCTO', '<>', '2')
            ->orderBy('NRO_LINEA', 'asc')
            ->get();

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $asiento->COD_PERIODO)->first();
        $anio = $periodo->COD_ANIO;

        foreach ($listaasientomovimientodes as $index => $item) {
            $this->gn_crear_asiento_destino($asiento->COD_ASIENTO, $item->COD_ASIENTO_MOVIMIENTO, $anio);
        }


        Session::flash('periodo_id_confirmar', $periodo->COD_PERIODO);
        return Redirect::to('/gestion-reversion-igv/' . $idopcion)->with('bienhecho', 'Registro cuenta contable exitoso');

    }


    public function actionListarReversionIgv($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Reversion IGV');

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;

        return View::make('compras/listareversion',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'listaasiento' => array(),
                'periodo_id' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'sum_igv' => 0.00
            ]);
    }

    public function actionAjaxModalReversionCuentaContable(Request $request)
    {

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $idopcion = $request['idopcion'];

        $cuentas_id = $this->co_array_cuentas_asiento_reversion_igv($anio, $empresa_id);
        //asientos 401111 - 406111
        $asientos_igv = $this->co_array_asientos_igv_reversion_igv($anio, $empresa_id, $periodo_id, $cuentas_id);
        $monto_total = $this->co_reversion_monto_total_asiento($cuentas_id, $asientos_igv);

        $monto_total_nc = $this->co_reversion_monto_total_nc_asiento($cuentas_id, $asientos_igv);

        $fecha_cambio = date_format(date_create(substr($periodo->FEC_FIN, 0, 10)), 'Ymd');
        $tipo_cambio = $this->gn_tipo_cambio($fecha_cambio);

        $glosa = 'REVERSION IGV COMPRA: PERIODO ' . $periodo->TXT_CODIGO;
        $tipo_referencia = 'REVERSION_IGV_COMPRA';
        $moneda_id = 'MON0000000000001';
        $moneda = 'SOLES';

        if ($empresa_id == 'EMP0000000000007') {
            $cuenta_igv_rev = '406111';
        } else {
            $cuenta_igv_rev = '401161';
        }

        $cabecera = $this->movilidad_cabecera_asiento($periodo, $empresa_id, ($monto_total + $monto_total_nc), $glosa, $moneda_id, $moneda, $tipo_cambio, $tipo_referencia);
        $detalle = $this->co_detalle_asiento_reversion($cuentas_id, $asientos_igv, $periodo, $empresa_id, $moneda_id, $moneda, $monto_total, $tipo_cambio, $cuenta_igv_rev, $monto_total_nc);

        $funcion = $this;


        return View::make('compras/modal/ajax/amreversioncc',
            [
                'cabecera' => $cabecera,
                'detalle' => $detalle,
                'periodo' => $periodo,
                'glosa' => $glosa,
                'funcion' => $funcion,
                'idopcion' => $idopcion,
                'ajax' => true,
            ]);
    }


    public function actionAjaxModalCambiarAsientoFechaEmision(Request $request)
    {


        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $ruta = $request['ruta'];
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $igv = $request['igv'];

        $fechaemision = date_format(date_create($request['fechaemision']), 'Ymd');
        $asiento2 = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $tipo_asiento = 'TAS0000000000004';

        $anular_asiento = $this->movilidad_anular_asiento($asiento_id,
            Session::get('usuario_meta')->name,
            $this->fechaactual);

        WEBHistorialMigrar::where('COD_REFERENCIA', '=', $asiento2->TXT_REFERENCIA)->delete();

        $lista_compras_migrar_emitido = $this->mv_lista_compras_migrar_agrupado_emitidoxdocumento($this->array_empresas,
            $this->anio_inicio,
            $asiento2->TXT_REFERENCIA);

        $lista_compras_migrar_anulado = array();

        $this->mv_agregar_historial_compras($lista_compras_migrar_emitido, $lista_compras_migrar_anulado, $tipo_asiento);


        foreach ($lista_compras_migrar_emitido as $index => $item) {
            $respuesta = $this->mv_update_historial_compras($item->COD_DOCUMENTO_CTBLE, $tipo_asiento);
        }

        //asignar asiento
        $lista_compras = $this->mv_lista_compras_asignarxdocumento($this->array_empresas, $tipo_asiento, $asiento2->TXT_REFERENCIA);

        $igv = (1 + ($igv / 100));
        foreach ($lista_compras as $index => $item) {
            $respuesta2 = $this->mv_asignar_asiento_modelo_x_fechaemision($item, $tipo_asiento, $fechaemision, $igv);
        }


        $asiento = WEBAsiento::where('TXT_REFERENCIA', '=', $asiento2->TXT_REFERENCIA)
            ->where('COD_CATEGORIA_ESTADO_ASIENTO', '<>', 'IACHTE0000000024')
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->first();

        $listaasientomovimientodes = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento->COD_ASIENTO)
            ->where('COD_ESTADO', '=', '1')
            ->where('IND_PRODUCTO', '<>', '2')
            ->orderBy('NRO_LINEA', 'asc')
            ->get();

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $asiento->COD_PERIODO)->first();
        $anio = $periodo->COD_ANIO;

        foreach ($listaasientomovimientodes as $index => $item) {
            $this->gn_crear_asiento_destino($asiento->COD_ASIENTO, $item->COD_ASIENTO_MOVIMIENTO, $anio);
        }

        $this->gn_generar_total_asientos($asiento->COD_ASIENTO);


        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento->COD_ASIENTO)->where('COD_ESTADO', '=', '1')->orderBy('NRO_LINEA', 'asc')->get();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';

        $orden = $this->co_orden_xdocumento_contable($asiento->TXT_REFERENCIA);
        $sel_tipo_descuento = $this->co_orden_compra_tipo_descuento($orden);
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');


        $funcion = $this;

        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $defecto_nivel = '6';

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $defecto_nivel, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

        $defecto_cuenta = '';
        $defecto_partida = '';
        $asiento_modelo_detalle_id = '';

        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');
        $defecto_activo = '1';

        $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');
        $defecto_tipo_igv = '';

        $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');
        $defecto_porc_tipo_igv = '';

        $asiento = WEBAsiento::where('TXT_REFERENCIA', '=', $asiento2->TXT_REFERENCIA)
            ->where('COD_CATEGORIA_ESTADO_ASIENTO', '<>', 'IACHTE0000000024')
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->first();


        $usuario = SGDUsuario::where('COD_USUARIO', '=', $asiento->COD_USUARIO_CREA_AUD)->first();

        return View::make('compras/modal/ajax/mdetalleasientoconfirmar',
            [
                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'combo_periodo' => $combo_periodo,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'sel_tipo_descuento' => $sel_tipo_descuento,
                'combo_descuento' => $combo_descuento,
                'orden' => $orden,
                'idopcion' => $idopcion,

                'anio' => $anio,
                'periodo_id' => $periodo_id,
                'serie' => $serie,
                'documento' => $documento,

                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'combo_partida' => $combo_partida,
                'combo_activo' => $combo_activo,

                'combo_tipo_igv' => $combo_tipo_igv,
                'defecto_tipo_igv' => $defecto_tipo_igv,
                'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                'defecto_porc_tipo_igv' => $defecto_porc_tipo_igv,

                'defecto_nivel' => $defecto_nivel,
                'defecto_cuenta' => $defecto_cuenta,
                'defecto_partida' => $defecto_partida,
                'defecto_activo' => $defecto_activo,
                'ruta' => $ruta,
                'usuario' => $usuario,


                'ajax' => true,
            ]);
    }

    public function actionAjaxEditarAsientoContableMovimiento(Request $request)
    {

        $cuenta_contable_id = $request['cuenta_contable_id'];
        $monto = $request['monto'];
        $asiento_movimiento_id = $request['asiento_movimiento_id'];
        $partida_id = $request['partida_id'];
        $activo = $request['activo'];
        $accion = $request['accion'];
        $COD_ASIENTO = $request['asiento_id'];
        $anio = $request['anio'];
        $idopcion = $request['idopcion'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $ruta = $request['ruta'];
        $afecto_igv = $request['afecto_igv'];
        $porc_afecto_igv = $request['porc_afecto_igv'];

        if ($accion === 'editar') {

            $glosa_editar = '';
            $asientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO_MOVIMIENTO', '=', $asiento_movimiento_id)->first();
            $cuentacontable = WEBCuentaContable::where('id', '=', $cuenta_contable_id)->first();
            $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asientomovimiento->COD_ASIENTO)->first();
//            $cuenta_sinmodificar = WEBCuentaContable::where('id', '=', $asientomovimiento->COD_CUENTA_CONTABLE)->first();

//            $periodo = CONPeriodo::where('COD_PERIODO', '=', $asiento->COD_PERIODO)->first();

            $COD_ASIENTO = $asientomovimiento->COD_ASIENTO;

            $m_debe_mn = 0;
            $m_haber_mn = 0;
            $m_debe_me = 0;
            $m_haber_me = 0;

            if ($partida_id == 'COP0000000000001') {//debe
                if ($asiento->COD_CATEGORIA_MONEDA === 'MON0000000000001') {//soles
                    $m_debe_mn = $monto;
                    $m_debe_me = $monto / $asiento->CAN_TIPO_CAMBIO;
                } else {//DOLARES
                    $m_debe_mn = $monto * $asiento->CAN_TIPO_CAMBIO;
                    $m_debe_me = $monto;
                }
            } else {
                if ($asiento->COD_CATEGORIA_MONEDA === 'MON0000000000001') {//soles
                    $m_haber_mn = $monto;
                    $m_haber_me = $monto / $asiento->CAN_TIPO_CAMBIO;
                } else {//DOLARES
                    $m_haber_mn = $monto * $asiento->CAN_TIPO_CAMBIO;
                    $m_haber_me = $monto;
                }
            }

            $glosa_editar = $cuentacontable->nombre;
            if ($asientomovimiento->IND_PRODUCTO === '1') {
                $glosa_editar = $asientomovimiento->TXT_GLOSA;
            }

            $asientomovimiento->COD_CUENTA_CONTABLE = $cuentacontable->id;
            $asientomovimiento->TXT_CUENTA_CONTABLE = $cuentacontable->nro_cuenta;
            $asientomovimiento->TXT_GLOSA = $glosa_editar;
            $asientomovimiento->CAN_DEBE_MN = $m_debe_mn;
            $asientomovimiento->CAN_HABER_MN = $m_haber_mn;
            $asientomovimiento->CAN_DEBE_ME = $m_debe_me;
            $asientomovimiento->CAN_HABER_ME = $m_haber_me;
            $asientomovimiento->COD_DOC_CTBLE_REF = (isset($afecto_igv) and !empty($afecto_igv))
                ? ($afecto_igv === 'CTI0000000000001' ? 'AIGV' : ($afecto_igv === 'CTI0000000000002' ? 'IIGV' : 'EIGV'))
                : '';
            $asientomovimiento->COD_ORDEN_REF = (isset($porc_afecto_igv) and !empty($porc_afecto_igv)) ? $porc_afecto_igv : 0;
            $asientomovimiento->COD_ESTADO = $activo;
            $asientomovimiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $asientomovimiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $asientomovimiento->save();

            $this->generar_destinos_compras($anio, Session::get('empresas_meta')->COD_EMPR, $COD_ASIENTO, $asiento_movimiento_id, Session::get('usuario_meta')->id);
            $this->gn_generar_total_asientos($COD_ASIENTO);
            $this->calcular_totales_compras($COD_ASIENTO);

            //CREAR DESTINOS
            //tiene destino la cuenta anterior?
//            $sw_tiene_destino = 0;
//            $cuenta_destino_debe = '';
//            $cuenta_destino_debe_02 = '';
//            $cuenta_destino_haber = '';
//            $sw_destino_debe = 0;
//            $sw_destino_debe_02 = 0;
//            $sw_destino_haber = 0;
//            $monto_original = 0;
//            $monto = 0;
//            $monto_02 = 0;

//            DB::statement("UPDATE WEB.asientomovimientos SET COD_ESTADO = 0, CAN_DEBE_ME = 0.0000, CAN_DEBE_MN = 0.0000,
//                              CAN_HABER_ME = 0.0000, CAN_HABER_MN = 0.0000, TXT_GLOSA = 'RECALCULADO', FEC_USUARIO_MODIF_AUD = ?, COD_USUARIO_MODIF_AUD = ?
//                              WHERE COD_ASIENTO = ? AND TXT_REFERENCIA = ? AND COD_ESTADO = 1 AND IND_PRODUCTO = 2 ",
//                [$this->fechaactual, Session::get('usuario_meta')->id, $asientomovimiento->COD_ASIENTO, $asientomovimiento->COD_ASIENTO_MOVIMIENTO]);

//            if ($cuenta_sinmodificar->cuenta_contable_transferencia_debe <> '' and $cuenta_sinmodificar->cuenta_contable_transferencia_haber <> '') {
//                $sw_tiene_destino = 1;
//                $cuenta_destino_debe = $cuenta_sinmodificar->cuenta_contable_transferencia_debe;
//                $cuenta_destino_debe_02 = $cuenta_sinmodificar->cuenta_contable_transferencia_debe_02;
//                $cuenta_destino_haber = $cuenta_sinmodificar->cuenta_contable_transferencia_haber;
//                $monto_original = $cuenta_sinmodificar->CAN_DEBE_MN + $cuenta_sinmodificar->CAN_HABER_MN;
//
//            }

//            if ($sw_tiene_destino == 1) {
//
//                $listaasientomovimientoer = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asientomovimiento->COD_ASIENTO)
//                    ->where('COD_ESTADO', '=', '1')
//                    ->where('IND_PRODUCTO', '=', '2')
//                    ->where('TXT_REFERENCIA', '=', $asientomovimiento->COD_ASIENTO_MOVIMIENTO)
//                    ->orderBy('NRO_LINEA', 'ASC')
//                    ->get();
//                //existe referencia
//                if (count($listaasientomovimientoer) <= 0) {
//                    //agregar referencia
//                    $listaasientomovimientoar = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asientomovimiento->COD_ASIENTO)
//                        ->where('COD_ESTADO', '=', '1')
//                        ->where('IND_PRODUCTO', '=', '2')
//                        ->orderBy('NRO_LINEA', 'ASC')
//                        ->get();
//                    //asignarreferencia
//                    foreach ($listaasientomovimientoar as $key => $item) {
//
//
//                        $monto = $item->CAN_DEBE_MN + $item->CAN_HABER_MN;
//
//                        if ($item->TXT_CUENTA_CONTABLE == $cuenta_destino_debe and $monto_original = $monto and $sw_destino_debe == 0) {
//                            $item->TXT_TIPO_REFERENCIA = 'WEB.asientomovimientos';
//                            $item->TXT_REFERENCIA = $asientomovimiento->COD_ASIENTO_MOVIMIENTO;
//                            $item->save();
//                            $sw_destino_debe = 1;
//
//                        }
//                        if ($item->TXT_CUENTA_CONTABLE == $cuenta_destino_haber and $monto_original = $monto and $sw_destino_haber == 0) {
//                            $item->TXT_TIPO_REFERENCIA = 'WEB.asientomovimientos';
//                            $item->TXT_REFERENCIA = $asientomovimiento->COD_ASIENTO_MOVIMIENTO;
//                            $item->save();
//                            $sw_destino_haber = 1;
//                        }
//
//                    }
//
//
//                }
//
//                //cambiar cuenta destino
//                $listaasientomovimientocc = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asientomovimiento->COD_ASIENTO)
//                    ->where('COD_ESTADO', '=', '1')
//                    ->where('IND_PRODUCTO', '=', '2')
//                    ->where('TXT_REFERENCIA', '=', $asientomovimiento->COD_ASIENTO_MOVIMIENTO)
//                    ->orderBy('NRO_LINEA', 'ASC')
//                    ->get();
//                $sw_destino_debe = 0;
//                $sw_destino_haber = 0;
//
//                $cuentacontable_seleccionado = WEBCuentaContable::where('id', '=', $cuenta_contable_id)
//                    ->first();
//
//                $nrocuentadebe = trim($cuentacontable_seleccionado->cuenta_contable_transferencia_debe);
//                $nrocuentahaber = trim($cuentacontable_seleccionado->cuenta_contable_transferencia_haber);
//
//
//                foreach ($listaasientomovimientocc as $key => $item) {
//
//
//                    if ($nrocuentadebe <> '' and $nrocuentahaber <> '') {
//
//
//                        $monto = $item->CAN_DEBE_MN + $item->CAN_HABER_MN;
//                        //debe
//                        if ($item->TXT_CUENTA_CONTABLE == $cuenta_destino_debe and $monto_original = $monto and $sw_destino_debe == 0) {
//
//                            $cuentacontable_debe = WEBCuentaContable::where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
//                                ->where('anio', '=', $periodo->COD_ANIO)
//                                ->where('nro_cuenta', '=', $nrocuentadebe)
//                                ->first();
//
//                            $item->COD_CUENTA_CONTABLE = $cuentacontable_debe->id;
//                            $item->TXT_CUENTA_CONTABLE = $cuentacontable_debe->nro_cuenta;
//                            $item->TXT_GLOSA = $cuentacontable_debe->nombre;
//                            $item->CAN_DEBE_MN = $m_debe_mn + $m_haber_mn;
//                            $item->CAN_HABER_MN = 0;
//                            $item->CAN_DEBE_ME = $m_debe_me + $m_haber_me;
//                            $item->CAN_HABER_ME = 0;
//                            $item->COD_ESTADO = $activo;
//                            $item->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
//                            $item->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
//                            $item->save();
//                            $sw_destino_debe = 1;
//
//                        }
//
//                        //haber
//                        if ($item->TXT_CUENTA_CONTABLE == $cuenta_destino_haber and $monto_original = $monto and $sw_destino_haber == 0) {
//
//                            $cuentacontable_haber = WEBCuentaContable::where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
//                                ->where('anio', '=', $periodo->COD_ANIO)
//                                ->where('nro_cuenta', '=', $nrocuentahaber)
//                                ->first();
//
//                            $item->COD_CUENTA_CONTABLE = $cuentacontable_haber->id;
//                            $item->TXT_CUENTA_CONTABLE = $cuentacontable_haber->nro_cuenta;
//                            $item->TXT_GLOSA = $cuentacontable_haber->nombre;
//                            $item->CAN_DEBE_MN = 0;
//                            $item->CAN_HABER_MN = $m_debe_mn + $m_haber_mn;
//                            $item->CAN_DEBE_ME = 0;
//                            $item->CAN_HABER_ME = $m_debe_me + $m_haber_me;
//                            $item->COD_ESTADO = $activo;
//                            $item->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
//                            $item->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
//                            $item->save();
//
//                            $sw_destino_haber = 1;
//                        }
//                    } else {
//
//                        $item->COD_ESTADO = 0;
//                        $item->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
//                        $item->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
//                        $item->save();
//
//                    }
//                }
//            }


            $listaasientomovimientolinea = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asientomovimiento->COD_ASIENTO)
                ->where('COD_ESTADO', '=', '1')
                ->orderBy('NRO_LINEA', 'ASC')
                ->get();

            //REORGANIZAR LINEAS
            $count = 1;
            foreach ($listaasientomovimientolinea as $key => $item) {
                $item->NRO_LINEA = $count;
                $item->save();
                $count = $count + 1;
            }


        } else {

            $asiento = WEBAsiento::where('COD_ASIENTO', '=', $COD_ASIENTO)->first();

//            $periodo = CONPeriodo::where('COD_PERIODO', '=', $asiento->COD_PERIODO)->first();

            $CAN_DEBE_MN = 0;
            $CAN_HABER_MN = 0;
            $CAN_DEBE_ME = 0;
            $CAN_HABER_ME = 0;

            if ($partida_id == 'COP0000000000001') {//debe
                if ($asiento->COD_CATEGORIA_MONEDA == 'MON0000000000001') {//soles
                    $CAN_DEBE_MN = $monto;
                    $CAN_DEBE_ME = $monto / $asiento->CAN_TIPO_CAMBIO;
                } else {//DOLARES
                    $CAN_DEBE_MN = $monto * $asiento->CAN_TIPO_CAMBIO;
                    $CAN_DEBE_ME = $monto;
                }
            } else {
                if ($asiento->COD_CATEGORIA_MONEDA == 'MON0000000000001') {//soles
                    $CAN_HABER_MN = $monto;
                    $CAN_HABER_ME = $monto / $asiento->CAN_TIPO_CAMBIO;
                } else {//DOLARES
                    $CAN_HABER_MN = $monto * $asiento->CAN_TIPO_CAMBIO;
                    $CAN_HABER_ME = $monto;
                }
            }

            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO_MOVIMIENTO = '';
            $COD_EMPR = $asiento->COD_EMPR;
            $COD_CENTRO = $asiento->COD_CENTRO;
            $COD_ASIENTO = $asiento->COD_ASIENTO;

            $cuentacontable = WEBCuentaContable::where('id', '=', $cuenta_contable_id)->first();

            $COD_CUENTA_CONTABLE = $cuentacontable->id;
            $TXT_CUENTA_CONTABLE = $cuentacontable->nro_cuenta;
            $TXT_GLOSA = $cuentacontable->nombre;

            $asientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $COD_ASIENTO)
                ->where('COD_ESTADO', '=', '1')
                ->get();

            $NRO_LINEA = count($asientomovimiento) + 1;
            $COD_CUO = '';
            $IND_EXTORNO = '0';
            $TXT_TIPO_REFERENCIA = '';
            $TXT_REFERENCIA = '';
            $COD_ESTADO = '1';
            $COD_USUARIO_REGISTRO = Session::get('usuario_meta')->name;
            $COD_DOC_CTBLE_REF = '';

            $COD_ORDEN_REF = '';

            $detalle = $this->gn_crear_detalle_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO_MOVIMIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_ASIENTO,
                $COD_CUENTA_CONTABLE,
                $TXT_CUENTA_CONTABLE,
                $TXT_GLOSA,
                $CAN_DEBE_MN,
                $CAN_HABER_MN,
                $CAN_DEBE_ME,
                $CAN_HABER_ME,
                $NRO_LINEA,
                $COD_CUO,
                $IND_EXTORNO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_DOC_CTBLE_REF,
                $COD_ORDEN_REF);


            //$this->gn_crear_asiento_destino($COD_ASIENTO, $detalle, $periodo->COD_ANIO);
            $this->generar_destinos_compras($anio, Session::get('empresas_meta')->COD_EMPR, $COD_ASIENTO, $detalle, Session::get('usuario_meta')->id);

        }

        $this->gn_generar_total_asientos($COD_ASIENTO);
        $this->calcular_totales_compras($COD_ASIENTO);


        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $COD_ASIENTO)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento->COD_ASIENTO)->where('COD_ESTADO', '=', '1')->orderBy('NRO_LINEA', 'asc')->get();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';

        $orden = $this->co_orden_xdocumento_contable($asiento->TXT_REFERENCIA);
        $sel_tipo_descuento = $this->co_orden_compra_tipo_descuento($orden);
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

        $funcion = $this;

        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $defecto_nivel = '6';

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $defecto_nivel, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

        $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');
        $defecto_tipo_igv = '';

        $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');
        $defecto_porc_tipo_igv = '';

        $defecto_cuenta = '';
        $defecto_partida = '';
        $asiento_modelo_detalle_id = '';

        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');
        $defecto_activo = '1';

        $usuario = SGDUsuario::where('COD_USUARIO', '=', $asiento->COD_USUARIO_CREA_AUD)->first();


        return View::make('compras/modal/ajax/mdetalleasientoconfirmar',
            [
                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'combo_periodo' => $combo_periodo,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'sel_tipo_descuento' => $sel_tipo_descuento,
                'combo_descuento' => $combo_descuento,
                'orden' => $orden,
                'idopcion' => $idopcion,


                'periodo_id' => $periodo_id,
                'serie' => $serie,
                'documento' => $documento,

                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'combo_partida' => $combo_partida,
                'combo_activo' => $combo_activo,

                'combo_tipo_igv' => $combo_tipo_igv,
                'defecto_tipo_igv' => $defecto_tipo_igv,
                'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                'defecto_porc_tipo_igv' => $defecto_porc_tipo_igv,

                'defecto_nivel' => $defecto_nivel,
                'defecto_cuenta' => $defecto_cuenta,
                'defecto_partida' => $defecto_partida,
                'defecto_activo' => $defecto_activo,
                'ruta' => $ruta,
                'usuario' => $usuario,

                'ajax' => true,
            ]);


    }


    public function actionAjaxModalCrearDetalleAsientoDiario(Request $request)
    {

        $asiento_compra_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];

        $anio = $request['anio'];
        $ruta = $request['ruta'];

        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $empresa = Session::get('empresas_meta')->COD_EMPR;

        $asiento_compra = WEBAsiento::where('COD_ASIENTO', '=', $asiento_compra_id)->first();

        $existe_asiento_diario = $this->co_existe_asiento_diario_compra($asiento_compra->TXT_REFERENCIA, 'TAS0000000000007', 'COMPRA-DIARIO');

        if (count($existe_asiento_diario) <= 0) {


            //ASIENTO
            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO = '';
            $COD_EMPR = $asiento_compra->COD_EMPR;
            $COD_CENTRO = $asiento_compra->COD_CENTRO;
            $COD_PERIODO = $asiento_compra->COD_PERIODO;
            $COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007';
            $TXT_CATEGORIA_TIPO_ASIENTO = 'DIARIO';
            $NRO_ASIENTO = $asiento_compra->NRO_ASIENTO;
            $FEC_ASIENTO = $asiento_compra->FEC_ASIENTO;
            $TXT_GLOSA = str_replace("COMPRA", "DIARIO", $asiento_compra->TXT_GLOSA);

            $COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000032';
            $TXT_CATEGORIA_ESTADO_ASIENTO = 'TRANSICION';
            $COD_CATEGORIA_MONEDA = $asiento_compra->COD_CATEGORIA_MONEDA;
            $TXT_CATEGORIA_MONEDA = $asiento_compra->TXT_CATEGORIA_MONEDA;
            $CAN_TIPO_CAMBIO = $asiento_compra->CAN_TIPO_CAMBIO;
            $CAN_TOTAL_DEBE = $asiento_compra->CAN_TOTAL_DEBE;
            $CAN_TOTAL_HABER = $asiento_compra->CAN_TOTAL_HABER;
            $COD_ASIENTO_EXTORNO = $asiento_compra->COD_ASIENTO_EXTORNO;
            $COD_ASIENTO_EXTORNADO = $asiento_compra->COD_ASIENTO_EXTORNADO;
            $IND_EXTORNO = $asiento_compra->IND_EXTORNO;

            $COD_ASIENTO_MODELO = $asiento_compra->COD_ASIENTO_MODELO;
            $TXT_TIPO_REFERENCIA = $asiento_compra->TXT_TIPO_REFERENCIA;
            $TXT_REFERENCIA = $asiento_compra->TXT_REFERENCIA;
            $COD_ESTADO = $asiento_compra->COD_ESTADO;
            $COD_USUARIO_REGISTRO = $asiento_compra->COD_USUARIO_REGISTRO;
            $COD_MOTIVO_EXTORNO = $asiento_compra->COD_MOTIVO_EXTORNO;
            $GLOSA_EXTORNO = $asiento_compra->GLOSA_EXTORNO;
            $COD_EMPR_CLI = $asiento_compra->COD_EMPR_CLI;
            $TXT_EMPR_CLI = $asiento_compra->TXT_EMPR_CLI;
            $COD_CATEGORIA_TIPO_DOCUMENTO = $asiento_compra->COD_CATEGORIA_TIPO_DOCUMENTO;

            $TXT_CATEGORIA_TIPO_DOCUMENTO = $asiento_compra->TXT_CATEGORIA_TIPO_DOCUMENTO;
            $NRO_SERIE = $asiento_compra->NRO_SERIE;
            $NRO_DOC = $asiento_compra->NRO_DOC;
            $FEC_DETRACCION = $asiento_compra->FEC_DETRACCION;
            $NRO_DETRACCION = $asiento_compra->NRO_DETRACCION;
            $CAN_DESCUENTO_DETRACCION = $asiento_compra->CAN_DESCUENTO_DETRACCION;
            $CAN_TOTAL_DETRACCION = $asiento_compra->CAN_TOTAL_DETRACCION;
            $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $asiento_compra->COD_CATEGORIA_TIPO_DOCUMENTO_REF;
            $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $asiento_compra->TXT_CATEGORIA_TIPO_DOCUMENTO_REF;
            $NRO_SERIE_REF = $asiento_compra->NRO_SERIE_REF;
            $NRO_DOC_REF = $asiento_compra->NRO_DOC_REF;
            $FEC_VENCIMIENTO = $asiento_compra->FEC_VENCIMIENTO;
            $IND_AFECTO = $asiento_compra->IND_AFECTO;

            $asientocontable = $this->gn_crear_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_PERIODO,
                $COD_CATEGORIA_TIPO_ASIENTO,
                $TXT_CATEGORIA_TIPO_ASIENTO,
                $NRO_ASIENTO,
                $FEC_ASIENTO,
                $TXT_GLOSA,

                $COD_CATEGORIA_ESTADO_ASIENTO,
                $TXT_CATEGORIA_ESTADO_ASIENTO,
                $COD_CATEGORIA_MONEDA,
                $TXT_CATEGORIA_MONEDA,
                $CAN_TIPO_CAMBIO,
                $CAN_TOTAL_DEBE,
                $CAN_TOTAL_HABER,
                $COD_ASIENTO_EXTORNO,
                $COD_ASIENTO_EXTORNADO,
                $IND_EXTORNO,

                $COD_ASIENTO_MODELO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_MOTIVO_EXTORNO,
                $GLOSA_EXTORNO,
                $COD_EMPR_CLI,
                $TXT_EMPR_CLI,
                $COD_CATEGORIA_TIPO_DOCUMENTO,

                $TXT_CATEGORIA_TIPO_DOCUMENTO,
                $NRO_SERIE,
                $NRO_DOC,
                $FEC_DETRACCION,
                $NRO_DETRACCION,
                $CAN_DESCUENTO_DETRACCION,
                $CAN_TOTAL_DETRACCION,
                $COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                $TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                $NRO_SERIE_REF,

                $NRO_DOC_REF,
                $FEC_VENCIMIENTO,
                $IND_AFECTO);

            $asientomodificado = WEBAsiento::where('COD_ASIENTO', '=', $asientocontable)->first();
            $asientomodificado->COD_OBJETO_ORIGEN = 'COMPRA-DIARIO';
            $asientomodificado->save();
            //DETALLE ASIENTO

            $detalle_asiento_compra = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_compra_id)->get();


            foreach ($detalle_asiento_compra as $index => $item) {

                $IND_TIPO_OPERACION = 'I';
                $COD_ASIENTO_MOVIMIENTO = '';
                $COD_EMPR = $item->COD_EMPR;
                $COD_CENTRO = $item->COD_CENTRO;
                $COD_ASIENTO = $asientocontable;
                $COD_CUENTA_CONTABLE = $item->COD_CUENTA_CONTABLE;
                $TXT_CUENTA_CONTABLE = $item->TXT_CUENTA_CONTABLE;
                $TXT_GLOSA = $item->TXT_GLOSA;
                $CAN_DEBE_MN = $item->CAN_DEBE_MN;
                $CAN_HABER_MN = $item->CAN_HABER_MN;

                $CAN_DEBE_ME = $item->CAN_DEBE_ME;
                $CAN_HABER_ME = $item->CAN_HABER_ME;
                $NRO_LINEA = $item->NRO_LINEA;
                $COD_CUO = $item->COD_CUO;
                $IND_EXTORNO = $item->IND_EXTORNO;
                $TXT_TIPO_REFERENCIA = $item->TXT_TIPO_REFERENCIA;
                $TXT_REFERENCIA = $item->TXT_REFERENCIA;
                $COD_ESTADO = $item->COD_ESTADO;
                $COD_USUARIO_REGISTRO = $item->COD_USUARIO_REGISTRO;
                $COD_DOC_CTBLE_REF = $item->COD_DOC_CTBLE_REF;

                $COD_ORDEN_REF = $item->COD_ORDEN_REF;
                $IND_PRODUCTO = $item->IND_PRODUCTO;


                $detalle = $this->gn_crear_detalle_asiento_contable_movimiento($IND_TIPO_OPERACION,
                    $COD_ASIENTO_MOVIMIENTO,
                    $COD_EMPR,
                    $COD_CENTRO,
                    $COD_ASIENTO,
                    $COD_CUENTA_CONTABLE,
                    $TXT_CUENTA_CONTABLE,
                    $TXT_GLOSA,
                    $CAN_DEBE_MN,
                    $CAN_HABER_MN,

                    $CAN_DEBE_ME,
                    $CAN_HABER_ME,
                    $NRO_LINEA,
                    $COD_CUO,
                    $IND_EXTORNO,
                    $TXT_TIPO_REFERENCIA,
                    $TXT_REFERENCIA,
                    $COD_ESTADO,
                    $COD_USUARIO_REGISTRO,
                    $COD_DOC_CTBLE_REF,

                    $COD_ORDEN_REF,
                    $IND_PRODUCTO);

            }

        } else {
            $asientocontable = $existe_asiento_diario->COD_ASIENTO;
        }

        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asientocontable)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asientocontable)
            ->where('COD_ESTADO', '=', '1')->orderBy('NRO_LINEA', 'asc')->get();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';

        $orden = $this->co_orden_xdocumento_contable($asiento_compra->TXT_REFERENCIA);
        $sel_tipo_descuento = $this->co_orden_compra_tipo_descuento($orden);
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');
        $funcion = $this;


        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $defecto_nivel = '6';

        //dd($combo_nivel_pc);

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $defecto_nivel, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');
        $funcion = $this;

        $defecto_cuenta = '';
        $defecto_partida = '';
        $asiento_modelo_detalle_id = '';

        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');
        $defecto_activo = '1';


        return View::make('compras/modal/ajax/mdetalleasientodiario',
            [
                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'combo_periodo' => $combo_periodo,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'sel_tipo_descuento' => $sel_tipo_descuento,
                'combo_descuento' => $combo_descuento,
                'orden' => $orden,
                'idopcion' => $idopcion,

                'anio' => $anio,
                'periodo_id' => $periodo_id,
                'serie' => $serie,
                'documento' => $documento,

                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'combo_partida' => $combo_partida,
                'combo_activo' => $combo_activo,

                'defecto_nivel' => $defecto_nivel,
                'defecto_cuenta' => $defecto_cuenta,
                'defecto_partida' => $defecto_partida,
                'defecto_activo' => $defecto_activo,
                'ruta' => $ruta,


                'ajax' => true,
            ]);
    }


    public function actionGuardarDiarioReversionCuentaContable($idopcion, Request $request)
    {


        $cabecera = json_decode($request['cabecera_diario'], false);
        $detalle = json_decode($request['detalle_diario'], false);

        $cabecera_compra = json_decode($request['cabecera_compra'], false);
        $detalle_compra = json_decode($request['detalle_compra'], false);


        $periodo_f_id = $request['periodore_id'];
        $serie_f = $request['seriere'];
        $documento_f = $request['documentore'];
        $anio_f = $request['aniore'];

        $anio = $request['anio_asiento'];
        $periodo_id = $request['periodo_asiento_id'];

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $centro_id = 'CEN0000000000001';
        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $tipo_asiento_id = 'TAS0000000000007';
        $tipo_referencia = 'TAS0000000000007';

        //CABECERA
        foreach ($cabecera as $index => $item) {


            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO = '';
            $COD_EMPR = $empresa_id;
            $COD_CENTRO = $centro_id;
            $COD_PERIODO = $periodo->COD_PERIODO;
            $COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007';
            $TXT_CATEGORIA_TIPO_ASIENTO = 'DIARIO';
            $NRO_ASIENTO = '';
            $FEC_ASIENTO = $item->fecha;
            $TXT_GLOSA = $item->glosa;

            $COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
            $TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
            $COD_CATEGORIA_MONEDA = $item->moneda_id;
            $TXT_CATEGORIA_MONEDA = $item->moneda;
            $CAN_TIPO_CAMBIO = $item->tipo_cambio;
            $CAN_TOTAL_DEBE = $item->total_debe;
            $CAN_TOTAL_HABER = $item->total_haber;
            $COD_ASIENTO_EXTORNO = '';
            $COD_ASIENTO_EXTORNADO = '';
            $IND_EXTORNO = '0';

            $COD_ASIENTO_MODELO = '';
            $TXT_TIPO_REFERENCIA = $item->tipo_referencia;
            $TXT_REFERENCIA = $item->referencia;
            $COD_ESTADO = '1';
            $COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
            $COD_MOTIVO_EXTORNO = '';
            $GLOSA_EXTORNO = '';
            $COD_EMPR_CLI = '';
            $TXT_EMPR_CLI = '';
            $COD_CATEGORIA_TIPO_DOCUMENTO = '';

            $TXT_CATEGORIA_TIPO_DOCUMENTO = '';
            $NRO_SERIE = '';
            $NRO_DOC = '';
            $FEC_DETRACCION = '';
            $NRO_DETRACCION = '';
            $CAN_DESCUENTO_DETRACCION = '0';
            $CAN_TOTAL_DETRACCION = '0';
            $COD_CATEGORIA_TIPO_DOCUMENTO_REF = '';
            $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '';
            $NRO_SERIE_REF = '';
            $NRO_DOC_REF = '';
            $FEC_VENCIMIENTO = '';
            $IND_AFECTO = '0';

            $asientocontable = $this->gn_crear_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_PERIODO,
                $COD_CATEGORIA_TIPO_ASIENTO,
                $TXT_CATEGORIA_TIPO_ASIENTO,
                $NRO_ASIENTO,
                $FEC_ASIENTO,
                $TXT_GLOSA,

                $COD_CATEGORIA_ESTADO_ASIENTO,
                $TXT_CATEGORIA_ESTADO_ASIENTO,
                $COD_CATEGORIA_MONEDA,
                $TXT_CATEGORIA_MONEDA,
                $CAN_TIPO_CAMBIO,
                $CAN_TOTAL_DEBE,
                $CAN_TOTAL_HABER,
                $COD_ASIENTO_EXTORNO,
                $COD_ASIENTO_EXTORNADO,
                $IND_EXTORNO,

                $COD_ASIENTO_MODELO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_MOTIVO_EXTORNO,
                $GLOSA_EXTORNO,
                $COD_EMPR_CLI,
                $TXT_EMPR_CLI,
                $COD_CATEGORIA_TIPO_DOCUMENTO,

                $TXT_CATEGORIA_TIPO_DOCUMENTO,
                $NRO_SERIE,
                $NRO_DOC,
                $FEC_DETRACCION,
                $NRO_DETRACCION,
                $CAN_DESCUENTO_DETRACCION,
                $CAN_TOTAL_DETRACCION,
                $COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                $TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                $NRO_SERIE_REF,

                $NRO_DOC_REF,
                $FEC_VENCIMIENTO,
                $IND_AFECTO);

        }


        //DETALLE

        foreach ($detalle as $index => $item) {

            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO_MOVIMIENTO = '';
            $COD_EMPR = $empresa_id;
            $COD_CENTRO = $centro_id;
            $COD_ASIENTO = $asientocontable;
            $COD_CUENTA_CONTABLE = $item->cuenta_id;
            $TXT_CUENTA_CONTABLE = $item->cuenta_nrocuenta;
            $TXT_GLOSA = $item->glosa;
            $CAN_DEBE_MN = $item->total_debe;
            $CAN_HABER_MN = $item->total_haber;

            $CAN_DEBE_ME = $item->total_debe_dolar;
            $CAN_HABER_ME = $item->total_haber_dolar;
            $NRO_LINEA = $item->linea;
            $COD_CUO = '';
            $IND_EXTORNO = '0';
            $TXT_TIPO_REFERENCIA = '';
            $TXT_REFERENCIA = '';
            $COD_ESTADO = '1';
            $COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
            $COD_DOC_CTBLE_REF = '';

            $COD_ORDEN_REF = '';

            $detalle = $this->gn_crear_detalle_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO_MOVIMIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_ASIENTO,
                $COD_CUENTA_CONTABLE,
                $TXT_CUENTA_CONTABLE,
                $TXT_GLOSA,
                $CAN_DEBE_MN,
                $CAN_HABER_MN,

                $CAN_DEBE_ME,
                $CAN_HABER_ME,
                $NRO_LINEA,
                $COD_CUO,
                $IND_EXTORNO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_DOC_CTBLE_REF,

                $COD_ORDEN_REF);

        }


        //CABECERA
        foreach ($cabecera_compra as $index => $item) {


            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO = '';
            $COD_EMPR = $empresa_id;
            $COD_CENTRO = $centro_id;
            $COD_PERIODO = $periodo->COD_PERIODO;
            $COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004';
            $TXT_CATEGORIA_TIPO_ASIENTO = 'COMPRA';
            $NRO_ASIENTO = '';
            $FEC_ASIENTO = $item->fecha;
            $TXT_GLOSA = $item->glosa;

            $COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
            $TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
            $COD_CATEGORIA_MONEDA = $item->moneda_id;
            $TXT_CATEGORIA_MONEDA = $item->moneda;
            $CAN_TIPO_CAMBIO = $item->tipo_cambio;
            $CAN_TOTAL_DEBE = $item->total_debe;
            $CAN_TOTAL_HABER = $item->total_haber;
            $COD_ASIENTO_EXTORNO = '';
            $COD_ASIENTO_EXTORNADO = '';
            $IND_EXTORNO = '0';

            $COD_ASIENTO_MODELO = '';
            $TXT_TIPO_REFERENCIA = $item->tipo_referencia;
            $TXT_REFERENCIA = $item->referencia;
            $COD_ESTADO = '1';
            $COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
            $COD_MOTIVO_EXTORNO = '';
            $GLOSA_EXTORNO = '';
            $COD_EMPR_CLI = '';
            $TXT_EMPR_CLI = '';
            $COD_CATEGORIA_TIPO_DOCUMENTO = '';

            $TXT_CATEGORIA_TIPO_DOCUMENTO = '';
            $NRO_SERIE = '';
            $NRO_DOC = '';
            $FEC_DETRACCION = '';
            $NRO_DETRACCION = '';
            $CAN_DESCUENTO_DETRACCION = '0';
            $CAN_TOTAL_DETRACCION = '0';
            $COD_CATEGORIA_TIPO_DOCUMENTO_REF = '';
            $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '';
            $NRO_SERIE_REF = '';
            $NRO_DOC_REF = '';
            $FEC_VENCIMIENTO = '';
            $IND_AFECTO = '0';

            $asientocontablecompra = $this->gn_crear_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_PERIODO,
                $COD_CATEGORIA_TIPO_ASIENTO,
                $TXT_CATEGORIA_TIPO_ASIENTO,
                $NRO_ASIENTO,
                $FEC_ASIENTO,
                $TXT_GLOSA,

                $COD_CATEGORIA_ESTADO_ASIENTO,
                $TXT_CATEGORIA_ESTADO_ASIENTO,
                $COD_CATEGORIA_MONEDA,
                $TXT_CATEGORIA_MONEDA,
                $CAN_TIPO_CAMBIO,
                $CAN_TOTAL_DEBE,
                $CAN_TOTAL_HABER,
                $COD_ASIENTO_EXTORNO,
                $COD_ASIENTO_EXTORNADO,
                $IND_EXTORNO,

                $COD_ASIENTO_MODELO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_MOTIVO_EXTORNO,
                $GLOSA_EXTORNO,
                $COD_EMPR_CLI,
                $TXT_EMPR_CLI,
                $COD_CATEGORIA_TIPO_DOCUMENTO,

                $TXT_CATEGORIA_TIPO_DOCUMENTO,
                $NRO_SERIE,
                $NRO_DOC,
                $FEC_DETRACCION,
                $NRO_DETRACCION,
                $CAN_DESCUENTO_DETRACCION,
                $CAN_TOTAL_DETRACCION,
                $COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                $TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                $NRO_SERIE_REF,

                $NRO_DOC_REF,
                $FEC_VENCIMIENTO,
                $IND_AFECTO);

        }


        //DETALLE

        foreach ($detalle_compra as $index => $item) {

            $IND_TIPO_OPERACION = 'I';
            $COD_ASIENTO_MOVIMIENTO = '';
            $COD_EMPR = $empresa_id;
            $COD_CENTRO = $centro_id;
            $COD_ASIENTO = $asientocontablecompra;
            $COD_CUENTA_CONTABLE = $item->cuenta_id;
            $TXT_CUENTA_CONTABLE = $item->cuenta_nrocuenta;
            $TXT_GLOSA = $item->glosa;
            $CAN_DEBE_MN = $item->total_debe;
            $CAN_HABER_MN = $item->total_haber;

            $CAN_DEBE_ME = $item->total_debe_dolar;
            $CAN_HABER_ME = $item->total_haber_dolar;
            $NRO_LINEA = $item->linea;
            $COD_CUO = '';
            $IND_EXTORNO = '0';
            $TXT_TIPO_REFERENCIA = '';
            $TXT_REFERENCIA = '';
            $COD_ESTADO = '1';
            $COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
            $COD_DOC_CTBLE_REF = '';

            $COD_ORDEN_REF = '';

            $detalle = $this->gn_crear_detalle_asiento_contable($IND_TIPO_OPERACION,
                $COD_ASIENTO_MOVIMIENTO,
                $COD_EMPR,
                $COD_CENTRO,
                $COD_ASIENTO,
                $COD_CUENTA_CONTABLE,
                $TXT_CUENTA_CONTABLE,
                $TXT_GLOSA,
                $CAN_DEBE_MN,
                $CAN_HABER_MN,

                $CAN_DEBE_ME,
                $CAN_HABER_ME,
                $NRO_LINEA,
                $COD_CUO,
                $IND_EXTORNO,
                $TXT_TIPO_REFERENCIA,
                $TXT_REFERENCIA,
                $COD_ESTADO,
                $COD_USUARIO_REGISTRO,
                $COD_DOC_CTBLE_REF,

                $COD_ORDEN_REF);

        }


        Session::flash('periodo_id_confirmar', $periodo_f_id);
        Session::flash('nro_serie_confirmar', $serie_f);
        Session::flash('nro_doc_confirmar', $documento_f);
        Session::flash('anio_confirmar', $anio_f);
        return Redirect::to('/gestion-listado-compras/' . $idopcion)->with('bienhecho', 'Registro cuenta contable exitoso');

    }


    public function actionConfiguracionCuentaDetraccion($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Configuracion de cuenta detraccion');

        $listacuentadetraccion = WEBCuentaDetraccion::where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('COD_ESTADO', '=', 1)
            ->get();


        return View::make('compras/listacuentadetraccion',
            [
                'listacuentadetraccion' => $listacuentadetraccion,
                'idopcion' => $idopcion,
            ]);
    }


    public function actionAgregarCuentaDetraccion($idopcion, Request $request)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Anadir');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Agregar cuenta detraccion');
        if ($_POST) {


            $NRO_CUENTA = $request['NRO_CUENTA'];
            $PORCENTAJE_DETRACION = $request['PORCENTAJE_DETRACION'];
            $TIPO_OPERACION = $request['TIPO_OPERACION'];
            $TIPO_BIEN_SERVICIO = $request['TIPO_BIEN_SERVICIO'];
            $DOCUMENTO = $request['DOCUMENTO'];

            $cuentadetraccion = WEBCuentaDetraccion::where('DOCUMENTO', '=', $DOCUMENTO)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->first();

            if (count($cuentadetraccion) > 0) {
                return Redirect::back()->withInput()->with('errorbd', 'Proveedor ya registrado');
            }


            $empresa = STDEmpresa::where('NRO_DOCUMENTO', '=', $DOCUMENTO)->first();

            $cabecera = new WEBCuentaDetraccion;
            $cabecera->DOCUMENTO = $DOCUMENTO;
            $cabecera->PROVEEDOR = $empresa->NOM_EMPR;
            $cabecera->NRO_CUENTA = $NRO_CUENTA;
            $cabecera->PORCENTAJE_DETRACION = $PORCENTAJE_DETRACION;
            $cabecera->TIPO_OPERACION = $TIPO_OPERACION;
            $cabecera->TIPO_BIEN_SERVICIO = $TIPO_BIEN_SERVICIO;
            $cabecera->COD_EMPR = Session::get('empresas_meta')->COD_EMPR;
            $cabecera->FEC_USUARIO_CREA_AUD = $this->fechaactual;
            $cabecera->COD_USUARIO_CREA_AUD = Session::get('usuario_meta')->id;
            $cabecera->save();

            return Redirect::to('/gestion-configuracion-cuenta-detraccion/' . $idopcion)->with('bienhecho', 'Proveedor ' . $empresa->NRO_DOCUMENTO . ' - ' . $empresa->NOM_EMPR . ' registrado con exito');

        } else {

            $combo_empresa_xcuenta_detraccion = $this->gn_generacion_combo_cuenta_detraccion('Seleccione empresa', '');
            $defecto_empresa_xcuenta_detraccion = '';
            $sw_acccion = '1';


            return View::make('compras/agregarcuentadetraccion',
                [
                    'combo_empresa_xcuenta_detraccion' => $combo_empresa_xcuenta_detraccion,
                    'defecto_empresa_xcuenta_detraccion' => $defecto_empresa_xcuenta_detraccion,
                    'sw_acccion' => $sw_acccion,
                    'idopcion' => $idopcion
                ]);
        }
    }


    public function actionModificarCuentaDetraccion($idopcion, $documento, Request $request)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Modificar cuenta detraccion');

        if ($_POST) {


            $NRO_CUENTA = $request['NRO_CUENTA'];
            $PORCENTAJE_DETRACION = $request['PORCENTAJE_DETRACION'];
            $TIPO_OPERACION = $request['TIPO_OPERACION'];
            $TIPO_BIEN_SERVICIO = $request['TIPO_BIEN_SERVICIO'];
            $DOCUMENTO = $request['DOCUMENTO'];

            $empresa = STDEmpresa::where('NRO_DOCUMENTO', '=', $documento)->first();
            $cabecera = WEBCuentaDetraccion::where('DOCUMENTO', '=', $documento)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->first();

            $cabecera->NRO_CUENTA = $NRO_CUENTA;
            $cabecera->PORCENTAJE_DETRACION = $PORCENTAJE_DETRACION;
            $cabecera->TIPO_OPERACION = $TIPO_OPERACION;
            $cabecera->TIPO_BIEN_SERVICIO = $TIPO_BIEN_SERVICIO;
            $cabecera->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $cabecera->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $cabecera->save();

            return Redirect::to('/gestion-configuracion-cuenta-detraccion/' . $idopcion)->with('bienhecho', 'Proveedor ' . $empresa->NRO_DOCUMENTO . ' - ' . $empresa->NOM_EMPR . ' modificado con exito');
        } else {


            $empresa = STDEmpresa::where('NRO_DOCUMENTO', '=', $documento)->first();
            $cuentadetraccion = WEBCuentaDetraccion::where('DOCUMENTO', '=', $documento)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->first();


            $combo_empresa_xcuenta_detraccion = $this->gn_generacion_combo_cuenta_detraccion('Seleccione empresa', '');
            $defecto_empresa_xcuenta_detraccion = $documento;
            $sw_acccion = '0';


            return View::make('compras/modificarcuentadetraccion',
                [
                    'combo_empresa_xcuenta_detraccion' => $combo_empresa_xcuenta_detraccion,
                    'defecto_empresa_xcuenta_detraccion' => $defecto_empresa_xcuenta_detraccion,
                    'sw_acccion' => $sw_acccion,
                    'empresa' => $empresa,
                    'cuentadetraccion' => $cuentadetraccion,
                    'idopcion' => $idopcion
                ]);


        }
    }


    public function actionListarDepositoMasivoDetraccion($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Deposito masivo detraccion de compras');

        $sel_periodo = '';
        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $listadetracciones = array();


        return View::make('compras/listadetraccion',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'listadetracciones' => $listadetracciones,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'ruc' => '',
                'nombre_empresa' => '',
                'sum_total_detraccion' => '',
                'lote' => '',
                'funcion' => $funcion,
            ]);
    }


    public function actionAjaxListarDepositoMasivoDetraccion(Request $request)
    {

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $listadetracciones = $this->co_lista_compras_detracciones($anio, $periodo_id, Session::get('empresas_meta')->COD_EMPR);
        $funcion = $this;

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);


        $ruc = Session::get('empresas_meta')->NRO_DOCUMENTO;
        $nombre_empresa = Session::get('empresas_meta')->NOM_EMPR;
        $sum_total_detraccion = WEBAsiento::where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientos.CAN_TOTAL_DETRACCION', '>', 0)
            ->sum('CAN_TOTAL_DETRACCION');
        $anio = substr($anio, -2);
        $dd = '00';
        $lote = $anio . $dd . $mes;

        return View::make('compras/ajax/alistadetracciones',
            [
                'listadetracciones' => $listadetracciones,
                'anio' => $anio,
                'periodo_id' => $periodo_id,

                'ruc' => $ruc,
                'nombre_empresa' => $nombre_empresa,
                'sum_total_detraccion' => $sum_total_detraccion,
                'lote' => $lote,

                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }


    public function actionDescargarArchivoDetraccion(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $data_archivo = $request['data_archivo'];
        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);

        $listadetracciones = $this->co_lista_compras_detracciones($anio, $periodo_id, Session::get('empresas_meta')->COD_EMPR);

        if ($data_archivo == 'gar') {

            $listadetracciones = $this->co_lista_compras_detracciones($anio, $periodo_id, Session::get('empresas_meta')->COD_EMPR);

            $nombre = $this->co_crear_nombre_compra_detraccion($anio, $mes) . '.txt';
            $path = storage_path('compras/detraccion/' . $nombre);
            $this->co_archivo_ple_compras($anio, $mes, $listadetracciones, $nombre, $path, $periodo_id, Session::get('empresas_meta')->COD_EMPR);
            if (file_exists($path)) {
                return Response::download($path);
            }

        }


    }


    public function actionTransicionConfiguracionAsientoContablesXDocumentos($idopcion, $idasiento, Request $request)
    {

        if ($_POST) {


            $anio_asiento = $request['anio_asiento'];


            $anio_confirmar = $request['anio_configuracion'];
            $periodo_id_confirmar = $request['periodo_id_configuracion'];
            $nro_serie_confirmar = $request['serie_configuracion'];
            $nro_doc_confirmar = $request['documento_configuracion'];

            $asiento = WEBAsiento::where('COD_ASIENTO', '=', $idasiento)->first();

            $asiento->COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000032';
            $asiento->TXT_CATEGORIA_ESTADO_ASIENTO = 'TRANSICION';
            $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $asiento->save();


            Session::flash('periodo_id_confirmar', $periodo_id_confirmar);
            Session::flash('nro_serie_confirmar', $nro_serie_confirmar);
            Session::flash('nro_doc_confirmar', $nro_doc_confirmar);
            Session::flash('anio_confirmar', $anio_confirmar);

            return Redirect::to('/gestion-listado-compras/' . $idopcion)->with('bienhecho', 'Asiento Modelo ' . $asiento->NRO_SERIE . '-' . $asiento->NRO_DOC . ' transicion con exito');

        }


    }


    public function actionModificarAsientoBasico(Request $request)
    {
        $ind_operacion = $request['ind_operacion'];
        $id_opcion = $request['id_opcion'];
        $id_asiento = $request['id_asiento'];
        $fec_anulacion = $request['fec_anulacion'];
        $mostrar_opcion = $request['mostrar_opcion'];
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $id_asiento)->first();

        if ($ind_operacion === 'T') {
            $asiento->COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
            $asiento->TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
            $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $asiento->save();
            //return Redirect::to('/gestion-listado-compras/' . $id_opcion)->with('bienhecho', 'ASIENTO: ' . $id_asiento . ' TERMINADO CON EXITO');
            $mensaje = 'ASIENTO: ' . $id_asiento . ' TERMINADO CON EXITO';
        } else if ($ind_operacion === 'R') {
            $asiento->COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000032';
            $asiento->TXT_CATEGORIA_ESTADO_ASIENTO = 'TRANSICION';;
            $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $asiento->save();
            //return Redirect::to('/gestion-listado-compras/' . $id_opcion)->with('bienhecho', 'ASIENTO: ' . $id_asiento . ' REGRESADO A TRANSICCIÓN CON EXITO');
            $mensaje = 'ASIENTO: ' . $id_asiento . ' REGRESADO A TRANSICCIÓN CON EXITO';
        } else if ($ind_operacion === 'A' or $ind_operacion === 'E') {
            $mensaje = $ind_operacion === 'A' ? 'ANULADO' : 'EXTORNADO';
            $this->anular_extornar_asiento($ind_operacion, $asiento->COD_EMPR, $asiento->TXT_REFERENCIA, Session::get('usuario_meta')->id, $fec_anulacion);
            $mensaje = 'ASIENTO: ' . $id_asiento . ' ' . $mensaje . ' CON EXITO';
            //return Redirect::to('/gestion-listado-compras/' . $id_opcion)->with('bienhecho', 'ASIENTO: ' . $id_asiento . ' ' . $mensaje . ' CON EXITO');
        } else if ($ind_operacion === 'C') {
            $mensaje = 'ASIENTO: ' . $id_asiento . ' RECALCULADO CON EXITO';
        } else {
            $fecha_emision_asiento = $request['fecha_emision_asiento'];;
            $cod_periodo_asiento = $request['periodo_asiento_id'];
            $tipo_descuento = $request['tipo_descuento'];
            $porcentaje_detraccion = $request['porcentaje_detraccion'];
            $total_detraccion = $request['total_detraccion'];

            $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $asiento->FEC_ASIENTO = $fecha_emision_asiento;
            $asiento->COD_PERIODO = $cod_periodo_asiento;
            $asiento->COD_CATEGORIA_TIPO_DETRACCION = $tipo_descuento;
            $asiento->CAN_DESCUENTO_DETRACCION = $porcentaje_detraccion;
            $asiento->CAN_TOTAL_DETRACCION = $total_detraccion;
            $asiento->save();
            //return Redirect::to('/gestion-listado-compras/' . $id_opcion)->with('bienhecho', 'ASIENTO: ' . $id_asiento . ' CONFIRMADO CON EXITO');
            $mensaje = 'ASIENTO: ' . $id_asiento . ' CONFIRMADO CON EXITO';
        }

        $funcion = $this;

        if ($mostrar_opcion === 'venta.ajax.alistaventas') {
            return View::make('venta.ajax.alistaventas',
                [
                    'funcion' => $funcion,
                    'ajax' => true,
                    'bienhecho' => $mensaje,
                    'idopcion' => $id_opcion
                ]);
        } else {
            return View::make('compras.ajax.alistacompras',
                [
                    'funcion' => $funcion,
                    'ajax' => true,
                    'bienhecho' => $mensaje,
                    'idopcion' => $id_opcion
                ]);
        }
    }

    public function actionListarComprasRecalcular($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Migracion Compras');

        if (Session::has('periodo_id_confirmar')) {

            $sel_periodo = Session::get('periodo_id_confirmar');
            $anio = Session::get('anio_confirmar');

        } else {
            $sel_periodo = '';
            $anio = $this->anio;
        }

        $listacompras = array();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');

        $funcion = $this;

        return View::make('compras/listamigracion',
            [
                'listacompras' => $listacompras,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }

    public function actionAjaxListarComprasMigracion(Request $request)
    {
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = 'IGV10';
        $documento = 'IGV18';
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $tipo_asiento_id = 'TAS0000000000004';
        $cod_estado = 'IACHTE0000000025';

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?,
                                                                        @NRO_SERIE = ?,
                                                                        @NRO_DOC = ?');

        $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresa_id, PDO::PARAM_STR);
        $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
        $stmt->bindParam(5, $serie, PDO::PARAM_STR);
        $stmt->bindParam(6, $documento, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return View::make('compras/ajax/alistacomprasmigracion',
            [
                'listacompras' => $listaasiento,
                'ajax' => true,
            ]);
    }

//    public function actionMigrarComprasImportPeriodo(Request $request)
//    {
//
//        $validator = Validator::make($request->all(), [
//            'select_file' => 'required|file|mimes:xlsx,xls,csv'
//        ]);
//
//        if ($validator->fails()) {
//            return redirect()->back()->withErrors($validator)->withInput();
//        }
//
//        $path = $request->file('select_file')->getRealPath();
//
//        $datos = Excel::load($path)->toArray();
//
//        $ind_operacion = '';
//
//        foreach ($datos as $key => $value) {
//            if ($key > 0) {
//
//                $fecha_emision_doc = $value['fecha_emision'];
//                $periodo_doc = $value['periodo'];
//                $fechaFormateada = Carbon::parse($fecha_emision_doc)->format('d-m-Y H:i:s');
//
//                dd(substr($periodo_doc, 3, 4));
//                dd($fechaFormateada->equalTo($asiento->FEC_ASIENTO));
//
//                $periodo = CONPeriodo::where('COD_ANIO', '=', substr($periodo_doc, 0, 2))
//                    ->where('COD_MES', '=', substr($periodo_doc, 3, 4))
//                    ->where('COD_EMPRESA', '=', Session::get('empresas_meta')->COD_EMPR)
//                    ->where('COD_ESTADO', '=', 1)
//                    ->first();
//
//                $asiento = WEBAsiento::leftJoin('STD.EMPRESA AS empresa', 'empresa.COD_EMPR', '=', 'WEB.asientos.COD_EMPR_CLI')
//                    ->where('WEB.asientos.NRO_SERIE', '=', $value['nro._serie'])
//                    ->where('WEB.asientos.NRO_DOC', '=', str_pad($value['nro._comprobante'], 8, "0", STR_PAD_LEFT))
//                    ->where('WEB.asientos.COD_ESTADO', '=', 1)
//                    ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
//                    ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
//                    ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
//                    ->where('empresa.NRO_DOCUMENTO', '=', $value['ruc_dni_proveedor'])
//                    ->select('WEB.asientos.*')
//                    ->first();
//
//                if($asiento->COD_PERIODO <> $periodo->COD_PERIODO){
//                    $asiento->COD_PERIODO = $periodo->COD_PERIODO;
//                }
//
//                if (!$fechaFormateada->equalTo($asiento->FEC_ASIENTO)) {
//                    $asiento->FEC_ASIENTO = $fechaFormateada;
//                }
//
//                if ($value['base_inafecto'] <> 0.0000 and ($asiento->TOTAL_BASE_IMPONIBLE > 0.0000 or $asiento->TOTAL_BASE_IMPONIBLE_10 > 0.0000)) {
//                    $ind_operacion = 'INF';
//                }
//
//                if ($value['base_exonerado'] <> 0.0000 and ($asiento->TOTAL_BASE_IMPONIBLE > 0.0000 or $asiento->TOTAL_BASE_IMPONIBLE_10 > 0.0000)) {
//                    $ind_operacion = 'EXO';
//                }
//
//                if ($value['base_igv_18'] <> 0.0000 and ($asiento->TOTAL_BASE_INAFECTA > 0.0000 or $asiento->TOTAL_BASE_EXONERADA > 0.0000)) {
//                    $ind_operacion = 'IGV18';
//                }
//
//                if ($value['base_igv_10'] <> 0.0000 and ($asiento->TOTAL_BASE_INAFECTA > 0.0000 or $asiento->TOTAL_BASE_EXONERADA > 0.0000 or $asiento->TOTAL_BASE_IMPONIBLE > 0.0000)) {
//                    $ind_operacion = 'IGV10';
//                }
//
//                if ($value['base_igv_18'] <> 0.0000 and ($value['base_inafecto'] <> 0.0000 or $value['base_exonerado'] <> 0.0000)) {
//                    $ind_operacion = 'IIGV18';
//                }
//
//                if ($value['base_igv_10'] <> 0.0000 and ($value['base_inafecto'] <> 0.0000 or $value['base_exonerado'] <> 0.0000)) {
//                    $ind_operacion = 'IIGV10';
//                }
//
//                $asiento->CODIGO_CONTABLE = $ind_operacion;
//                $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
//                $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
//                $asiento->save();
//            }
//        }
//
//        return redirect()->back();
//    }

//    public function actionMigrarComprasImport(Request $request)
//    {
//
//        $opcion = $request['opcion'];
//
//        $validator = Validator::make($request->all(), [
//            'select_file' => 'required|file|mimes:xlsx,xls,csv'
//        ]);
//
//        if ($validator->fails()) {
//            return redirect()->back()->withErrors($validator)->withInput();
//        }
//
//        $path = $request->file('select_file')->getRealPath();
//
//        $datos = Excel::load($path)->toArray();
//
//        $array_no_estan = array();
//
//        if ($opcion === '1') {
//            $ind_operacion = '';
//
//            foreach ($datos as $key => $value) {
//                if ($key > 0) {
//
//                    $fecha_emision_doc = $value['fecha_emision'];
//                    $periodo_doc = $value['periodo'];
//                    $fechaFormateada = Carbon::parse($fecha_emision_doc);
//
//                    $periodo = CONPeriodo:://from(DB::raw('CON.PERIODO WITH (NOLOCK)'))
//                    where('COD_ANIO', '=', substr($periodo_doc, 2, 4))
//                        ->where('COD_MES', '=', substr($periodo_doc, 0, 2))
//                        ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
//                        ->where('COD_ESTADO', '=', 1)
//                        ->first();
//
//                    $asiento = WEBAsiento:://from(DB::raw('WEB.asientos WITH (NOLOCK)'))
//                    leftJoin('STD.EMPRESA AS empresa', 'empresa.COD_EMPR', '=', 'WEB.asientos.COD_EMPR_CLI')
//                        ->where('WEB.asientos.NRO_SERIE', '=', $value['nro._serie'])
//                        //->where('WEB.asientos.NRO_DOC', '=', str_pad($value['nro._comprobante'], 8, "0", STR_PAD_LEFT))
//                        ->where('WEB.asientos.NRO_DOC', 'like', '%' . $value['nro._comprobante'] . '%')
//                        ->where('WEB.asientos.COD_ESTADO', '=', 1)
//                        ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
//                        ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
//                        ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
//                        ->where('empresa.NRO_DOCUMENTO', '=', $value['ruc_dni_proveedor'])
//                        ->select('WEB.asientos.*')
//                        ->first();
//
////                    if (!isset($asiento)) {
////                        dd($value['nro._serie'], $value['nro._comprobante']);
////                    }
//
////                    dd(!$fechaFormateada->equalTo(Carbon::parse($asiento->FEC_ASIENTO)), $fechaFormateada, Carbon::parse($asiento->FEC_ASIENTO));
//
//                    if (isset($asiento)) {
//                        if ($asiento->COD_PERIODO <> $periodo->COD_PERIODO) {
//                            $asiento->COD_PERIODO = $periodo->COD_PERIODO;
//                            if (!$fechaFormateada->equalTo(Carbon::parse($asiento->FEC_ASIENTO))) {
//                                $asiento->FEC_ASIENTO = $fechaFormateada;
//                            }
//                        } else {
//
//                            if ($value['base_inafecto'] <> 0.0000) {
//                                $ind_operacion = 'INF';
//                            }
//
//                            if ($value['base_exonerado'] <> 0.0000) {
//                                $ind_operacion = 'EXO';
//                            }
//
//                            if ($value['base_igv_18'] <> 0.0000) {
//                                $ind_operacion = 'IGV18';
//                            }
//
//                            if ($value['base_igv_10'] <> 0.0000) {
//                                $ind_operacion = 'IGV10';
//                            }
//
//                            if ($value['base_igv_18'] <> 0.0000 and ($value['base_inafecto'] <> 0.0000 or $value['base_exonerado'] <> 0.0000)) {
//                                $ind_operacion = 'IIGV18';
//                            }
//
//                            if ($value['base_igv_10'] <> 0.0000 and ($value['base_inafecto'] <> 0.0000 or $value['base_exonerado'] <> 0.0000)) {
//                                $ind_operacion = 'IIGV10';
//                            }
//
//                            $asiento->CODIGO_CONTABLE = $ind_operacion;
//                            $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
//                            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
//                            $asiento->save();
//                        }
//                    } else {
//                        array_push($array_no_estan, $value['nro._serie'] . '-' . $value['nro._comprobante']);
//                    }
//                }
//            }
//            dd($array_no_estan);
//        } else {
//            foreach ($datos as $key => $value) {
//                if ($key > 1) {
//                    $codigo = $value['codigo_asiento_navasoft'];
//                    if (isset($codigo)) {
//                        $asiento_validacion = WEBAsiento::where('TXT_TIPO_REFERENCIA', '=', 'NAVASOFT')
//                            ->where('TXT_REFERENCIA', '=', $codigo)
//                            ->first();
//
//                        if (!isset($asiento_validacion)) {
//                            $ruc_dni_proveedor = $value['nro_doc_proveedor'];
//                            $proveedor = $value['proveedor'];
//                            $cod_tipo_doc = $value['cod_tipo_documento'];
//                            $nom_tipo_doc = $value['nom_tipo_documento'];
//                            $nro_serie = $value['nro_serie'];
//                            $nro_comprobante = $value['nro_comprobante'];
//                            $fecha_emision_yyyy_mm_dd = $value['fecha_emision'];
//                            $fecha_vencimiento_yyyy_mm_dd = $value['fecha_vencimiento'];
//                            $periodo_mmyyyy = $value['periodo'];
//                            $ruc_dni_cliente = $value['nro_doc_cliente'];
//                            $cliente = $value['cliente'];
//                            $moneda_penusd = $value['moneda'];
//                            $tipo_cambio = $value['tipo_cambio'];
//                            $tipo_asiento_compras_diario = $value['tipo_asiento'];
//                            $fecha_detraccion_yyyy_mm_dd = $value['fecha_detraccion'];
//                            $nro_detraccion = $value['nro_detraccion'];
//                            $detraccion = $value['porc_detraccion'];
//                            $total_detraccion = $value['total_detraccion'];
//                            $cod_tipo_doc_ref = $value['cod_tipo_documento_ref'];
//                            $nom_tipo_doc_ref = $value['nom_tipo_documento_ref'];
//                            $nro_serie_ref = $value['nro_serie_ref'];
//                            $nro_comprobante_ref = $value['nro_comprobante_ref'];
//
//                            $periodo = CONPeriodo::where('COD_ANIO', '=', substr($periodo_mmyyyy, 2, 4))
//                                ->where('COD_MES', '=', substr($periodo_mmyyyy, 0, 2))
//                                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
//                                ->where('COD_ESTADO', '=', 1)
//                                ->first();
//
////                    $empr_cliente = STDEmpresa::where('NRO_DOCUMENTO', '=', $ruc_dni_cliente)
////                        ->where('COD_ESTADO', '=', 1)
////                        ->first();
//
//                            $empr_proveedor = STDEmpresa::where('NRO_DOCUMENTO', '=', $ruc_dni_proveedor)
//                                ->where('COD_ESTADO', '=', 1)
//                                ->first();
//
//                            $cod_estado_asiento = 'IACHTE0000000025';
//                            $des_estado_asiento = 'CONFIRMADO';
//
//                            $tipo_moneda = CMPCategoria::where('CODIGO_SUNAT', '=', 'PEN')
//                                ->where('TXT_GRUPO', '=', 'MONEDA')
//                                ->where('COD_ESTADO', '=', 1)
//                                ->first();
//
//                            $tipo_moneda_conversion = CMPCategoria::where('CODIGO_SUNAT', '=', $moneda_penusd)
//                                ->where('TXT_GRUPO', '=', 'MONEDA')
//                                ->where('COD_ESTADO', '=', 1)
//                                ->first();
//
//                            $tipo_documento = CMPCategoria::where('CODIGO_SUNAT', '=', $cod_tipo_doc)
//                                ->where('TXT_GRUPO', '=', 'TIPO_DOCUMENTO')
//                                ->where('COD_ESTADO', '=', 1)
//                                ->first();
//
//                            $tipo_documento_ref = CMPCategoria::where('CODIGO_SUNAT', '=', $cod_tipo_doc_ref)
//                                ->where('TXT_GRUPO', '=', 'TIPO_DOCUMENTO')
//                                ->where('COD_ESTADO', '=', 1)
//                                ->first();
//
//                            if ($tipo_asiento_compras_diario === 'C') {
//                                $cod_tipo_asiento = 'TAS0000000000004';
//                                $des_tipo_asiento = 'COMPRAS';
//                            } else {
//                                $cod_tipo_asiento = 'TAS0000000000007';
//                                $des_tipo_asiento = 'DIARIO';
//                            }
//
//                            $txt_glosa = $des_tipo_asiento . ': ' . $tipo_documento->NOM_CATEGORIA . ' / ' . $tipo_moneda_conversion->NOM_CATEGORIA . ' / ' . $nro_serie . ' - ' . $nro_comprobante . ' / ' . $proveedor;
//
//                            $codAsiento = $this->ejecutarAsientosIUDConSalida(
//                                'I',
//                                Session::get('empresas_meta')->COD_EMPR,
//                                'CEN0000000000001',
//                                $periodo->COD_PERIODO,
//                                $cod_tipo_asiento,
//                                $des_tipo_asiento,
//                                '',
//                                $fecha_emision_yyyy_mm_dd,
//                                $txt_glosa,
//                                $cod_estado_asiento,
//                                $des_estado_asiento,
//                                $tipo_moneda->COD_CATEGORIA,
//                                $tipo_moneda->NOM_CATEGORIA,
//                                $tipo_cambio,
//                                0.0000,
//                                0.0000,
//                                '',
//                                '',
//                                0,
//                                '',
//                                'NAVASOFT',
//                                $codigo,
//                                1,
//                                Session::get('usuario_meta')->id,
//                                '',
//                                '',
//                                $empr_proveedor->COD_EMPR,
//                                $empr_proveedor->NOM_EMPR,
//                                $tipo_documento->COD_CATEGORIA,
//                                $tipo_documento->NOM_CATEGORIA,
//                                $nro_serie,
//                                $nro_comprobante,
//                                $fecha_detraccion_yyyy_mm_dd,
//                                $nro_detraccion,
//                                $detraccion,
//                                $total_detraccion,
//                                $tipo_documento_ref->COD_CATEGORIA,
//                                $tipo_documento_ref->NOM_CATEGORIA,
//                                $nro_serie_ref,
//                                $nro_comprobante_ref,
//                                $fecha_vencimiento_yyyy_mm_dd,
//                                0,
//                                $tipo_moneda_conversion->COD_CATEGORIA,
//                                $tipo_moneda_conversion->NOM_CATEGORIA
//                            );
//
//                            if (!empty($codAsiento)) {
//                                $total_igv = 0.0000;
//                                $total_base_imponible = 0.0000;
//                                $total_base_imponible_10 = 0.0000;
//                                $total_base_inafecto = 0.0000;
//                                $total_base_exonerado = 0.0000;
//                                $total_debe = 0.0000;
//                                $total_haber = 0.0000;
//                                $ind_asiento_igv = 0;
//
//                                foreach ($datos as $key01 => $value01) {
//                                    if ($key01 > 1) {
//                                        $contador = 0;
//
//                                        if ($codigo === $value01['codigo_asiento_navasoft']) {
//                                            $contador++;
//                                            $nro_cuenta_aux = $value01['nro_cuenta'];
//                                            $monto_mn = $value01['monto_mn'];
//                                            $monto_me = $value01['monto_me'];
//                                            $d_h = $value01['partida'];
//
//                                            $ind_bonificacion = (int) $value01['ind_bonificacion'];
//                                            $ind_afecto = (int) $value01['ind_afecto'];
//                                            $porc_igv = (int) $value01['porc_igv'];
//                                            $ind_linea = (int) $value01['ind_tipo_linea'];
//
//                                            $ind_igv = '';
//
//                                            if ($ind_afecto === 1) {
//                                                $ind_igv = 'AIGV';
//                                            }
//
//                                            if ($ind_afecto === 2) {
//                                                $ind_igv = 'IIGV';
//                                                $porc_igv = 0;
//                                            }
//
//                                            if ($ind_afecto === 3) {
//                                                $ind_igv = 'EIGV';
//                                                $porc_igv = 0;
//                                            }
//
//                                            $cuenta_contable = WEBCuentaContable::where('nro_cuenta', '=', $nro_cuenta_aux)
//                                                ->where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
//                                                ->where('anio', '=', substr($periodo_mmyyyy, 2, 4))
//                                                ->where('activo', '=', 1)
//                                                ->first();
//
//                                            $can_debe_mn = 0.0000;
//                                            $can_debe_me = 0.0000;
//                                            $can_haber_mn = 0.0000;
//                                            $can_haber_me = 0.0000;
//
//                                            if ($d_h === 'D') {
//                                                $can_debe_mn = $monto_mn;
//                                                $can_debe_me = $monto_me;
//                                            } else {
//                                                $can_haber_mn = $monto_mn;
//                                                $can_haber_me = $monto_me;
//                                            }
//
//                                            if ($ind_linea <> 2) {
//                                                $total_debe = $total_debe + $can_debe_mn;
//                                                $total_haber = $total_haber + $can_haber_mn;
//                                            }
//
//                                            if ($cod_tipo_asiento === 'TAS0000000000004') {
//                                                if (strpos($nro_cuenta_aux, "40") === 0) {
//                                                    if ($moneda_penusd === 'PEN') {
//                                                        $total_igv = $monto_mn;
//                                                    } else {
//                                                        $total_igv = $monto_me;
//                                                    }
//                                                    $ind_asiento_igv = 1;
//                                                }
//
//                                                if ($ind_afecto === 1) {
//                                                    if ($porc_igv === 10) {
//                                                        if ($moneda_penusd === 'PEN') {
//                                                            $total_base_imponible_10 = $total_base_imponible_10 + $monto_mn;
//                                                        } else {
//                                                            $total_base_imponible_10 = $total_base_imponible_10 + $monto_me;
//                                                        }
//                                                    } else {
//                                                        if ($moneda_penusd === 'PEN') {
//                                                            $total_base_imponible = $total_base_imponible + $monto_mn;
//                                                        } else {
//                                                            $total_base_imponible = $total_base_imponible + $monto_me;
//                                                        }
//                                                    }
//                                                }
//
//                                                if ($ind_afecto === 2) {
//                                                    if ($moneda_penusd === 'PEN') {
//                                                        $total_base_inafecto = $total_base_inafecto + $monto_mn;
//                                                    } else {
//                                                        $total_base_inafecto = $total_base_inafecto + $monto_me;
//                                                    }
//                                                }
//
//                                                if ($ind_afecto === 3) {
//                                                    if ($moneda_penusd === 'PEN') {
//                                                        $total_base_exonerado = $total_base_exonerado + $monto_mn;
//                                                    } else {
//                                                        $total_base_exonerado = $total_base_exonerado + $monto_me;
//                                                    }
//                                                }
//                                            }
//
//                                            $params = array(
//                                                'op' => 'I',
//                                                'empresa' => Session::get('empresas_meta')->COD_EMPR,
//                                                'centro' => 'CEN0000000000001',
//                                                'asiento' => $codAsiento,
//                                                'cuenta' => $cuenta_contable->id,
//                                                'txtCuenta' => $cuenta_contable->nro_cuenta,
//                                                'glosa' => $cuenta_contable->nombre,
//                                                'debeMN' => $can_debe_mn,
//                                                'haberMN' => $can_haber_mn,
//                                                'debeME' => $can_debe_me,
//                                                'haberME' => $can_haber_me,
//                                                'linea' => $contador,
//                                                'codCuo' => $ind_bonificacion,
//                                                'indExtorno' => 0,
//                                                'txtTipoReferencia' => '',
//                                                'txtReferencia' => '',
//                                                'codEstado' => 1,
//                                                'codUsuario' => Session::get('usuario_meta')->id,
//                                                'codDocCtableRef' => $ind_igv,
//                                                'codOrdenRef' => $porc_igv,
//                                                'indProducto' => $ind_linea,
//                                                'codProducto' => '',
//                                                'txtNombreProducto' => '',
//                                                'codLote' => '',
//                                                'nroLineaProducto' => ''
//                                            );
//
//                                            $this->ejecutarAsientosMovimientosIUDConSalida($params);
//
//                                        }
//                                    }
//                                }
//                                $asiento_cabecera = WEBAsiento::where('COD_ASIENTO', '=', $codAsiento)->first();
//                                $asiento_cabecera->IND_AFECTO = $ind_asiento_igv;
//                                $asiento_cabecera->CAN_TOTAL_DEBE = $total_debe;
//                                $asiento_cabecera->CAN_TOTAL_HABER = $total_haber;
//                                $asiento_cabecera->TOTAL_BASE_IMPONIBLE = $total_base_imponible;
//                                $asiento_cabecera->TOTAL_BASE_IMPONIBLE_10 = $total_base_imponible_10;
//                                $asiento_cabecera->TOTAL_BASE_INAFECTA = $total_base_inafecto;
//                                $asiento_cabecera->TOTAL_BASE_EXONERADA = $total_base_exonerado;
//                                $asiento_cabecera->TOTAL_IGV = $total_igv;
//                                $asiento_cabecera->TOTAL_AFECTO_IVAP = 0.0000;
//                                $asiento_cabecera->TOTAL_IVAP = 0.0000;
//                                $asiento_cabecera->TOTAL_OTROS_IMPUESTOS = 0.0000;
//                                $asiento_cabecera->save();
//                            }
//                        }
//                    }
//                }
//            }
//        }
//
//        return redirect()->back();
//    }

    public function actionMigrarComprasImport(Request $request)
    {

        $opcion = $request['opcion'];

//        $validator = Validator::make($request->all(), [
//            'select_file' => 'required|file|mimes:xlsx,xls,csv'
//

//        if ($validator->fails()) {
//            return redirect()->back()->withErrors($validator)->withInput();
//        }

        $path = $request->file('select_file')->getRealPath();

        $datos = Excel::load($path)->toArray();

//        $datos = Excel::load($path, function($reader) {
//            $reader->ignoreEmpty(); // opcional
//        })->all()->toArray();

        $codigo_aux = '';
        $periodo = null;

        foreach ($datos as $key => $value) {
            try {
                DB::beginTransaction();

                $codigo = $value['compro'];

//                $codigo = $value['compro'];
//                $ano_as = $value['ano_as'];
//                $mes_as = $value['mes_as'];
//                $rucref = $value['rucref'];
//
//                if(!isset($periodo)) {
//                    $periodo = CONPeriodo::where('COD_ANIO', '=', $ano_as)
//                        ->where('COD_MES', '=', $mes_as)
//                        ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
//                        ->where('COD_ESTADO', '=', 1)
//                        ->first();
//                }
//
//                if (isset($codigo) and !empty($codigo) and $codigo <> $codigo_aux) {
//
//                    $codigo_aux = $codigo;
//
//                    $asiento_validacion = WEBAsiento::where('TXT_TIPO_REFERENCIA', '=', 'NAVASOFT')
//                        ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
//                        ->where('COD_PERIODO', '=', $periodo->COD_PERIODO)
//                        ->where('TXT_REFERENCIA', '=', $codigo)
//                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000004')
//                        ->first();
//
//                    $asiento_validacion->COD_OBJETO_ORIGEN = $rucref;
//                    $asiento_validacion->save();
//
//                }

                if (isset($codigo) and !empty($codigo) and $codigo <> $codigo_aux) {

                    $codigo_aux = $codigo;

//                    $asiento_validacion = WEBAsiento::where('TXT_TIPO_REFERENCIA', '=', 'NAVASOFT')
//                        ->where('TXT_REFERENCIA', '=', $codigo)
//                        ->first();

//                    if (!isset($asiento_validacion)) {
                    $ano_as = $value['ano_as'];
                    $mes_as = $value['mes_as'];
                    $dia_as = $value['dia_as'];
                    $coddoc = $value['cdocu'];
                    $nrodoc = $value['ndocu'];
                    $docref = $value['cdocu'];
                    $nroref = $value['ndocu'];
                    $fvenci = $value['fecven'];
                    $idrefe = $value['codpro'];
                    $nomref = $value['nompro'];
                    $rucref = $value['nrodni'];
                    $moneda = $value['moneda'];
                    $tipcam = $value['tipcam'];
                    $detfec = $value['frefe'];
                    $detnro = '';
                    $detimp = 0.00;
                    $dettas = 0.00;
                    $frefe = $value['frefe'];
                    $nrodoccom = $value['nrodoccom'];
                    $nrodua = $value['nrodua'];
                    $fechao = $value['fechao'];
                    $total_igv_excel = $value['totigv'] < 0.00 ? $value['totigv'] * -1 : $value['totigv'];
                    $total_asiento = $value['totnet'] < 0.00 ? $value['totnet'] * -1 : $value['totnet'];

                    $serie_nro = explode("-", $nrodoc);
                    $serie_nro_ref = explode("-", $nroref);

                    $serie_final = '';
                    $nro_final = '';
                    $serie_final_ref = '';
                    $nro_final_ref = '';

                    foreach ($serie_nro as $indice => $valor) {
                        if ($indice === 0) {
                            $serie_final = $valor;
                        } else {
                            $nro_final = $nro_final . $valor . ' ';
                        }
                    }

                    foreach ($serie_nro_ref as $indice => $valor) {
                        if ($indice === 0) {
                            $serie_final_ref = $valor;
                        } else {
                            $nro_final_ref = $nro_final_ref . $valor . ' ';
                        }
                    }

                    $periodo = CONPeriodo::where('COD_ANIO', '=', $ano_as)
                        ->where('COD_MES', '=', $mes_as)
                        ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                        ->where('COD_ESTADO', '=', 1)
                        ->first();

                    $empr_proveedor = STDEmpresa::where('NRO_DOCUMENTO', '=', $rucref)
                        ->where('COD_ESTADO', '=', 1)
                        ->first();

                    $cod_estado_asiento = 'IACHTE0000000025';
                    $des_estado_asiento = 'CONFIRMADO';

                    $tipo_moneda = CMPCategoria::where('CODIGO_SUNAT', '=', 'PEN')
                        ->where('TXT_GRUPO', '=', 'MONEDA')
                        ->where('COD_ESTADO', '=', 1)
                        ->first();

//                    dd($periodo, $empr_proveedor, $tipo_moneda);

                    $moneda_penusd = 'PEN';

                    if ($moneda === 'D') {
                        $moneda_penusd = 'USD';
                    }

                    $tipo_moneda_conversion = CMPCategoria::where('CODIGO_SUNAT', '=', $moneda_penusd)
                        ->where('TXT_GRUPO', '=', 'MONEDA')
                        ->where('COD_ESTADO', '=', 1)
                        ->first();

//                    $tipo_documento = CMPCategoria::where('CODIGO_SUNAT', '=', $coddoc)
//                        ->where('TXT_GRUPO', '=', 'TIPO_DOCUMENTO')
//                        ->where('COD_ESTADO', '=', 1)
//                        ->first();

                    $tipo_documento = STDTipoDocumento::where('TXT_INDICADOR', '=', 1)->where('TXT_CODIGO', '=', $coddoc)->where('COD_ESTADO', '=', 1)->first();

                    $txt_tipo_doc_cod = '';
                    $txt_tipo_doc = '';

                    switch ($coddoc) {
//                            case '00':
//                                $txt_tipo_doc_cod = $coddoc;
//                                $txt_tipo_doc = 'OTROS';
//                                break;
//                            case '05':
//                                $txt_tipo_doc_cod = $coddoc;
//                                $txt_tipo_doc = 'Boletos de Transporte Aéreo que emiten las Compañías de Aviación Comercial por el servicio de transporte aéreo regular de pasajeros, emitido de manera manual, mecanizada o por medios electrónicos (BME)';
//                                break;
//                            case '53':
//                                $txt_tipo_doc_cod = $coddoc;
//                                $txt_tipo_doc = 'Declaración de Mensajería o Courier';
//                                break;
//                            case '91':
//                                $txt_tipo_doc_cod = $coddoc;
//                                $txt_tipo_doc = 'INVOICE';
//                                break;
                        case '39':
                            $txt_tipo_doc_cod = $coddoc;
                            $txt_tipo_doc = 'CAJA';
                            break;
                        default:
                            $txt_tipo_doc_cod = $tipo_documento->COD_TIPO_DOCUMENTO;
                            $txt_tipo_doc = $tipo_documento->TXT_TIPO_DOCUMENTO;
                            break;
                    }

//                    $tipo_documento_ref = CMPCategoria::where('CODIGO_SUNAT', '=', $docref)
//                        ->where('TXT_GRUPO', '=', 'TIPO_DOCUMENTO')
//                        ->where('COD_ESTADO', '=', 1)
//                        ->first();

                    $tipo_documento_ref = STDTipoDocumento::where('TXT_INDICADOR', '=', 1)->where('TXT_CODIGO', '=', $docref)->where('COD_ESTADO', '=', 1)->first();

                    $txt_tipo_doc_cod_ref = '';
                    $txt_tipo_doc_ref = '';

                    switch ($coddoc) {
//                            case '00':
//                                $txt_tipo_doc_cod_ref = $coddoc;
//                                $txt_tipo_doc_ref = 'OTROS';
//                                break;
//                            case '05':
//                                $txt_tipo_doc_cod_ref = $coddoc;
//                                $txt_tipo_doc_ref = 'Boletos de Transporte Aéreo que emiten las Compañías de Aviación Comercial por el servicio de transporte aéreo regular de pasajeros, emitido de manera manual, mecanizada o por medios electrónicos (BME)';
//                                break;
//                            case '53':
//                                $txt_tipo_doc_cod_ref = $coddoc;
//                                $txt_tipo_doc_ref = 'Declaración de Mensajería o Courier';
//                                break;
//                            case '91':
//                                $txt_tipo_doc_cod_ref = $coddoc;
//                                $txt_tipo_doc_ref = 'INVOICE';
//                                break;
                        case '39':
                            $txt_tipo_doc_cod_ref = $coddoc;
                            $txt_tipo_doc_ref = 'CAJA';
                            break;
                        default:
                            $txt_tipo_doc_cod_ref = $tipo_documento_ref->COD_TIPO_DOCUMENTO;
                            $txt_tipo_doc_ref = $tipo_documento_ref->TXT_TIPO_DOCUMENTO;
                            break;
                    }

                    $cod_tipo_asiento = 'TAS0000000000004';
                    $des_tipo_asiento = 'COMPRAS';

                    //$fecha_emision = Carbon::createFromFormat('d/m/Y', $dia_as . '/' . $mes_as . '/' . $ano_as);

                    // Cambia esto:
                    $fecha_emision = Carbon::createFromFormat('d/m/Y', $dia_as . '/' . $mes_as . '/' . $ano_as);

// A esto:
                    $fecha_formateada = $fecha_emision->format('Y-m-d');

                    $txt_glosa = $des_tipo_asiento . ': ' . $txt_tipo_doc . ' / ' . $tipo_moneda_conversion->NOM_CATEGORIA . ' / ' . $nrodoc . ' / ' . $nomref;

                    $txt_empresa_cli_cod = $idrefe;
                    $txt_empresa_cli = $nomref;

                    if (isset($empr_proveedor)) {
                        $txt_empresa_cli_cod = $empr_proveedor->COD_EMPR;
                        $txt_empresa_cli = $empr_proveedor->NOM_EMPR;
                    }

//                    $txt_empresa_cli_cod = '';
//                    $txt_empresa_cli = 'ASIENTO DE APERTURA';

                    $codAsiento = $this->ejecutarAsientosIUDConSalida(
                        'I',
                        '',
                        Session::get('empresas_meta')->COD_EMPR,
                        'CEN0000000000001',
                        $periodo->COD_PERIODO,
                        $cod_tipo_asiento,
                        $des_tipo_asiento,
                        '',
                        $fecha_formateada,
                        $txt_glosa,
                        $cod_estado_asiento,
                        $des_estado_asiento,
                        $tipo_moneda->COD_CATEGORIA,
                        $tipo_moneda->NOM_CATEGORIA,
                        $tipcam,
                        0.0000,
                        0.0000,
                        '',
                        '',
                        0,
                        'NAVASOFT',
                        'NAVASOFT',
                        $codigo,
                        1,
                        Session::get('usuario_meta')->id,
                        '',
                        '',
                        $txt_empresa_cli_cod,
                        $txt_empresa_cli,
                        $txt_tipo_doc_cod,
                        $txt_tipo_doc,
                        $serie_final,
                        $nro_final,
                        $fecha_formateada,
                        $detnro,
                        $dettas,
                        $detimp,
                        $txt_tipo_doc_cod_ref,
                        $txt_tipo_doc_ref,
                        $serie_final_ref,
                        $nro_final_ref,
                        $fecha_formateada,
                        0,
                        $tipo_moneda_conversion->COD_CATEGORIA,
                        $tipo_moneda_conversion->NOM_CATEGORIA
                    );

                    if (!empty($codAsiento)) {
                        $total_igv = 0.0000;
                        $total_base_imponible = 0.0000;
                        $total_base_imponible_10 = 0.0000;
                        $total_base_inafecto = 0.0000;
                        $total_base_exonerado = 0.0000;
                        $total_debe = 0.0000;
                        $total_haber = 0.0000;
                        $ind_asiento_igv = 0;
                        $ind_nacional_importado = '';
                        $validador = 0;

                        foreach ($datos as $key01 => $value01) {

                            if ($codigo === $value01['compro']) {

                                $validador++;

                                $ano_as_det = $value01['ano_as'];
                                $cuenta_det = $value01['cuenta'];
                                $glosa_det = $value01['glosa'];
                                $debe_det = $value01['debe'] < 0.00 ? $value['debe'] * -1 : $value['debe'];
                                $haber_det = $value01['haber'] < 0.00 ? $value['haber'] * -1 : $value['haber'];
                                $debed_det = $value01['debed'] < 0.00 ? $value['debed'] * -1 : $value['debed'];
                                $haberd_det = $value01['haberd'] < 0.00 ? $value['haberd'] * -1 : $value['haberd'];
                                $ctaref_det = $value01['ctaref'];
                                $ctapte_det = $value01['ctapte'];
                                $destin_det = $value01['destin'];
                                $idcompro_det = $value01['idcompro'];
                                $codsun_det = $value01['codsun'];
                                $gcosto_det = $value['gcosto'];

                                $ind_igv = '';
                                $porc_igv = 0;
                                $nacional_importado = '';
                                $ind_linea = 0;
                                $ind_gasto_costo = '';

                                if ($gcosto_det === 'S') {
                                    $ind_gasto_costo = 'GC';
                                }

                                if (!preg_match("/^40/", $cuenta_det) or !preg_match("/^42/", $cuenta_det) or !preg_match("/^43/", $cuenta_det)) {   // empieza con "40"
                                    switch ($codsun_det) {
                                        case '113':
                                            $ind_igv = 'AIGV';
                                            $porc_igv = 18;
                                            $nacional_importado = 'N';
                                            $ind_linea = 1;
                                            break;
                                        case '120':
                                            $ind_igv = 'IIGV';
                                            $nacional_importado = 'N';
                                            $ind_linea = 1;
                                            break;
                                        case '119':
                                            $ind_igv = 'AIGV';
                                            $porc_igv = 18;
                                            $nacional_importado = 'I';
                                            $ind_linea = 1;
                                            break;
                                        case '122':
                                            $ind_igv = 'IIGV';
                                            $nacional_importado = 'I';
                                            $ind_linea = 1;
                                            break;
                                    }
                                }

                                if ($nacional_importado !== '') {
                                    $ind_nacional_importado = $nacional_importado;
                                }

                                $txt_cuenta_cod = '';
                                $txt_cuenta = $cuenta_det;
                                $txt_cuenta_des = $glosa_det;

                                $cuenta_contable = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_det)
                                    ->where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
                                    ->where('anio', '=', $ano_as_det)
                                    ->where('activo', '=', 1)
                                    ->first();

                                if (isset($cuenta_contable)) {
                                    $txt_cuenta_cod = $cuenta_contable->id;
                                    $txt_cuenta_des = $cuenta_contable->nombre;
                                }

                                $can_debe_mn = $debe_det;
                                $can_debe_me = $debed_det;
                                $can_haber_mn = $haber_det;
                                $can_haber_me = $haberd_det;

                                if ($destin_det <> '*') {
                                    $total_debe = $total_debe + $can_debe_mn;
                                    $total_haber = $total_haber + $can_haber_mn;
                                } else {
                                    $ind_linea = 2;
                                }

                                if (strpos($cuenta_det, "40") === 0) {
                                    if ($moneda_penusd === 'PEN') {
                                        $total_igv = ($can_debe_mn + $can_haber_mn);
                                    } else {
                                        $total_igv = ($can_debe_me + $can_haber_me);
                                    }
                                    $ind_asiento_igv = 1;
                                }

                                if (!preg_match("/^40/", $cuenta_det) or !preg_match("/^42/", $cuenta_det) or !preg_match("/^43/", $cuenta_det)) {   // empieza con "40"
                                    switch ($codsun_det) {
                                        case '113':
                                        case '119':
                                            if ($moneda_penusd === 'PEN') {
                                                $total_base_imponible = $total_base_imponible + ($can_debe_mn + $can_haber_mn);
                                            } else {
                                                $total_base_imponible = $total_base_imponible + ($can_debe_me + $can_haber_me);
                                            }
                                            break;
                                        case '120':
                                        case '122':
                                            if ($moneda_penusd === 'PEN') {
                                                $total_base_inafecto = $total_base_inafecto + ($can_debe_mn + $can_haber_mn);
                                            } else {
                                                $total_base_inafecto = $total_base_inafecto + ($can_debe_me + $can_haber_me);
                                            }
                                            break;
                                    }
                                }

                                $params = array(
                                    'op' => 'I',
                                    'asientoMovimiento' => '',
                                    'empresa' => Session::get('empresas_meta')->COD_EMPR,
                                    'centro' => 'CEN0000000000001',
                                    'asiento' => $codAsiento,
                                    'cuenta' => $txt_cuenta_cod,
                                    'txtCuenta' => $txt_cuenta,
                                    'glosa' => $txt_cuenta_des,
                                    'debeMN' => $can_debe_mn,
                                    'haberMN' => $can_haber_mn,
                                    'debeME' => $can_debe_me,
                                    'haberME' => $can_haber_me,
                                    'linea' => $validador,
                                    'codCuo' => '',
                                    'indExtorno' => 0,
                                    'txtTipoReferencia' => $ctaref_det,
                                    'txtReferencia' => $ctapte_det,
                                    'codEstado' => 1,
                                    'codUsuario' => Session::get('usuario_meta')->id,
                                    'codDocCtableRef' => $ind_igv,
                                    'codOrdenRef' => $porc_igv,
                                    'indProducto' => $ind_linea,
                                    'codProducto' => $cuenta_det,
                                    'txtNombreProducto' => $glosa_det,
                                    'codLote' => $ind_gasto_costo,
                                    'nroLineaProducto' => '',
                                    'codEmprCliRef' => $idrefe,
                                    'txtEmprCliRef' => $nomref,
                                    'documentoRef' => $rucref
                                );

                                $this->ejecutarAsientosMovimientosIUDConSalida($params);

                            } else {
                                if ($validador > 0) {
                                    break;
                                }
                            }

                        }

                        if($total_igv_excel > 0){
                            $validador++;

                            $ano_as_det = $value01['ano_as'];
                            $cuenta_det = '401161';
                            $glosa_det = 'IGV';
                            $debe_det = 0.00;
                            $haber_det = $total_igv_excel;
                            $debed_det = 0.00;
                            $haberd_det = $total_igv_excel / $tipcam;
                            $ctaref_det = '';
                            $ctapte_det = '';
                            $destin_det = '';
                            $idcompro_det = $validador;
                            $codsun_det = '';
                            $gcosto_det = 'N';

                            $ind_igv = '';
                            $porc_igv = 0;
                            $nacional_importado = '';
                            $ind_linea = 0;
                            $ind_gasto_costo = '';

                            if ($gcosto_det === 'S') {
                                $ind_gasto_costo = 'GC';
                            }

                            if (!preg_match("/^40/", $cuenta_det) or !preg_match("/^42/", $cuenta_det) or !preg_match("/^43/", $cuenta_det)) {   // empieza con "40"
                                switch ($codsun_det) {
                                    case '113':
                                        $ind_igv = 'AIGV';
                                        $porc_igv = 18;
                                        $nacional_importado = 'N';
                                        $ind_linea = 1;
                                        break;
                                    case '120':
                                        $ind_igv = 'IIGV';
                                        $nacional_importado = 'N';
                                        $ind_linea = 1;
                                        break;
                                    case '119':
                                        $ind_igv = 'AIGV';
                                        $porc_igv = 18;
                                        $nacional_importado = 'I';
                                        $ind_linea = 1;
                                        break;
                                    case '122':
                                        $ind_igv = 'IIGV';
                                        $nacional_importado = 'I';
                                        $ind_linea = 1;
                                        break;
                                }
                            }

                            if ($nacional_importado !== '') {
                                $ind_nacional_importado = $nacional_importado;
                            }

                            $txt_cuenta_cod = '';
                            $txt_cuenta = $cuenta_det;
                            $txt_cuenta_des = $glosa_det;

                            $cuenta_contable = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_det)
                                ->where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
                                ->where('anio', '=', $ano_as_det)
                                ->where('activo', '=', 1)
                                ->first();

                            if (isset($cuenta_contable)) {
                                $txt_cuenta_cod = $cuenta_contable->id;
                                $txt_cuenta_des = $cuenta_contable->nombre;
                            }

                            $can_debe_mn = $debe_det;
                            $can_debe_me = $debed_det;
                            $can_haber_mn = $haber_det;
                            $can_haber_me = $haberd_det;

                            if ($destin_det <> '*') {
                                $total_debe = $total_debe + $can_debe_mn;
                                $total_haber = $total_haber + $can_haber_mn;
                            } else {
                                $ind_linea = 2;
                            }

                            if (strpos($cuenta_det, "40") === 0) {
                                if ($moneda_penusd === 'PEN') {
                                    $total_igv = ($can_debe_mn + $can_haber_mn);
                                } else {
                                    $total_igv = ($can_debe_me + $can_haber_me);
                                }
                                $ind_asiento_igv = 1;
                            }

                            if (!preg_match("/^40/", $cuenta_det) or !preg_match("/^42/", $cuenta_det) or !preg_match("/^43/", $cuenta_det)) {   // empieza con "40"
                                switch ($codsun_det) {
                                    case '113':
                                    case '119':
                                        if ($moneda_penusd === 'PEN') {
                                            $total_base_imponible = $total_base_imponible + ($can_debe_mn + $can_haber_mn);
                                        } else {
                                            $total_base_imponible = $total_base_imponible + ($can_debe_me + $can_haber_me);
                                        }
                                        break;
                                    case '120':
                                    case '122':
                                        if ($moneda_penusd === 'PEN') {
                                            $total_base_inafecto = $total_base_inafecto + ($can_debe_mn + $can_haber_mn);
                                        } else {
                                            $total_base_inafecto = $total_base_inafecto + ($can_debe_me + $can_haber_me);
                                        }
                                        break;
                                }
                            }

                            $params = array(
                                'op' => 'I',
                                'asientoMovimiento' => '',
                                'empresa' => Session::get('empresas_meta')->COD_EMPR,
                                'centro' => 'CEN0000000000001',
                                'asiento' => $codAsiento,
                                'cuenta' => $txt_cuenta_cod,
                                'txtCuenta' => $txt_cuenta,
                                'glosa' => $txt_cuenta_des,
                                'debeMN' => $can_debe_mn,
                                'haberMN' => $can_haber_mn,
                                'debeME' => $can_debe_me,
                                'haberME' => $can_haber_me,
                                'linea' => $idcompro_det,
                                'codCuo' => '',
                                'indExtorno' => 0,
                                'txtTipoReferencia' => $ctaref_det,
                                'txtReferencia' => $ctapte_det,
                                'codEstado' => 1,
                                'codUsuario' => Session::get('usuario_meta')->id,
                                'codDocCtableRef' => $ind_igv,
                                'codOrdenRef' => $porc_igv,
                                'indProducto' => $ind_linea,
                                'codProducto' => $cuenta_det,
                                'txtNombreProducto' => $glosa_det,
                                'codLote' => $ind_gasto_costo,
                                'nroLineaProducto' => '',
                                'codEmprCliRef' => $idrefe,
                                'txtEmprCliRef' => $nomref,
                                'documentoRef' => $rucref
                            );

                            $this->ejecutarAsientosMovimientosIUDConSalida($params);
                        }

                        $validador++;

                        $ano_as_det = $value01['ano_as'];
                        $cuenta_det = '421201';
                        $glosa_det = 'Cuentas por cobrar comerciales terceros';
                        $debe_det = 0.00;
                        $haber_det = $total_asiento;
                        $debed_det = 0.00;
                        $haberd_det = $total_asiento / $tipcam;
                        $ctaref_det = '';
                        $ctapte_det = '';
                        $destin_det = '';
                        $idcompro_det = $validador;
                        $codsun_det = '';
                        $gcosto_det = 'N';

                        $ind_igv = '';
                        $porc_igv = 0;
                        $nacional_importado = '';
                        $ind_linea = 0;
                        $ind_gasto_costo = '';

                        if ($gcosto_det === 'S') {
                            $ind_gasto_costo = 'GC';
                        }

                        if (!preg_match("/^40/", $cuenta_det) or !preg_match("/^42/", $cuenta_det) or !preg_match("/^43/", $cuenta_det)) {   // empieza con "40"
                            switch ($codsun_det) {
                                case '113':
                                    $ind_igv = 'AIGV';
                                    $porc_igv = 18;
                                    $nacional_importado = 'N';
                                    $ind_linea = 1;
                                    break;
                                case '120':
                                    $ind_igv = 'IIGV';
                                    $nacional_importado = 'N';
                                    $ind_linea = 1;
                                    break;
                                case '119':
                                    $ind_igv = 'AIGV';
                                    $porc_igv = 18;
                                    $nacional_importado = 'I';
                                    $ind_linea = 1;
                                    break;
                                case '122':
                                    $ind_igv = 'IIGV';
                                    $nacional_importado = 'I';
                                    $ind_linea = 1;
                                    break;
                            }
                        }

                        if ($nacional_importado !== '') {
                            $ind_nacional_importado = $nacional_importado;
                        }

                        $txt_cuenta_cod = '';
                        $txt_cuenta = $cuenta_det;
                        $txt_cuenta_des = $glosa_det;

                        $cuenta_contable = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_det)
                            ->where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
                            ->where('anio', '=', $ano_as_det)
                            ->where('activo', '=', 1)
                            ->first();

                        if (isset($cuenta_contable)) {
                            $txt_cuenta_cod = $cuenta_contable->id;
                            $txt_cuenta_des = $cuenta_contable->nombre;
                        }

                        $can_debe_mn = $debe_det;
                        $can_debe_me = $debed_det;
                        $can_haber_mn = $haber_det;
                        $can_haber_me = $haberd_det;

                        if ($destin_det <> '*') {
                            $total_debe = $total_debe + $can_debe_mn;
                            $total_haber = $total_haber + $can_haber_mn;
                        } else {
                            $ind_linea = 2;
                        }

                        if (strpos($cuenta_det, "40") === 0) {
                            if ($moneda_penusd === 'PEN') {
                                $total_igv = ($can_debe_mn + $can_haber_mn);
                            } else {
                                $total_igv = ($can_debe_me + $can_haber_me);
                            }
                            $ind_asiento_igv = 1;
                        }

                        if (!preg_match("/^40/", $cuenta_det) or !preg_match("/^42/", $cuenta_det) or !preg_match("/^43/", $cuenta_det)) {   // empieza con "40"
                            switch ($codsun_det) {
                                case '113':
                                case '119':
                                    if ($moneda_penusd === 'PEN') {
                                        $total_base_imponible = $total_base_imponible + ($can_debe_mn + $can_haber_mn);
                                    } else {
                                        $total_base_imponible = $total_base_imponible + ($can_debe_me + $can_haber_me);
                                    }
                                    break;
                                case '120':
                                case '122':
                                    if ($moneda_penusd === 'PEN') {
                                        $total_base_inafecto = $total_base_inafecto + ($can_debe_mn + $can_haber_mn);
                                    } else {
                                        $total_base_inafecto = $total_base_inafecto + ($can_debe_me + $can_haber_me);
                                    }
                                    break;
                            }
                        }

                        $params = array(
                            'op' => 'I',
                            'asientoMovimiento' => '',
                            'empresa' => Session::get('empresas_meta')->COD_EMPR,
                            'centro' => 'CEN0000000000001',
                            'asiento' => $codAsiento,
                            'cuenta' => $txt_cuenta_cod,
                            'txtCuenta' => $txt_cuenta,
                            'glosa' => $txt_cuenta_des,
                            'debeMN' => $can_debe_mn,
                            'haberMN' => $can_haber_mn,
                            'debeME' => $can_debe_me,
                            'haberME' => $can_haber_me,
                            'linea' => $idcompro_det,
                            'codCuo' => '',
                            'indExtorno' => 0,
                            'txtTipoReferencia' => $ctaref_det,
                            'txtReferencia' => $ctapte_det,
                            'codEstado' => 1,
                            'codUsuario' => Session::get('usuario_meta')->id,
                            'codDocCtableRef' => $ind_igv,
                            'codOrdenRef' => $porc_igv,
                            'indProducto' => $ind_linea,
                            'codProducto' => $cuenta_det,
                            'txtNombreProducto' => $glosa_det,
                            'codLote' => $ind_gasto_costo,
                            'nroLineaProducto' => '',
                            'codEmprCliRef' => $idrefe,
                            'txtEmprCliRef' => $nomref,
                            'documentoRef' => $rucref
                        );

                        $this->ejecutarAsientosMovimientosIUDConSalida($params);

//                        DB::table('WEB.asientos')
//                            ->where('COD_ASIENTO', $codAsiento)
//                            ->update([
//                                'CAN_TOTAL_DEBE' => $total_debe,
//                                'CAN_TOTAL_HABER' => $total_haber,
//                                // nvarchar => convierto a string explícitamente
////                                'COD_OBJETO_ORIGEN' => (string) $frefe->format('Y-m-d H:i:s'),
//                                // datetime => lo paso también como string para evitar problemas en PHP5/L5
////                                'FEC_USUARIO_CREA_AUD' => $fechao->format('Y-m-d H:i:s'),
//                                'COD_ASIENTO_PAGO_COBRO' => (string) $ind_nacional_importado,
//                                'IND_MIGRACION_NAVASOFT' => 1,
//                                'TOTAL_BASE_IMPONIBLE' => $total_base_imponible,
//                                'TOTAL_BASE_IMPONIBLE_10' => $total_base_imponible_10,
//                                'TOTAL_BASE_INAFECTA' => $total_base_inafecto,
//                                'TOTAL_BASE_EXONERADA' => $total_base_exonerado,
//                                'TOTAL_IGV' => $total_igv,
//                                'TOTAL_AFECTO_IVAP' => 0.0000,
//                                'TOTAL_IVAP' => 0.0000,
//                                'TOTAL_OTROS_IMPUESTOS' => 0.0000,
//                                'COND_ASIENTO' => !empty($nrodoccom) ? (string) $nrodoccom : '',
//                                'CODIGO_CONTABLE' => !empty($nrodua) ? (string) $nrodua : '',
//                            ]);

                        $asiento_cabecera = WEBAsiento::where('COD_ASIENTO', '=', $codAsiento)->first();
                        $asiento_cabecera->IND_AFECTO = $ind_asiento_igv;
                        $asiento_cabecera->CAN_TOTAL_DEBE = $total_debe;
                        $asiento_cabecera->CAN_TOTAL_HABER = $total_haber;
                        $asiento_cabecera->TOTAL_BASE_IMPONIBLE = $total_base_imponible;
                        $asiento_cabecera->TOTAL_BASE_IMPONIBLE_10 = $total_base_imponible_10;
                        $asiento_cabecera->TOTAL_BASE_INAFECTA = $total_base_inafecto;
                        $asiento_cabecera->TOTAL_BASE_EXONERADA = $total_base_exonerado;
                        $asiento_cabecera->TOTAL_IGV = $total_igv;
                        $asiento_cabecera->TOTAL_AFECTO_IVAP = 0.0000;
                        $asiento_cabecera->TOTAL_IVAP = 0.0000;
                        $asiento_cabecera->TOTAL_OTROS_IMPUESTOS = 0.0000;

                        $asiento_cabecera->IND_MIGRACION_NAVASOFT = 1;

                        $asiento_cabecera->COND_ASIENTO = $nrodoccom;
                        $asiento_cabecera->CODIGO_CONTABLE = $nrodua;

                        $asiento_cabecera->COD_ASIENTO_PAGO_COBRO = $ind_nacional_importado;
                        $asiento_cabecera->COD_OBJETO_ORIGEN = $rucref;
//                        $asiento_cabecera->FEC_USUARIO_CREA_AUD = $fechao;
                        $asiento_cabecera->save();
                    }
//                    }
                    $this->generar_destinos_compras($this->anio, Session::get('empresas_meta')->COD_EMPR, $codAsiento, '', Session::get('usuario_meta')->id);
                    $this->gn_generar_total_asientos($codAsiento);
                    $this->calcular_totales_compras($codAsiento);
                }


                DB::commit();
            } catch (\Exception $e) {
                DB::rollback();
                dd($e);
            }
        }

        return redirect()->back();
    }

    public function actionDescargarFormatoComprasMigracion(Request $request)
    {
        $ruta = storage_path('exports/Formato_Migracion_Compras.xlsx');
        return response()->download($ruta);
    }

    public function actionDescargarFormatoComprasMigracionMasivo(Request $request)
    {
        $ruta = storage_path('exports/Formato_Migracion_Asientos.xlsx');
        return response()->download($ruta);
    }

    public function actionModificarAsientoTributo(Request $request)
    {
        $ind_operacion = $request['ind_operacion'];
        $id_opcion = $request['id_opcion'];
        $id_asiento = $request['id_asiento'];
        $mostrar_opcion = $request['mostrar_opcion'];
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $id_asiento)->first();
        $ind_igv = 0;
        $ind_ivap = 0;

        if ($ind_operacion === 'AIVAP') {
            $ind_ivap = 2;
            $mensaje = 'ASIENTO: ' . $id_asiento . ' RECALCULADO CON IVAP';
        } else if ($ind_operacion === 'QIVAP') {
            $ind_ivap = 1;
            $mensaje = 'ASIENTO: ' . $id_asiento . ' RECALCULADO SIN IVAP';
        } else if ($ind_operacion === 'QIGV') {
            $ind_igv = 2;
            $mensaje = 'ASIENTO: ' . $id_asiento . ' RECALCULADO CON IGV';
        } else if ($ind_operacion === 'AIGV') {
            $ind_igv = 1;
            $mensaje = 'ASIENTO: ' . $id_asiento . ' RECALCULADO SIN IGV';
        }

        $asiento->CODIGO_CONTABLE = $ind_operacion;
        $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
        $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
        $asiento->save();

        //$this->recalcular_asiento_ivap_igv($ind_ivap, $ind_igv, $asiento->COD_EMPR, $asiento->TXT_REFERENCIA, $asiento->COD_CATEGORIA_TIPO_DOCUMENTO, $asiento->FEC_ASIENTO);

        $funcion = $this;

        if ($mostrar_opcion === 'venta.ajax.alistaventas') {
            return View::make('venta.ajax.alistaventas',
                [
                    'funcion' => $funcion,
                    'ajax' => true,
                    'bienhecho' => $mensaje,
                    'idopcion' => $id_opcion
                ]);
        } else {
            return View::make('compras.ajax.alistacompras',
                [
                    'funcion' => $funcion,
                    'ajax' => true,
                    'bienhecho' => $mensaje,
                    'idopcion' => $id_opcion
                ]);
        }
    }

    public function actionGonfirmarConfiguracionAsientoContablesXDocumentos($idopcion, $idasiento, Request $request)
    {

        if ($_POST) {

            //dd($request['periodo_asiento_id']);
            $anio_asiento = $request['anio_asiento'];
            $periodo_asiento_id = $request['periodo_asiento_id'];
            $tipo_descuento = $request['tipo_descuento'];
            $porcentaje_detraccion = $request['porcentaje_detraccion'];
            $total_detraccion = $request['total_detraccion'];

            $anio_confirmar = $request['anio_configuracion'];
            $periodo_id_confirmar = $request['periodo_id_configuracion'];
            $nro_serie_confirmar = $request['serie_configuracion'];
            $nro_doc_confirmar = $request['documento_configuracion'];

            $asiento = WEBAsiento::where('COD_ASIENTO', '=', $idasiento)->first();

            $asiento->COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
            $asiento->TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
            $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $asiento->COD_PERIODO = $periodo_asiento_id;
            $asiento->COD_CATEGORIA_TIPO_DETRACCION = $tipo_descuento;
            $asiento->CAN_DESCUENTO_DETRACCION = $porcentaje_detraccion;
            $asiento->CAN_TOTAL_DETRACCION = $total_detraccion;
            $asiento->save();

            /*sleep(1);
			$reversion = $this->co_reversion_compra($idasiento);
			sleep(4);*/


            Session::flash('periodo_id_confirmar', $periodo_id_confirmar);
            Session::flash('nro_serie_confirmar', $nro_serie_confirmar);
            Session::flash('nro_doc_confirmar', $nro_doc_confirmar);
            Session::flash('anio_confirmar', $anio_confirmar);

            return Redirect::to('/gestion-listado-compras/' . $idopcion)->with('bienhecho', 'Asiento: ' . $asiento->NRO_SERIE . '-' . $asiento->NRO_DOC . ' confirmado con exito');

        }


    }

    public function actionGonfirmarAsiento(Request $request)
    {

        if ($_POST) {
            $idopcion = $request['id_opcion'];
            $asiento_id_configuracion = $request['asiento_id_configuracion'];

            $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id_configuracion)->first();

            $asiento->COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
            $asiento->TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
            $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $asiento->save();

            return Redirect::to('/gestion-listado-compras/' . $idopcion)->with('bienhecho', 'Asiento: ' . $asiento->NRO_SERIE . '-' . $asiento->NRO_DOC . ' confirmado con exito');
        }


    }


    public function actionAjaxModalDetalleAsientoTransicion(Request $request)
    {


        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];


        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)->orderBy('NRO_LINEA', 'asc')->get();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';

        $orden = $this->co_orden_xdocumento_contable($asiento->TXT_REFERENCIA);
        $sel_tipo_descuento = $this->co_orden_compra_tipo_descuento($orden);
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');
        $funcion = $this;


        return View::make('compras/modal/ajax/mdetalleasientotransicion',
            [
                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'combo_periodo' => $combo_periodo,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'sel_tipo_descuento' => $sel_tipo_descuento,
                'combo_descuento' => $combo_descuento,
                'orden' => $orden,
                'idopcion' => $idopcion,
                'anio' => $anio,
                'periodo_id' => $periodo_id,
                'serie' => $serie,
                'documento' => $documento,
                'ajax' => true,
            ]);
    }

    public function actionAjaxComboPeriodoAnioEmpresa(Request $request)
    {
        $anio = $request['anio'];
//        dd($request);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $periodo_defecto = '';
        $funcion = $this;

        return View::make('general/combo/cperiodoasiento',
            [
                'array_periodo' => $combo_periodo,
                'defecto_periodo' => $periodo_defecto,
                'ajax' => true,
            ]);
    }

    public function actionAjaxModalDetalleAsiento(Request $request)
    {
        $asiento_id = $request['asiento_id'];

        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $asiento_movimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)->get();

        if (empty($asiento)) {
            $anio = $this->anio;
            $empresa = Session::get('empresas_meta')->COD_EMPR;
            $cod_contable = $request['operacion_id'];
            $ind_anulado = 0;
            $igv = 0;
            $ind_recalcular = 0;
            $centro_costo = '';
            $ind_igv = 0;
            $usuario = Session::get('usuario_meta')->id;

            $tablas = $this->ejecutarSP(
                "EXEC [WEB].[GENERAR_ASIENTO_CAJA_BANCOS_SIC]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = :ind_anulado,
                @igv = :igv,
                @ind_recalcular = :ind_recalcular,
                @centro_costo = :centro_costo,
                @ind_igv = :ind_igv,
                @cod_usuario_registra = :usuario",
                [
                    ':anio' => $anio,
                    ':empresa' => $empresa,
                    ':cod_contable' => $cod_contable,
                    ':ind_anulado' => $ind_anulado,
                    ':igv' => $igv,
                    ':ind_recalcular' => $ind_recalcular,
                    ':centro_costo' => $centro_costo,
                    ':ind_igv' => $ind_igv,
                    ':usuario' => $usuario
                ]
            );
            /*
            return response()->json([
                'ok' => true,
                'tabla' => $tablas,
            ]);*/
            $asiento = isset($tablas[1][0]) ? $tablas[1][0] : [];
            $asiento_movimiento = isset($tablas[2][0]) ? $tablas[2][0] : [];
        }

        $formulario = 'C';

        return response()->json([
            'ok' => true,
            'asiento' => $asiento,
            'asientomovimiento' => $asiento_movimiento,
            'formulario' => $formulario
        ]);
    }

    public function actionAjaxModalDetalleAsientoConfirmar(Request $request)
    {


        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $ruta = $request['ruta'];

        $anio = $anio;

        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)->where('COD_ESTADO', '=', '1')->orderBy('NRO_LINEA', 'asc')->get();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';

        $orden = $this->co_orden_xdocumento_contable($asiento->TXT_REFERENCIA);
        $sel_tipo_descuento = $this->co_orden_compra_tipo_descuento($orden);
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');
        $funcion = $this;


        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $defecto_nivel = '6';

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $defecto_nivel, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');
        $funcion = $this;
        $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');
        $defecto_tipo_igv = '';

        $defecto_cuenta = '';
        $defecto_partida = '';
        $asiento_modelo_detalle_id = '';

        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');
        $defecto_activo = '1';

        $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');
        $defecto_porc_tipo_igv = '';


        //usuario registro factura
        $usuario = SGDUsuario::where('COD_USUARIO', '=', $asiento->COD_USUARIO_CREA_AUD)->first();


        return View::make('compras/modal/ajax/mdetalleasientoconfirmar',
            [
                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'combo_periodo' => $combo_periodo,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'sel_tipo_descuento' => $sel_tipo_descuento,
                'combo_descuento' => $combo_descuento,
                'orden' => $orden,
                'idopcion' => $idopcion,

                'anio' => $anio,
                'periodo_id' => $periodo_id,
                'serie' => $serie,
                'documento' => $documento,

                'combo_tipo_igv' => $combo_tipo_igv,
                'defecto_tipo_igv' => $defecto_tipo_igv,
                'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                'defecto_porc_tipo_igv' => $defecto_porc_tipo_igv,

                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'combo_partida' => $combo_partida,
                'defecto_nivel' => $defecto_nivel,
                'defecto_cuenta' => $defecto_cuenta,
                'defecto_partida' => $defecto_partida,
                'combo_activo' => $combo_activo,
                'defecto_activo' => $defecto_activo,
                'ruta' => $ruta,
                'usuario' => $usuario,

                'ajax' => true,
            ]);
    }

    public function actionAjaxModalDetalleAsientoDiarioCompra(Request $request)
    {

        $asiento_compra_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $empresa = Session::get('empresas_meta')->COD_EMPR;

        $asiento_compra = WEBAsiento::where('COD_ASIENTO', '=', $asiento_compra_id)->first();
        $cod_contable = $asiento_compra->TXT_REFERENCIA;
        $tipo_asiento = 'TAS0000000000007';
        $documento_anulado = 1;

        //generar_asiemto  DIARIO
        $respuesta = $this->co_buscar_asiento_diario_compra($anio, $empresa, $cod_contable, $tipo_asiento, $documento_anulado);

        $encontro_asiento = $respuesta[0]['codigo'];
        $mensaje_asiento = $respuesta[0]['mensaje'];
        $asiento_modelo_id = $respuesta[0]['asiento_modelo_id'];
        $existe_asiento_diario = $this->co_existe_asiento_diario_compra($cod_contable, $tipo_asiento, 'COMPRA-DIARIOCOMPRA');

        $asiento_id = '';

        if ($encontro_asiento == '1') {
            if (count($existe_asiento_diario) <= 0) {

                $respuesta = $this->co_asignar_asiento_diario_compra($anio, $empresa, $cod_contable, $tipo_asiento, $documento_anulado, $asiento_modelo_id);


                $existe_asiento_diario = $this->co_existe_asiento_diario_compra($cod_contable, $tipo_asiento, 'COMPRA-DIARIOCOMPRA');
            }
        }

        if (count($existe_asiento_diario) > 0) {
            $asiento_id = $existe_asiento_diario->COD_ASIENTO;
        }


        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)->where('COD_ESTADO', '=', '1')->orderBy('NRO_LINEA', 'asc')->get();

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';

        $orden = $this->co_orden_xdocumento_contable($asiento_compra->TXT_REFERENCIA);
        $sel_tipo_descuento = $this->co_orden_compra_tipo_descuento($orden);
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');
        $funcion = $this;

        return View::make('compras/modal/ajax/mdetalleasientodiariocompra',
            [
                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'combo_periodo' => $combo_periodo,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'mensaje_asiento' => $mensaje_asiento,
                'sel_tipo_descuento' => $sel_tipo_descuento,
                'combo_descuento' => $combo_descuento,
                'orden' => $orden,
                'idopcion' => $idopcion,
                'anio' => $anio,
                'periodo_id' => $periodo_id,
                'serie' => $serie,
                'documento' => $documento,
                'ajax' => true,
            ]);
    }


    public function actionAjaxModalDetalleAsientoDiarioReversion(Request $request)
    {

        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $empresa = Session::get('empresas_meta')->COD_EMPR;


        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $detalleasiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)->first();

        $cod_contable = $asiento->TXT_REFERENCIA;
        $tipo_asiento = 'TAS0000000000007';
        $documento_anulado = 1;
        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;


        $monto_total = $asiento->CAN_TOTAL_DEBE;
        $glosa = $asiento->TXT_GLOSA;
        $moneda_id = $asiento->COD_CATEGORIA_MONEDA;
        $moneda = $asiento->TXT_CATEGORIA_MONEDA;
        $tipo_cambio = $asiento->CAN_TIPO_CAMBIO;
        $tipo_referencia = 'WEB.asientos';
        $referencia = $asiento->COD_ASIENTO;

        $cabecera_diario = $this->co_cabecera_asiento($periodo, $empresa_id, $monto_total, $glosa, $moneda_id, $moneda, $tipo_cambio, $tipo_referencia, $referencia);

        $detalle_diario = $this->co_detalle_asiento($asiento_id, $periodo, $empresa_id, $moneda_id, $moneda, $tipo_cambio, $asiento);


        $tipo_asiento = 'TAS0000000000004';

        $cabecera_compra = $this->co_cabecera_asiento($periodo, $empresa_id, $monto_total, $glosa, $moneda_id, $moneda, $tipo_cambio, $tipo_referencia, $referencia);

        $detalle_compra = $this->co_detalle_asiento_compra($asiento_id, $periodo, $empresa_id, $moneda_id, $moneda, $tipo_cambio, $asiento);


        $funcion = $this;
        $glosa = 'COMPRAS QUE NO SE PAGARON DETRACCION';


        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';

        $ind_existe_asiento = $this->co_existe_asiento_reversion($empresa_id, $asiento);


        return View::make('compras/modal/ajax/mdetalleasientodiarioreversion',
            [
                'asiento' => $asiento,
                'cabecera_diario' => $cabecera_diario,
                'detalle_diario' => $detalle_diario,
                'cabecera_compra' => $cabecera_compra,
                'detalle_compra' => $detalle_compra,
                'glosa' => $glosa,
                'periodo' => $periodo,
                'idopcion' => $idopcion,
                'combo_periodo' => $combo_periodo,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'serie' => $serie,
                'documento' => $documento,
                'ind_existe_asiento' => $ind_existe_asiento,
                'ajax' => true,
            ]);
    }


    public function actionGonfirmarAsientoContablesXDocumentos(Request $request)
    {

        if ($_POST) {

            $msjarray = array();
            $respuesta = json_decode($request['documentos'], true);
            $idopcion = $request['idopcion'];
            $periodo_id_confirmar = $request['periodo_id_confirmar'];
            $nro_serie_confirmar = $request['nro_serie_confirmar'];
            $nro_doc_confirmar = $request['nro_doc_confirmar'];
            $anio_confirmar = $request['anio_confirmar'];
            $conts = 0;
            $contw = 0;
            $contd = 0;

            foreach ($respuesta as $obj) {

                try {

                    $asiento_id = $obj['asiento_id'];
                    $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();

                    $asiento->COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
                    $asiento->TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
                    $asiento->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                    $asiento->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
                    $asiento->save();


                    if ($asiento->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000025') {

                        $msjarray[] = array("data_0" => $asiento->NRO_ASIENTO . '-' . $asiento->NRO_DOC,
                            "data_1" => 'Se confirmo su asiento contable',
                            "tipo" => 'S');
                        $conts = $conts + 1;

                    } else {

                        /**** ERROR DE PROGRMACION O SINTAXIS ****/
                        $msjarray[] = array("data_0" => $asiento->NRO_ASIENTO . '-' . $asiento->NRO_DOC,
                            "data_1" => 'Paso algo con el asiento contable comuniuense con sistemas',
                            "tipo" => 'D');
                        $contd = $contd + 1;

                    }

                } catch (\Exception $e) {

                    $msjarray[] = array("data_0" => 'sistemas',
                        "data_1" => 'comprobante contienen errores ' . $e->getMessage(),
                        "tipo" => 'D');
                    $contd = $contd + 1;
                }

            }


            $msjarray[] = array("data_0" => $conts,
                "data_1" => 'documentos con asiento',
                "tipo" => 'TS');

            $msjarray[] = array("data_0" => $contw,
                "data_1" => 'documentos rechazados',
                "tipo" => 'TW');

            $msjarray[] = array("data_0" => $contd,
                "data_1" => 'documentos observados',
                "tipo" => 'TD');

            $msjjson = json_encode($msjarray);


            Session::flash('periodo_id_confirmar', $periodo_id_confirmar);
            Session::flash('nro_serie_confirmar', $nro_serie_confirmar);
            Session::flash('nro_doc_confirmar', $nro_doc_confirmar);
            Session::flash('anio_confirmar', $anio_confirmar);

            return Redirect::to('/gestion-listado-compras/' . $idopcion)->with('xmlmsj', $msjjson);


        }


    }


    public function actionListarCompras($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado Compras');
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        if (Session::has('periodo_id_confirmar')) {

            $sel_periodo = Session::get('periodo_id_confirmar');
            $sel_serie = Session::get('nro_serie_confirmar');
            $sel_nrodoc = Session::get('nro_doc_confirmar');
            $anio = Session::get('anio_confirmar');

            $array_terminado_diario = $this->co_array_terminado_diario($sel_periodo, $empresa_id);
            $listacompras = $this->co_lista_compras_asiento($anio, $sel_periodo, Session::get('empresas_meta')->COD_EMPR, $sel_serie, $sel_nrodoc, $array_terminado_diario);
            $listacomprasterminado = $this->co_lista_compras_terminado_asiento($anio, $sel_periodo, Session::get('empresas_meta')->COD_EMPR, $sel_serie, $sel_nrodoc, $array_terminado_diario);
            $listadiariosterminado = $this->co_lista_diarios_terminado_asiento($anio, $sel_periodo, Session::get('empresas_meta')->COD_EMPR, $sel_serie, $sel_nrodoc, $array_terminado_diario);

        } else {

            $sel_periodo = '';
            $sel_serie = '';
            $sel_nrodoc = '';
            $anio = $this->anio;
            $listacompras = array();
            $listacomprasterminado = array();
            $listadiariosterminado = array();

        }

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');
        $combo_tipo_documento = $this->gn_generacion_combo_tipo_documento_sunat('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO', 'Seleccione tipo documento', '');

        $anio_defecto = date('Y');
        $mes_defecto = date('m');

        $array_periodo_pc = $this->gn_periodo_actual_xanio_xempresa($anio_defecto, $mes_defecto, Session::get('empresas_meta')->COD_EMPR);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio_defecto, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $periodo_defecto = $array_periodo_pc->COD_PERIODO;

        $sel_tipo_descuento = '';
        $combo_descuento = $this->co_generacion_combo_detraccion('DESCUENTO', 'Seleccione tipo descuento', '');

        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, '6', $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);

        $combo_partida = $this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

        $combo_tipo_igv = $this->gn_generacion_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo igv', '');

        $combo_porc_tipo_igv = array('' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '18' => '18%');

        $combo_activo = array('1' => 'ACTIVO', '0' => 'ELIMINAR');

        $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');

        $combo_tipo_ivap = $this->gn_generacion_combo_categoria('CONTABILIDAD_IVAP', 'Seleccione tipo ivap', '');
        $defecto_tipo_ivap = '';

        $combo_porc_tipo_ivap = array('' => 'Seleccione porcentaje', '0' => '0%', '4' => '4%');
        $defecto_porc_tipo_ivap = '';

        $funcion = $this;

        return View::make('compras/listacompras',
            [
                'listacompras' => $listacompras,
                'listacomprasterminado' => $listacomprasterminado,
                'listadiariosterminado' => $listadiariosterminado,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                //NUEVO
                'array_anio' => $combo_anio_pc,
                'array_periodo' => $combo_periodo,
                'defecto_anio' => $anio_defecto,
                'defecto_periodo' => $periodo_defecto,
                'combo_tipo_documento' => $combo_tipo_documento,
                'combo_moneda_asiento' => $combo_moneda,
                'combo_descuento' => $combo_descuento,
                'combo_tipo_asiento' => $combo_tipo_asiento,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'combo_partida' => $combo_partida,
                'combo_tipo_igv' => $combo_tipo_igv,
                'combo_porc_tipo_igv' => $combo_porc_tipo_igv,
                'combo_activo' => $combo_activo,
                'combo_tipo_ivap' => $combo_tipo_ivap,
                'combo_porc_tipo_ivap' => $combo_porc_tipo_ivap,
                // NUEVO
                'sel_periodo' => $sel_periodo,
                'sel_serie' => $sel_serie,
                'sel_nrodoc' => $sel_nrodoc,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
            ]);
    }


    public function actionAjaxListarCompras(Request $request)
    {

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        /*
		$array_terminado_diario =   $this->co_array_terminado_diario($periodo_id,$empresa_id);

        $listacompras     		= 	$this->co_lista_compras_asiento($anio,$periodo_id,Session::get('empresas_meta')->COD_EMPR,$serie,$documento,$array_terminado_diario);

        $listacomprasterminado  = 	$this->co_lista_compras_terminado_asiento($anio,$periodo_id,Session::get('empresas_meta')->COD_EMPR,$serie,$documento,$array_terminado_diario);

        $listadiariosterminado 	= 	$this->co_lista_diarios_terminado_asiento($anio,$periodo_id,Session::get('empresas_meta')->COD_EMPR,$serie,$documento,$array_terminado_diario);
*/
        $funcion = $this;

        return View::make('compras/ajax/alistacompras',
            [
                //'listacompras'			=> $listacompras,
                //'listacomprasterminado'	=> $listacomprasterminado,
                //'listadiariosterminado'	=> $listadiariosterminado,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }

    public function actionAjaxListarComprasTransicion(Request $request)
    {

        //$anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $tipo_asiento_id = 'TAS0000000000004';
        $cod_estado = 'IACHTE0000000032';

        /*
        $array_terminado_diario =   $this->co_array_terminado_diario($periodo_id,$empresa_id);

        $listacompras     		= 	$this->co_lista_compras_asiento($anio,$periodo_id,Session::get('empresas_meta')->COD_EMPR,$serie,$documento,$array_terminado_diario);
*/
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?,
                                                                        @NRO_SERIE = ?,
                                                                        @NRO_DOC = ?');

        $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresa_id, PDO::PARAM_STR);
        $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
        $stmt->bindParam(5, $serie, PDO::PARAM_STR);
        $stmt->bindParam(6, $documento, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return Datatables::of(collect($listaasiento))
            //->editColumn('FEC_ASIENTO', '{{date_format(date_create($FEC_ASIENTO), "d-m-Y")}}')
            //->setRowClass('dobleclickpc seleccionar')
            ->setRowClass(function ($item) {
                if ($item['IND_EXTORNO'] === '1') {
                    $class_row = 'dobleclickpc seleccionar fila-desactivada';
                } else if ($item['IND_ANULADO'] === '1') {
                    $class_row = 'dobleclickpc seleccionar fila-desactivada';
                } else {
                    $class_row = ' dobleclickpc seleccionar';
                }
                return $class_row;
                //return 'dobleclickpc seleccionar fila-desactivada';
                //return $item->IND_EXTORNO . ' aqui';
            })
            ->setRowAttr([
                'style' => 'cursor: pointer;',
                'data_asiento_id' => '{{$COD_ASIENTO}}'
            ])
            ->make(true);
    }

    public function buscarEmpresa(Request $request)
    {
        $q = $request->get('busqueda', '');

        return STDEmpresa::where('COD_ESTADO', '=', 1)
            //->where('IND_PROVEEDOR', '=', 1)
            ->where('NOM_EMPR', 'like', "%{$q}%")
            ->select('COD_EMPR as id', 'NOM_EMPR as text')
            ->limit(50)
            ->get();

    }

    public function actionObtenerPeriodoTipoCambio(Request $request)
    {
        $fecha = $request->input('fecha');

        $dt = new DateTime($fecha);

        $tipoCambio = CMPTipoCambio::whereRaw(
            'CAST(FEC_CAMBIO AS DATE) = ?',
            [$dt->format('Y-m-d')]
        )
            ->where('COD_ESTADO', 1)
            ->first();

        $periodo = CONPeriodo::where('COD_ANIO', '=', $dt->format("Y"))
            ->where('COD_MES', '=', $dt->format("m"))
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('COD_ESTADO', '=', 1)
            ->first();

        $codPeriodo = '';
        $codAnio = '';
        $tipoCambioVenta = 0.0000;

        if (isset($periodo)) {
            $codPeriodo = $periodo->COD_PERIODO;
            $codAnio = $periodo->COD_ANIO;
        }

        if (isset($periodo)) {
            $tipoCambioVenta = $tipoCambio->CAN_VENTA;
        }

        return response()->json([
            'status' => 'success',
            'tipoCambio' => $tipoCambioVenta,
            'periodo' => $codPeriodo,
            'anio' => $codAnio,
        ]);

    }

    public function actionAjaxGestionAsiento(Request $request)
    {
        $mensaje = '';

        try {

            DB::beginTransaction();

            $operacion = $request['operacion'];
            $indicador = '';

            switch ($operacion) {
                case 'insertar':
                    $mensaje = 'ASIENTO INSERTADO CORRECTAMENTE CONSULTE POR EL SIGUIENTE CÓDIGO: ';
                    $indicador = 'I';
                    break;
                case 'modificar':
                    $mensaje = 'ASIENTO MODFICADO CORRECTAMENTE CONSULTE POR EL SIGUIENTE CÓDIGO: ';
                    $indicador = 'U';
                    break;
                case 'anular':
                    $mensaje = 'ASIENTO ANULADO CORRECTAMENTE CONSULTE POR EL SIGUIENTE CÓDIGO: ';
                    $indicador = 'A';
                    break;
                case 'eliminar':
                    $mensaje = 'ASIENTO ELIMINADO CORRECTAMENTE CONSULTE POR EL SIGUIENTE CÓDIGO: ';
                    $indicador = 'D';
                    break;
            }

            $cabeceras = json_decode($request['cabecera'], true);
            $detalle_asiento = json_decode($request['detalle'], true);
            $generar = true;

            foreach ($cabeceras as $cabecera) {

                $COD_ASIENTO = $cabecera['COD_ASIENTO'];
                $COD_EMPR = $cabecera['COD_EMPR'];
                $COD_EMPR_CLI = $cabecera['COD_EMPR_CLI'];
                $TXT_EMPR_CLI = $cabecera['TXT_EMPR_CLI'];
                $COD_CATEGORIA_TIPO_DOCUMENTO = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
                $TXT_CATEGORIA_TIPO_DOCUMENTO = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'];
                $NRO_SERIE = $cabecera['NRO_SERIE'];
                $NRO_DOC = $cabecera['NRO_DOC'];
                $COD_CENTRO = $cabecera['COD_CENTRO'];
                $COD_PERIODO = $cabecera['COD_PERIODO'];
                $COD_CATEGORIA_TIPO_ASIENTO = $cabecera['COD_CATEGORIA_TIPO_ASIENTO'];
                $TXT_CATEGORIA_TIPO_ASIENTO = $cabecera['TXT_CATEGORIA_TIPO_ASIENTO'];
                $NRO_ASIENTO = $cabecera['NRO_ASIENTO'];
                $FEC_ASIENTO = $cabecera['FEC_ASIENTO'];
                $TXT_GLOSA = $cabecera['TXT_GLOSA'];
                $COD_CATEGORIA_ESTADO_ASIENTO = $cabecera['COD_CATEGORIA_ESTADO_ASIENTO'];
                $TXT_CATEGORIA_ESTADO_ASIENTO = $cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'];
                $COD_CATEGORIA_MONEDA = $cabecera['COD_CATEGORIA_MONEDA'];
                $TXT_CATEGORIA_MONEDA = $cabecera['TXT_CATEGORIA_MONEDA'];
                $CAN_TIPO_CAMBIO = $cabecera['CAN_TIPO_CAMBIO'];
                $CAN_TOTAL_DEBE = $cabecera['CAN_TOTAL_DEBE'];
                $CAN_TOTAL_HABER = $cabecera['CAN_TOTAL_HABER'];
                $COD_ASIENTO_EXTORNO = $cabecera['COD_ASIENTO_EXTORNO'];
                $COD_ASIENTO_EXTORNADO = $cabecera['COD_ASIENTO_EXTORNADO'];
                $IND_EXTORNO = $cabecera['IND_EXTORNO'];
                $IND_ANULADO = $cabecera['IND_ANULADO'];
                $COD_ASIENTO_MODELO = $cabecera['COD_ASIENTO_MODELO'];
                $COD_OBJETO_ORIGEN = $cabecera['COD_OBJETO_ORIGEN'];
                $TXT_TIPO_REFERENCIA = $cabecera['TXT_TIPO_REFERENCIA'];
                $TXT_REFERENCIA = $cabecera['TXT_REFERENCIA'];
                $COD_USUARIO_CREA_AUD = $cabecera['COD_USUARIO_CREA_AUD'];
                $FEC_USUARIO_CREA_AUD = $cabecera['FEC_USUARIO_CREA_AUD'];
                $COD_USUARIO_MODIF_AUD = $cabecera['COD_USUARIO_MODIF_AUD'];
                $FEC_USUARIO_MODIF_AUD = $cabecera['FEC_USUARIO_MODIF_AUD'];
                $COD_ESTADO = $cabecera['COD_ESTADO'];
                $COD_MOTIVO_EXTORNO = $cabecera['COD_MOTIVO_EXTORNO'];
                $GLOSA_EXTORNO = $cabecera['GLOSA_EXTORNO'];
                $COD_CATEGORIA_TIPO_DETRACCION = $cabecera['COD_CATEGORIA_TIPO_DETRACCION'];
                $FEC_DETRACCION = $cabecera['FEC_DETRACCION'];
                $NRO_DETRACCION = $cabecera['NRO_DETRACCION'];
                $CAN_DESCUENTO_DETRACCION = $cabecera['CAN_DESCUENTO_DETRACCION'];
                $CAN_TOTAL_DETRACCION = $cabecera['CAN_TOTAL_DETRACCION'];
                $COD_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'];
                $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'];
                $NRO_SERIE_REF = $cabecera['NRO_SERIE_REF'];
                $NRO_DOC_REF = $cabecera['NRO_DOC_REF'];
                $FEC_VENCIMIENTO = $cabecera['FEC_VENCIMIENTO'];
                $IND_AFECTO = $cabecera['IND_AFECTO'];
                $COD_ASIENTO_PAGO_COBRO = $cabecera['COD_ASIENTO_PAGO_COBRO'];
                $SALDO = $cabecera['SALDO'];
                $COD_CATEGORIA_MONEDA_CONVERSION = $cabecera['COD_CATEGORIA_MONEDA_CONVERSION'];
                $TXT_CATEGORIA_MONEDA_CONVERSION = $cabecera['TXT_CATEGORIA_MONEDA_CONVERSION'];
                $IND_MIGRACION_NAVASOFT = $cabecera['IND_MIGRACION_NAVASOFT'];
                $COND_ASIENTO = $cabecera['COND_ASIENTO'];
                $CODIGO_CONTABLE = $cabecera['CODIGO_CONTABLE'];
                $TOTAL_BASE_IMPONIBLE = $cabecera['TOTAL_BASE_IMPONIBLE'];
                $TOTAL_BASE_IMPONIBLE_10 = $cabecera['TOTAL_BASE_IMPONIBLE_10'];
                $TOTAL_BASE_INAFECTA = $cabecera['TOTAL_BASE_INAFECTA'];
                $TOTAL_BASE_EXONERADA = $cabecera['TOTAL_BASE_EXONERADA'];
                $TOTAL_IGV = $cabecera['TOTAL_IGV'];
                $TOTAL_AFECTO_IVAP = $cabecera['TOTAL_AFECTO_IVAP'];
                $TOTAL_IVAP = $cabecera['TOTAL_IVAP'];
                $TOTAL_OTROS_IMPUESTOS = $cabecera['TOTAL_OTROS_IMPUESTOS'];

                $moneda_asiento_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();
                $moneda_asiento_conversion_aux = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_MONEDA)->first();

                if ($moneda_asiento_aux->CODIGO_SUNAT !== 'PEN') {
                    $moneda_asiento_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'PEN')->first();
                    $moneda_asiento_conversion_aux = CMPCategoria::where('TXT_GRUPO', '=', 'MONEDA')->where('COD_ESTADO', '=', 1)->where('CODIGO_SUNAT', '=', 'USD')->first();
                }

                $empresa_doc_asiento_aux = STDEmpresa::where('COD_ESTADO', '=', 1)->where('COD_EMPR', '=', $COD_EMPR_CLI)->first();

                $tipo_doc_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO)->first();
                $tipo_doc_ref_asiento_aux = STDTipoDocumento::where('COD_TIPO_DOCUMENTO', '=', $COD_CATEGORIA_TIPO_DOCUMENTO_REF)->first();
                $tipo_asiento = CMPCategoria::where('COD_CATEGORIA', '=', $COD_CATEGORIA_TIPO_ASIENTO)->first();

                $codAsiento = $this->ejecutarAsientosIUDConSalida(
                    $indicador,
                    $COD_ASIENTO,
                    Session::get('empresas_meta')->COD_EMPR,
                    'CEN0000000000001',
                    $COD_PERIODO,
                    $tipo_asiento->COD_CATEGORIA,
                    $tipo_asiento->NOM_CATEGORIA,
                    '',
                    $FEC_ASIENTO,
                    $TXT_GLOSA,
                    $COD_CATEGORIA_ESTADO_ASIENTO,
                    $TXT_CATEGORIA_ESTADO_ASIENTO,
                    $moneda_asiento_aux->COD_CATEGORIA,
                    $moneda_asiento_aux->NOM_CATEGORIA,
                    $CAN_TIPO_CAMBIO,
                    0.0000,
                    0.0000,
                    '',
                    '',
                    0,
                    $COD_ASIENTO_MODELO,
                    $TXT_TIPO_REFERENCIA,
                    $TXT_REFERENCIA,
                    1,
                    Session::get('usuario_meta')->id,
                    '',
                    '',
                    $empresa_doc_asiento_aux->COD_EMPR,
                    $empresa_doc_asiento_aux->NOM_EMPR,
                    $tipo_doc_asiento_aux->COD_TIPO_DOCUMENTO,
                    $tipo_doc_asiento_aux->TXT_TIPO_DOCUMENTO,
                    $NRO_SERIE,
                    $NRO_DOC,
                    $FEC_DETRACCION,
                    $NRO_DETRACCION,
                    $CAN_DESCUENTO_DETRACCION,
                    $CAN_TOTAL_DETRACCION,
                    isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->COD_TIPO_DOCUMENTO : '',
                    isset($tipo_doc_ref_asiento_aux) ? $tipo_doc_ref_asiento_aux->TXT_TIPO_DOCUMENTO : '',
                    $NRO_SERIE_REF,
                    $NRO_DOC_REF,
                    $FEC_VENCIMIENTO,
                    0,
                    $moneda_asiento_conversion_aux->COD_CATEGORIA,
                    $moneda_asiento_conversion_aux->NOM_CATEGORIA
                );
            }

            if (!empty($codAsiento) and $indicador !== 'A') {
                $contador = 0;
                $mensaje = $mensaje . $codAsiento;
                foreach ($detalle_asiento as $movimiento) {
                    $COD_ASIENTO_MOVIMIENTO = $movimiento['COD_ASIENTO_MOVIMIENTO'];
                    $COD_EMPR = $movimiento['COD_EMPR'];
                    $COD_CENTRO = $movimiento['COD_CENTRO'];
                    $COD_ASIENTO = $movimiento['COD_ASIENTO'];
                    $COD_CUENTA_CONTABLE = $movimiento['COD_CUENTA_CONTABLE'];
                    $IND_PRODUCTO = $movimiento['IND_PRODUCTO'];
                    $TXT_CUENTA_CONTABLE = $movimiento['TXT_CUENTA_CONTABLE'];
                    $TXT_GLOSA = $movimiento['TXT_GLOSA'];
                    $CAN_DEBE_MN = $movimiento['CAN_DEBE_MN'];
                    $CAN_HABER_MN = $movimiento['CAN_HABER_MN'];
                    $CAN_DEBE_ME = $movimiento['CAN_DEBE_ME'];
                    $CAN_HABER_ME = $movimiento['CAN_HABER_ME'];
                    $NRO_LINEA = $movimiento['NRO_LINEA'];
                    $COD_CUO = $movimiento['COD_CUO'];
                    $IND_EXTORNO = $movimiento['IND_EXTORNO'];
                    $TXT_TIPO_REFERENCIA = $movimiento['TXT_TIPO_REFERENCIA'];
                    $TXT_REFERENCIA = $movimiento['TXT_REFERENCIA'];
                    $COD_USUARIO_CREA_AUD = $movimiento['COD_USUARIO_CREA_AUD'];
                    $FEC_USUARIO_CREA_AUD = $movimiento['FEC_USUARIO_CREA_AUD'];
                    $COD_USUARIO_MODIF_AUD = $movimiento['COD_USUARIO_MODIF_AUD'];
                    $FEC_USUARIO_MODIF_AUD = $movimiento['FEC_USUARIO_MODIF_AUD'];
                    $COD_ESTADO = $movimiento['COD_ESTADO'];
                    $COD_DOC_CTBLE_REF = $movimiento['COD_DOC_CTBLE_REF'];
                    $COD_ORDEN_REF = $movimiento['COD_ORDEN_REF'];
                    $COD_PRODUCTO = $movimiento['COD_PRODUCTO'];
                    $TXT_NOMBRE_PRODUCTO = $movimiento['TXT_NOMBRE_PRODUCTO'];
                    $COD_LOTE = $movimiento['COD_LOTE'];
                    $NRO_LINEA_PRODUCTO = $movimiento['NRO_LINEA_PRODUCTO'];
                    $COD_EMPR_CLI_REF = $movimiento['COD_EMPR_CLI_REF'];
                    $TXT_EMPR_CLI_REF = $movimiento['TXT_EMPR_CLI_REF'];
                    $DOCUMENTO_REF = $movimiento['DOCUMENTO_REF'];
                    $CODIGO_CONTABLE = $movimiento['CODIGO_CONTABLE'];
                    if (((int)$COD_ESTADO) === 1) {
                        $contador++;

                        $params = array(
                            'op' => $indicador,
                            'asientoMovimiento' => $COD_ASIENTO_MOVIMIENTO,
                            'empresa' => Session::get('empresas_meta')->COD_EMPR,
                            'centro' => 'CEN0000000000001',
                            'asiento' => $codAsiento,
                            'cuenta' => $COD_CUENTA_CONTABLE,
                            'txtCuenta' => $TXT_CUENTA_CONTABLE,
                            'glosa' => $TXT_GLOSA,
                            'debeMN' => $CAN_DEBE_MN,
                            'haberMN' => $CAN_HABER_MN,
                            'debeME' => $CAN_DEBE_ME,
                            'haberME' => $CAN_HABER_ME,
                            'linea' => $contador,
                            'codCuo' => $COD_CUO,
                            'indExtorno' => $IND_EXTORNO,
                            'txtTipoReferencia' => $TXT_TIPO_REFERENCIA,
                            'txtReferencia' => $TXT_REFERENCIA,
                            'codEstado' => $COD_ESTADO,
                            'codUsuario' => Session::get('usuario_meta')->id,
                            'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                            'codOrdenRef' => $COD_ORDEN_REF,
                            'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                            'codProducto' => $COD_PRODUCTO,
                            'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                            'codLote' => $COD_LOTE,
                            'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                            // --- ESTOS FALTABAN (Causantes del error COUNT) ---
                            'codEmprCliRef'     => $COD_EMPR_CLI_REF ?? '',
                            'txtEmprCliRef'     => $TXT_EMPR_CLI_REF ?? '',
                            'documentoRef'      => $DOCUMENTO_REF ?? ''
                        );

                    } else {
                        $params = array(
                            'op' => 'D',
                            'asientoMovimiento' => $COD_ASIENTO_MOVIMIENTO,
                            'empresa' => Session::get('empresas_meta')->COD_EMPR,
                            'centro' => 'CEN0000000000001',
                            'asiento' => $codAsiento,
                            'cuenta' => $COD_CUENTA_CONTABLE,
                            'txtCuenta' => $TXT_CUENTA_CONTABLE,
                            'glosa' => $TXT_GLOSA,
                            'debeMN' => $CAN_DEBE_MN,
                            'haberMN' => $CAN_HABER_MN,
                            'debeME' => $CAN_DEBE_ME,
                            'haberME' => $CAN_HABER_ME,
                            'linea' => $contador,
                            'codCuo' => $COD_CUO,
                            'indExtorno' => $IND_EXTORNO,
                            'txtTipoReferencia' => $TXT_TIPO_REFERENCIA,
                            'txtReferencia' => $TXT_REFERENCIA,
                            'codEstado' => $COD_ESTADO,
                            'codUsuario' => Session::get('usuario_meta')->id,
                            'codDocCtableRef' => $COD_DOC_CTBLE_REF,
                            'codOrdenRef' => $COD_ORDEN_REF,
                            'indProducto' => $COD_DOC_CTBLE_REF !== '' ? 1 : 0,
                            'codProducto' => $COD_PRODUCTO,
                            'txtNombreProducto' => $TXT_NOMBRE_PRODUCTO,
                            'codLote' => $COD_LOTE,
                            'nroLineaProducto' => $NRO_LINEA_PRODUCTO,
                            // --- ESTOS FALTABAN (Causantes del error COUNT) ---
                            'codEmprCliRef'     => $COD_EMPR_CLI_REF ?? '',
                            'txtEmprCliRef'     => $TXT_EMPR_CLI_REF ?? '',
                            'documentoRef'      => $DOCUMENTO_REF ?? ''
                        );

                    }
                    $COD_AS_MOV = $this->ejecutarAsientosMovimientosIUDConSalida($params);
                }
                $this->generar_destinos_compras($this->anio, Session::get('empresas_meta')->COD_EMPR, $codAsiento, '', Session::get('usuario_meta')->id);
                $this->gn_generar_total_asientos($codAsiento);
                $this->calcular_totales_compras($codAsiento);
            }


            DB::commit();
            return response()->json([
                'status' => 'success',
                'titulo' => 'ÉXITO',
                'tipo' => 'green',
                'boton' => 'btn-green',
                'mensaje' => $mensaje
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            $mensaje = 'ERROR AL INSERTAR A LA BASE DE DATOS: ' . $ex->getMessage();
            return response()->json([
                'status' => 'error',
                'titulo' => 'ERROR',
                'tipo' => 'red',
                'boton' => 'btn-red',
                'mensaje' => $mensaje
            ]);
        }

    }

    public function actionAjaxListarComprasTerminado(Request $request)
    {

        //$anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $serie = $request['serie'];
        $documento = $request['documento'];
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $tipo_asiento_id = 'TAS0000000000004';
        $cod_estado = 'IACHTE0000000025';

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?,
                                                                        @NRO_SERIE = ?,
                                                                        @NRO_DOC = ?');

        $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresa_id, PDO::PARAM_STR);
        $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
        $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
        $stmt->bindParam(5, $serie, PDO::PARAM_STR);
        $stmt->bindParam(6, $documento, PDO::PARAM_STR);
        $stmt->execute();

        $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return Datatables::of(collect($listaasiento))
            //->editColumn('FEC_ASIENTO', '{{date_format(date_create($FEC_ASIENTO), "d-m-Y")}}')
            //->setRowClass('dobleclickpc seleccionar')
            ->setRowClass(function ($item) {
                if ($item['IND_EXTORNO'] === '1') {
                    $class_row = 'dobleclickpc seleccionar fila-desactivada';
                } else if ($item['IND_ANULADO'] === '1') {
                    $class_row = 'dobleclickpc seleccionar fila-desactivada';
                } else {
                    $class_row = ' dobleclickpc seleccionar';
                }
                return $class_row;
                //return 'dobleclickpc seleccionar fila-desactivada';
                //return $item->IND_EXTORNO . ' aqui';
            })
            ->setRowAttr([
                'style' => 'cursor: pointer;',
                'data_asiento_id' => '{{$COD_ASIENTO}}'
            ])
            ->make(true);
    }

    public function actionAjaxBuscarCompraseleccionada(Request $request)
    {

        $documento_ctble_id = $request['documento_ctble_id'];
        $compra = $this->co_documento_compra($documento_ctble_id);
        $listadetallecompra = $this->co_detalle_compra($documento_ctble_id);

        $tipo_asiento_id = 'TAS0000000000004';
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $cod_moneda = $compra->COD_MONEDA;
        $cod_proveedor = $compra->COD_PROVEEDOR;
        $proveedor = $this->gn_data_empresa($cod_proveedor);
        $relacionado = $proveedor->IND_RELACIONADO;

        $iconotipocliente = $this->co_asiento_modelo($tipo_asiento_id, $empresa_id, $relacionado, $cod_moneda, 'tipo_cliente');
        $iconomoneda = $this->co_asiento_modelo($tipo_asiento_id, $empresa_id, $relacionado, $cod_moneda, 'moneda_id');


        $funcion = $this;

        return View::make('compras/ajax/aasignarasiento',
            [

                'compra' => $compra,
                'listadetallecompra' => $listadetallecompra,
                'iconotipocliente' => $iconotipocliente,
                'iconomoneda' => $iconomoneda,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }

    public function actionAjaxModalDetalleAsientoFijoReversion(Request $request)
    {

        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            ->where('COD_ESTADO','=',1)
            ->orderByRaw('CAST(NRO_LINEA AS INT) ASC')
            ->get();
        $funcion = $this;

        return View::make('compras/modal/ajax/detalleasiento',
            [
                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'ajax' => true,
            ]);
    }

    public function actionAjaxGenerarReversion(Request $request)
    {
        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $periodo_id = $request['periodo_id'];

        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();

        $ind_error = $this->revertir_igv_compra($asiento_id);

        //envio formulario
        View::share('titulo', 'Reversion IGV');

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;

        $tipo_asiento_id = 'TAS0000000000004';
        $anio = $request['anio'];

        $listaasiento = $this->obetener_compras_igv(Session::get('empresas_meta')->COD_EMPR, $tipo_asiento_id, $periodo_id);

        return Redirect::to('/gestion-reversion-igv/' . $idopcion)
            ->with('bienhecho', 'Reversion IGV Asiento ' . $asiento->NRO_SERIE . ' - ' . $asiento->NRO_DOC . ' registrado con exito')
            ->with('combo_anio_pc', $combo_anio_pc)
            ->with('combo_periodo', $combo_periodo)
            ->with('anio', $anio)
            ->with('sel_periodo', $sel_periodo)
            ->with('listaasiento', $listaasiento)
            ->with('periodo_id', $sel_periodo)
            ->with('idopcion', $idopcion)
            ->with('funcion', $funcion);
    }

    public function actionAjaxQuitarReversion(Request $request)
    {
        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $periodo_id = $request['periodo_id'];

        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();

        $ind_error = $this->anular_reversion($asiento_id);

        //envio formulario
        View::share('titulo', 'Reversion IGV');

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;

        $tipo_asiento_id = 'TAS0000000000004';
        $anio = $request['anio'];

        $listaasiento = $this->obetener_compras_igv(Session::get('empresas_meta')->COD_EMPR, $tipo_asiento_id, $periodo_id);

        return Redirect::to('/gestion-reversion-igv/' . $idopcion)
            ->with('bienhecho', 'Anular Reversion IGV Asiento ' . $asiento->NRO_SERIE . ' - ' . $asiento->NRO_DOC . ' registrado con exito')
            ->with('combo_anio_pc', $combo_anio_pc)
            ->with('combo_periodo', $combo_periodo)
            ->with('anio', $anio)
            ->with('sel_periodo', $sel_periodo)
            ->with('listaasiento', $listaasiento)
            ->with('periodo_id', $sel_periodo)
            ->with('idopcion', $idopcion)
            ->with('funcion', $funcion);
    }

    public function actionListarDocumentosRetencion($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Documentos Retención');

        return View::make('compras/listacomprobantesretencion',
            [
                'fecha_inicio' => date("Y-m-d"),
                'fecha_fin' => date("Y-m-d"),
                'sel_serie' => '',
                'sel_nrodoc' => '',
                'idopcion' => $idopcion,
                'listadocumentosretencion' => array(),
                'ajax' => true
            ]);
    }

    public function actionListarDocumentosRetencionAjax(Request $request)
    {
        $fecha_ini = $request['fecha_ini'];
        $fecha_fin = $request['fecha_fin'];
        $serie = $request['serie'];
        $numero = $request['numero'];

        View::share('titulo', 'Documentos Retención');

        $listadocumentoretencion = $this->obtener_documentos_retencion(Session::get('empresas_meta')->COD_EMPR, $fecha_ini, $fecha_fin, $serie, $numero);

        return View::make('compras/ajax/alistadocumentosretencion',
            [
                'ajax' => true,
                'listadocumentosretencion' => $listadocumentoretencion
            ]);
    }

    public function actionListarDocumentosRetencionExcel(Request $request)
    {
        $fecha_ini = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $serie = $request['serie'];
        $numero = $request['documento'];

        $listadocumentoretencion = $this->obtener_documentos_retencion(Session::get('empresas_meta')->COD_EMPR, $fecha_ini, $fecha_fin, $serie, $numero);

        $nombre = 'Listado_Pagos_Retencion.xlsx';
        $path = storage_path('compras/retencion/' . $nombre);

        $this->llenarexcel($path, $listadocumentoretencion);

        if (file_exists($path)) {
            return Response::download($path);
        }
    }

    public function llenarexcel($path, $listadocumentoretencion)
    {
        set_time_limit(0);

        $writer = WriterEntityFactory::createXLSXWriter();

        $writer->openToFile($path);

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $style_cabecera = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor(Color::DARK_BLUE)
            ->build();

        $style_general = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->build();

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.00000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_fecha = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_sin_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::WHITE)
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('Pagos Retencion');

        $cells = [
            WriterEntityFactory::createCell('RUC PROVEEDOR'),
            WriterEntityFactory::createCell('PROVEEDOR'),
            WriterEntityFactory::createCell('BIEN / SERVICIO'),
            WriterEntityFactory::createCell('ORDEN COMPRA'),
            WriterEntityFactory::createCell('DOCUMENTO'),
            WriterEntityFactory::createCell('FECHA DOCUMENTO'),
            WriterEntityFactory::createCell('SERIE DOCUMENTO'),
            WriterEntityFactory::createCell('NUMERO DOCUMENTO'),
            WriterEntityFactory::createCell('MONEDA'),
            WriterEntityFactory::createCell('BASE'),
            WriterEntityFactory::createCell('IGV'),
            WriterEntityFactory::createCell('TOTAL'),
            WriterEntityFactory::createCell('FECHA PAGO'),
            WriterEntityFactory::createCell('RETENCIÓN'),
            WriterEntityFactory::createCell('PAGO SOLES'),
            WriterEntityFactory::createCell('PAGO DÓLARES'),
            WriterEntityFactory::createCell('TIPO CAMBIO'),
            WriterEntityFactory::createCell('CAJA / BANCO'),
            WriterEntityFactory::createCell('DESC. CAJA / BANCO'),
            WriterEntityFactory::createCell('COD. DOC. RETENCIÓN'),
            WriterEntityFactory::createCell('DOC. RETENCIÓN'),
            WriterEntityFactory::createCell('FOLIO PAGO')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listadocumentoretencion as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["RUC"], $style_general),
                WriterEntityFactory::createCell($item["PROVEEDOR"], $style_general),
                WriterEntityFactory::createCell($item["BIEN_SERVICIO"], $style_general),
                WriterEntityFactory::createCell($item["ORDEN_COMPRA"], $style_general),
                WriterEntityFactory::createCell($item["COD_DOC"], $style_general),
                WriterEntityFactory::createCell($item["FEC_DOC"], $style_fecha),
                WriterEntityFactory::createCell($item["SERIE_DOC"], $style_general),
                WriterEntityFactory::createCell($item["NRO_DOC"], $style_general),
                WriterEntityFactory::createCell($item["MONEDA"], $style_general),
                WriterEntityFactory::createCell($item["BASE"], $style_number),
                WriterEntityFactory::createCell($item["IGV"], $style_number),
                WriterEntityFactory::createCell($item["TOTAL"], $style_number),
                WriterEntityFactory::createCell($item["FEC_PAGO"], $style_fecha),
                WriterEntityFactory::createCell($item["RET"], $style_number),
                WriterEntityFactory::createCell($item["PAGO_MN"], $style_number),
                WriterEntityFactory::createCell($item["PAGO_ME"], $style_number),
                WriterEntityFactory::createCell($item["TC"], $style_number),
                WriterEntityFactory::createCell($item["CAJA_BANCO"], $style_general),
                WriterEntityFactory::createCell($item["DESC_CAJ_BAN"], $style_general),
                WriterEntityFactory::createCell($item["COD_DOC_RET"], $style_general),
                WriterEntityFactory::createCell($item["DOC_RETENCION"], $style_general),
                WriterEntityFactory::createCell($item["FOLIO_PAGO"], $style_general)
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

}

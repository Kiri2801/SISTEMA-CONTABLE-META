<?php

namespace App\Traits;

use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\TESOperacionCaja;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBCuentaContable;


use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;

use App\Modelos\Planillagratificaciones;
use App\Modelos\Planillagratificacionesdetalle;


use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;
use Session;

trait CtsTraits
{

    private function gn_generar_cts_pagar($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_CTS')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','415101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->first();

        $total              =   0;


        $total = collect($array_cabecera)
            ->reduce(function ($carry, $array_cabecera) {
                return $carry + (  
                                 (float)$array_cabecera['CAN_DEBE_MN']
                                );
            }, 0);


        //dd($total);

        $DEBE_MN=$total;
        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

        $IND_TIPO_OPERACION='I';
        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
        $COD_CENTRO='CEN0000000000001';
        $COD_CUENTA_CONTABLE=$cuentacontable->id;
        $TXT_CUENTA_CONTABLE=$cuentacontable->nro_cuenta;
        $TXT_GLOSA=$cuentacontable->nombre;
        $CAN_DEBE_MN=0;
        $CAN_HABER_MN=$DEBE_MN;
        $CAN_DEBE_ME=0;
        $CAN_HABER_ME=$DEBE_ME;
        $NRO_LINEA=$linea;
        $COD_CUO='';
        $IND_EXTORNO=0;
        $TXT_TIPO_REFERENCIA='';
        $TXT_REFERENCIA='';

        $TXT_DESTINO_DEBE=trim($cuentacontable->cuenta_contable_transferencia_debe);
        $TXT_DESTINO_HABER=trim($cuentacontable->cuenta_contable_transferencia_haber);

        $COD_ESTADO=1;
        $COD_USUARIO_REGISTRO=Session::get('usuario_meta')->name;
        $COD_DOC_CTBLE_REF='';
        $COD_ORDEN_REF='';
        $array_nuevo        =   $this->gn_array_asiento_detalle(
                                    $IND_TIPO_OPERACION,
                                    $COD_EMPR,
                                    $COD_CENTRO,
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

                                    $TXT_DESTINO_DEBE,
                                    $TXT_DESTINO_HABER,

                                    $COD_ESTADO,
                                    $COD_USUARIO_REGISTRO,
                                    $COD_DOC_CTBLE_REF,
                                    $COD_ORDEN_REF
                                );

        $linea = $linea+1;
        array_push($array_cabecera,$array_nuevo);



        return [$linea, $array_cabecera];
    }


    private function gn_generar_cts_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp,$planillaGratificacion,$listaajustes)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_CTS')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6291%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        $dnis               =   array_column($datosplanilla, 'C');

        $lgratificaciones   =   DB::connection('sqlsrv_p')->table('planillagratificacionesdetalles')
                                ->join('trabajadores', 'trabajadores.id', '=', 'planillagratificacionesdetalles.trabajador_id')
                                ->join('cargos', 'cargos.id', '=', 'trabajadores.cargo_id')
                                ->join('centrocostos', 'centrocostos.id', '=', 'cargos.centrocostos_id')
                                ->where('planillagratificacionesdetalles.activo','=', 1)
                                //->where('centrocostos.descripcion','=', $cc)
                                ->whereIn('trabajadores.dni', $dnis) 
                                ->where('planillagratificacionesdetalles.planillagratificacion_id', '=', $planillaGratificacion->id)
                                ->select('planillagratificacionesdetalles.netototal','planillagratificacionesdetalles.importe','planillagratificacionesdetalles.total','planillagratificacionesdetalles.dni')
                                ->get()
                                ->toArray();


        foreach ($datosplanilla as &$persona) {
            $encontrado = false; // Bandera para comprobar coincidencias
            foreach ($lgratificaciones as $valorNeto) {
                if ($persona["C"] === $valorNeto->dni) {
                    $persona["netototal"] = $valorNeto->importe; // Guardamos el valor
                    $encontrado = true; // Coincidencia encontrada
                    break; // Salimos del bucle
                }
            }
            if (!$encontrado) {
                $persona["netototal"] = 0; // Si no se encontró coincidencia
            }
        }


        // $rm = 0;
        // foreach ($datosplanilla as &$persona) {
        //     $encontrado = false; // Bandera para comprobar coincidencias
        //     foreach ($lgratificaciones as $valorNeto) {
        //         if ($persona["C"] === $valorNeto->dni) {
        //             print_r($valorNeto->dni.'-'.$valorNeto->importe.'<br>');
        //             $persona["netototal"] = $valorNeto->importe; // Guardamos el valor
        //             $rm = $rm + $valorNeto->importe;
        //         }
        //     }
        // }
        // dd($rm);

        // $rm = 0;
        // foreach ($datosplanilla as $indexpla => $itempla) {

        //                 $rm     =  $rm +  $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
        //                         +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];
        // }
        // dd($rm);


        foreach ($cuentacontable as $index => $item) {



            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='629102'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='629101'){
                    $cc = 'VENTAS';
                }
            }


            if($cc != 'PRODUCCION'){

                $total = 0.00;
                foreach ($datosplanilla as $indexpla => $itempla) {
                    //dd($itempla['netototal']);

                    if($itempla['GrupoCentroCosto'] == $cc){

                        $rm     =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];

                        $total  =   $total  +  (((float)$rm + (float)$itempla['netototal']/6)/360)*
                                            ( (float)$itempla['K'] + (float)$itempla['N'] +  + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S'] 
                                                                                        + (float)$itempla['U'] + (float)$itempla['T']);
                    }
                }


                //AJUSTES
                $grupoBuscado = $cc; // Tu variable
                $sumaProduccion = $listaajustes
                    ->filter(function($item) use ($grupoBuscado) {
                        return $item->grupo_centro_costo == $grupoBuscado && isset($item->CTS);
                    })
                    ->sum('CTS');

                $total  =   $total  + $sumaProduccion;





                if($total>0){

                    $DEBE_MN=$total;
                    $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                    $IND_TIPO_OPERACION='I';
                    $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                    $COD_CENTRO='CEN0000000000001';
                    $COD_CUENTA_CONTABLE=$item->id;
                    $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                    $TXT_GLOSA=$item->nombre.' ('.$cc.')';
                    $CAN_DEBE_MN=$DEBE_MN;
                    $CAN_HABER_MN=0;
                    $CAN_DEBE_ME=$DEBE_ME;
                    $CAN_HABER_ME=0;
                    $NRO_LINEA=$linea;
                    $COD_CUO='';
                    $IND_EXTORNO=0;
                    $TXT_TIPO_REFERENCIA='';
                    $TXT_REFERENCIA='';

                    $TXT_DESTINO_DEBE=trim($item->cuenta_contable_transferencia_debe);
                    $TXT_DESTINO_HABER=trim($item->cuenta_contable_transferencia_haber);

                    $COD_ESTADO=1;
                    $COD_USUARIO_REGISTRO=Session::get('usuario_meta')->name;
                    $COD_DOC_CTBLE_REF='';
                    $COD_ORDEN_REF='';
                    $array_nuevo        =   $this->gn_array_asiento_detalle(
                                                $IND_TIPO_OPERACION,
                                                $COD_EMPR,
                                                $COD_CENTRO,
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

                                                $TXT_DESTINO_DEBE,
                                                $TXT_DESTINO_HABER,

                                                $COD_ESTADO,
                                                $COD_USUARIO_REGISTRO,
                                                $COD_DOC_CTBLE_REF,
                                                $COD_ORDEN_REF
                                            );

                    $linea = $linea+1;
                    array_push($array_cabecera,$array_nuevo);



                }

                
            }else{


                $excluirCentros     =   ['VENTAS', 'ADMINISTRATIVO'];

                $total = 0.00;
                foreach ($datosplanilla as $indexpla => $itempla) {
                    if (!in_array($itempla['GrupoCentroCosto'], $excluirCentros)) {

                        $rm     =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];

                        $total  =   $total  +  (((float)$rm + (float)$itempla['netototal']/6)/360)*
                                            ( (float)$itempla['K'] + (float)$itempla['N'] +  + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S'] 
                                                                                        + (float)$itempla['U'] + (float)$itempla['T']);
                    }
                }


                // //AJUSTES
                $grupoBuscado = $cc; // Tu variable
                $sumaProduccion = $listaajustes
                    ->filter(function($item) use ($grupoBuscado) {
                        return $item->grupo_centro_costo == $grupoBuscado && isset($item->CTS);
                    })
                    ->sum('CTS');

                $total  =   $total  + $sumaProduccion;



                if($total>0){

                    $DEBE_MN=$total;
                    $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                    $IND_TIPO_OPERACION='I';
                    $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                    $COD_CENTRO='CEN0000000000001';
                    $COD_CUENTA_CONTABLE=$item->id;
                    $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                    $TXT_GLOSA=$item->nombre.' ('.$cc.')';
                    $CAN_DEBE_MN=$DEBE_MN;
                    $CAN_HABER_MN=0;
                    $CAN_DEBE_ME=$DEBE_ME;
                    $CAN_HABER_ME=0;
                    $NRO_LINEA=$linea;
                    $COD_CUO='';
                    $IND_EXTORNO=0;
                    $TXT_TIPO_REFERENCIA='';
                    $TXT_REFERENCIA='';

                    $TXT_DESTINO_DEBE=trim($item->cuenta_contable_transferencia_debe);
                    $TXT_DESTINO_HABER=trim($item->cuenta_contable_transferencia_haber);

                    $COD_ESTADO=1;
                    $COD_USUARIO_REGISTRO=Session::get('usuario_meta')->name;
                    $COD_DOC_CTBLE_REF='';
                    $COD_ORDEN_REF='';
                    $array_nuevo        =   $this->gn_array_asiento_detalle(
                                                $IND_TIPO_OPERACION,
                                                $COD_EMPR,
                                                $COD_CENTRO,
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

                                                $TXT_DESTINO_DEBE,
                                                $TXT_DESTINO_HABER,

                                                $COD_ESTADO,
                                                $COD_USUARIO_REGISTRO,
                                                $COD_DOC_CTBLE_REF,
                                                $COD_ORDEN_REF
                                            );

                    $linea = $linea+1;
                    array_push($array_cabecera,$array_nuevo);



                }

            }
        }

        return [$linea, $array_cabecera];
    }



}

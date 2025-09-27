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



use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;
use Session;

trait LiquidacionTraits
{

    private function gn_generar_liquidacion_essalud_vida($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','403901%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;
        //dd($cuentacontable);

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AU
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;


                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }


    private function gn_generar_liquidacion_sueldo_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();

        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6211%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {
            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='621102'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='621101'){
                    $cc = 'VENTAS';
                }
            }

            if($cc != 'PRODUCCION'){

                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($cc) {
                        return $datosplanilla->GrupoCentroCosto === $cc; // Filtra empleados con salario mayor a 3000
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            ((float)$datosplanilla->I + (float)$datosplanilla->J + (float)$datosplanilla->K+ (float)$datosplanilla->L+ (float)$datosplanilla->M+ (float)$datosplanilla->N+ (float)$datosplanilla->O+ (float)$datosplanilla->P) 
                                            + ((float)$datosplanilla->T + (float)$datosplanilla->U + (float)$datosplanilla->V+ (float)$datosplanilla->W+ (float)$datosplanilla->X+ (float)$datosplanilla->Y+ (float)$datosplanilla->Z) 
                                            - ((float)$datosplanilla->BC - (float)$datosplanilla->W)     
                                        );
                    }, 0);


                if($total>0){

                    $DEBE_MN=$total;
                    $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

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
                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($excluirCentros) {
                        return !in_array($datosplanilla->GrupoCentroCosto, $excluirCentros);
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            ((float)$datosplanilla->I + (float)$datosplanilla->J + (float)$datosplanilla->K+ (float)$datosplanilla->L+ (float)$datosplanilla->M+ (float)$datosplanilla->N+ (float)$datosplanilla->O+ (float)$datosplanilla->P) 
                                            + ((float)$datosplanilla->T + (float)$datosplanilla->U + (float)$datosplanilla->V+ (float)$datosplanilla->W+ (float)$datosplanilla->X+ (float)$datosplanilla->Y+ (float)$datosplanilla->Z) 
                                            - ((float)$datosplanilla->BC - (float)$datosplanilla->W)     
                                        );
                    }, 0);

                if($total>0){

                    $DEBE_MN=$total;
                    $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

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


    private function gn_generar_liquidacion_salud_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6271%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;


        foreach ($cuentacontable as $index => $item) {
            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='627102'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='627101'){
                    $cc = 'VENTAS';
                }
            }

            if($cc != 'PRODUCCION'){

                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($cc) {
                        return $datosplanilla->GrupoCentroCosto === $cc; // Filtra empleados con salario mayor a 3000
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BF     
                                        );
                    }, 0);


                if($total>0){

                    $DEBE_MN=$total;
                    $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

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




                //calcular destinos




            }
            else{

                $excluirCentros     =   ['VENTAS', 'ADMINISTRATIVO'];


                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($excluirCentros) {
                        return !in_array($datosplanilla->GrupoCentroCosto, $excluirCentros);
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BF     
                                        );
                    }, 0);



                if($total>0){

                    $DEBE_MN=$total;
                    $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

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


    private function gn_generar_liquidacion_vacaciones_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','4115%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        //dd($cuentacontable);

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {


                    $total = collect($datosplanilla)
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->AG +   (float)$datosplanilla->AH
                                            );
                        }, 0);


                    if($total>0){

                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre;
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

        return [$linea, $array_cabecera];
    }



    private function gn_generar_liquidacion_cts_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','4151%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        //dd($cuentacontable);

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {


                    $total = collect($datosplanilla)
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->AI
                                            );
                        }, 0);


                    if($total>0){

                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre;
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

        return [$linea, $array_cabecera];
    }

    private function gn_generar_liquidacion_gratificacion_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','4114%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        //dd($cuentacontable);

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {


                    $total = collect($datosplanilla)
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->AJ + (float)$datosplanilla->AK
                                            );
                        }, 0);


                    if($total>0){

                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre;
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

        return [$linea, $array_cabecera];
    }

    private function gn_generar_liquidacion_quinta_categoria($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','401731%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AR
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;


                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }

    private function gn_generar_liquidacion_essalud($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','403101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;
        //dd($cuentacontable);

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BF
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;


                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }


    private function gn_generar_liquidacion_onp($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','403201%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla){
                        return strpos($datosplanilla->AN, 'ONP') !== false;
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AM
                                        );
                    }, 0);

            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  


                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;


                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }



    private function gn_generar_liquidacion_afp_prima($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','417101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla){
                        return strpos($datosplanilla->AN, 'PRIMA') !== false;
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AO + (float)$datosplanilla->AP + (float)$datosplanilla->AQ
                                        );
                    }, 0);


            if($total>0){


                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;

                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }

    private function gn_generar_liquidacion_afp_profuturo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','417102%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla){
                        return strpos($datosplanilla->AN, 'PROFUTURO') !== false;
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AO + (float)$datosplanilla->AP + (float)$datosplanilla->AQ
                                        );
                    }, 0);


            if($total>0){


                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;

                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }

    private function gn_generar_liquidacion_afp_habitad($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','417104%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla){
                        return strpos($datosplanilla->AN, 'HABITAT') !== false;
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AO + (float)$datosplanilla->AP + (float)$datosplanilla->AQ
                                        );
                    }, 0);


            if($total>0){


                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;

                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }


    private function gn_generar_liquidacion_afp_integra($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','417103%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla){
                        return strpos($datosplanilla->AN, 'INTEGRA') !== false;
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AO + (float)$datosplanilla->AP + (float)$datosplanilla->AQ
                                        );
                    }, 0);


            if($total>0){


                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;

                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }



    private function gn_generar_liquidacion_beneficios_sociales($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','419101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;
        //dd($cuentacontable);

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BE
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  



                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;


                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }


    private function gn_generar_liquidacion_prestamos($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_LIQUIDACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','141101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;
        //dd($cuentacontable);

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AZ + (float)$datosplanilla->AX
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;  

                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;


                $CAN_DEBE_MN=$DEBE_MN;
                $CAN_HABER_MN=$HABER_MN;
                $CAN_DEBE_ME=$DEBE_ME;
                $CAN_HABER_ME=$HABER_ME;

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

        return [$linea, $array_cabecera];
    }


}

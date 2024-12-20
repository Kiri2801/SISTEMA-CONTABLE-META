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

trait GratificacionTraits
{

    private function gn_generar_gratificacion_pagar($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_GRATIFICACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','411401%')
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
        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA_SBS;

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


    private function gn_generar_bonificacion_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_GRATIFICACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6221%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;



        foreach ($cuentacontable as $index => $item) {
            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='622102'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='622101'){
                    $cc = 'VENTAS';
                }
            }


            if($cc != 'PRODUCCION'){


                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($cc) {
                        return $datosplanilla['CentroCosto'] === $cc; // Filtra empleados con salario mayor a 3000
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (((float)$datosplanilla['AT']/180) * ( (float)$datosplanilla['N'] + (float)$datosplanilla['K'] + (float)$datosplanilla['P'] + (float)$datosplanilla['S']
                                            + (float)$datosplanilla['U'] + (float)$datosplanilla['V']))*0.09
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

                //dd($datosplanilla);
                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($excluirCentros) {
                        return !in_array($datosplanilla['CentroCosto'], $excluirCentros);
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (((float)$datosplanilla['AT']/180) * ( (float)$datosplanilla['N'] + (float)$datosplanilla['K'] + (float)$datosplanilla['P'] + (float)$datosplanilla['S']
                                            + (float)$datosplanilla['U'] + (float)$datosplanilla['V']))*0.09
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

    private function gn_generar_gratificacion_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_GRATIFICACION')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6214%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        //print_r(count($datosplanilla));

        foreach ($cuentacontable as $index => $item) {
            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='621402'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='621401'){
                    $cc = 'VENTAS';
                }
            }


            if($cc != 'PRODUCCION'){

                
                $total = 0.00;
                foreach ($datosplanilla as $indexpla => $itempla) {

                    $rm    =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];

                    if($itempla['CentroCosto'] == $cc){
                        $total  =   $total  + ((float)$rm/180) * ( (float)$itempla['N'] + (float)$itempla['K'] + (float)$itempla['P'] + (float)$itempla['S']
                                            + (float)$itempla['U'] + (float)$itempla['V']);
                        //$total  =   $total  + ((float)$rm);

                    }
                }


                // $total = collect($datosplanilla)
                //     ->filter(function ($datosplanilla) use($cc) {
                //         return $datosplanilla['CentroCosto'] === $cc; // Filtra empleados con salario mayor a 3000
                //     })
                //     ->reduce(function ($carry, $datosplanilla) {
                //         return $carry + (  
                //                             ((float)$datosplanilla['AT']/180) * ( (float)$datosplanilla['N'] + (float)$datosplanilla['K'] + (float)$datosplanilla['P'] + (float)$datosplanilla['S']
                //                             + (float)$datosplanilla['U'] + (float)$datosplanilla['V'])   
                //                         );
                //     }, 0);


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
                $total = 0.00;
                foreach ($datosplanilla as $indexpla => $itempla) {
                    if (!in_array($itempla['CentroCosto'], $excluirCentros)) {

                        $rm     =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];
                        //$total  =   $total  + ((float)$rm);
                        $total  =   $total  + ((float)$rm/180) * ( (float)$itempla['N'] + (float)$itempla['K'] + (float)$itempla['P'] + (float)$itempla['S']
                                            + (float)$itempla['U'] + (float)$itempla['V']);
                    }
                }

                // //dd($datosplanilla);
                // $total = collect($datosplanilla)
                //     ->filter(function ($datosplanilla) use($excluirCentros) {
                //         return !in_array($datosplanilla['CentroCosto'], $excluirCentros);
                //     })
                //     ->reduce(function ($carry, $datosplanilla) {
                //         return $carry + (  
                //                             ((float)$datosplanilla['AT']/180) * ( (float)$datosplanilla['N'] + (float)$datosplanilla['K'] + (float)$datosplanilla['P'] + (float)$datosplanilla['S']
                //                             + (float)$datosplanilla['U'] + (float)$datosplanilla['V'])   
                //                         );
                //     }, 0);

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


    private function gn_array_calculo($valores_planilla)
    {

        $listatrabajadores              =  $valores_planilla['listatrabajadores'];
        $datosListaTrabPla              =  $valores_planilla['datosListaTrabPla'];
        $l_ingresos                     =  $valores_planilla['l_ingresos'];
        $l_aporte_tra                   =  $valores_planilla['l_aporte_tra'];
        $l_tr_descuento                 =  $valores_planilla['l_tr_descuento'];

        $l_aporte_emp                   =  $valores_planilla['l_aporte_emp'];
        $periodo_codigo                 =  $valores_planilla['periodo_codigo'];
        $datosListaResumTrab            =  $valores_planilla['datosListaResumTrab'];
        $datosListaHExtrasTrab          =  $valores_planilla['datosListaHExtrasTrab'];
        $abreviatura_empresa            =  $valores_planilla['abreviatura_empresa'];

        $planillaH                      =  $valores_planilla['planillaH'];
        $periodo                        =  $valores_planilla['periodo'];
        $datosListaTrabPlaSumTotal      =  $valores_planilla['datosListaTrabPlaSumTotal'];
        $datosSumTotalHExtrasTrab       =  $valores_planilla['datosSumTotalHExtrasTrab'];
        $l_ingrBaseAFP                  =  $valores_planilla['l_ingrBaseAFP'];
        $VALOR_PORC_SENT                =  $valores_planilla['VALOR_PORC_SENT'];


        $array_cabecera                 =   array();
        foreach($listatrabajadores as $index => $item){
            $total_neto=0;
            

            $id_buscar06  =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'26';
            $key06        =   array_search($id_buscar06, array_column($datosListaResumTrab, 'id_buscar'));
            if($key06===false){
                $importepla06  =   0.00;   
            }
            else{
                $importepla06  = $datosListaResumTrab[$key06]['cantdias']; 
            }

            $id_buscar07 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'05';
            $key07       =   array_search($id_buscar07, array_column($datosListaResumTrab, 'id_buscar'));

            if($key07===false){
                 $importepla07  =   0.00;   
            }else{
                 $importepla07  = $datosListaResumTrab[$key07]['cantdias'];  
            }


            $id_buscar08 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'."23";
            $key08       =   array_search($id_buscar08, array_column($datosListaResumTrab, 'id_buscar'));
              

            if($key08===false){
                 $importepla08  =   0.00;   
            }else{
                 $importepla08  = $datosListaResumTrab[$key08]['cantdias'];  
            }



                $id_buscar09 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'28';
                $key09       =   array_search($id_buscar09, array_column($datosListaResumTrab, 'id_buscar'));
              

                              $id_buscar09 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'28';
                $key09       =   array_search($id_buscar09, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key09===false){
                 $importepla09  =   0.00;   
              }else{
                 $importepla09  = $datosListaResumTrab[$key09]['cantdias'];  
              }
              
    
                $id_buscar10 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'07';
                $key10       =   array_search($id_buscar10, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key10===false){
                 $importepla10  =   0.00;   
              }else{
                 $importepla10  = $datosListaResumTrab[$key10]['cantdias'];  
              }
              

              
                $id_buscar11 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'20';
                $key11       =   array_search($id_buscar11, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key11===false){
                 $importepla11  =   0.00;   
              }else{
                 $importepla11  = $datosListaResumTrab[$key11]['cantdias'];  
              }
              

              
                $id_buscar12 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'22';
                $key12       =   array_search($id_buscar12, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key12===false){
                 $importepla12  =   0.00;   
              }else{
                 $importepla12  = $datosListaResumTrab[$key12]['cantdias'];  
              }

              
                $id_buscar13 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'21';
                $key13       =   array_search($id_buscar13, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key13===false){
                 $importepla13  =   0.00;   
              }else{
                 $importepla13  = $datosListaResumTrab[$key13]['cantdias'];  
              }
              

              
                $id_buscar14 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'01';
                $key14       =   array_search($id_buscar14, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key14===false){
                 $importepla14  =   0.00;   
              }else{
                 $importepla14  = $datosListaResumTrab[$key14]['cantdias'];  
              }
              
               $sumdiasNoLab  =   0.00; 
               $sumdiasNoLab  =   $importepla06 + $importepla07 + $importepla08 + $importepla09 + $importepla10 + $importepla11 + $importepla12 + $importepla13 + $importepla14 ; 
               if($key09===false){
                 $importepla09  =   0.00;   
               }
              else{
                 $importepla09  = $datosListaResumTrab[$key09]['cantdias'];  
              }
              

              
                $id_buscar10 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'07';
                $key10       =   array_search($id_buscar10, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key10===false){
                 $importepla10  =   0.00;   
              }else{
                 $importepla10  = $datosListaResumTrab[$key10]['cantdias'];  
              }
              

              
                $id_buscar11 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'20';
                $key11       =   array_search($id_buscar11, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key11===false){
                 $importepla11  =   0.00;   
              }else{
                 $importepla11  = $datosListaResumTrab[$key11]['cantdias'];  
              }

                $id_buscar12 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'22';
                $key12       =   array_search($id_buscar12, array_column($datosListaResumTrab, 'id_buscar'));
              

              if($key12===false){
                 $importepla12  =   0.00;   
              }else{
                 $importepla12  = $datosListaResumTrab[$key12]['cantdias'];  
              }


               $id_buscar13 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'21';
                $key13       =   array_search($id_buscar13, array_column($datosListaResumTrab, 'id_buscar'));
              

                  if($key13===false){
                     $importepla13  =   0.00;   
                  }else{
                     $importepla13  = $datosListaResumTrab[$key13]['cantdias'];  
                  }
                  
                  $id_buscar14 =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.'01';
                  $key14       =   array_search($id_buscar14, array_column($datosListaResumTrab, 'id_buscar'));
                
                  if($key14===false){
                     $importepla14  =   0.00;   
                  }else{
                     $importepla14  = $datosListaResumTrab[$key14]['cantdias'];  
                  }
              
               $sumdiasNoLab  =   0.00; 
               $sumdiasNoLab  =   $importepla06 + $importepla07 + $importepla08 + $importepla09 + $importepla10 + $importepla11 + $importepla12 + $importepla13 + $importepla14; 

                $id_buscar19 =   $item['planilla_id'].'-'.$item['trabajador_id'];
                $key19       =   array_search($id_buscar19, array_column($datosListaHExtrasTrab, 'id_buscar'));
              
                if($key19===false){
                    $cantHE25  =   0.00; 
                    $cantHE35  =   0.00; 
                    $cantHENT  =   0.00; 
                    $cantHEFE  =   0.00; 
                }else{
                    $var_cantHE25 = $datosListaHExtrasTrab[$key19]['HE25']; 
                    $cantHE25     = ($var_cantHE25 / 60) ;

                    $var_cantHE35  = $datosListaHExtrasTrab[$key19]['HE35']; 
                    $cantHE35      = ($var_cantHE35 / 60) ;
                  
                    $var_cantHENT  = $datosListaHExtrasTrab[$key19]['HNOCT']; 
                    $cantHENT      = ($var_cantHENT / 60) ;
                  
                    $var_cantHEFE  = $datosListaHExtrasTrab[$key19]['HFER']; 
                    $cantHEFE      = ($var_cantHEFE / 60) ;
                }

                $sumimporteingr  =   0.00; 
                $importepla121   =   0.00;  

                $clavesAA_AS = [];
                for ($i = 0; $i <= 18; $i++) {
                    $clavesAA_AS[] = 'A' . chr(65 + $i); // 'A' + letras de 'A' a 'S'
                }

                $index_clave = 0; // Inicializamos el índice de las claves


                foreach($l_ingresos as $index => $item2){
                    
                    $id_buscar =   $item['planilla_id'].'-'.$item['trabajador_id'].'-'.$item2['id'];
                    $key       =   array_search($id_buscar, array_column($datosListaTrabPla, 'id_buscar'));

                
                    if($key===false){
                       $importepla  =   0.00;   
                    }
                    else{
                        $importepla  = $datosListaTrabPla[$key]['rubmonto']; 
                    }
                    

                    if ($index_clave < count($clavesAA_AS)) {


                        $array_nuevo_1[$clavesAA_AS[$index_clave]] = $importepla;
                        //dd($clavesAA_AS[$index_clave]);

                        $index_clave++; // Aumentamos el índice para asignar la siguiente clave
                    }
                    $sumimporteingr  =  $sumimporteingr + $importepla; 
                    if($item2['codigortps']==='121'){
                        $importepla121  = $importepla121 + $importepla; 
                    }
                }

            $array_nuevo        =   [
                                    'A' => $index + 1,
                                    'B' => $item['appat'].' '.$item['apmat'].' '.$item['nomt'],
                                    'C' => $item['trab_num_doc'],
                                    'D' => $item['fechanacimiento'],
                                    'E' => $item['fechaingreso'],
                                    'F' => $item['dlab_centro'],
                                    'G' => $item['dlab_gerencia'],
                                    'H' => $item['dlab_area'],
                                    'I' => $item['dlab_nomb_cargo'],
                                    'J' => $item['remuneracion'],
                                    'K' => $item['jlab_basedias'],
                                    'L' => $item['jlab_horas_lab'],
                                    'M' => $sumdiasNoLab,
                                    'N' => $importepla06,
                                    'O' => $importepla07,
                                    'P' => $importepla08,
                                    'Q' => $importepla09,                     
                                    'R' => $importepla10,
                                    'S' => $importepla11,
                                    'T' => $importepla12,
                                    'U' => $importepla13,
                                    'V' => $importepla14,                     
                                    'W' => $cantHE25,
                                    'X' => $cantHE35,
                                    'Y' => $cantHENT,
                                    'Z' => $cantHEFE
                                    ] + $array_nuevo_1;
                // Asignar el último valor
                $array_nuevo['AT'] = $sumimporteingr;
                $array_nuevo['GrupoCentroCosto'] = $item['GrupoCentroCosto'];
                $array_nuevo['CentroCosto'] = $item['CentroCosto'];

                array_push($array_cabecera,$array_nuevo);

                //dd($array_cabecera);

            }



        return $array_cabecera;

    }

}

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

trait PlanillasTraits
{

    private function gn_generar_planilla_validar_centro_costo_plame_vaca($datosplanilla)
    {

        // En tu controlador
        $cargosArray = [];
        foreach ($datosplanilla as $key => $item) {
            foreach ($item as $key => $value) {
                $centroCosto = empty($value['CentroCosto']) ? '' : $value['CentroCosto'];
                if (empty($centroCosto)) {
                    // Solo agregar el cargo si CentroCosto está vacío o null
                    $cargosArray[] = $value['Cargo'];
                }
            }
        }
        // Eliminar duplicados y valores nulos/vacíos
        $cargosUnicos = array_unique(array_filter($cargosArray));
        // Convertir a string separado por guiones para mostrar
        //$listacc = implode(" - ", $cargosUnicos);

        return $cargosArray;
    }

    private function gn_generar_planilla_validar_centro_costo_plame($datosplanilla)
    {

        // En tu controlador
        $cargosArray = [];
        foreach ($datosplanilla as $key => $value) {

            //dd($value);
            $centroCosto = empty($value['CentroCosto']) ? '' : $value['CentroCosto'];
            if (empty($centroCosto)) {
                // Solo agregar el cargo si CentroCosto está vacío o null
                $cargosArray[] = $value['Cargo'];
            }
        }
        // Eliminar duplicados y valores nulos/vacíos
        $cargosUnicos = array_unique(array_filter($cargosArray));
        // Convertir a string separado por guiones para mostrar
        //$listacc = implode(" - ", $cargosUnicos);

        return $cargosArray;
    }



    private function gn_generar_planilla_validar_centro_costo($datosplanilla)
    {

        // En tu controlador
        $cargosArray = [];
        foreach ($datosplanilla as $key => $value) {
            $centroCosto = empty($value->CentroCosto) ? '' : $value->CentroCosto;
            if (empty($centroCosto)) {
                // Solo agregar el cargo si CentroCosto está vacío o null
                $cargosArray[] = $value->Cargo;
            }
        }
        // Eliminar duplicados y valores nulos/vacíos
        $cargosUnicos = array_unique(array_filter($cargosArray));
        // Convertir a string separado por guiones para mostrar
        //$listacc = implode(" - ", $cargosUnicos);

        return $cargosArray;
    }



    private function buscar_planilla_curl($urlxml) {

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => $urlxml,
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'GET',
          CURLOPT_HTTPHEADER => array(
            'Cookie: PHPSESSID=97sgienfo0eho8u0nuurli6chp'
          ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);
        $response_array = json_decode($response, true);


        return  $response_array;

    }

    private function buscar_trabajadores_medio_tiempo($dni,$muliplodias) {
        if($dni == '41998574'){
            $muliplodias = 0.5;
        }
        return  $muliplodias;

    }



    private function gn_generar_planilla_vacaciones_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {


                    $total = collect($datosplanilla)
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->S   
                                            );
                        }, 0);


                    if($total>0){

                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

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



    private function gn_generar_planilla_senati_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6277%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        //dd($cuentacontable);

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {
            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='627702'){
                $cc = 'ADMINISTRATIVO';
            }

            if($cc != 'PRODUCCION'){

                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($cc) {
                        return $datosplanilla->GrupoCentroCosto === $cc; // Filtra empleados con salario mayor a 3000
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BG     
                                        );
                    }, 0);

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
            else{

                $excluirCentros     =   ['ADMINISTRATIVO'];

                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($excluirCentros) {
                        return !in_array($datosplanilla->GrupoCentroCosto, $excluirCentros);
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BG     
                                        );
                    }, 0);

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



    private function gn_generar_planilla_salud_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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



    private function gn_generar_planilla_sueldo_nuevo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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



    public function gr_cabecera_asiento_planilla($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera,$glosa){


        $totaldebeMN = collect($array_detalle)
                ->filter(function ($item) {
                    return $item['TXT_TIPO_REFERENCIA'] != 'DESTINO' ; // Verifica que ambos campos no estén vacíos
                })
                ->reduce(function ($carry, $array_detalle) {
                    return $carry + (  
                                        (float)$array_detalle['CAN_DEBE_MN']
                                    );
                }, 0);

        $totalhaberMN = collect($array_detalle)
                            ->filter(function ($item) {
                                return $item['TXT_TIPO_REFERENCIA'] != 'DESTINO' ; // Verifica que ambos campos no estén vacíos
                            })
                        ->reduce(function ($carry, $array_detalle) {
                            return $carry + (  
                                                (float)$array_detalle['CAN_HABER_MN']
                                            );
                        }, 0);

        $array_nuevo_asiento        =   array();
        $array_nuevo_asiento        =   array(
            "periodo_id"                => $periodo->COD_PERIODO,
            "nombre_periodo"            => $periodo->TXT_NOMBRE,
            "fecha"                     => substr($periodo->FEC_FIN, 0, 10),
            "empresa_id"                => Session::get('empresas_meta')->COD_EMPR,
            "glosa"                     => $glosa,
            "tipo_referencia"           => '',
            "tipo_cambio"               => $tipo_cambio_cp->CAN_COMPRA_SBS,
            "moneda_id"                 => 'MON0000000000001',
            "moneda"                    => 'SOLES',
            "total_debe"                => $totaldebeMN,
            "total_haber"               => $totalhaberMN,
        );
        array_push($array_cabecera,$array_nuevo_asiento);
        return $array_cabecera;

    }




    private function gn_generar_destinos($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $array_destinos = collect($array_cabecera)
            ->filter(function ($item) {
                return $item['TXT_DESTINO_DEBE'] != '' && $item['TXT_DESTINO_HABER'] != ''; // Verifica que ambos campos no estén vacíos
            });


        foreach ($array_destinos as $index => $item){

            $cuentacontabledebe  =   WEBCuentaContable::where('anio','=',$periodo->COD_ANIO)
                                    ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                    ->where('nro_cuenta','=',$item['TXT_DESTINO_DEBE'])
                                    ->first();

            $DEBE_MN=$item['CAN_DEBE_MN'];
            $DEBE_ME=$item['CAN_DEBE_ME'];
            $HABER_MN=0;
            $HABER_ME=0;   


            $IND_TIPO_OPERACION='I';
            $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
            $COD_CENTRO='CEN0000000000001';
            $COD_CUENTA_CONTABLE=$cuentacontabledebe->id;
            $TXT_CUENTA_CONTABLE=$cuentacontabledebe->nro_cuenta;
            $TXT_GLOSA=$cuentacontabledebe->nombre;

            $CAN_DEBE_MN=$DEBE_MN;
            $CAN_HABER_MN=$HABER_MN;
            $CAN_DEBE_ME=$DEBE_ME;
            $CAN_HABER_ME=$HABER_ME;

            $NRO_LINEA=$linea;
            $COD_CUO='';
            $IND_EXTORNO=0;
            $TXT_TIPO_REFERENCIA='DESTINO';
            $TXT_REFERENCIA=$item['TXT_CUENTA_CONTABLE'];
            $TXT_DESTINO_DEBE='';
            $TXT_DESTINO_HABER='';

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

            $cuentacontablehaber =   WEBCuentaContable::where('anio','=',$periodo->COD_ANIO)
                                    ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                    ->where('nro_cuenta','=',$item['TXT_DESTINO_HABER'])
                                    ->first();

            $DEBE_MN=0;
            $DEBE_ME=0;
            $HABER_MN=$item['CAN_DEBE_MN'];
            $HABER_ME=$item['CAN_DEBE_ME'];   

            $IND_TIPO_OPERACION='I';
            $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
            $COD_CENTRO='CEN0000000000001';
            $COD_CUENTA_CONTABLE=$cuentacontablehaber->id;
            $TXT_CUENTA_CONTABLE=$cuentacontablehaber->nro_cuenta;
            $TXT_GLOSA=$cuentacontablehaber->nombre;

            $CAN_DEBE_MN=$DEBE_MN;
            $CAN_HABER_MN=$HABER_MN;
            $CAN_DEBE_ME=$DEBE_ME;
            $CAN_HABER_ME=$HABER_ME;

            $NRO_LINEA=$linea;
            $COD_CUO='';
            $IND_EXTORNO=0;
            $TXT_TIPO_REFERENCIA='DESTINO';
            $TXT_REFERENCIA=$item['TXT_CUENTA_CONTABLE'];
            $TXT_DESTINO_DEBE='';
            $TXT_DESTINO_HABER='';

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



        return [$linea, $array_cabecera];
    }




    private function gn_generar_subsidio($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('WEB.cuentacontables.anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','=','169201')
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
                                            (float)$datosplanilla->R + (float)$datosplanilla->Q
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=$total;
                $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;
                $HABER_MN=0;
                $HABER_ME=0;   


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


    private function gn_generar_contribucion_senati($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('WEB.cuentacontables.anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','=','403301')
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
                                            (float)$datosplanilla->BG
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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



    private function gn_generar_material_auxiliares($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('WEB.cuentacontables.anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','=','251101')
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
                                            (float)$datosplanilla->BA
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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


    private function gn_generar_otcpd($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('WEB.cuentacontables.anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','=','469902')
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
                                            (float)$datosplanilla->AX + (float)$datosplanilla->AY
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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



    private function gn_generar_adelanto_remuneracion($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','141201%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BB
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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

    private function gn_generar_prestamos($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AZ
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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


    private function gn_generar_planilla_utilidades($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','413101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AD2
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=$total;
                $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;
                $HABER_MN=0;
                $HABER_ME=0;  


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

    private function gn_generar_planilla_sueldos($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','411101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BE - (float)$datosplanilla->AD - (float)$datosplanilla->AB - (float)$datosplanilla->AC - (float)$datosplanilla->AD2
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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


    private function gn_generar_planilla_retencion_judicial($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','461101%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();


        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AS
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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


    private function gn_generar_planilla_essalud_vida($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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

    private function gn_generar_planilla_convenios_seguros($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','469904%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AW + (float)$datosplanilla->AY2
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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


    private function gn_generar_planilla_prestamo_personal($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','469903%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AT
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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

    private function gn_generar_planilla_renta_quinta($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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


        //dd($cuentacontable);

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
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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

    private function gn_generar_planilla_ocpd($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','469901%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->AV
                                        );
                    }, 0);


            if($total>0){

                $DEBE_MN=0;
                $DEBE_ME=0;
                $HABER_MN=$total;
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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

    private function gn_generar_planilla_afp_habitad($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;   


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

    private function gn_generar_planilla_afp_integra($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;  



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


    private function gn_generar_planilla_afp_profuturo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;  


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



    private function gn_generar_planilla_afp_prima($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;  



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


    private function gn_generar_planilla_onp($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
                $HABER_ME=$total/$tipo_cambio_cp->CAN_VENTA;  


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

    private function gn_generar_planilla_essalud($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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

        foreach ($cuentacontable as $index => $item) {

            $total = collect($datosplanilla)
                ->reduce(function ($carry, $datosplanilla) {
                    return $carry + (  
                                        (float)$datosplanilla->BF
                                    );
                }, 0);

            if($total>0){

                $DEBE_MN=$total;
                $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                $IND_TIPO_OPERACION='I';
                $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                $COD_CENTRO='CEN0000000000001';
                $COD_CUENTA_CONTABLE=$item->id;
                $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                $TXT_GLOSA=$item->nombre;
                $CAN_DEBE_MN=0;
                $CAN_HABER_MN=$DEBE_MN;
                $CAN_DEBE_ME=0;
                $CAN_HABER_ME=$DEBE_ME;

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

    private function gn_generar_planilla_vacaciones($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {

                $datosAgrupados = collect($datosplanilla)->groupBy('CentroCosto');

                foreach ($datosAgrupados as $centroCosto => $empleados) {

                    $total = collect($datosplanilla)
                        ->filter(function ($datosplanilla) use($centroCosto){
                            return $datosplanilla->CentroCosto === $centroCosto; // Filtra empleados con salario mayor a 3000
                        })
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->S   
                                            );
                        }, 0);


                    if($total>0){

                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre.' ('.$centroCosto.')';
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


    private function gn_generar_planilla_navidad($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
            if(trim($item->nro_cuenta)=='622142'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='622141'){
                    $cc = 'VENTAS';
                }
            }

            if($cc != 'PRODUCCION'){

                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($cc) {
                        return $datosplanilla->CentroCosto === $cc; // Filtra empleados con salario mayor a 3000
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->W     
                                        );
                    }, 0);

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




                //calcular destinos




            }
            else{

                $excluirCentros     =   ['VENTAS', 'ADMINISTRATIVO'];
                $datosAgrupados     =   collect($datosplanilla)
                                        ->filter(function ($datosplanilla) use ($excluirCentros) {
                                            // Acceso usando -> cuando son objetos
                                            return !in_array($datosplanilla->CentroCosto, $excluirCentros);
                                        })
                                        ->groupBy('CentroCosto');

                foreach ($datosAgrupados as $centroCosto => $empleados) {

                    $total = collect($datosplanilla)
                        ->filter(function ($datosplanilla) use($centroCosto){
                            return $datosplanilla->CentroCosto === $centroCosto; // Filtra empleados con salario mayor a 3000
                        })
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->W   
                                            );
                        }, 0);


                    if($total>0){

                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre.' ('.$centroCosto.')';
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
        }

        return [$linea, $array_cabecera];
    }


    private function gn_generar_planilla_senati($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6277%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();

        $total              =   0;

        foreach ($cuentacontable as $index => $item) {
            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='627702'){
                $cc = 'ADMINISTRATIVO';
            }

            if($cc != 'PRODUCCION'){

                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($cc) {
                        return $datosplanilla->CentroCosto === $cc; // Filtra empleados con salario mayor a 3000
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BG     
                                        );
                    }, 0);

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




                //calcular destinos




            }
            else{

                $excluirCentros     =   ['ADMINISTRATIVO'];
                $datosAgrupados     =   collect($datosplanilla)
                                        ->filter(function ($datosplanilla) use ($excluirCentros) {
                                            // Acceso usando -> cuando son objetos
                                            return !in_array($datosplanilla->CentroCosto, $excluirCentros);
                                        })
                                        ->groupBy('CentroCosto');

                foreach ($datosAgrupados as $centroCosto => $empleados) {

                    $total = collect($datosplanilla)
                        ->filter(function ($datosplanilla) use($centroCosto){
                            return $datosplanilla->CentroCosto === $centroCosto; // Filtra empleados con salario mayor a 3000
                        })
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->BG   
                                            );
                        }, 0);


                    if($total>0){

                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre.' ('.$centroCosto.')';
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
        }

        return [$linea, $array_cabecera];
    }


    private function gn_generar_planilla_salud($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
                        return $datosplanilla->CentroCosto === $cc; // Filtra empleados con salario mayor a 3000
                    })
                    ->reduce(function ($carry, $datosplanilla) {
                        return $carry + (  
                                            (float)$datosplanilla->BF     
                                        );
                    }, 0);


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




                //calcular destinos




            }
            else{

                $excluirCentros     =   ['VENTAS', 'ADMINISTRATIVO'];
                $datosAgrupados     =   collect($datosplanilla)
                                        ->filter(function ($datosplanilla) use ($excluirCentros) {
                                            // Acceso usando -> cuando son objetos
                                            return !in_array($datosplanilla->CentroCosto, $excluirCentros);
                                        })
                                        ->groupBy('CentroCosto');

                foreach ($datosAgrupados as $centroCosto => $empleados) {

                    $total = collect($datosplanilla)
                        ->filter(function ($datosplanilla) use($centroCosto){
                            return $datosplanilla->CentroCosto === $centroCosto; // Filtra empleados con salario mayor a 3000
                        })
                        ->reduce(function ($carry, $datosplanilla) {
                            return $carry + (  
                                                (float)$datosplanilla->BF   
                                            );
                        }, 0);


                    if($total>0){

                      
                        $DEBE_MN=$total;
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre.' ('.$centroCosto.')';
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
        }

        return [$linea, $array_cabecera];
    }

    private function gn_generar_planilla_sueldo($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_PLANILLA')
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
            if(trim($item->nro_cuenta)=='621112'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='621111'){
                    $cc = 'VENTAS';
                }
            }

            if($cc != 'PRODUCCION'){

                $total = collect($datosplanilla)
                    ->filter(function ($datosplanilla) use($cc) {
                        return $datosplanilla->CentroCosto === $cc; // Filtra empleados con salario mayor a 3000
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
                $datosAgrupados     =   collect($datosplanilla)
                                        ->filter(function ($datosplanilla) use ($excluirCentros) {
                                            // Acceso usando -> cuando son objetos
                                            return !in_array($datosplanilla->CentroCosto, $excluirCentros);
                                        })
                                        ->groupBy('CentroCosto');

                foreach ($datosAgrupados as $centroCosto => $empleados) {

                    $total = collect($datosplanilla)
                        ->filter(function ($datosplanilla) use($centroCosto){
                            return $datosplanilla->CentroCosto === $centroCosto; // Filtra empleados con salario mayor a 3000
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
                        $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                        $IND_TIPO_OPERACION='I';
                        $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                        $COD_CENTRO='CEN0000000000001';
                        $COD_CUENTA_CONTABLE=$item->id;
                        $TXT_CUENTA_CONTABLE=$item->nro_cuenta;
                        $TXT_GLOSA=$item->nombre.' ('.$centroCosto.')';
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
        }

        return [$linea, $array_cabecera];
    }

    public function gn_array_asiento_detalle(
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
    ){

        $array_nuevo        =   array(
            "IND_TIPO_OPERACION"        => $IND_TIPO_OPERACION,
            "COD_EMPR"                  => $COD_EMPR,
            "COD_CENTRO"                => $COD_CENTRO,
            "COD_CUENTA_CONTABLE"       => $COD_CUENTA_CONTABLE,
            "TXT_CUENTA_CONTABLE"       => $TXT_CUENTA_CONTABLE,
            "TXT_GLOSA"                 => $TXT_GLOSA,
            "CAN_DEBE_MN"               => $CAN_DEBE_MN,
            "CAN_HABER_MN"              => $CAN_HABER_MN,
            "CAN_DEBE_ME"               => $CAN_DEBE_ME,
            "CAN_HABER_ME"              => $CAN_HABER_ME,
            "NRO_LINEA"                 => $NRO_LINEA,
            "COD_CUO"                   => $COD_CUO,
            "IND_EXTORNO"               => $IND_EXTORNO,
            "TXT_TIPO_REFERENCIA"       => $TXT_TIPO_REFERENCIA,
            "TXT_REFERENCIA"            => $TXT_REFERENCIA,

            "TXT_DESTINO_DEBE"          => $TXT_DESTINO_DEBE,
            "TXT_DESTINO_HABER"         => $TXT_DESTINO_HABER,

            "COD_ESTADO"                => $COD_ESTADO,
            "COD_USUARIO_REGISTRO"      => $COD_USUARIO_REGISTRO,
            "COD_DOC_CTBLE_REF"         => $COD_DOC_CTBLE_REF,
            "COD_ORDEN_REF"             => $COD_ORDEN_REF,
        );

        return $array_nuevo;

    }


}

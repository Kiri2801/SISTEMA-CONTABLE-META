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

use App\Modelos\Trabajador;
use App\Modelos\CONPeriodo;
use App\Modelos\Periodo;
use App\Modelos\Planillavacaciones;
use App\Modelos\Remuneracion;
use App\Modelos\Planillatrabajadordetalle;



use App\Modelos\PLAplanillaH;
use App\Modelos\AjustePlame;




use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;
use Session;

use DateTime;

trait VacacionTraits
{





    private function gn_generar_vacacion_pagar($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp)
    {

        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_VACACIONES')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();
        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','411501%')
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


    private function gn_generar_vacacion_nuevo($valores_planilla_va,$noEnArray02,$periodo,$array_cabecera,$linea,$tipo_cambio_cp,$periodo_p,$empresa_id)
    {


        $asientomodelo      =   WEBAsientoModelo::where('anio','=',$periodo->COD_ANIO)
                                ->where('nombre','=','PROV_HABERES_VACACIONES')
                                ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->first();

        $cuentacontable     =   WEBCuentaContable::join('WEB.asientomodelodetalles','WEB.asientomodelodetalles.cuenta_contable_id','=','WEB.cuentacontables.id')
                                ->where('anio','=',$periodo->COD_ANIO)
                                ->where('WEB.asientomodelodetalles.empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                                ->where('WEB.asientomodelodetalles.asiento_modelo_id','=',$asientomodelo->id)
                                ->where('WEB.asientomodelodetalles.nro_cuenta','like','6215%')
                                ->where('nivel','=','6')
                                ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
                                ->orderBy('WEB.asientomodelodetalles.orden','asc')
                                ->get();


        foreach ($cuentacontable as $index => $item) {
            $cc = 'PRODUCCION';
            //VENTAS
            if(trim($item->nro_cuenta)=='621502'){
                $cc = 'ADMINISTRATIVO';
            }else{
                //ADMINISTRATIVO
                if(trim($item->nro_cuenta)=='621501'){
                    $cc = 'VENTAS';
                }
            }

            if($cc != 'PRODUCCION'){



                $filteredArray = array_filter($valores_planilla_va['listadata'], function ($itemf1) use ($cc){
                    return isset($itemf1['GrupoCentroCosto']) && $itemf1['GrupoCentroCosto'] === $cc;
                });

                // Si deseas reindexar el array
                $filteredArray = array_values($filteredArray);
                $total          =   0;
                foreach ($filteredArray as &$itemsi) {
                    // Verificar que el campo 'J' existe en el elemento antes de hacer la operación
                    $calculo        =   0;
                    //if($item['estadotrabajador_id']  == 'PRMAECEN000000000002'){
                        $muliplodias = 2.5;
                        $muliplodias=   $this->buscar_trabajadores_medio_tiempo($itemsi['dni_trab'],$muliplodias);
                        $date = new DateTime($itemsi['fechaingreso']);
                        $anio = $date->format('Y'); // Obtiene el año (2024)
                        $mes = $date->format('m'); // Obtiene el mes (10)
                        $dia = $date->format('d'); // Obtiene el día (15)
                        if($periodo_p->anio == $anio && $periodo_p->mes == $mes){
                            $ultimoDiaMes = $date->format('Y-m-t'); // Devuelve "2024-10-31"
                            // Convertir ambas fechas a objetos DateTime
                            $fechaActual = new DateTime($itemsi['fechaingreso']);
                            $fechaFinalMes = new DateTime($ultimoDiaMes);
                            // Calcular la diferencia
                            $diferencia = $fechaFinalMes->diff($fechaActual)->days;
                            $muliplodias = round(2.5/30*$diferencia, 2);
                            //dd($muliplodias);
                        }
                        //2024-10-15
                        if (isset($itemsi['remuncomputable'])) {
                            // Convertir el valor de 'J' en un número flotante
                            $sueldo = (float) $itemsi['remuncomputable'];
                            $calculo = ($sueldo / 30) * $muliplodias;
                            // Realizar la operación: dividir por 30 y multiplicar por 2.5
                            $total = $total + round($calculo,2);
                        }
                }
                

                $noEnArray02_n = array_filter($noEnArray02, function ($itemf) use ($cc){
                    return isset($itemf->GrupoCentroCosto) && $itemf->GrupoCentroCosto === $cc;
                });

                // Si deseas reindexar el array
                $noEnArray02_n = array_values($noEnArray02_n);
                //LIQUIDADOS QUE NO ESTAN EN PLANILLA


                foreach ($noEnArray02_n as $itemno) {



                    $datei  =   new DateTime($itemno->D);
                    $anioi  =   $datei->format('Y'); // Obtiene el año (2024)
                    $mesi   =   $datei->format('m'); // Obtiene el mes (10)
                    $diai   =   $datei->format('d'); // Obtiene el día (15)
                    $datee  =   new DateTime($itemno->E);
                    $anioe  =   $datee->format('Y'); // Obtiene el año (2024)
                    $mese   =   $datee->format('m'); // Obtiene el mes (10)
                    $diae   =   $datee->format('d'); // Obtiene el día (15)

                    if($periodo_p->anio != $anioi || $periodo_p->mes != $mesi){
                        $ultimoDiaMes = $datee->format('Y-m-t'); // Devuelve "2024-10-31"

                        $date = new DateTime($itemno->E);
                        $fechainicimes = $date->modify('first day of this month')->format('Y-m-d');
                        $fechaActual = new DateTime($fechainicimes);
                        $fechaFinalMes = new DateTime($itemno->E);
                        $diferencia = $fechaFinalMes->diff($fechaActual)->days;

                        $muliplodias = round(2.5/30*$diferencia, 2);

                        $mes_enterior       =   (int)$periodo_p->mes-1;
                        $fechaincioante     =   $periodo_p->anio.'-'.$mes_enterior.'-'.'01';
                        $trabajador         =   Trabajador::where('codempresa','=',$empresa_id)->where('dni','=',$itemno->C)->first();
                        $Remuneracion       =   Remuneracion::where('codempresa','=',$empresa_id)->where('trabajador_id','=',$trabajador->id)->first();
                        $urlxml             =   'http://10.1.0.205:8080/plaindumol/api/obetener-remuneracion-computable-api/'.$trabajador->id.'/'.$Remuneracion->importe.'/'.$itemno->D.'/'.$fechaincioante.'/'.$empresa_id;
                        $remuncomputable    =   $this->buscar_planilla_curl($urlxml);




                        if (isset($remuncomputable['remuncomputable'])) {
                            $asignacionfamiliar = Planillatrabajadordetalle::where('trabajador_id','=',$trabajador->id)->where('codigortps','=','201')->orderBy('ctrl_user_ins','desc')->first();
                            $sueldo = (float) $remuncomputable['remuncomputable'];
                            if(count($asignacionfamiliar)>0){
                                $sueldo    = $sueldo + $asignacionfamiliar->rubmonto;
                            }
                            $calculo = ($sueldo / 30) * $muliplodias;
                            // Realizar la operación: dividir por 30 y multiplicar por 2.5
                            $total = $total + round($calculo,2);
                        }
                    }
                }



               // dd($total);




                if($total>0){

                    $DEBE_MN=$total;
                    $DEBE_ME=$total/$tipo_cambio_cp->CAN_VENTA;

                    $IND_TIPO_OPERACION='I';
                    $COD_EMPR=Session::get('empresas_meta')->COD_EMPR;
                    $COD_CENTRO='CEN0000000000001';
                    //dd($item);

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


                 //dd($valores_planilla_va);
                $filteredArray = array_filter($valores_planilla_va['listadata'], function ($itemf1) {
                    return isset($itemf1['GrupoCentroCosto']) && !in_array($itemf1['GrupoCentroCosto'], ['VENTAS', 'ADMINISTRATIVO']);
                });

                // Si deseas reindexar el array
                $filteredArray = array_values($filteredArray);
                $total          =   0;
                foreach ($filteredArray as &$itemsi) {
                    // Verificar que el campo 'J' existe en el elemento antes de hacer la operación
                    $calculo        =   0;
                    //if($itemsi['estadotrabajador_id']  == 'PRMAECEN000000000002'){
                        $muliplodias = 2.5;
                        $muliplodias=   $this->buscar_trabajadores_medio_tiempo($itemsi['dni_trab'],$muliplodias);
                        $date = new DateTime($itemsi['fechaingreso']);
                        $anio = $date->format('Y'); // Obtiene el año (2024)
                        $mes = $date->format('m'); // Obtiene el mes (10)
                        $dia = $date->format('d'); // Obtiene el día (15)
                        if($periodo_p->anio == $anio && $periodo_p->mes == $mes){
                            $ultimoDiaMes = $date->format('Y-m-t'); // Devuelve "2024-10-31"
                            // Convertir ambas fechas a objetos DateTime
                            $fechaActual = new DateTime($itemsi['fechaingreso']);
                            $fechaFinalMes = new DateTime($ultimoDiaMes);
                            // Calcular la diferencia
                            $diferencia = $fechaFinalMes->diff($fechaActual)->days;
                            $muliplodias = round(2.5/30*$diferencia, 2);
                            //dd($muliplodias);
                        }
                        //2024-10-15
                        if (isset($itemsi['remuncomputable'])) {
                            // Convertir el valor de 'J' en un número flotante
                            $sueldo = (float) $itemsi['remuncomputable'];
                            $calculo = ($sueldo / 30) * $muliplodias;
                            // Realizar la operación: dividir por 30 y multiplicar por 2.5
                            $total = $total + round($calculo,2);
                        }
                }

                $noEnArray02_n = array_filter($noEnArray02, function ($itemf) use ($cc){
                    return isset($itemf->GrupoCentroCosto) && !in_array($itemf->GrupoCentroCosto, ['VENTAS', 'ADMINISTRATIVO']);
                });
                // Si deseas reindexar el array
                $noEnArray02_n = array_values($noEnArray02_n);
                //LIQUIDADOS QUE NO ESTAN EN PLANILLA
                foreach ($noEnArray02_n as $itemno) {
                    $datei  =   new DateTime($itemno->D);
                    $anioi  =   $datei->format('Y'); // Obtiene el año (2024)
                    $mesi   =   $datei->format('m'); // Obtiene el mes (10)
                    $diai   =   $datei->format('d'); // Obtiene el día (15)
                    $datee  =   new DateTime($itemno->E);
                    $anioe  =   $datee->format('Y'); // Obtiene el año (2024)
                    $mese   =   $datee->format('m'); // Obtiene el mes (10)
                    $diae   =   $datee->format('d'); // Obtiene el día (15)

                    if($periodo_p->anio != $anioi || $periodo_p->mes != $mesi){
                        $ultimoDiaMes = $datee->format('Y-m-t'); // Devuelve "2024-10-31"

                        $date = new DateTime($itemno->E);
                        $fechainicimes = $date->modify('first day of this month')->format('Y-m-d');
                        $fechaActual = new DateTime($fechainicimes);
                        $fechaFinalMes = new DateTime($itemno->E);
                        $diferencia = $fechaFinalMes->diff($fechaActual)->days;

                        $muliplodias = round(2.5/30*$diferencia, 2);

                        $mes_enterior       =   (int)$periodo_p->mes-1;
                        $fechaincioante     =   $periodo_p->anio.'-'.$mes_enterior.'-'.'01';
                        $trabajador         =   Trabajador::where('codempresa','=',$empresa_id)->where('dni','=',$itemno->C)->first();
                        $Remuneracion       =   Remuneracion::where('codempresa','=',$empresa_id)->where('trabajador_id','=',$trabajador->id)->first();
                        $urlxml             =   'http://10.1.0.205:8080/plaindumol/api/obetener-remuneracion-computable-api/'.$trabajador->id.'/'.$Remuneracion->importe.'/'.$itemno->D.'/'.$fechaincioante.'/'.$empresa_id;
                        $remuncomputable    =   $this->buscar_planilla_curl($urlxml);

                        if (isset($remuncomputable['remuncomputable'])) {
                            $asignacionfamiliar = Planillatrabajadordetalle::where('trabajador_id','=',$trabajador->id)->where('codigortps','=','201')->orderBy('ctrl_user_ins','desc')->first();
                            $sueldo = (float) $remuncomputable['remuncomputable'];
                            if(count($asignacionfamiliar)>0){
                                $sueldo    = $sueldo + $asignacionfamiliar->rubmonto;
                            }
                            $calculo = ($sueldo / 30) * $muliplodias;
                            // Realizar la operación: dividir por 30 y multiplicar por 2.5
                            $total = $total + round($calculo,2);
                        }
                    }
                }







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

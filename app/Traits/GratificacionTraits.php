<?php

namespace App\Traits;

use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\TESOperacionCaja;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBCuentaContable;
use App\Modelos\Verificacion;

use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\Periodo;
use App\Modelos\PlanillaCts;
use App\Modelos\PlanillaCtsDetalle;
use App\Modelos\Planillagratificaciones;
use App\Modelos\Planillagratificacionesdetalle;


use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;
use Session;

trait GratificacionTraits
{



    private function gn_generar_gratificacion_nuevo_verificacion($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp,$planillaGratificacion,$periodoactual,$datosplanillali,$periodo_p,$empresa_id,$idperiodo)
    {

        $anio               =   $periodoactual->COD_ANIO;
        $dnis               =   array_column($datosplanilla, 'C');
        $lgratificaciones   =   DB::connection('sqlsrv_p')->table('planillagratificacionesdetalles')
                                ->join('trabajadores', 'trabajadores.id', '=', 'planillagratificacionesdetalles.trabajador_id')
                                ->join('cargos', 'cargos.id', '=', 'trabajadores.cargo_id')
                                ->join('centrocostos', 'centrocostos.id', '=', 'cargos.centrocostos_id')
                                ->where('planillagratificacionesdetalles.activo','=', 1)
                                //->where('centrocostos.descripcion','=', $cc)
                                ->whereIn('trabajadores.dni', $dnis) 
                                ->where('planillagratificacionesdetalles.planillagratificacion_id', '=', $planillaGratificacion->id)
                                ->select('planillagratificacionesdetalles.netototal','planillagratificacionesdetalles.total','planillagratificacionesdetalles.importe','planillagratificacionesdetalles.dni')
                                ->get()
                                ->toArray();

        $swcts              =   0;

        $swvaloscts         =   0;
        // if($empresa_id == 'PRMAECEN000000000004' && $periodoactual->COD_ANIO.$periodoactual->COD_MES == '20254'){
        //     $periodo_p          =   Periodo::where('anio','=',$anio)->where('mes','=',$periodoactual->COD_MES+1)->where('codempresa','=',$empresa_id)->first();
        //     $planillacts        =   PlanillaCts::where('periodo_id','=',$periodo_p->id)->where('activo','=',1)->first();        
        //     $swcts              =   1;
        //     $swvaloscts         =   1;
        // }
        // if($empresa_id == 'PRMAECEN000000000004' && $periodoactual->COD_ANIO.$periodoactual->COD_MES == '20255'){
        //     $swvaloscts         =   1;
        // }

        if(($periodoactual->COD_MES == 5 || $periodoactual->COD_MES == 11) && $swvaloscts==0){
            $periodo_p          =   Periodo::where('anio','=',$anio)->where('mes','=',$periodoactual->COD_MES)->where('codempresa','=',$empresa_id)->first();
            $planillacts        =   PlanillaCts::where('periodo_id','=',$periodo_p->id)->where('activo','=',1)->first();        
            $swcts              =   1;
        }



        $swmesgrati             =   0;

        //ESTO HACE QUE ESTEMOS EN EL MISMO AÑO QUE SELECCIONAMOS
        if($periodo->COD_ANIO == $anio){
            if(($periodoactual->COD_MES == 7 || $periodoactual->COD_MES == 12)){
                $periodo_p          =   Periodo::where('anio','=',$anio)->where('mes','=',$periodoactual->COD_MES)->where('codempresa','=',$empresa_id)->first();

                $planillagra        =   Planillagratificaciones::where('periodo_id', $periodo_p->id)
                                        ->where('activo', 1)
                                        ->first();
                $swmesgrati         =   1;


            }
        }

        //CUANDO HAY GRATIFICACION 
        if($swmesgrati==1){

            $listagratificacion     =   DB::connection('sqlsrv_p')
                                        ->table('planillagratificaciones as pg')
                                        ->select(
                                            'pgd.*',
                                            'c.distribucion',
                                            'c.grupo_centro_costo',
                                            DB::raw("CASE 
                                                        WHEN ISNULL(c.Sede,'') = 'ADMIN' THEN c.Sede
                                                        ELSE locales.nombre
                                                    END AS Sede"),
                                            't.apellidopaterno as appat',
                                            't.apellidomaterno as apmat',
                                            't.dni',
                                            't.nombres as nomt'
                                        )
                                        ->join('planillagratificacionesdetalles as pgd', 'pg.id', '=', 'pgd.planillagratificacion_id')
                                        ->join('trabajadores as t', 't.id', '=', 'pgd.trabajador_id')
                                        ->join('cargos as c', 'c.id', '=', 't.cargo_id')
                                        ->join('locales','locales.id ','=','t.local_id')
                                        ->where('pg.anio', $periodoactual->COD_ANIO)
                                        ->where('pg.codempresa', $empresa_id)
                                        ->where('pg.activo', 1)
                                        ->where('pgd.activo', 1)
                                        ->where('pgd.indpendiente', 0)
                                        ->get();

            foreach ($listagratificacion as $indexpla => $itempla) {

                $referenciaasoc                     =   new Verificacion;
                $referenciaasoc->COD_PERIODO        =   $periodo->COD_PERIODO;
                $referenciaasoc->TXT_PERIODO        =   $periodo->COD_ANIO.$periodo->COD_MES;
                $referenciaasoc->ESTADO             =   'ACTIVO';
                $referenciaasoc->COD_TRABAJADOR    =   $itempla->dni;
                $referenciaasoc->TXT_TRABAJADOR     =   $itempla->appat.' '.$itempla->apmat.' '.$itempla->nomt;
                $referenciaasoc->GRATIFICACION      =   -abs($itempla->importe);
                $referenciaasoc->BONIFICACION       =   -abs($itempla->bonoextra);
                $referenciaasoc->TOTALGRATIFICACION =   (-abs($itempla->importe) + -abs($itempla->bonoextra));
                $referenciaasoc->CTS                =   0;
                $referenciaasoc->CENTROCOSTO        =   $itempla->distribucion;
                $referenciaasoc->NOTA               =   'PAGOGRATI';
                $referenciaasoc->SEDE               =   $itempla->Sede;
                $referenciaasoc->TXT_ANIO           =   $anio;
                $referenciaasoc->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;
                $referenciaasoc->GRUPOCOSTO         =   $itempla->grupo_centro_costo;
                $referenciaasoc->save();

            }


            $ajustegrati      =     DB::table('VERIFICACION')
                                    ->select('COD_TRABAJADOR', 'TXT_TRABAJADOR', DB::raw('SUM(GRATIFICACION) as GRATIFICACION'), DB::raw('SUM(BONIFICACION) as BONIFICACION'))
                                    ->where('TXT_ANIO', $periodoactual->COD_ANIO)
                                    ->where('TXT_PERIODO', '<=', $periodoactual->COD_ANIO.$periodoactual->COD_MES)
                                    ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                                    ->groupBy('COD_TRABAJADOR', 'TXT_TRABAJADOR')
                                     ->havingRaw('SUM(GRATIFICACION) <> 0 OR SUM(BONIFICACION) <> 0')
                                    ->get();

            //dd($ajustegrati);
            foreach ($ajustegrati as $indexpla => $itempla) {

                $trabajadorlist                      =  DB::table('VERIFICACION')
                                                        ->where('COD_TRABAJADOR', $itempla->COD_TRABAJADOR)
                                                        ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                                                        ->orderBy('TXT_PERIODO', 'DESC')
                                                        ->first();

                $referenciaasoca = new Verificacion;
                $referenciaasoca->COD_PERIODO        =   $periodoactual->COD_PERIODO;
                $referenciaasoca->TXT_PERIODO        =   $periodoactual->COD_ANIO.$periodoactual->COD_MES;
                $referenciaasoca->ESTADO             =   'ACTIVO';
                $referenciaasoca->COD_TRABAJADOR     =   $itempla->COD_TRABAJADOR;
                $referenciaasoca->TXT_TRABAJADOR     =   $itempla->TXT_TRABAJADOR;
                $referenciaasoca->GRATIFICACION      =   $itempla->GRATIFICACION*-1;
                $referenciaasoca->BONIFICACION       =   $itempla->BONIFICACION*-1;
                $referenciaasoca->TOTALGRATIFICACION =   ($itempla->GRATIFICACION*-1 + $itempla->BONIFICACION*-1);
                $referenciaasoca->CTS                =   0;
                $referenciaasoca->CENTROCOSTO        =   $trabajadorlist->CENTROCOSTO;
                $referenciaasoca->NOTA               =   'AJUSTEGRATI';
                $referenciaasoca->SEDE               =   $trabajadorlist->SEDE;
                $referenciaasoca->TXT_ANIO           =   $trabajadorlist->TXT_ANIO;
                $referenciaasoca->GRUPOCOSTO         =   $trabajadorlist->GRUPOCOSTO;
                $referenciaasoca->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;
                $referenciaasoca->save();


            }

        }


        //CTS Y AJUSTE
        foreach ($datosplanilla as $indexpla => $itempla) {
            $dni        =   $itempla['C'];
            //CTS Y AJUSTE CTS
            if($swcts==1){

                $pagodetalle                            =   PlanillaCtsDetalle::where('planillacts_id','=',$planillacts->id)->where('indpendiente','=',0)->where('dni','=',$itempla['C'])->first();

                if(count($pagodetalle)>0){


                    $referenciaasoc                     =   new Verificacion;
                    $referenciaasoc->COD_PERIODO        =   $periodo->COD_PERIODO;
                    $referenciaasoc->TXT_PERIODO        =   $periodo->COD_ANIO.$periodo->COD_MES;
                    $referenciaasoc->ESTADO             =   'ACTIVO';
                    $referenciaasoc->COD_TRABAJADOR     =   $itempla['C'];
                    $referenciaasoc->TXT_TRABAJADOR     =   $itempla['B'];
                    $referenciaasoc->GRATIFICACION      =   0;
                    $referenciaasoc->BONIFICACION       =   0;
                    $referenciaasoc->TOTALGRATIFICACION =   0;
                    $referenciaasoc->CTS                =   -abs($pagodetalle->netototal);
                    $referenciaasoc->CENTROCOSTO        =   $itempla['CentroCosto'];
                    $referenciaasoc->NOTA               =   'PAGOCTS';
                    $referenciaasoc->SEDE               =   $itempla['Sede'];
                    $referenciaasoc->TXT_ANIO           =   $anio;
                    $referenciaasoc->GRUPOCOSTO         =   $itempla['GrupoCentroCosto'];
                    $referenciaasoc->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;

                    $referenciaasoc->save();

                    $sumaCTSa                           =    Verificacion::where('COD_TRABAJADOR', $dni)
                                                             ->where('TXT_ANIO', $anio)
                                                             ->where('TXT_PERIODO','<=',$periodo->COD_ANIO.$periodo->COD_MES)
                                                             ->sum('CTS');

                    if($sumaCTSa > 0 || $sumaCTSa < 0){ 
                        $referenciaasoca = new Verificacion;
                        $referenciaasoca->COD_PERIODO        =   $periodo->COD_PERIODO;
                        $referenciaasoca->TXT_PERIODO        =   $periodo->COD_ANIO.$periodo->COD_MES;
                        $referenciaasoca->ESTADO             =   'ACTIVO';
                        $referenciaasoca->COD_TRABAJADOR     =   $itempla['C'];
                        $referenciaasoca->TXT_TRABAJADOR     =   $itempla['B'];
                        $referenciaasoca->GRATIFICACION      =   0;
                        $referenciaasoca->BONIFICACION       =   0;
                        $referenciaasoca->TOTALGRATIFICACION =   0;
                        $referenciaasoca->CTS                =   $sumaCTSa*-1;
                        $referenciaasoca->CENTROCOSTO        =   $itempla['CentroCosto'];
                        $referenciaasoca->NOTA               =   'AJUSTECTS';
                        $referenciaasoca->SEDE               =   $itempla['Sede'];
                        $referenciaasoca->TXT_ANIO           =   $anio;
                        $referenciaasoca->GRUPOCOSTO         =   $itempla['GrupoCentroCosto'];
                        $referenciaasoca->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;
                        $referenciaasoca->save();
                    }          
                }
            }
        }




        //CUANDO HAY CTS Y HAY QUE AJUSTAR LOS QUE QUEDAN
        if($swcts==1){


            $empresa_real_id = Session::get('empresas_meta')->COD_EMPR;
            $ajustects      =       DB::table('VERIFICACION')
                                    ->select('COD_TRABAJADOR', 'TXT_TRABAJADOR', DB::raw('SUM(CTS) as CTS'))
                                    ->where('TXT_ANIO', $periodoactual->COD_ANIO)
                                    ->where('TXT_PERIODO', '<=', $periodoactual->COD_ANIO.$periodoactual->COD_MES)
                                    ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                                    ->whereNotIn('COD_TRABAJADOR', function($query) use($periodoactual,$empresa_real_id) {
                                        $query->select('COD_TRABAJADOR')
                                              ->from('VERIFICACION')
                                              ->where('TXT_PERIODO', $periodoactual->COD_ANIO.$periodoactual->COD_MES)
                                              ->where('EMPRESA_ID', $empresa_real_id)
                                              ->where('NOTA', 'like', '%AJUSTECTS%');
                                    })
                                    ->whereNotIn('COD_TRABAJADOR', function($query) use($periodoactual,$empresa_real_id) {
                                        $query->select('COD_TRABAJADOR')
                                              ->from('VERIFICACION')
                                              ->where('NOTA', 'like', '%LBS%')
                                              ->where('EMPRESA_ID', $empresa_real_id)
                                              ->where('TXT_PERIODO', '<=', $periodoactual->COD_ANIO.$periodoactual->COD_MES);
                                    })
                                    ->groupBy('COD_TRABAJADOR', 'TXT_TRABAJADOR')
                                    ->havingRaw('SUM(CTS) > 0')
                                    ->get();


            foreach ($ajustects as $indexpla => $itempla) {

                $trabajadorlist                      =  DB::table('VERIFICACION')
                                                        ->where('COD_TRABAJADOR', $itempla->COD_TRABAJADOR)
                                                        ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                                                        ->orderBy('TXT_PERIODO', 'DESC')
                                                        ->first();

                $referenciaasoca = new Verificacion;
                $referenciaasoca->COD_PERIODO        =   $periodoactual->COD_PERIODO;
                $referenciaasoca->TXT_PERIODO        =   $periodoactual->COD_ANIO.$periodoactual->COD_MES;
                $referenciaasoca->ESTADO             =   'ACTIVO';
                $referenciaasoca->COD_TRABAJADOR     =   $itempla->COD_TRABAJADOR;
                $referenciaasoca->TXT_TRABAJADOR     =   $itempla->TXT_TRABAJADOR;
                $referenciaasoca->GRATIFICACION      =   0;
                $referenciaasoca->BONIFICACION       =   0;
                $referenciaasoca->TOTALGRATIFICACION =   0;
                $referenciaasoca->CTS                =   $itempla->CTS*-1;
                $referenciaasoca->CENTROCOSTO        =   $trabajadorlist->CENTROCOSTO;
                $referenciaasoca->NOTA               =   'AJUSTECTS';
                $referenciaasoca->SEDE               =   $trabajadorlist->SEDE;
                $referenciaasoca->TXT_ANIO           =   $trabajadorlist->TXT_ANIO;
                $referenciaasoca->GRUPOCOSTO         =   $trabajadorlist->GRUPOCOSTO;
                $referenciaasoca->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;
                $referenciaasoca->save();


            }

        }




        foreach ($datosplanilla as &$persona) {
            $encontrado = false; // Bandera para comprobar coincidencias
            foreach ($lgratificaciones as $valorNeto) {
                if ($persona["C"] === $valorNeto->dni) {
                    $persona["netototal"] = $valorNeto->importe; // Guardamos el valor
                    $encontrado = true; // Coincidencia encontrada
                    if($empresa_id == 'PRMAECEN000000000003' && $periodoactual->COD_ANIO.$periodoactual->COD_MES <= '20255'){
                        $persona["netototal"] = $valorNeto->netototal; // Guardamos el valor
                    }
                    break; // Salimos del bucle
                }
            }
            if (!$encontrado) {
                $persona["netototal"] = 0; // Si no se encontró coincidencia
            }
        }

        //DEVENGUE Y DEVENGUE AJUSTE
        foreach ($datosplanilla as $indexpla => $itempla) {


            if ((int)($periodoactual->COD_ANIO . $periodoactual->COD_MES) <= 20255) {

                $rm         =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']
                                +($itempla['AN']/6);

            }else{

                $rm         =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];

            }

            if($empresa_id == 'PRMAECEN000000000003'){
                $rm         =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];

            }

            $gratidet   =   ((float)$itempla['K'] + (float)$itempla['N'] + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S']
                                + (float)$itempla['T'] + (float)$itempla['U']);
            if ((int)($periodoactual->COD_ANIO . $periodoactual->COD_MES) <= 20255) {
                $gratidet    =   ((float)$itempla['K'] + (float)$itempla['N'] + (float)$itempla['P'] + (float)$itempla['S']
                                    + (float)$itempla['U'] + (float)$itempla['V']);
            }

            $totalgrat  =   ((float)$rm/180) * ($gratidet);


            $totalboni  =   $totalgrat*0.09;

            $rmcts      =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                            +$itempla['AJ']+$itempla['AK']+$itempla['AL']
                            +($itempla['AN']/6);

            $ctssuma    =   ((float)$itempla['K'] + (float)$itempla['N'] + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S']
                                + (float)$itempla['T'] + (float)$itempla['U']);


            if ((int)($periodoactual->COD_ANIO . $periodoactual->COD_MES) <= 20255) {

                $ctssuma    =   ((float)$itempla['K'] + (float)$itempla['N'] + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S']
                                    + (float)$itempla['U'] + (float)$itempla['V']);

            }



            if ((int)($periodoactual->COD_ANIO . $periodoactual->COD_MES) <= 20255) {
                $totalcts   =   (((float)$rmcts + round((float)$itempla['netototal'],2)/6)/360)*($ctssuma);
            }else{
                $totalcts   =   (((float)$rm + round((float)$itempla['netototal'],2)/6)/360)*($ctssuma);
            }
            //dd($itempla['netototal']);
            if($empresa_id == 'PRMAECEN000000000003'){
                $totalcts   =   (((float)$rm + round((float)$itempla['netototal'],2)/6)/360)*($ctssuma);
            }
            //dd($ctssuma);


            if($periodo->COD_ANIO != $anio){
                $totalgrat = 0;
                $totalboni = 0;
            }
            $dni        =   $itempla['C'];


            $referenciaasoc = new Verificacion;
            $referenciaasoc->COD_PERIODO        =   $periodo->COD_PERIODO;
            $referenciaasoc->TXT_PERIODO        =   $periodo->COD_ANIO.$periodo->COD_MES;
            $referenciaasoc->ESTADO             =   'ACTIVO';
            $referenciaasoc->COD_TRABAJADOR     =   $itempla['C'];
            $referenciaasoc->TXT_TRABAJADOR     =   $itempla['B'];
            $referenciaasoc->GRATIFICACION      =   $totalgrat;
            $referenciaasoc->BONIFICACION       =   $totalboni;
            $referenciaasoc->TOTALGRATIFICACION =   $totalgrat + $totalboni;
            $referenciaasoc->CTS                =   $totalcts;
            $referenciaasoc->CENTROCOSTO        =   $itempla['CentroCosto'];
            $referenciaasoc->NOTA               =   'DEVENGUE';
            $referenciaasoc->SEDE               =   $itempla['Sede'];
            $referenciaasoc->TXT_ANIO           =   $anio;
            $referenciaasoc->GRUPOCOSTO         =   $itempla['GrupoCentroCosto'];
            $referenciaasoc->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;
            $referenciaasoc->save();


            $fechaingreso                       =   $itempla['fechaingreso'];
            //SI ES DICIMEBRE DEL AÑO PASADO ACTUAL
            if($periodo->COD_ANIO != $periodoactual->COD_ANIO){
                if($periodo->COD_MES == 12){
                    // Extraer mes y día de la fecha dada
                    list($ano, $mes, $dia) = explode('-', $fechaingreso);
                    if ($ano == $periodo->COD_ANIO && ($mes > 12 || ($mes == 12 && $dia > 1))) {

                        $referenciaasoc = new Verificacion;
                        $referenciaasoc->COD_PERIODO        =   $periodo->COD_PERIODO;
                        $referenciaasoc->TXT_PERIODO        =   $periodo->COD_ANIO.$periodo->COD_MES;
                        $referenciaasoc->ESTADO             =   'ACTIVO';
                        $referenciaasoc->COD_TRABAJADOR     =   $itempla['C'];
                        $referenciaasoc->TXT_TRABAJADOR     =   $itempla['B'];
                        $referenciaasoc->GRATIFICACION      =   $totalgrat;
                        $referenciaasoc->BONIFICACION       =   $totalboni;
                        $referenciaasoc->TOTALGRATIFICACION =   ($totalgrat + $totalboni);
                        $referenciaasoc->CTS                =   $totalcts*-1;
                        $referenciaasoc->CENTROCOSTO        =   $itempla['CentroCosto'];
                        $referenciaasoc->NOTA               =   'DEVENGUE-AJUSTE';
                        $referenciaasoc->SEDE               =   $itempla['Sede'];
                        $referenciaasoc->TXT_ANIO           =   $anio;
                        $referenciaasoc->GRUPOCOSTO         =   $itempla['GrupoCentroCosto'];
                        $referenciaasoc->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;

                        $referenciaasoc->save();
                    } 
                }
            }
        }

        //LBS
        foreach ($datosplanillali as $indexpla => $itempla) {
            $totalcts   =   (float)$itempla->AI;
            $totalgrat  =   (float)$itempla->AJ;
            $totalboni  =   (float)$itempla->AK;
            $dni        =   $itempla->C;

            // DB::table('VERIFICACION')
            //     ->where('COD_PERIODO', $idperiodo)
            //     ->where('COD_TRABAJADOR', $itempla->C)
            //     ->where('NOTA', 'DEVENGUE')
            //     ->delete();

            // DB::table('VERIFICACION')
            //     ->where('COD_PERIODO', $idperiodo)
            //     ->where('COD_TRABAJADOR', $itempla->C)
            //     ->where('NOTA', 'DEVENGUE-AJUSTE')
            //     ->delete();

            DB::table('VERIFICACION')
                ->where('COD_PERIODO', $idperiodo)
                ->where('COD_TRABAJADOR', $itempla->C)
                ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                ->where('NOTA', 'PAGOCTS')
                ->delete();

            if($totalcts>0){
                $referenciaasoc = new Verificacion;
                $referenciaasoc->COD_PERIODO        =   $periodo->COD_PERIODO;
                $referenciaasoc->TXT_PERIODO        =   $periodo->COD_ANIO.$periodo->COD_MES;
                $referenciaasoc->ESTADO             =   'BAJA';
                $referenciaasoc->COD_TRABAJADOR     =   $itempla->C;
                $referenciaasoc->TXT_TRABAJADOR     =   $itempla->B;
                $referenciaasoc->GRATIFICACION      =   -abs($totalgrat);
                $referenciaasoc->BONIFICACION       =   -abs($totalboni);
                $referenciaasoc->TOTALGRATIFICACION =   (-abs($totalgrat) + -abs($totalboni));
                $referenciaasoc->CTS                =   -abs($totalcts);
                $referenciaasoc->CENTROCOSTO        =   $itempla->CentroCosto;
                $referenciaasoc->NOTA               =   'LBS';
                $referenciaasoc->SEDE               =   $itempla->Sede;
                $referenciaasoc->TXT_ANIO           =   $anio;
                $referenciaasoc->GRUPOCOSTO         =   $itempla->GrupoCentroCosto;
                $referenciaasoc->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;
                $referenciaasoc->save();
            }


            $sumaCTS = Verificacion::where('COD_TRABAJADOR', $dni)
                                 ->where('TXT_ANIO', $anio)
                                 ->where('TXT_PERIODO','<=',$periodo->COD_ANIO.$periodo->COD_MES)
                                 ->sum('CTS');

            $sumaGRA = Verificacion::where('COD_TRABAJADOR', $dni)
                                 ->where('TXT_ANIO', $anio)
                                 ->where('TXT_PERIODO','<=',$periodo->COD_ANIO.$periodo->COD_MES)
                                 ->sum('GRATIFICACION');

            $sumaBON = Verificacion::where('COD_TRABAJADOR', $dni)
                                 ->where('TXT_ANIO', $anio)
                                 ->where('TXT_PERIODO','<=',$periodo->COD_ANIO.$periodo->COD_MES)
                                 ->sum('BONIFICACION');

            //QUE LA BAJA NO SEA DEL MISMO PERIODO
            $fecha_ingreso  = $itempla->D;
            $anioC = $periodo->COD_ANIO;
            $mesC = $periodo->COD_MES;
            list($fAnio, $fMes, $fDia) = explode('-', $fecha_ingreso);
            $fMes = (int)$fMes;
            if ($fAnio.$fMes != $anioC.$mesC) {
                //suma de la cts que sea mayor o menor para hacer el ajuste
                if($sumaCTS > 0 || $sumaCTS < 0){

                    $referenciaasoca = new Verificacion;
                    $referenciaasoca->COD_PERIODO        =   $periodo->COD_PERIODO;
                    $referenciaasoca->TXT_PERIODO        =   $periodo->COD_ANIO.$periodo->COD_MES;
                    $referenciaasoca->ESTADO             =   'BAJA';
                    $referenciaasoca->COD_TRABAJADOR     =   $itempla->C;
                    $referenciaasoca->TXT_TRABAJADOR     =   $itempla->B;
                    $referenciaasoca->GRATIFICACION      =   $sumaGRA*-1;
                    $referenciaasoca->BONIFICACION       =   $sumaBON*-1;
                    $referenciaasoca->TOTALGRATIFICACION =   ($sumaGRA*-1 + $sumaBON*-1);
                    $referenciaasoca->CTS                =   $sumaCTS*-1;
                    $referenciaasoca->CENTROCOSTO        =   $itempla->CentroCosto;
                    $referenciaasoca->NOTA               =   'AJUSTE'.$periodo->COD_MES;
                    $referenciaasoca->SEDE               =   $itempla->Sede;
                    $referenciaasoca->TXT_ANIO           =   $anio;
                    $referenciaasoca->GRUPOCOSTO         =   $itempla->GrupoCentroCosto;
                    $referenciaasoca->EMPRESA_ID         =   Session::get('empresas_meta')->COD_EMPR;
                    $referenciaasoca->save();

                }
            }
        }











        return [$linea, $array_cabecera];
    }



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

                // $total = collect($datosplanilla)
                //     ->filter(function ($datosplanilla) use($cc) {
                //         return $datosplanilla['GrupoCentroCosto'] === $cc; // Filtra empleados con salario mayor a 3000
                //     })
                //     ->reduce(function ($carry, $datosplanilla) {
                //         return $carry + (  
                //                             ((   ( (float)$datosplanilla['AA'] +(float)$datosplanilla['AB'] + (float)$datosplanilla['AC'] + (float)$datosplanilla['AD'] + (float)$datosplanilla['AE'] + (float)$datosplanilla['AF'] + (float)$datosplanilla['AG'] + 
                //                                     (float)$datosplanilla['AH'] +(float)$datosplanilla['AI'] + (float)$datosplanilla['AJ'] + (float)$datosplanilla['AK'] + (float)$datosplanilla['AL'] + (float)$datosplanilla['AM'] + (float)$datosplanilla['AN']+ (float)$datosplanilla['AO'] )   /180) 
                //                                 * ( (float)$datosplanilla['N'] + (float)$datosplanilla['K'] + (float)$datosplanilla['P'] + (float)$datosplanilla['S']
                //                                 + (float)$datosplanilla['U'] + (float)$datosplanilla['V']))*0.09
                //                         );
                //     }, 0);

                $total = 0.00;
                foreach ($datosplanilla as $indexpla => $itempla) {
                    $rm    =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];
                    if($itempla['GrupoCentroCosto'] == $cc){
                        $total  =   $total  + ((float)$rm/180) * ( (float)$itempla['K'] + (float)$itempla['N'] +  + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S'] 
                                            + (float)$itempla['U'] + (float)$itempla['T']);

                    }
                }

                $total = $total * 0.09;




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


                // $excluirCentros     =   ['VENTAS', 'ADMINISTRATIVO'];

                // //dd($datosplanilla);
                // $total = collect($datosplanilla)
                //     ->filter(function ($datosplanilla) use($excluirCentros) {
                //         return !in_array($datosplanilla['GrupoCentroCosto'], $excluirCentros);
                //     })
                //     ->reduce(function ($carry, $datosplanilla) {
                //         return $carry + (  
                //                             (( ( (float)$datosplanilla['AA'] +(float)$datosplanilla['AB'] + (float)$datosplanilla['AC'] + (float)$datosplanilla['AD'] + (float)$datosplanilla['AE'] + (float)$datosplanilla['AF'] + (float)$datosplanilla['AG'] + 
                //                                     (float)$datosplanilla['AH'] +(float)$datosplanilla['AI'] + (float)$datosplanilla['AJ'] + (float)$datosplanilla['AK'] + (float)$datosplanilla['AL'] + (float)$datosplanilla['AM'] + (float)$datosplanilla['AN']+ (float)$datosplanilla['AO'] ) /180) * ( (float)$datosplanilla['N'] + (float)$datosplanilla['K'] + (float)$datosplanilla['P'] + (float)$datosplanilla['S']
                //                             + (float)$datosplanilla['U'] + (float)$datosplanilla['V']))*0.09
                //                         );
                //     }, 0);

                $excluirCentros     =   ['VENTAS', 'ADMINISTRATIVO'];
                $total = 0.00;
                foreach ($datosplanilla as $indexpla => $itempla) {
                    if (!in_array($itempla['GrupoCentroCosto'], $excluirCentros)) {

                        $rm     =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];
                        $total  =   $total  + ((float)$rm/180) * ( (float)$itempla['K'] + (float)$itempla['N'] +  + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S'] 
                                            + (float)$itempla['U'] + (float)$itempla['T']);
                    }
                }
                $total = $total*0.09;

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



        // $rm = 0;
        // foreach ($datosplanilla as $indexpla => $itempla) {
        //     $rm    =   $rm + ( (float)$itempla['K'] + (float)$itempla['N'] +  + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S'] 
        //                                     + (float)$itempla['U'] + (float)$itempla['T']);

        // }
        // dd($rm);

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
                    if($itempla['GrupoCentroCosto'] == $cc){
                        $total  =   $total  + ((float)$rm/180) * ( (float)$itempla['K'] + (float)$itempla['N'] +  + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S'] 
                                            + (float)$itempla['U'] + (float)$itempla['T']);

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

                
            }else{


                $excluirCentros     =   ['VENTAS', 'ADMINISTRATIVO'];
                $total = 0.00;
                foreach ($datosplanilla as $indexpla => $itempla) {
                    if (!in_array($itempla['GrupoCentroCosto'], $excluirCentros)) {

                        $rm     =    $itempla['AA']+$itempla['AB']+$itempla['AC']+$itempla['AD']+$itempla['AE']+$itempla['AF']+$itempla['AG']+$itempla['AH']+$itempla['AI']
                                +$itempla['AJ']+$itempla['AK']+$itempla['AL']+$itempla['AM']+$itempla['AN']+$itempla['AO'];
                        $total  =   $total  + ((float)$rm/180) * ( (float)$itempla['K'] + (float)$itempla['N'] +  + (float)$itempla['P'] + (float)$itempla['Q'] + (float)$itempla['S'] 
                                            + (float)$itempla['U'] + (float)$itempla['T']);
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



            //CENTRO DE COSTOS
            $centrocostoreal = $item['CentroCostoPla'];
            if($periodo['codigo'] == '2025-01' || $periodo['codigo'] == '2025-02'|| $periodo['codigo'] == '2025-03'|| $periodo['codigo'] == '2025-04'){
                $centrocostoreal = $item['CentroCostoConta'];
            }
            $centrocostoreal = $item['distribucion'];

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
                $array_nuevo['GrupoCentroCosto'] = $item['grupo_centro_costo'];
                $array_nuevo['CentroCosto'] = $centrocostoreal;
                $array_nuevo['Sede'] = $item['Sede'];
                $array_nuevo['Cargo'] = $item['Cargo'];
                $array_nuevo['fechaingreso'] = $item['fechaingreso'];



                array_push($array_cabecera,$array_nuevo);

                //dd($array_cabecera);

            }



        return $array_cabecera;

    }

}

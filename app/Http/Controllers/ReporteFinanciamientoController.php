<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use App\Traits\ReporteTraits;
use Illuminate\Support\Facades\Redirect;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use View;
use Session;
use DateTime;
use Maatwebsite\Excel\Facades\Excel;

use App\Modelos\FinConfiguracion;

use App\Traits\ReporteFinanciamientoTraits;


class ReporteFinanciamientoController extends Controller
{

    use ReporteFinanciamientoTraits;

    public function actionListarReporteFinanciamiento($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte Financiamiento');

        return View::make('reporte/reportefinanciamiento',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listainteridadventa' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }


    public function actionAjaxListarReporteFinanciamiento(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listainteridadventa = $this->rf_lista_financiamiento($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR);;
        $funcion = $this;

        return View::make('reporte/ajax/alistafinanciamiento',
            [
                'listainteridadventa' => $listainteridadventa,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }
    
    public function actionAjaxListarReporteFinanciamientoExcel(Request $request)
    {

        try{

            $fecha_inicio = $request['startDate'];
            $fecha_fin = $request['endDate'];
            $date = new DateTime($fecha_fin);
            $ano_sel = $date->format('Y');  // 2025
            $mes_sel = $date->format('m');  // 10

            $listainteridadventa = $this->rf_lista_financiamiento($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR);
            $resultados = [];
            foreach ($listainteridadventa as $item) {

                $excluidos = ['001694491846', '420546'];

                if(!in_array($item["NRO_PAGARE"], $excluidos)){

                    //if($item["NRO_PAGARE"] == '241102399620'){
                        $fecha_pago = "";
                        $nroPagare = trim((string)$item["NRO_PAGARE"]);
                        $configiracion_fin = DB::table('FIN_CONFIGURACION')
                                            ->where('ID_DOCUMENTO','=', $nroPagare)
                                            ->where('COD_EMPRESA', Session::get('empresas_meta')->COD_EMPR)
                                            ->where('COD_ESTADO', 1)
                                            ->first();
                        if(count($configiracion_fin)>0){
                            $fecha_pago = $configiracion_fin->FECHA_PAGO;
                        }

                        $DTEA = ((1 + $item["CAN_TEA"]/100) ** (1/360) - 1)*100;
                        //dd($item);
                        $detalles  = $this->generarDetallesPagare($item,$DTEA,$item["CAN_MONTO_MN"],$fecha_fin);

                        $sumaTotalParticipacion = array_sum(array_column($detalles, 'PARTICIPACION'));

                        $resultados[] = [
                            'cabecera' => [
                                'BANCO'                 => $item["TXT_EMPR_BANCO"],
                                'NRO_DOCUMENTO'         => $item["NRO_PAGARE"],
                                'FEC_DESEMBOLSO'        => $item["FEC_DESEMBOLSO"],
                                'FEC_VENCIMIENTO'       => $item["FEC_VENCIMIENTO"],
                                'FEC_PAGO'              => $fecha_pago,
                                'CAPITAL'               => $item["CAN_MONTO_MN"],
                                'INTERESES'             => $item["CAN_INTERES_MN"],
                                'TEA'                   => $item["CAN_TEA"],
                                'DTEA'                  => ROUND($DTEA,5),
                                'INTERESES'             => $sumaTotalParticipacion
                            ],
                            'detalles' => $detalles
                        ];
                    //}



                }


            }

            //dd($resultados);

            $resultadostop = $this->fin_ordenarResultados($resultados);

            usort($resultados, function($a, $b) {
                return strcmp($a['cabecera']['FEC_DESEMBOLSO'], $b['cabecera']['FEC_DESEMBOLSO']);
            });

            //dd($resultados);
            $resultadosFiltrados = array_filter($resultados, function($resultado) use ($ano_sel) {
                $fechaVencimiento = \Carbon\Carbon::parse($resultado['cabecera']['FEC_VENCIMIENTO']);
                return $fechaVencimiento->year >= $ano_sel;
            });
            // Reindexar array
            $resultados = array_values($resultadosFiltrados);
            //dd($resultados);
            foreach ($resultados as &$resultado) {
                // Filtrar los detalles de este resultado
                $resultado['detalles'] = array_filter($resultado['detalles'], function($detalle) use ($ano_sel, $mes_sel) {
                    $fecha = \Carbon\Carbon::parse($detalle['FECHA_TRANSCURRIDA']);
                    $anio = $fecha->year;
                    $mes = $fecha->month;
                    
                    // Mantener solo si es menor o igual al período seleccionado
                    return $anio < $ano_sel || ($anio == $ano_sel && $mes <= $mes_sel);
                });
                
                // Reindexar el array para mantener índices secuenciales
                $resultado['detalles'] = array_values($resultado['detalles']);
            }

            // Deshabilitar errores temporalmente
            error_reporting(E_ALL ^ E_NOTICE);
            $nombreArchivo = "Financiamiento " .Session::get('empresas_meta')->NOM_EMPR;
            Excel::create($nombreArchivo, function($excel) use ($resultadostop,$resultados, $nombreArchivo,$fecha_fin,$ano_sel,$mes_sel) {
                // // Nombre más corto para la pestaña
                $excel->sheet('DISTRIBUCION', function($sheet) use ($resultadostop, $nombreArchivo,$fecha_fin,$ano_sel,$mes_sel) {
                    $sheet->loadView('reporte.excel.aeintereses')
                          ->with('resultados', $resultadostop)
                          ->with('ano_sel', $ano_sel)
                          ->with('mes_sel', $mes_sel)
                          ->with('titulo', 'DISTRIBUCION')
                          ->with('pestana', 'FINANCIAMIENTO');
                });

                // Nombre más corto para la pestaña
                $excel->sheet('DETALLE', function($sheet) use ($resultados, $nombreArchivo,$fecha_fin,$ano_sel,$mes_sel) {
                    $sheet->loadView('reporte.excel.aeinteresesresumen')
                          ->with('resultados', $resultados)
                          ->with('fecha_fin', $fecha_fin)
                          ->with('ano_sel', $ano_sel)
                          ->with('mes_sel', $mes_sel)
                          ->with('titulo', 'DETALLE')
                          ->with('pestana', 'FINANCIAMIENTO');
                });


            })->export('xls');

            // Restaurar configuración de errores
            error_reporting(E_ALL);

        } catch (\Exception $e) {

            // Redireccionar con mensaje de error
            return back()->with('errorurl', 'Error al generar el reporte: ' . $e->getMessage());
        }

    }


    public function actionAjaxListarReporteFinanciamientoFechaPago(Request $request)
    {
        $data_refinanciamineto_id          =   $request['data_refinanciamineto_id'];
        $idopcion                          =   $request['idopcion'];
        $anio                              =   $this->anio;


        $fecha_pago = '';
        $nroPagare = trim((string)$data_refinanciamineto_id);
        $configiracion_fin = DB::table('FIN_CONFIGURACION')
                            ->where('ID_DOCUMENTO','=', $nroPagare)
                            ->where('COD_EMPRESA', Session::get('empresas_meta')->COD_EMPR)
                            ->where('COD_ESTADO', 1)
                            ->first();
        if(count($configiracion_fin)>0){
            $fecha_pago = $configiracion_fin->FECHA_PAGO;
        }

        $funcion                =   $this;

        return View::make('reporte/modal/ajax/maasociarfechapago',
                         [
                            'idopcion'              => $idopcion,
                            'funcion'               => $funcion,
                            'nroPagare'             => $nroPagare,
                            'configiracion_fin'     => $configiracion_fin,
                            'fecha_pago'     => $fecha_pago,
                            'ajax'                  => true,
                         ]);
    }

    public function actionGuardarAsociacionFechaPago($idopcion,Request $request)
    {


        if($_POST)
        {
            $fechapago      = $request['fechapago'];
            $nroPagare      = $request['nroPagare'];
            $configiracion_fin = DB::table('FIN_CONFIGURACION')
                                ->where('ID_DOCUMENTO','=', $nroPagare)
                                ->where('COD_EMPRESA', Session::get('empresas_meta')->COD_EMPR)
                                ->where('COD_ESTADO', 1)
                                ->first();

            if(count($configiracion_fin)>0){

                FinConfiguracion::where('ID_DOCUMENTO','=',$nroPagare)
                                        ->update([  'FECHA_PAGO' => $fechapago,
                                                    'FECHA_MOD'     => $this->fechaactual,
                                                    'USUARIO_MOD'   => Session::get('usuario_meta')->id
                                                 ]);
            }else{

                $referenciaasoc                     =   new FinConfiguracion;
                $referenciaasoc->ID_DOCUMENTO       =   $nroPagare;
                $referenciaasoc->FECHA_PAGO         =   $fechapago;
                $referenciaasoc->COD_ESTADO         =   1;
                $referenciaasoc->COD_EMPRESA        =   Session::get('empresas_meta')->COD_EMPR;
                $referenciaasoc->TXT_EMPRESA        =   Session::get('empresas_meta')->NOM_EMPR;
                $referenciaasoc->USUARIO_CREA       =   Session::get('usuario_meta')->id;
                $referenciaasoc->FECHA_CREA         =   $this->fechaactual;
                $referenciaasoc->save();

            }
        }

        return Redirect::to('/gestion-de-financiamiento/'.$idopcion)->with('bienhecho', 'Registro de configuracion exitoso');

    }


}

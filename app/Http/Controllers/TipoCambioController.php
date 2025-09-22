<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;


use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\CONPeriodo;
use App\Modelos\CMPTipoCambio;


use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ArchivoTraits;
use App\Traits\ReporteTraits;


use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;
use GuzzleHttp\Client;
use Carbon\Carbon;


class TipoCambioController extends Controller
{

    use GeneralesTraits;


    public function actionActualizarTipoCambioNormal()
    {
        /*
        //$dia_f = date("d");
        $mes_f = date("n");
        $anio_f = date("Y");
        $mes_i = date("m");

        $anio = $this->anio;
        $mes = $this->mes;
        $dia = $this->dia;

        //dd($dia);

        $fecha_letra = $anio . "-" . $mes_i . "-" . $dia;

        //dd($fecha_letra);

        $venta = 0.0000;
        $compra = 0.0000;
        $ind_encontrado = false;
        $contador = 0;

        $token = 'apis-token-12648.5HtGMILjR2ssqjJNnxRq41uV9BiKKSdH';

        $client = new Client(['base_uri' => 'https://api.apis.net.pe', 'verify' => false]);
        $parameters = [
            'http_errors' => false,
            'connect_timeout' => 5,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Referer' => 'https://apis.net.pe/api-sunat-tipo-de-cambio',
                'User-Agent' => 'laravel/guzzle',
                'Accept' => 'application/json',
            ],
            'query' => ['date' => $fecha_letra]
            //'query' => ['month' => '1', 'year' => '2025'],
        ];
        $res = $client->request('GET', '/v2/sbs/tipo-cambio', $parameters);
        $response = json_decode($res->getBody()->getContents(), true);

        //dd($response);

        if(!is_null($response)){

            $venta = $response['precioVenta'];
            $compra = $response['precioCompra'];

            $tc = CMPTipoCambio::whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
                ->whereRaw('MONTH(FEC_CAMBIO) = ?', [$mes])
                ->whereRaw('DAY(FEC_CAMBIO) = ?', [$dia])
                ->first();

            if (count($tc) <= 0) {

                $tipocambio = new CMPTipoCambio;
                $tipocambio->COD_CATEGORIA_MONEDA_ORIG = 'MON0000000000001';
                $tipocambio->COD_CATEGORIA_MONEDA_DEST = 'MON0000000000002';
                $tipocambio->FEC_CAMBIO = date('Ymd');
                $tipocambio->IND_DIARIO_MENSUAL = 'D';
                $tipocambio->NRO_ANIO = $anio;
                $tipocambio->NRO_MES = intval($mes);
                $tipocambio->CAN_COMPRA = $compra;
                $tipocambio->CAN_VENTA = $venta;
                $tipocambio->COD_USUARIO_CREA_AUD = 'SBS';
                $tipocambio->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                $tipocambio->COD_USUARIO_MODIF_AUD = 'SBS';
                $tipocambio->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $tipocambio->COD_ESTADO = 1;
                $tipocambio->CAN_COMPRA_SBS = $compra;
                $tipocambio->CAN_VENTA_SBS = $venta;
                $tipocambio->save();

            } else {
                $tc->CAN_COMPRA = $compra;
                $tc->CAN_VENTA = $venta;
                $tc->COD_USUARIO_MODIF_AUD = 'SBS';
                $tc->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $tc->CAN_COMPRA_SBS = $compra;
                $tc->CAN_VENTA_SBS = $venta;
                $tc->save();
            }

            echo "EXISTE TIPO DE CAMBIO REGISTRADO";

        } else {

            echo "NO EXISTE TIPO DE CAMBIO";

        }*/

        $anio = $this->anio;
        $mes = $this->mes;
        $dia = $this->dia;

        $json = file_get_contents('http://127.0.0.1:8083/tipo-cambio-selenium');
        $data = json_decode($json, true);

        $jsonsbs = file_get_contents('http://127.0.0.1:8083/tipo-cambio-selenium-sbs');
        $datasbs = json_decode($jsonsbs, true);

        if (!empty($data)) {
            $tc = CMPTipoCambio::whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
                ->whereRaw('MONTH(FEC_CAMBIO) = ?', [$mes])
                ->whereRaw('DAY(FEC_CAMBIO) = ?', [$dia])
                ->first();

            if (count($tc) <= 0) {
                $tipocambio = new CMPTipoCambio;
                $tipocambio->COD_CATEGORIA_MONEDA_ORIG = 'MON0000000000001';
                $tipocambio->COD_CATEGORIA_MONEDA_DEST = 'MON0000000000002';
                $tipocambio->FEC_CAMBIO = date('Ymd');
                $tipocambio->IND_DIARIO_MENSUAL = 'D';
                $tipocambio->NRO_ANIO = $anio;
                $tipocambio->NRO_MES = intval($mes);
                $tipocambio->CAN_COMPRA = $data['compra'];
                $tipocambio->CAN_VENTA = $data['venta'];
                $tipocambio->COD_USUARIO_CREA_AUD = 'SUNAT';
                $tipocambio->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                $tipocambio->COD_USUARIO_MODIF_AUD = 'SBS';
                $tipocambio->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $tipocambio->COD_ESTADO = 1;
                $tipocambio->CAN_COMPRA_SBS = !empty($datasbs) ? $datasbs['compra'] : NULL;
                $tipocambio->CAN_VENTA_SBS = !empty($datasbs) ? $datasbs['venta'] : NULL;
                $tipocambio->save();
            }

            echo "CREO INSERT exite";
        } else {
            echo "no exite";
        }

//        $anio = $this->anio;
//        $mes = $this->mes;
//        $dia = $this->dia;
//
//        $urltipocambio = file_get_contents("https://www.sunat.gob.pe/a/txt/tipoCambio.txt");
//        $porciones = explode("|", $urltipocambio);
//
//
//        if (isset($porciones[2])) {
//
//            // echo $porciones[1];//compra
//            // echo $porciones[2];//venta
//
//            $tc = CMPTipoCambio::whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
//                ->whereRaw('MONTH(FEC_CAMBIO) = ?', [$mes])
//                ->whereRaw('DAY(FEC_CAMBIO) = ?', [$dia])
//                ->first();
//
//            if (count($tc) <= 0) {
//
//                $tipocambio = new CMPTipoCambio;
//                $tipocambio->COD_CATEGORIA_MONEDA_ORIG = 'MON0000000000001';
//                $tipocambio->COD_CATEGORIA_MONEDA_DEST = 'MON0000000000002';
//                $tipocambio->FEC_CAMBIO = date('Ymd');
//                $tipocambio->IND_DIARIO_MENSUAL = 'D';
//                $tipocambio->NRO_ANIO = $anio;
//                $tipocambio->NRO_MES = intval($mes);
//                $tipocambio->CAN_COMPRA = $porciones[1];
//                $tipocambio->CAN_VENTA = $porciones[2];
//                $tipocambio->COD_USUARIO_CREA_AUD = 'SUNAT';
//                $tipocambio->FEC_USUARIO_CREA_AUD = $this->fechaactual;
//                $tipocambio->COD_USUARIO_MODIF_AUD = 'SUNAT';
//                $tipocambio->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
//                $tipocambio->COD_ESTADO = 1;
//                $tipocambio->CAN_COMPRA_SBS = NULL;
//                $tipocambio->CAN_VENTA_SBS = NULL;
//                $tipocambio->save();
//
//            }
//
//            echo "CREO INSERT exite";
//        } else {
//            echo "no exite";
//        }
    }

    public function actionActualizarTipoCambio()
    {

        //$dia_f = date("d");
//        $mes_f = date("n");
//        $anio_f = date("Y");
//        $mes_i = date("m");

        $anio = $this->anio;
        $mes = $this->mes;
        $dia = $this->dia;

        //dd($dia);

//        $fecha_letra = $anio . "-" . $mes_i . "-" . $dia;
//
//        //dd($fecha_letra);
//
//        $venta = 0.0000;
//        $compra = 0.0000;
//        $ind_encontrado = false;
//        $contador = 0;
//
//        $token = 'YYNTs7NRHtbf5ScpqXAqRhy7Z4HcxLwoqQ10AZgeqrcEGqYxCYQOHJ8sEvmM';

//        $client = new Client(['base_uri' => 'https://api.migo.pe', 'verify' => false]);
//        $parameters = [
//            'http_errors' => false,
//            'connect_timeout' => 5,
//            'headers' => [
//                'User-Agent' => 'laravel/guzzle',
//                'Accept' => 'application/json',
//                'Content-Type' => 'application/json'
//            ],
//            'json' => [ // ← usar 'json' en vez de 'body'
//                "token" => "YYNTs7NRHtbf5ScpqXAqRhy7Z4HcxLwoqQ10AZgeqrcEGqYxCYQOHJ8sEvmM",
//                "fecha_inicio" => "2025-01-01",
//                "fecha_fin" => "2025-07-31"
//            ]
//        ];
//        $res = $client->request('POST', '/api/v1/exchange', $parameters);

//        $client = new Client(['base_uri' => 'https://api.migo.pe', 'verify' => false]);
//        $parameters = [
//            'http_errors' => false,
//            'connect_timeout' => 5,
//            'headers' => [
//                'User-Agent' => 'laravel/guzzle',
//                'Authorization' => 'Bearer ' . $token,
//                'Accept' => 'application/json',
//                'Content-Type' => 'application/json'
//            ],
//            'query' => [ // ← usar 'json' en vez de 'body'
//                "fecha_inicio" => "2024-04-30",
//                "fecha_fin" => "2025-07-31",
//                "moneda" => "USD"
//            ]
//        ];
//        $res = $client->request('GET', '/api/v2/tipo-cambio/sunat/historico', $parameters);
//
//        $response = json_decode($res->getBody()->getContents(), true);
//
//        if (!is_null($response)) {

//            foreach ($response["data"] as $item) {
//
//                $venta = $item['precio_venta'];
//                $compra = $item['precio_compra'];
//
//
//                $fecha = Carbon::parse($item['fecha']);
//
//                DB::connection('sqlsrv')->table('CMP.TIPO_CAMBIO')->whereRaw('CONVERT(date, FEC_CAMBIO) = ?', $fecha->format('Y-m-d'))
//                    ->update(['CAN_COMPRA_SBS' => $compra,'CAN_VENTA_SBS' => $venta, 'FEC_USUARIO_MODIF_AUD' => $this->fechaactual, 'COD_USUARIO_MODIF_AUD' => 'SBS']);
//
//
//            }

        $jsonsbs = file_get_contents('http://127.0.0.1:8083/tipo-cambio-selenium-sbs');
        $datasbs = json_decode($jsonsbs, true);

        if (!empty($datasbs)) {

            DB::connection('sqlsrv')->table('CMP.TIPO_CAMBIO')->whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
                ->whereRaw('MONTH(FEC_CAMBIO) = ?', [$mes])
                ->whereRaw('DAY(FEC_CAMBIO) = ?', [$dia])
                ->update(['CAN_COMPRA_SBS' => $datasbs['compra'], 'CAN_VENTA_SBS' => $datasbs['venta'], 'FEC_USUARIO_MODIF_AUD' => $this->fechaactual, 'COD_USUARIO_MODIF_AUD' => 'SBS']);

//            $inicio = Carbon::parse('2025-05-01');
//            $fin = Carbon::parse('2025-07-31');
//
//            $fecha = $inicio->copy();
//
//            while ($fecha->lte($fin)) {
//
//                $ind_encontrado = false;
//
//                $fecha_aux = null;
//
//                foreach ($response["data"] as $item) {
//
//                    $fecha_aux = Carbon::parse($item['fecha']);
//
//                    if ($fecha->eq($fecha_aux)) {
//                        $venta = $item['precio_venta'];
//                        $compra = $item['precio_compra'];
//                        $ind_encontrado = true;
//                        break;
//                    }
//
//                }
//
//                if ($ind_encontrado === false) {
//                    foreach ($response["data"] as $item) {
//
//                        $fecha_aux = Carbon::parse($item['fecha']);
//
//                        if ($fecha_aux->lt($fecha)) {
//                            $venta = $item['precio_venta'];
//                            $compra = $item['precio_compra'];
//                            $ind_encontrado = true;
//                        }
//
//                    }
//                }
//
//                //dd($ind_encontrado, $venta, $compra, $fecha_aux);
//
//                DB::connection('sqlsrv')->table('CMP.TIPO_CAMBIO')->whereRaw('CONVERT(date, FEC_CAMBIO) = ?', $fecha->format('Y-m-d'))
//                    ->update(['CAN_COMPRA_SBS' => $compra, 'CAN_VENTA_SBS' => $venta, 'FEC_USUARIO_MODIF_AUD' => $this->fechaactual, 'COD_USUARIO_MODIF_AUD' => 'SUNAT']);
//
//
//                // Avanza un día
//                $fecha->addDay();
//            }

//            $inicio = Carbon::parse('2025-01-01');
//            $fin = Carbon::parse('2025-04-30');
//
//            $periodo = CarbonPeriod::create($inicio, $fin);
//
//            foreach ($periodo as $fecha) {
//
//                dd($fecha);
//
//                $ind_encontrado = false;
//
//                foreach ($response["data"] as $item) {
//
//                    $fecha_aux = Carbon::parse($item['fecha']);
//
//                    if ($fecha->eq($fecha_aux)) {
//                        $venta = $item['precio_venta'];
//                        $compra = $item['precio_compra'];
//                        $ind_encontrado = true;
//                        break;
//                    }
//
//                }
//
//                if ($ind_encontrado === false) {
//                    foreach ($response["data"] as $item) {
//
//                        $fecha_aux = Carbon::parse($item['fecha']);
//
//                        if ($fecha_aux->lt($fecha)) {
//                            $venta = $item['precio_venta'];
//                            $compra = $item['precio_compra'];
//                            $ind_encontrado = true;
//                            break;
//                        }
//
//                    }
//                }
//
//                DB::connection('sqlsrv')->table('CMP.TIPO_CAMBIO')->whereRaw('CONVERT(date, FEC_CAMBIO) = ?', $fecha->format('Y-m-d'))
//                    ->update(['CAN_COMPRA_SBS' => $compra, 'CAN_VENTA_SBS' => $venta, 'FEC_USUARIO_MODIF_AUD' => $this->fechaactual, 'COD_USUARIO_MODIF_AUD' => 'SBS']);
//
//            }

            echo "EXISTE TIPO DE CAMBIO REGISTRADO";

        } else {

            echo "NO EXISTE TIPO DE CAMBIO";

        }
        /*
        dd($response['precioVenta']);

        while ($ind_encontrado === false) {
            //$fecha_actual = date('d-m-Y');
            $dia_j = date("d",strtotime($this->fechaactual."- ".$contador." days"));
            $anio_j = date("Y",strtotime($this->fechaactual."- ".$contador." days"));
            $mes_j = date("m",strtotime($this->fechaactual."- ".$contador." days"));
            $mes_h = date("n",strtotime($this->fechaactual."- ".$contador." days"));

            $ff = $anio_j . '-' . $mes_j . '-' . $dia_j;

            if($mes_j != $mes_i or $anio_j != $anio_f){
                $parameters['query'] = ['month' => $mes_h, 'year' => $anio_j];
                $res = $client->request('GET', '/v2/sbs/tipo-cambio', $parameters);
                $response = json_decode($res->getBody()->getContents(), true);
            }
            foreach ($response as $item) {
                $fecha_sbs = $item['fecha'];
                if ($fecha_sbs == $ff) {
                    $venta = $item['precioVenta'];
                    $compra = $item['precioCompra'];
                    $ind_encontrado = true;
                }
            }
            $contador ++;
        }

        if($ind_encontrado){

            $tc = CMPTipoCambio::whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
                ->whereRaw('MONTH(FEC_CAMBIO) = ?', [$mes])
                ->whereRaw('DAY(FEC_CAMBIO) = ?', [$dia])
                ->first();

            if (count($tc) <= 0) {

                $tipocambio = new CMPTipoCambio;
                $tipocambio->COD_CATEGORIA_MONEDA_ORIG = 'MON0000000000001';
                $tipocambio->COD_CATEGORIA_MONEDA_DEST = 'MON0000000000002';
                $tipocambio->FEC_CAMBIO = date('Ymd');
                $tipocambio->IND_DIARIO_MENSUAL = 'D';
                $tipocambio->NRO_ANIO = $anio;
                $tipocambio->NRO_MES = intval($mes);
                $tipocambio->CAN_COMPRA = $compra;
                $tipocambio->CAN_VENTA = $venta;
                $tipocambio->COD_USUARIO_CREA_AUD = 'SBS';
                $tipocambio->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                $tipocambio->COD_USUARIO_MODIF_AUD = 'SBS';
                $tipocambio->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $tipocambio->COD_ESTADO = 1;
                $tipocambio->CAN_COMPRA_SBS = $compra;
                $tipocambio->CAN_VENTA_SBS = $venta;
                $tipocambio->save();

            }

            echo "EXISTE TIPO DE CAMBIO REGISTRADO";

        } else {

            echo "NO EXISTE TIPO DE CAMBIO";

        }

        //dd($venta);

        /*

    	if($this->gr_is_connected()){


    		$anio  					=   $this->anio;
    		$mes  					=   $this->mes;

			$listatipocambio 		=   CMPTipoCambio::whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
										->whereRaw('MONTH(FEC_CAMBIO) <= ?', [$mes])
										->whereRaw('FEC_CAMBIO < ?', [date('Ymd')])
										->take(7)
										->orderBy('FEC_CAMBIO', 'desc')
										->get();


			foreach($listatipocambio as $index => $item){

				//dd($item->FEC_CAMBIO);
				$fecha_normal 		=	date_format(date_create($item->FEC_CAMBIO), 'Ymd');
				$fecha_normal_dos 	=	date_format(date_create($item->FEC_CAMBIO), 'Y-m-d');

				$tcnormal 			=   CMPTipoCambio::where('FEC_CAMBIO','=',$fecha_normal)
										->first();

				$fechamdos 			= 	$fecha_normal_dos;
				$nuevafechad 		= 	strtotime ('+1 day' , strtotime($fechamdos));
				$nuevafechad		= 	date('Y-m-d' , $nuevafechad);

				$fechamenosuno 		=	date_format(date_create($nuevafechad), 'Y-m-d');
				$fechamenosuno 		= 	strtotime($fechamenosuno);
				$dia_f 				=  	date("d", $fechamenosuno);
				$mes_f 				=  	date("m", $fechamenosuno);
				$anio_f 			=  	date("Y", $fechamenosuno);

				$ff 				=	$anio_f.'-'.$mes_f.'-'.$dia_f;


				if(count($tcnormal)>0){


					$client = new Client([
					    // Base URI is used with relative requests
					    'base_uri' => 'https://api.apis.net.pe',
					    // You can set any number of default request options.
					    'timeout'  => 2.0,
					]);

					$response 		= 	$client->request('GET', 'v1/tipo-cambio-sunat?fecha='.$ff);
					$arraytc 		= 	json_decode($response->getBody()->getContents(),true);


					$fechamenosuno 	=	date_format(date_create($fecha_normal), 'Y-m-d');
					$fechamenosuno 	= 	strtotime($fechamenosuno);
					$dia 						=  	date("d", $fechamenosuno);
					$mes 						=  	date("m", $fechamenosuno);
					$anio 						=  	date("Y", $fechamenosuno);

					DB::connection('sqlsrv')->table('CMP.TIPO_CAMBIO')->whereRaw('day(FEC_CAMBIO) = ?', [$dia])
											->whereRaw('MONTH(FEC_CAMBIO) = ?', [$mes])
											->whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
            		->update(['CAN_COMPRA_SBS' => $arraytc['compra'],'CAN_VENTA_SBS' => $arraytc['venta']]);


				}
			}

    	}
    	else{
   		 	$arraytc 		=	[];
    	}*/

    }


}

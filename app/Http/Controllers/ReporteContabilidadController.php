<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Modelos\Grupoopcion;
use App\Modelos\Opcion;
use App\Modelos\Rol;
use App\Modelos\RolOpcion;
use App\Modelos\VMergeOC;
use App\Modelos\FeFormaPago;
use App\Modelos\FeDetalleDocumento;
use App\Modelos\FeDocumento;
use App\Modelos\Estado;
use App\Modelos\CMPCategoria;
use App\Modelos\FeDocumentoHistorial;
use App\Modelos\Archivo;
use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\CMPOrden;
use App\Modelos\FeDocumentoEntregable;
use App\Modelos\STDEmpresa;
use App\Modelos\SGDUsuario;
use App\Modelos\WEBRol;
use App\Modelos\ALMRegistroKardex;
use App\Modelos\ALMSaldoInicialKardex;
use App\Modelos\ALMProducto;

use Greenter\Parser\DocumentParserInterface;
use Greenter\Xml\Parser\InvoiceParser;
use Greenter\Xml\Parser\NoteParser;
use Greenter\Xml\Parser\PerceptionParser;

use App\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Session;
use View;
use App\Traits\GeneralesTraits;
use App\Traits\ComprobanteTraits;
use App\Traits\HojaCostoTraits;
use Hashids;
use SplFileInfo;
use Excel;
use PDO;
use DateTime;
use Carbon\Carbon;
 
use App\Traits\ProduccionLineal;
// @DPZ1
class ReporteContabilidadController extends Controller
{
	use ProduccionLineal;
	use HojaCostoTraits;
    
    public function actionGestionCostoProduccionContabilidad($idopcion)
	 {
   
		 /******************* validar url **********************/
		 $validarurl = $this->funciones->getUrl($idopcion,'Ver');
		 if($validarurl <> 'true'){return $validarurl;}
		 /******************************************************/
		 View::share('titulo','Costos de Producción');
   
		 $funcion 				 = 	$this;
		 $idopcion 				 =   0;
		 $combo_empresa          =   array('' => 'Seleccionar' , 'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.', 
                                                                  'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.');
   
		 $combo_centro           =   array('' => 'Seleccionar' , 'TOD' => 'TODOS', 
                                                                 'CEN0000000000001' => 'CHICLAYO', 
																 'CEN0000000000004' => 'RIOJA', 
																 'CEN0000000000006' => 'BELLAVISTA',
																 'CEN0000000000002' => 'LIMA' );
   
        $combo_proceso           =   array( 'NIN' => 'NINGUNO',  'COMERCIAL' => 'COMERCIAL',
                                                                 'AÑEJAMIENTO' => 'AÑEJAMIENTO',
																 'DESCASCARADO' => 'DESCASCARADO',
																 'EMBOLSADO' => 'EMBOLSADO',
																 'MEZCLAARTESANAL' => 'MEZCLAARTESANAL',
																 'MEZCLAINDUSTRIAL' => 'MEZCLAINDUSTRIAL', 
                                                                 'PILADO' => 'PILADO', 
																 'REPROCESO' => 'REPROCESO');

		 $combo_emp_sel 			=   Session::get('empresas_meta')->COD_EMPR;
		 $combo_cen_sel	            =   '';
		 $combo_pro_sel	            =   '';
   
		 return View::make('kardex/listakardexcascara',
						  [
							  'idopcion' 				=> $idopcion,
							  'funcion' 				=> $funcion,	
							  'combo_empresa'			=> $combo_empresa,
							  'combo_centro'			=> $combo_centro,
							  'combo_emp_sel'			=> $combo_emp_sel,
							  'combo_cen_sel'			=> $combo_cen_sel,
                              'combo_proceso'			=> $combo_proceso,
                              'combo_pro_sel'           => $combo_pro_sel,
                              'esCostoProduccion'       => 1,
                              'titulo'                  => 'Costos de Producción'		 			 	
						  ]);	
	 }

	public function actionGestionKardexCascaraContabilidad($idopcion)
	 {
   
		 /******************* validar url **********************/
		 $validarurl = $this->funciones->getUrl($idopcion,'Ver');
		 if($validarurl <> 'true'){return $validarurl;}
		 /******************************************************/
		 View::share('titulo','kardex Cascara');
   
		 $funcion 				 = 	$this;
		 $idopcion 				 =   0;
		 $combo_empresa          =   array('' => 'Seleccionar' , 'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.', 
                                                                  'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.');
   
		 $combo_centro           =   array('' => 'Seleccionar' , 'TOD' => 'TODOS', 
                                                                 'CEN0000000000001' => 'CHICLAYO', 
																 'CEN0000000000004' => 'RIOJA', 
																 'CEN0000000000006' => 'BELLAVISTA',
																 'CEN0000000000002' => 'LIMA' );
   
        $combo_proceso           =   array( 'NIN' => 'NINGUNO',  'COMERCIAL' => 'COMERCIAL',
                                                                 'AÑEJAMIENTO' => 'AÑEJAMIENTO',
																 'DESCASCARADO' => 'DESCASCARADO',
																 'EMBOLSADO' => 'EMBOLSADO',
																 'MEZCLAARTESANAL' => 'MEZCLAARTESANAL',
																 'MEZCLAINDUSTRIAL' => 'MEZCLAINDUSTRIAL', 
                                                                 'PILADO' => 'PILADO', 
																 'REPROCESO' => 'REPROCESO');

		 $combo_emp_sel 			=   Session::get('empresas_meta')->COD_EMPR;
		 $combo_cen_sel	            =   '';
		 $combo_pro_sel	            =   '';
   
		 return View::make('kardex/listakardexcascara',
						  [
							  'idopcion' 				=> $idopcion,
							  'funcion' 				=> $funcion,	
							  'combo_empresa'			=> $combo_empresa,
							  'combo_centro'			=> $combo_centro,
							  'combo_emp_sel'			=> $combo_emp_sel,
							  'combo_cen_sel'			=> $combo_cen_sel,
                              'combo_proceso'			=> $combo_proceso,
                              'combo_pro_sel'           => $combo_pro_sel,
                              'esCostoProduccion'       => 0,
                              'titulo'                  => 'Kárdex'		 			 	
						  ]);	
	 }



    public function actionDescargarKardexCascaraContabilidad($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo,$codProceso)
    {
        if ($cod_centro == "TOD" ){ $cod_centro = ""; }
        if ($tipo == "CAS"){
            $this->GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,0);

        }if ($tipo == "UNI"){
            $this->GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,1);

        }elseif($tipo == "ENV" || $tipo == "BOB"){
            $this->GenerarReporteEnvases($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo);

        }elseif($tipo == "PRT"){
            $this->GenerarReportePT($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso);

        }elseif($tipo == "HOC"){
            $this->GenerarHojaTrabajoCosto($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso);
            
        }elseif($tipo == "LIN" || $tipo == "LIH" || $tipo == "VER" || $tipo == "VEH"){
            $this->GenerarReportePL($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);
        }   
    }


    /*************************************  REPORTE CASCARA ***********************************************/
    public function GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$ind_union){
     
        $titulo                 =   'REPORTE ARROZ CASCARA '. ($ind_union==1 ? 'UNION' : '').'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 
       
        $inicial                =   $this->ListarArrozCascaraInicial($cod_empr,$cod_centro,$fecha_ini,$ind_union);
        $datos                  =   $this->ListarArrozCascara($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$ind_union); 

        $datosArray             =   $datos->fetchAll(PDO::FETCH_ASSOC);
      
        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($inicial as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        } 

        $producto_agregar_ini = [];
        
        // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        $codigos = array_column($datosArray, 'COD_PRODUCTO');    
        $codigosUnicos = array_unique($codigos);
        // agregamos los productos que no se encuentran en el listado de inicial
        foreach ($codigosUnicos as $codigo) {
            if (!array_key_exists($codigo, $g_producto)) {
                $producto_agregar_ini[$codigo] = [
                    'COD_PRODUCTO' => $codigo,
                    'CAN_FIN_MAT' => 0,
                    'CAN_COSTO' => 0,
                    'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                ];
            }
        }
        // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        foreach ($producto_agregar_ini as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $cod_centro;
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }
      
        Excel::create($titulo, function($excel) use ($g_producto,$datosArray,$fecha_ini) {
            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);
            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)
                             
            //Resumen en KG
            $excel->sheet('KG', function($sheet) use ($g_producto,$mes,$stck_ini, $datosArray){                    
                $sheet->setWidth('A', 28);
                $sheet->setWidth('B', 30);
                $sheet->setWidth('C', 15);
                $sheet->setWidth('D', 15);
                $sheet->setWidth('E', 15);
                $sheet->setWidth('F', 15);
                $sheet->setWidth('G', 15);
                $sheet->setWidth('H', 15);
                $sheet->setWidth('I', 15);
                $sheet->setWidth('J', 15);
                $sheet->setWidth('K', 15);
                $sheet->setWidth('L', 15);
                $sheet->setWidth('M', 15);
                $sheet->setWidth('N', 15);
                $sheet->loadView('kardex/ajax/reportekardexcascararesumenkg')->with('lsData',$g_producto)
                                                                             ->with('lsMov',$datosArray)   
                                                                             ->with('mes',$mes)      
                                                                             ->with('tip_rep','KG');
            });
            // Resumen en soles
             //Resumen en KG
             $excel->sheet('Soles', function($sheet) use ($g_producto,$mes,$stck_ini, $datosArray){                    
                $sheet->setWidth('A', 28);
                $sheet->setWidth('B', 30);
                $sheet->setWidth('C', 15);
                $sheet->setWidth('D', 15);
                $sheet->setWidth('E', 15);
                $sheet->setWidth('F', 15);
                $sheet->setWidth('G', 15);
                $sheet->setWidth('H', 15);
                $sheet->setWidth('I', 15);
                $sheet->setWidth('J', 15);
                $sheet->setWidth('K', 15);
                $sheet->setWidth('L', 15);
                $sheet->setWidth('M', 15);
                $sheet->setWidth('N', 15);
                $sheet->loadView('kardex/ajax/reportekardexcascararesumenkg')->with('lsData',$g_producto)
                                                                             ->with('lsMov',$datosArray)   
                                                                             ->with('mes',$mes)   
                                                                             ->with('tip_rep','SOLES');       
            });

            foreach($g_producto as $index => $item){
         
                $stck_ini = 0;
                $cost_ini = 0;
                $tota_cos = 0;
                $cadena = '';
                $nombre = $index;
                
                foreach ($item as $centros) {            
                    foreach ($centros as $det) {
                        $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
                        $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                        $nombre = $det['NOM_PRODUCTO'];                     
                    }
                }
               
                $npestania =  str_replace("/", "%", (strlen($nombre) > 31) ? substr($nombre, 0, 31) : $nombre);
              
                //$cost_ini = $tota_cos /  $stck_ini;
                $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
                    "NOM_PRODUCTO" => $nombre,
                    "CAN_INICIAL" => $stck_ini,
                    "COS_INICIAL" => $cost_ini,
                    "TOT_INICIAL" => $stck_ini * $cost_ini,
                ];
                                
                $ls_producto = array_filter($datosArray, function ($obj) use ($index) {
                    return $obj['COD_PRODUCTO'] === $index;
                });
                                    
                
                $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial){
                    
                    $sheet->setWidth('A', 20);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 20);
                    $sheet->setWidth('G', 20);
                    $sheet->setWidth('H', 20);
                    $sheet->setWidth('I', 40);
                    $sheet->setWidth('J', 20);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);
                    $sheet->setWidth('S', 20);

                    $sheet->loadView('kardex/ajax/reportekardexarrozcascara')->with('lskardex',$ls_producto)
                                                            ->with('saldo_inicial',$saldo_inicial);       
                });
            }

        })->export('xls');
    }

    public function ListarArrozCascaraInicial($cod_empr,$cod_centro,$fec_ini,$ind_union){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_CASCARA_INICIAL @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_HASTA = ?,  @IND_UNION = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);   
        $stmt->bindParam(4, $ind_union ,PDO::PARAM_STR);        
        $stmt->execute();
        return $stmt;
    }
    
    public function ListarArrozCascara($cod_empr,$cod_centro,$fec_ini, $fec_fin,$ind_union){          
        $tabla = $ind_union == 1 ? "WEB.MR_LISTAR_KARDEX_CASCARA_UNION" : "WEB.MR_LISTAR_KARDEX_CASCARA";

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC '. $tabla .' @COD_EMPR = ?,
                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);        
        $stmt->execute();
        return $stmt;
    }

   

 /*************************************  REPORTE ENVASES y BOBINAS  ***********************************************/

    public function GenerarReporteEnvases($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo){
        
        $titulo                 =   ''; 
        $datos                  =    [];
        $inicial                =    [];
       
        if ($tipo == "ENV"){
            $titulo                 =   'REPORTE ENVASES - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';             
            $inicial                =   $this->ListarPTEnvBobInicial($cod_empr,$cod_centro,'FAM0000000000026',$fecha_ini);
            $datos                  =   $this->ListarEnvases($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);

        }elseif($tipo == "BOB"){
            $titulo                 =   'REPORTE BOBINAS - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 
            $inicial                =   $this->ListarPTEnvBobInicial($cod_empr,$cod_centro,'FAM0000000000069',$fecha_ini);
            $datos                  =   $this->ListarBobinas($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        }  
        $datosArray                 =   $datos->fetchAll(PDO::FETCH_ASSOC);

        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($inicial as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        } 
      
        $producto_agregar_ini = [];
        
        // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        $codigos = array_column($datosArray, 'COD_PRODUCTO');    
        $codigosUnicos = array_unique($codigos);
        // agregamos los productos que no se encuentran en el listado de inicial
        foreach ($codigosUnicos as $codigo) {
            if (!array_key_exists($codigo, $g_producto)) {
                $producto_agregar_ini[$codigo] = [
                    'COD_PRODUCTO' => $codigo,
                    'CAN_FIN_MAT' => 0,
                    'CAN_COSTO' => 0,
                    'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                ];
            }
        }
        // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        foreach ($producto_agregar_ini as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $cod_centro;
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }      
        
        Excel::create($titulo, function($excel) use ($g_producto,$datosArray,$fecha_ini) {

            foreach($g_producto as $index => $item){

                $stck_ini = 0;
                $cost_ini = 0;
                $tota_cos = 0;
                $nombre = '';
         
                foreach ($item as $centros) {            
                    foreach ($centros as $det) {
                        $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
                        $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                        $nombre = $det['NOM_PRODUCTO'];
                    }
                }
                
                $npestania = str_replace("/", "%",substr($nombre, 0, 31));

                $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))), //$fecha_ini,
                    "NOM_PRODUCTO" => $nombre,
                    "CAN_INICIAL" => $stck_ini,
                    "COS_INICIAL" => $cost_ini,
                    "TOT_INICIAL" => $stck_ini * $cost_ini,
                ];
                                
                $ls_producto = array_filter($datosArray, function ($obj) use ($index) {
                    return $obj['COD_PRODUCTO'] === $index;
                });


                $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial){
                    
                    $sheet->setWidth('A', 20);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 40);
                    $sheet->setWidth('G', 20);
                    $sheet->setWidth('H', 20);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 40);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);

                    $sheet->loadView('kardex/ajax/reportekardexenvases')->with('lskardex',$ls_producto)
                                                            ->with('saldo_inicial',$saldo_inicial);       
                });
            }

        })->export('xls');
    }

    public function ListarPTEnvBobInicial($cod_empr,$cod_centro,$codFam,$fec_ini){     
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_BOB_ENV_INICIAL @COD_EMPR = ?
                                ,@COD_CENTRO = ?,@COD_FAMILIA = ?, @FEC_HASTA = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(3, $codFam ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);       
        $stmt->execute();
        return $stmt;
    }
    

    public function ListarEnvases($cod_empr,$cod_centro,$fec_ini, $fec_fin){          
       
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_ENVASE @COD_EMPR = ?,
                                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);       
        $stmt->execute();
        return $stmt;
    }

    public function ListarBobinas($cod_empr,$cod_centro,$fec_ini, $fec_fin){          

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_BOBINA @COD_EMPR = ?,
                                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);         
        $stmt->execute();
        return $stmt;
    }


  /*************************************  REPORTE PT  ***********************************************/
    public function ObtenerNombreEmpCen($cod_empr,$cod_centro){
   
        $nombre = '';
        if($cod_empr == 'IACHEM0000010394'){
            $nombre = 'INTERNACIONAL - ';
        }elseif($cod_empr == 'IACHEM0000007086'){
            $nombre = 'COMERCIAL - ';
        }
        if($cod_centro == 'CEN0000000000001'){
            $nombre .= 'CHICLAYO';
        }elseif($cod_centro == 'CEN0000000000004'){
            $nombre .= 'RIOJA';
        }elseif($cod_centro == 'CEN0000000000002'){
            $nombre .= 'LIMA';
        }elseif($cod_centro == 'CEN0000000000006'){
            $nombre .= 'BELLAVISTA';
        }
        return $nombre;
    }

    public function GenerarReportePT($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso){
        
        $titulo                 =   ''; 
        $datos                  =    [];


        $titulo                 =   'REPORTE PT - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro)  .' - ' . $codProceso .' ('.$fecha_ini.' hasta '.$fecha_fin.')' ; 
        //dd($cod_empr,$cod_centro,$codProceso,'FAM0000000000008',$fecha_ini);
        $inicial                =   $this->ListarPTInicial($cod_empr,$cod_centro,$codProceso,'FAM0000000000008',$fecha_ini);
            
        $datos                  = ALMRegistroKardex::Where('COD_ACTIVO',1)
                                    ->Where('COD_EMPR', $cod_empr)
                                    ->Centro($cod_centro)
                                    ->whereRaw("CAST(FEC_EMISION AS DATE) >= ? and CAST(FEC_EMISION AS DATE) <= ?", [$fecha_ini,$fecha_fin])
                                    ->Where('TIPO_KX', $codProceso)
                                    ->get()
                                    ->toArray();
        
      

        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($inicial as $item) {
            $cod_pro = $item["COD_PRODUCTO"];
            $cod_cen = $item["COD_CENTRO"];
            $g_producto[$cod_pro][$cod_cen][] = $item;            
        } 
     
        $producto_agregar_ini = [];
        // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        $codigos = array_column($datos, 'COD_PRODUCTO');    
        $codigosUnicos = array_unique($codigos);
        // agregamos los productos que no se encuentran en el listado de inicial
        foreach ($codigosUnicos as $codigo) {
            if (!array_key_exists($codigo, $g_producto)) {
                $producto_agregar_ini[$codigo] = [
                    'COD_PRODUCTO' => $codigo,
                    'CAN_FIN_MAT' => 0,
                    'CAN_COSTO' => 0,
                    'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                ];
            }
        }
        // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        foreach ($producto_agregar_ini as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $cod_centro;
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }  

        // validamos si $g_producto esta vacio retornamos un mensaje de no hay datos
        if (empty($g_producto)) {
            return response()->json(['message' => 'No hay datos para mostrar'], 404);
        }

        Excel::create($titulo, function($excel) use ($g_producto,$datos,$fecha_ini) {

            foreach($g_producto as $index => $item){
                
                $stck_ini = 0;
                $cost_ini = 0;
                $tota_cos = 0;
                $nombre = '';
         
                foreach ($item as $centros) {            
                    foreach ($centros as $det) {
                        $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
                        $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                        $nombre = $det['NOM_PRODUCTO'];      
                    }
                }

                $npestania = str_replace("/", "%",substr($nombre, 0, 31));

                $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);
                //$cost_ini = $tota_cos /  $stck_ini;

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
                    "NOM_PRODUCTO" => $nombre,
                    "CAN_INICIAL" => $stck_ini,
                    "COS_INICIAL" => $cost_ini,
                    "TOT_INICIAL" => $stck_ini * $cost_ini,
                ];
                                
                $ls_producto = array_filter($datos, function ($obj) use ($index) {
                    return $obj['COD_PRODUCTO'] === $index;
                });
                usort($ls_producto, function ($a, $b) {
                    //return strcmp($a['FEC_USUARIO_CREADO'], $b['FEC_USUARIO_CREADO']); // Orden alfabético ascendente
                    
                     // Primero comparar por fecha
                    $dateCompare = strcmp($a['FEC_USUARIO_CREADO'], $b['FEC_USUARIO_CREADO']);
                    
                    if ($dateCompare === 0) {
                        // Si las fechas son iguales, ordenar por TIPO: 'E' antes que 'S'
                        return strcmp($a['TIPO'], $b['TIPO']);
                    }

                    return $dateCompare;
                });

               
                $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial){
                    
                    $sheet->setWidth('A', 20);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 30);
                    $sheet->setWidth('G', 60);
                    $sheet->setWidth('H', 60);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 40);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);
                    $sheet->setWidth('S', 20);

                    $sheet->loadView('kardex/ajax/reportekardexProductoTerminado')->with('lskardex',$ls_producto)
                                                            ->with('saldo_inicial',$saldo_inicial);       
                });
            }

        })->export('xls');
    }

    public function ListarPTInicial($cod_empr,$cod_centro,$codProceso,$codFam,$fec_ini){             
    
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC ALM.OBTENER_SALDO_KX @EMPRESA = ?,
                                        @CENTRO = ?, @FECHA = ?, @COD_FAMILIA = ?, @NOM_MAQ = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $codFam ,PDO::PARAM_STR);     
        $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);         
        $stmt->execute();
        return $stmt;
    }
    
    public function ListarPT($cod_empr,$cod_centro,$fec_ini, $fec_fin){          

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_PT @COD_EMPR = ?,
                                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);         
        $stmt->execute();
        return $stmt;
    }
    
    public function LlenarRegistroKx($row){

        $registro 	=	new ALMRegistroKardex;
        $registro->TIPO = $row["TIPO"];
        $registro->MES = $row["MES"];
        $registro->FEC_EMISION = $row["FEC_EMISION"];
        $registro->TIP_DOC = $row["TIP_DOC"];
        $registro->NRO_SERIE = $row["NRO_SERIE"];
        $registro->NRO_PROCESO = $row["NRO_PROCESO"];
        $registro->OPERACION = $row["OPERACION"];
        $registro->RUC = $row["RUC"];
        $registro->CLIENTE = $row["CLIENTE"];
        $registro->COD_EMPR = $row["COD_EMPR"];
        $registro->COD_CENTRO = $row["COD_CENTRO"];
        $registro->CAN_PRODUCTO = $row["CAN_PRODUCTO"];
        $registro->CAN_PRECIO_COSTO = $row["CAN_PRECIO_COSTO"];
        $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
        $registro->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
        $registro->NOM_CENTRO = $row["NOM_CENTRO"];
        $registro->COD_MOVIMIENTO = '';
        $registro->COD_LOTE = $row["COD_LOTE"];
        $registro->COD_ALMACEN = $row["COD_ALMACEN"];
        $registro->COD_ACTIVO = 1;     
        $registro->FEC_USUARIO_CREADO = $row["FEC_USUARIO_CREA_AUD"]; 
        $registro->save();
        return $registro;
    }
    
    public function GenerarKardexPT(){       
        try {
           // DB::beginTransaction(); 
            $fec_temp_formatted = ""; $fecha_formatted="";$registroKX="";$inicial;
          // $fecha                  =   '2024-11-02'; //$this->fechaactual;
             $fec               = new DateTime('2025-04-01');
             $fec2              = new DateTime('2025-04-30');

             $fecha 			= date_format($fec, 'd-m-Y');
             $fech22 			= date_format($fec2, 'd-m-Y');

            $codFamilia         = "FAM0000000000008";

            //$fecha = date('Y-m-d', strtotime($fec));
            
            $datos          =   $this->ListarPT('','',$fecha, $fech22)->fetchAll(PDO::FETCH_ASSOC);   
            //dd($fecha);
            $sinEncontrar = array();

            foreach ($datos as $row) {      
                
                if($row["TIPO"] == "E"){    
                    $registroKX = $this->LlenarRegistroKx($row); 
                    
                    //$fecha = $row["FEC_EMISION"];

                    $inicial 		        = 	ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha)
                                                            ->Where('IND_ACTIVO',1)
                                                            ->Where('COD_EMPR', $row["COD_EMPR"])
                                                            ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                            ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                            ->Where('COD_LOTE', $row["COD_LOTE"])
                                                            ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                            ->Where('COD_FAMILIA',$codFamilia)
                                                            ->first();
                                                         
                    if($inicial) {       
                        $cantidadARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;          
                        $canActual = isset($inicial->CAN_FIN_MAT) ? floatval($inicial->CAN_FIN_MAT) : 0;   
                                                                          
                        $inicial->CAN_FIN_MAT = $canActual+$cantidadARestar; 
                        $inicial->FEC_MODIF = $this->fechaactual;
                        $inicial->save();  

                        // Colocamos el registro kardex a que proceso pertenece
                        $registroKX->TIPO_KX = str_replace(' ', '', $inicial->NOM_MAQ);
                        $registroKX->save();  
                    }else{
                        $registro = new ALMSaldoInicialKardex();
                        $registro->COD_EMPR = $row["COD_EMPR"];
                        $registro->COD_CENTRO = $row["COD_CENTRO"];
                        $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
                        $registro->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
                        $registro->COD_FAMILIA = $codFamilia;
                        $registro->COD_LOTE = $row["COD_LOTE"];
                        $registro->COD_ALMACEN = $row["COD_ALMACEN"];
                        $registro->NOM_ALMACEN = $row["NOM_ALMACEN"];

                        if (substr($row["COD_OPERACION"], 0, 3) === "PRO" || substr($row["COD_OPERACION"], 0, 3) === "CPR") {
                            $registro->NOM_MAQ = $row["OPERACION"];  
                        }else{
                            $registro->NOM_MAQ = "MEZCLAARTESANAL"; 
                        }

                        $registro->CAN_FIN_MAT = $row["CAN_PRODUCTO"];
                        $registro->CAN_COSTO = $row["CAN_PRECIO_COSTO"];
                        $registro->IND_ACTIVO = 1;  
                        $registro->FEC_ACTIVO = $fecha;
                        $registro->FEC_MODIF = $this->fechaactual;
                        $registro->save();

                        // Colocamos el registro kardex a que proceso pertenece
                        $registroKX->TIPO_KX = str_replace(' ', '', $registro->NOM_MAQ);
                        $registroKX->save(); 
                    }
                
                }     
            }

            foreach ($datos as $row) {      
                
                if($row["TIPO"] == "S"){    
                    $registroKX = $this->LlenarRegistroKx($row); 
                                        
                    //$fecha = $row["FEC_EMISION"];

                    $inicial 		        = 	ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha)
                                                            ->Where('IND_ACTIVO',1)
                                                            ->Where('COD_EMPR', $row["COD_EMPR"])
                                                            ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                            ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                            ->Where('COD_LOTE', $row["COD_LOTE"])
                                                            ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                            ->Where('COD_FAMILIA', $codFamilia)
                                                            ->first();
                                                        
                    if($inicial){      

                        $cantidadARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;          
                        $canActual = isset($inicial->CAN_FIN_MAT) ? floatval($inicial->CAN_FIN_MAT) : 0; 
                        $fec_mov = $inicial->FEC_ACTIVO;

                        $fec_temp_formatted = DateTime::createFromFormat('Y-m-d', $fec_mov)->format('Y-m-d');
                        //$fecha_formatted = DateTime::createFromFormat('Y-m-d', $fecha)->format('Y-m-d');
                        $fecha_formatted = DateTime::createFromFormat('d-m-Y', $fecha)->format('Y-m-d');
                      
                        if($fec_temp_formatted === $fecha_formatted){
                            $inicial->CAN_FIN_MAT = $canActual-$cantidadARestar; 
                            $inicial->FEC_MODIF = $this->fechaactual;
                            $inicial->save();  

                        }else{
                            $inicial->IND_ACTIVO = 0;
                            $inicial->FEC_MODIF = $this->fechaactual;
                            $inicial->save();
        
                            $nuevoRegistro = new ALMSaldoInicialKardex();
                            $nuevoRegistro->fill($inicial->getAttributes());      
                            $nuevoRegistro->CAN_FIN_MAT = $canActual-$cantidadARestar; 
                            $nuevoRegistro->FEC_ACTIVO = $fecha;
                            $nuevoRegistro->IND_ACTIVO = 1;
                            $nuevoRegistro->FEC_MODIF = $this->fechaactual;
                            $nuevoRegistro->save();  

                        } 
                        
                        // Colocamos el registro kardex a que proceso pertenece
                        $registroKX->TIPO_KX = str_replace(' ', '', $inicial->NOM_MAQ);
                        $registroKX->save();  

                    }else{
                        array_push($sinEncontrar,$row);                      
                    }
                }
            }

            dd($sinEncontrar);            
           
           // DB::commit(); // Confirma las operaciones si todo sale bien
        } catch (\Exception $e) {
            //DB::rollBack(); // Deshace las operaciones en caso de error
            // Manejar el error
            //dd($fec_temp_formatted, $fecha_formatted,$registroKX,$inicial);    
            return response()->json(['error' => $e->getMessage()], 500);
        }

    }



}

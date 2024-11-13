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
use Hashids;
use SplFileInfo;
use Excel;
use PDO;

// @DPZ1
class ReporteContabilidadController extends Controller
{
    
	 public function actionGestionKardexCascaraContabilidad($idopcion)
	 {
   
		 /******************* validar url **********************/
		 $validarurl = $this->funciones->getUrl($idopcion,'Ver');
		 if($validarurl <> 'true'){return $validarurl;}
		 /******************************************************/
		 View::share('titulo','kardex Cascara');
   
		 $funcion 				= 	$this;
		 $idopcion 				=   0;
		 $combo_empresa          =   array('' => 'Seleccionar' , 'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.', 'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.');
   
		 $combo_centro           =   array('' => 'Seleccionar' , 'CEN0000000000001' => 'CHICLAYO', 
																 'CEN0000000000004' => 'RIOJA', 
																 'CEN0000000000006' => 'BELLAVISTA',
																 'CEN0000000000002' => 'LIMA' );
   
		 $combo_emp_sel 			=   Session::get('empresas_meta')->COD_EMPR;
		 $combo_cen_sel	        =   '';
   
		 return View::make('kardex/listakardexcascara',
						  [
							  'idopcion' 				=> $idopcion,
							  'funcion' 				=> $funcion,	
							  'combo_empresa'			=> $combo_empresa,
							  'combo_centro'			=> $combo_centro,
							  'combo_emp_sel'			=> $combo_emp_sel,
							  'combo_cen_sel'			=> $combo_cen_sel							 			 	
						  ]);	
	 }



    public function actionDescargarKardexCascaraContabilidad($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo)
    {
        if ($tipo == "CAS"){
            $this->GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro);

        }elseif($tipo == "ENV" || $tipo == "BOB"){
            $this->GenerarReporteEnvases($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo);

        }elseif($tipo == "PRT"){
            $this->GenerarReportePT($fecha_ini,$fecha_fin,$cod_empr,$cod_centro);
        }   
    }


    /*************************************  REPORTE CASCARA ***********************************************/
    public function GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro){
        
        $titulo                 =   'REPORTE ARROZ CASCARA'; 

        $datos                  =   $this->ListarArrozCascara($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
    
        $row = $datos->fetch();
        if ($row=== false) { 
                $response[] = array(
                    'error'                 => true,
                    'mensaje'               => "No se encontró"
                );
            return $response;
        }

        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($datos as $item) {
            $tipo = $item['COD_PRODUCTO'];
            $g_producto[$tipo][] = $item;
        }
                
        Excel::create($titulo, function($excel) use ($g_producto) {

            foreach($g_producto as $index => $item){

                $npestania = $item[0]["NOM_PRODUCTO"];
                              
                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => "01/01/2024",
                    "CAN_INICIAL" => 0,
                    "COS_INICIAL" => 0,
                    "TOT_INICIAL" => 0,
                ];

                $excel->sheet($npestania, function($sheet) use ($item,$saldo_inicial){
                    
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

                    $sheet->loadView('kardex/ajax/reportekardexarrozcascara')->with('lskardex',$item)
                                                            ->with('saldo_inicial',$saldo_inicial);       
                });
            }

        })->export('xls');
    }

    public function ListarArrozCascara($cod_empr,$cod_centro,$fec_ini, $fec_fin){          

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_CASCARA @COD_EMPR = ?,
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

        if ($tipo == "ENV"){
            $titulo                 =   'REPORTE ENVASES'; 
            $datos                  =   $this->ListarEnvases($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);

        }elseif($tipo == "BOB"){
            $titulo                 =   'REPORTE BOBINAS'; 
            $datos                  =   $this->ListarBobinas($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        }  

        $row = $datos->fetch();
        if ($row=== false) { 
                $response[] = array(
                    'error'                 => true,
                    'mensaje'               => "No se encontró"
                );
            return $response;
        }

        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($datos as $item) {
            $tipo = $item['COD_PRODUCTO'];
            $g_producto[$tipo][] = $item;
        }
                
        Excel::create($titulo, function($excel) use ($g_producto) {

            foreach($g_producto as $index => $item){

                //$npestania = $item[0]["NOM_PRODUCTO"];
                $cadena = $item[0]["NOM_PRODUCTO"];
                $npestania = substr($cadena, 0, 31);

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => "01/01/2024",
                    "CAN_INICIAL" => 0,
                    "COS_INICIAL" => 0,
                    "TOT_INICIAL" => 0,
                ];

                $excel->sheet($npestania, function($sheet) use ($item,$saldo_inicial){
                    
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

                    $sheet->loadView('kardex/ajax/reportekardexenvases')->with('lskardex',$item)
                                                            ->with('saldo_inicial',$saldo_inicial);       
                });
            }

        })->export('xls');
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


  public function GenerarReportePT($fecha_ini,$fecha_fin,$cod_empr,$cod_centro){
        
        $titulo                 =   ''; 
        $datos                  =    [];

        $titulo                 =   'REPORTE PRODUCTO TERMINADO'; 
        $datos                  =   $this->ListarPT($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
       
        $row = $datos->fetch();
        if ($row=== false) { 
                $response[] = array(
                    'error'                 => true,
                    'mensaje'               => "No se encontró"
                );
            return $response;
        }

        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($datos as $item) {
            $tipo = $item['COD_PRODUCTO'];
            $g_producto[$tipo][] = $item;
        }
                
        Excel::create($titulo, function($excel) use ($g_producto) {

            foreach($g_producto as $index => $item){

                //$npestania = $item[0]["COD_PRODUCTO"];
                $cadena = $item[0]["NOM_PRODUCTO"];
                $npestania = str_replace("/", "%",substr($cadena, 0, 31));

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => "01/01/2024",
                    "CAN_INICIAL" => 0,
                    "COS_INICIAL" => 0,
                    "TOT_INICIAL" => 0,
                ];

                $excel->sheet($npestania, function($sheet) use ($item,$saldo_inicial){
                    
                    $sheet->setWidth('A', 20);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 30);
                    $sheet->setWidth('G', 40);
                    $sheet->setWidth('H', 20);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 20);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);

                    $sheet->loadView('kardex/ajax/reportekardexProductoTerminado')->with('lskardex',$item)
                                                            ->with('saldo_inicial',$saldo_inicial);       
                });
            }

        })->export('xls');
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



}

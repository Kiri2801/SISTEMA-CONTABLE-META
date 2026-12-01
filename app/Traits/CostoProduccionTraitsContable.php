<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use App\Modelos\ALMSaldoInicialKardex;
use App\Modelos\ALMRegistroKardexCascara;
use App\Modelos\WEBKardexSaldoCascara;
use App\Modelos\WEBCostoProduccionDetalle;
use App\Modelos\CMPDetalleProducto;
use Excel;
use DateTime;
use PDO;

trait CostoProduccionTraitsContable
{    

    public function ListarMovimientoInventarioCascara($cod_empr,$cod_centro,$fec_ini,$fec_fin){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_INV_CTBLE @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?,  @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);   
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);        
        $stmt->execute();
        return $stmt;
    }

    
    public function LlenarRegistroKxCascara($row){

        $registro 	=	new ALMRegistroKardexCascara;
        $registro->TIPO = $row["TIPO"];
        $registro->MES = $row["MES"];
        $registro->FEC_EMISION = $row["FEC_EMISION"];
        //$registro->TIP_DOC = $row["TIP_DOC"];
        $registro->NRO_SERIE = ''; //$row["NRO_DOC"];
        $registro->NRO_PROCESO = $row["DOCUMENTO"];
        $registro->OPERACION = $row["TIP_OPE"];
        $registro->RUC = $row["RUC"];
        $registro->CLIENTE = $row["TXT_EMPR_EMISOR"];
        $registro->COD_EMPR = $row["COD_EMPR"];
        $registro->COD_CENTRO = $row["COD_CENTRO"];
        $registro->CAN_PRODUCTO = $row["CAN_PRODUCTO"];
        $registro->CAN_PRECIO_COSTO = $row["CAN_PRECIO_UNIT_IGV"];
        $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
        $registro->NOM_PRODUCTO = $row["TXT_NOMBRE_PRODUCTO"];
        $registro->NOM_CENTRO = $row["NOM_CENTRO"];
        $registro->COD_MOVIMIENTO = '';
        $registro->COD_LOTE = $row["LOTE"];;
        $registro->COD_ALMACEN = '';
        $registro->COD_ACTIVO = 1;     
        $registro->FEC_USUARIO_CREADO = $row["FEC_USUARIO_CREA_AUD"]; 
        $registro->COD_PRODUCCION = ''; 
        $registro->ORDEN_REF = $row["NRO_ORDEN"];        
        $registro->COD_REGISTRO_INVENTARIO = $row["COD_DOCUMENTO_CTBLE"]; 
        $registro->TIPO_KX = str_replace(' ', '', $row["TIPO_KX"]);
         $registro->save();
        return $registro;
    }


    public function LlenarMateriaPrimaKardexCascara($cod_empr,$cod_centro,$fecha_ini,$fecha_fin){
   
        // 0. Cargar cascarilla por empresa y centro en el mes que se está procesando
        if (method_exists($this, 'CargarCascarillaKardex')) {
            $this->CargarCascarillaKardex($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);
        }

        $fec_temp_formatted = ""; $fecha_formatted="";$registroKX="";$inicial;
        $fec               = new DateTime($fecha_ini);
        $fec2              = new DateTime($fecha_fin);

        $fecha 			   = date_format($fec, 'd-m-Y');
        $fech22 		   = date_format($fec2, 'd-m-Y');

        $sinEncontrar = array();

        $datos                  =   $this->ListarMovimientoInventarioCascara($cod_empr,$cod_centro,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC); 
        $funcion                =   $this;
                
        $datos = array_values($datos);

        foreach ($datos as $row) {   
             
            // $procesado = ALMRegistroKardexCascara::Where('COD_REGISTRO_INVENTARIO',$row["COD_DOCUMENTO_CTBLE"])->first();
            // if($procesado){
            //     continue; // ya fue procesado
            // }
            
            $fecha_operar = (new DateTime($row["FEC_EMISION"]))->format('d-m-Y');

            if($row["TIPO"] == "E"){

                // validamos si es union
                if($row['TIP_MOV'] == "EUN"){
                    // BUSCAMOS EL LOTE UNIDO Y RECALCULAMOS EL COSTO
                    $unido = $this->ObtenerCostoUnionKxCtble($row);  
                    if($unido){
                        $row["CAN_PRECIO_COSTO"] = $unido->CAN_COSTO;
                    }
                } 

                // -----------------------------------------------------------------------
                // VALIDACIÓN: Ingreso por Transferencia Local con lote genérico
                // Si el lote es el lote genérico '0000000000000000' y la operación es
                // algún tipo de TRANSFERENCIA LOCAL, se traza el origen real del
                // movimiento para obtener el TIPO_KX del kardex de procedencia y
                // obligar a que el ingreso entre al mismo kardex del que salió.
                // -----------------------------------------------------------------------
                if (
                    trim($row["LOTE"]) === '0000000000000000' &&
                    stripos($row["TIP_OPE"], 'TRANSFERENCIA LOCAL') !== false
                ) {
                    $codRegistroInventario = $row["COD_DOCUMENTO_CTBLE"];

                    $tipoKxOrigen = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 KX.TIPO_KX
                        FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RII
                        INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     RFI ON RII.COD_ORDEN               = RFI.COD_TABLA
                        INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPL ON RFI.COD_TABLA_ASOC           = TPL.COD_TABLA
                        INNER JOIN ALM.REGISTRO_INVENTARIO(NOLOCK) RIS ON TPL.COD_TABLA_ASOC           = RIS.COD_ORDEN
                        INNER JOIN ALM.REGISTRO_KARDEX(NOLOCK)      KX  ON RIS.COD_REGISTRO_INVENTARIO = KX.COD_REGISTRO_INVENTARIO
                        WHERE RII.COD_REGISTRO_INVENTARIO = ?
                          AND TPL.COD_TABLA_ASOC LIKE '%OS%'
                          AND RFI.COD_ESTADO = 1
                          AND TPL.COD_ESTADO = 1
                          AND RIS.COD_PRODUCTO = RII.COD_PRODUCTO
                          AND (RII.COD_LOTE = '0000000000000000' OR RIS.COD_LOTE = RII.COD_LOTE)
                    ", [$codRegistroInventario]);

                    if ($tipoKxOrigen && !empty($tipoKxOrigen->TIPO_KX)) {
                        // Forzamos el TIPO_KX al del kardex de origen para que el
                        // ingreso entre al mismo proceso del que se emitió la salida
                        $row["TIPO_KX"] = $tipoKxOrigen->TIPO_KX;
                    }
                }
                // -----------------------------------------------------------------------

                $registroKX = $this->LlenarRegistroKxCascara($row); 
               
                // guardamos el salddo en kardex general de producto
                $this->LlenarKardexSaldoCtble($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $registroKX->TIPO_KX, $row["CAN_PRODUCTO"], $row["CAN_PRECIO_UNIT_IGV"],$row["FEC_EMISION"]);
                

            }elseif($row["TIPO"] == "S"){                    

                // buscamos is el lote le pertenece a una union para sacarle el tipo_kx y asi restar del saldo correcto
                if($row['TIP_MOV'] == "SMQ"){                    
                    $ubicacion = ALMRegistroKardexCascara::Where('COD_LOTE',$row["LOTE"])
                                                    ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                    ->where('COD_EMPR', $row["COD_EMPR"])
                                                    ->where('COD_CENTRO', $row["COD_CENTRO"])
                                                    ->where('TIPO', 'S')
                                                    ->first();
                    if($ubicacion){
                        $row["TIPO_KX"] = $ubicacion->TIPO_KX;
                    }else{
                        // buscamos el origen del lote en si es union
                        $LoteUnion = DB::table('CMP.ORDEN_PRODUCTO_LOTE')
                                        ->where('TXT_REFERENCIA', $row['LOTE'])
                                        ->where('COD_ESTADO', 1)
                                        ->first();
                        if($LoteUnion){
                            $row["TIPO_KX"] = "CASCARA_UNION";  
                        }else{                            
                            $row["TIPO_KX"] = "CASCARA";  
                        }
                    }
                }

                $registroKX = $this->LlenarRegistroKxCascara($row);      

                // guardamos el salddo en kardex general de producto
                $kxs   = $this->funciones->ObtenerKardexSaldoCtble($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $registroKX->TIPO_KX, $row["FEC_EMISION"]);
                if($kxs){
                    $fec_mo = $kxs->fecha;
                    $fec_emi = $row["FEC_EMISION"];
                    
                    if($fec_mo === $fec_emi){
                        $kxs->cantidad = $kxs->cantidad - $row["CAN_PRODUCTO"];
                        if($kxs->cantidad < 0){
                            if($row['TIP_MOV'] == "CPT"){
                                // dd("Error: Fecha:igual: La cantidad en kardex no puede ser menor a cero.", $kxs, $registroKX);                                    
                            }                                
                        }
                        $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                        $kxs->fec_mod = $this->fechaactual;
                        $kxs->save();

                    }else{
                        $nuevoRegistro = new WEBKardexSaldoCascara();
                        $nuevoRegistro->fill($kxs->getAttributes());  
                        
                        $nuevoRegistro->cantidad = $kxs->cantidad - $row["CAN_PRODUCTO"];
                            if($nuevoRegistro->cantidad < 0){
                                if($row['TIP_MOV'] == "CPT"){
                                // dd("Error: Fecha:diferente: La cantidad en kardex no puede ser menor a cero.", $kxs, $registroKX);                                    
                            }  
                        }
                        $nuevoRegistro->total = $nuevoRegistro->cantidad * $kxs->costo_uni;
                        $nuevoRegistro->fec_mod = $this->fechaactual;
                        $nuevoRegistro->fecha = $fec_emi;
                        $nuevoRegistro->save();                 
                    } 
                }             
            }
        }    
    }

    public function ObtenerCostoUnionKxCtble($row){
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerCostoUnionKxCtble @COD_LOTE = ?');                
        $stmt->bindParam(1, $row['COD_LOTE']  ,PDO::PARAM_STR);    
        $stmt->execute();
        $resultado = $stmt->fetch(PDO::FETCH_OBJ);
        return $resultado;
    }
    

    public function LlenarKardexSaldoCtble($cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $can_producto, $can_precio_costo,$fecha) {

        $kxs   = $this->funciones->ObtenerKardexSaldoCtble($cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $fecha);
        if($kxs) {
            $fec_mov = $kxs->fecha;
           // $fec_temp_formatted = DateTime::createFromFormat('Y-m-d', $fec_mov)->format('Y-m-d');
           // $fecha_formatted = DateTime::createFromFormat('d-m-Y', $fecha)->format('Y-m-d');
            
            if($fec_mov === $fecha){
                $kxs->cantidad = $kxs->cantidad + $can_producto;
                if($kxs->cantidad <= 0){                   
                    $costo_uni = $kxs->costo_uni;  
                }else{
                    $costo_uni = ($kxs->total + ($can_producto * $can_precio_costo)) / ($kxs->cantidad);  
                }              
                if (stripos((string)$costo_uni, 'e') !== false) {
                    $costo_uni = sprintf('%.10f', $costo_uni);
                }
                $kxs->costo_uni = $costo_uni;
                $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                $kxs->fec_mod = $this->fechaactual;
                $kxs->save();

            }else{
                $nuevoRegistro = new WEBKardexSaldoCascara();
                $nuevoRegistro->fill($kxs->getAttributes());  
                
                $nuevoRegistro->cantidad = $kxs->cantidad + $can_producto;

                // if($nuevoRegistro->cantidad <= 0){
                //     dd("Error: La cantidad en kardex no puede ser menor o igual a cero.", $nuevoRegistro, $nuevoRegistro->cantidad , $kxs->cantidad,$cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $can_producto, $can_precio_costo,$fecha);
                // }
                 if($nuevoRegistro->cantidad <= 0){                   
                    $costo_uni = $nuevoRegistro->costo_uni;  
                }else{
                    $costo_uni = ($nuevoRegistro->total + ($can_producto * $can_precio_costo)) / ($nuevoRegistro->cantidad);
                }  
                
                if (stripos((string)$costo_uni, 'e') !== false) {
                    $costo_uni = sprintf('%.10f', $costo_uni);
                }
                $nuevoRegistro->costo_uni = $costo_uni;
                $nuevoRegistro->total = $nuevoRegistro->cantidad * $nuevoRegistro->costo_uni;
                $nuevoRegistro->fec_mod = $this->fechaactual;
                $nuevoRegistro->fecha = $fecha;
                $nuevoRegistro->save();                 
            } 
            
        }else{
            $kxs1 = new WEBKardexSaldoCascara();
            $kxs1->empresa_id = $cod_empresa;
            $kxs1->centro_id = $cod_centro;
            $kxs1->producto_id = $cod_producto;
            $kxs1->proceso = $tipo_kx;
            $kxs1->fecha = $fecha;
            $kxs1->cantidad = $can_producto;
            $kxs1->costo_uni = $can_precio_costo;
            $kxs1->total = $kxs1->cantidad * $kxs1->costo_uni;
            $kxs1->fec_mod = $this->fechaactual;
            $kxs1->activo = 1;
            $kxs1->save();
        }
    }


}
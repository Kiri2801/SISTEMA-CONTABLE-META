<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;


use App\Modelos\WEBCuentaContable;
use App\Modelos\ALMProducto;
use App\Modelos\CONPeriodo;
use App\Modelos\WEBViewMigrarVenta;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\WEBHistorialMigrar;
use App\Modelos\CMPDetalleProducto;
use App\Modelos\WEBProductoEmpresa;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\CMPCategoria;

use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\WEBAsiento;
use App\Modelos\STDEmpresa;


use ZipArchive;
use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use PDO;

use Carbon\Carbon;

trait ReporteFinanciamientoTraits
{

    private function fin_ordenarResultados($resultados) {
        usort($resultados, function($a, $b) {
            // Ordenar por BANCO (ascendente)
            if ($a['cabecera']['BANCO'] != $b['cabecera']['BANCO']) {
                return strcmp($a['cabecera']['BANCO'], $b['cabecera']['BANCO']);
            }
            
            // Si mismo banco, ordenar por FEC_DESEMBOLSO (ascendente)
            return strcmp($a['cabecera']['FEC_DESEMBOLSO'], $b['cabecera']['FEC_DESEMBOLSO']);
        });
        
        return $resultados;
    }

    private function generarDetallesPagare($item, $DTEA, $CAPITAL,$fecha_fin)
    {
        $detalles = [];
        $fecha_registro = $item["FEC_REGISTRO"]; // Ej: "2024-07-10"
        $nroPagare = trim((string)$item["NRO_PAGARE"]);
        $fecha_pago = "";

        $configiracion_fin = DB::table('FIN_CONFIGURACION')
                            ->where('ID_DOCUMENTO','=', $nroPagare)
                            ->where('COD_EMPRESA', Session::get('empresas_meta')->COD_EMPR)
                            ->where('COD_ESTADO', 1)
                            ->first();

        if(count($configiracion_fin)>0){
            $fecha_vencimiento = $configiracion_fin->FECHA_PAGO; // Ej: "2025-01-01"
            $fecha_pago = $configiracion_fin->FECHA_PAGO;
        }else{
            $fecha_vencimiento = $item["FEC_VENCIMIENTO"]; // Ej: "2025-01-01" 
        }

        $fechaActual = \Carbon\Carbon::parse($fecha_registro);
        $fechafinMes = \Carbon\Carbon::parse($fecha_vencimiento)->startOfMonth();

        // Inicializar la suma acumulada
        $SUMA = 0;
        $contador = 0;

        // Crear una copia para iterar
        $fechaIteracion = $fechaActual->copy();

        while ($fechaIteracion <= $fechafinMes) {
            // Determinar si es el último mes
            $esUltimoMes = $fechaIteracion->equalTo($fechafinMes);
            
            // Calcular fecha de pago
            if ($esUltimoMes) {
                // En el último mes, usar la fecha de vencimiento
                $fechaTranscurridaPago = \Carbon\Carbon::parse($fecha_vencimiento);
                // Calcular diferencia de días
                $diasSegunPeriodo = $fechaIteracion->diffInDays($fechaTranscurridaPago) + 1;
            } else {
                if ($contador == 0) {
                    // Primer mes: desde fecha_registro hasta fin de mes
                    $fechaTranscurridaPago = $fechaIteracion->copy()->endOfMonth();
                    $diasSegunPeriodo = $fechaIteracion->diffInDays($fechaTranscurridaPago);
                } else {
                    // Meses siguientes: desde inicio de mes hasta fin de mes
                    $fechaTranscurridaPago = $fechaIteracion->copy()->endOfMonth();
                    $diasSegunPeriodo = $fechaIteracion->copy()->startOfMonth()->diffInDays($fechaTranscurridaPago) + 1;
                }
            }
            
            // CALCULAR PARTICIPACIÓN
            $PARTICIPACION = round((($CAPITAL + $SUMA) * pow(1 + ($DTEA/100), $diasSegunPeriodo)) - ($CAPITAL + $SUMA), 2);

            $detalles[] = [
                'FECHA_TRANSCURRIDA' => $fechaIteracion->format('Y-m-d'),
                'FECHA_TRANSCURRIDA_PAGO' => $fechaTranscurridaPago->format('Y-m-d'),
                'DIAS_SEGUN_PERIODO' => $diasSegunPeriodo,
                'PARTICIPACION' => $PARTICIPACION,
                'SUMA_ACUMULADA' => $SUMA,
                'ES_ULTIMO_MES' => $esUltimoMes,
                'CONTADOR' => $contador
            ];

            // Acumular la participación para el siguiente período
            $SUMA += $PARTICIPACION;

            // Avanzar al siguiente mes correctamente
            $fechaIteracion = $fechaIteracion->copy()->addMonthNoOverflow()->startOfMonth();
            $contador++;
        }

        
        //$fecha_vencimiento = $fecha_fin; // Ej: "2025-01-01"
        // Convertir a objetos Carbon
        // $fechaActual = \Carbon\Carbon::parse($fecha_registro);
        // $fechafinMes = \Carbon\Carbon::parse($fecha_vencimiento)->startOfMonth();

        // // Inicializar la suma acumulada
        // $SUMA = 0;
        // $contador = 0;
        // while ($fechaActual <= $fechafinMes) {
        //     // Determinar si es el último mes
        //     $esUltimoMes = $fechaActual->equalTo($fechafinMes);
            
        //     // Calcular fecha de pago
        //     if ($esUltimoMes) {
        //         // En el último mes, usar la fecha de vencimiento
        //         $fechaTranscurridaPago = \Carbon\Carbon::parse($fecha_vencimiento);
        //         // Calcular diferencia de días
        //         $diasSegunPeriodo = $fechaActual->diffInDays($fechaTranscurridaPago) + 1;

        //     } else {

        //         if ($contador==0) {
        //             // En meses intermedios, usar el fin de mes
        //             $fechaTranscurridaPago = $fechaActual->copy()->endOfMonth();
        //             // Calcular diferencia de días
        //             $diasSegunPeriodo = $fechaActual->diffInDays($fechaTranscurridaPago);
        //         }else{
        //             // En meses intermedios, usar el fin de mes
        //             $fechaTranscurridaPago = $fechaActual->copy()->endOfMonth();
        //             // Calcular diferencia de días
        //             $diasSegunPeriodo = $fechaActual->diffInDays($fechaTranscurridaPago) + 1;
        //         }

        //     }
            

        //     // CALCULAR PARTICIPACIÓN
        //     $PARTICIPACION = round((($CAPITAL + $SUMA) * pow(1 + ($DTEA/100) , $diasSegunPeriodo)) - ($CAPITAL + $SUMA),2);

        //     $detalles[] = [
        //         'FECHA_TRANSCURRIDA' => $fechaActual->format('Y-m-d'),
        //         'FECHA_TRANSCURRIDA_PAGO' => $fechaTranscurridaPago->format('Y-m-d'),
        //         'DIAS_SEGUN_PERIODO' => $diasSegunPeriodo,
        //         'PARTICIPACION' => $PARTICIPACION,
        //         'SUMA_ACUMULADA' => $SUMA, // Para debugging
        //         'ES_ULTIMO_MES' => $esUltimoMes
        //     ];

        //     // Acumular la participación para el siguiente período
        //     $SUMA += $PARTICIPACION;

        //     $fechaActual->addMonth()->startOfMonth();
        //     $contador = $contador + 1;

        // }
        return $detalles;
    }


    public function rf_lista_financiamiento($fecha_inicio, $fecha_fin, $cod_empresa)
    {

        $IND_TIPO_OPERACION = 'GEN';
        $COD_CATEGORIA_TIPO_PAGARE = 'TPG0000000000001';
        // Formato específico para smalldatetime de SQL Server
        $fecha_inicio_formateada = \Carbon\Carbon::parse($fecha_inicio)->format('d-m-Y 00:00:00');
        $fecha_fin_formateada = \Carbon\Carbon::parse($fecha_fin)->format('d-m-Y 23:59:59');

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC CON.PAGARE_LISTAR
                                                            @IND_TIPO_OPERACION = ?,
                                                            @COD_EMPR = ?,
                                                            @COD_CATEGORIA_TIPO_PAGARE = ?,
                                                            @FEC_REGISTRO = ?,
                                                            @FEC_REGISTRO_FIN = ?
                                                            ');

        $stmt->bindParam(1, $IND_TIPO_OPERACION, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $COD_CATEGORIA_TIPO_PAGARE, PDO::PARAM_STR);
        $stmt->bindParam(4, $fecha_inicio_formateada, PDO::PARAM_STR);
        $stmt->bindParam(5, $fecha_fin_formateada, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    


}

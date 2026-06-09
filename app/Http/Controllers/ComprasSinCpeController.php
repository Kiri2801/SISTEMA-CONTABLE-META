<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;

class ComprasSinCpeController extends Controller
{
    public function actionListarComprasSinCpe($idopcion)
    {
        View::share('titulo', 'Reporte de Compras Sin CPE');

        return View::make('comprassincpe/gestion_compras_sin_cpe', [
            'idopcion'     => $idopcion,
            'ajax'         => true
        ]);
    }

    private function getQuery()
    {
        return "
select  
EMP.NOM_EMPR,
CEN.NOM_CENTRO,
DOC.COD_DOCUMENTO_CTBLE,
DOC.NRO_SERIE,
DOC.NRO_DOC,
DOC.TXT_CATEGORIA_TIPO_DOC AS TIPO_DOC,
DOC.TXT_EMPR_EMISOR as EMPR_EMISOR,
doc.FEC_EMISION,
DOC.TXT_CATEGORIA_MONEDA as MONEDA,
DOC.CAN_TOTAL,
SALDO.CAN_SALDO_CAPITAL,
USU.NOM_TRABAJADOR AS REGISTRADOR_POR

from 

CMP.DOCUMENTO_CTBLE DOC
LEFT JOIN STD.EMPRESA EMP ON DOC.COD_EMPR=EMP.COD_EMPR
LEFT JOIN ALM.CENTRO CEN ON DOC.COD_CENTRO=CEN.COD_CENTRO

LEFT JOIN SGD.USUARIO USU ON DOC.COD_USUARIO_CREA_AUD=USU.COD_USUARIO

-- 👇 AQUI TRAEMOS EL SALDO CALCULADO
LEFT JOIN (
    SELECT 
        HB.COD_DOCUMENTO_CTBLE,
        SUM(
            CASE 
                WHEN CO.COD_CATEGORIA_MONEDA='MON0000000000001' 
                    THEN HB.CAN_IMPORTE - ISNULL(HPK.PAGO,0)
                ELSE 
                    HB.CAN_IMPORTE_ME - ISNULL(HPK.PAGO,0)
            END
        ) AS CAN_SALDO_CAPITAL
    FROM CMP.HABILITACION HB (NOLOCK)

    INNER JOIN CMP.CONTRATO CO (NOLOCK) 
        ON HB.COD_CONTRATO = CO.COD_CONTRATO

    LEFT JOIN (
        SELECT 
            COD_CONTRATO_ASOC,
            COD_CULTIVO_ASOC,
            COD_HABILITACION_ASOC,
            SUM(CAN_PAGO) AS PAGO
        FROM CMP.HABILITACION_PAGO (NOLOCK)
        WHERE COD_ESTADO=1 
        AND FEC_PAGO <= GETDATE()
        AND COD_CATEGORIA_TIPO_PAGO IN ('TPH0000000000001','TPH0000000000003')
        GROUP BY COD_CONTRATO_ASOC,COD_CULTIVO_ASOC,COD_HABILITACION_ASOC
    ) HPK 
    ON HPK.COD_CONTRATO_ASOC = HB.COD_CONTRATO
    AND HPK.COD_CULTIVO_ASOC = HB.COD_CULTIVO
    AND HPK.COD_HABILITACION_ASOC = HB.COD_HABILITACION

    WHERE HB.COD_ESTADO = 1
    AND HB.IND_MATERIAL_SERVICIO = 'S'
    AND HB.IND_AUTORIZACION = 0

    GROUP BY HB.COD_DOCUMENTO_CTBLE
) SALDO 
    ON DOC.COD_DOCUMENTO_CTBLE =SALDO.COD_DOCUMENTO_CTBLE 

where COD_CATEGORIA_TIPO_DOC  in ('TDO0000000000092','TDO0000000000068','TDO0000000000069')
AND DOC.COD_EMPR = ?
AND SALDO.CAN_SALDO_CAPITAL >0
        ";
    }

    public function actionAjaxReporteComprasSinCpe(Request $request)
    {
        $idopcion     = $request['idopcion'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            $lista_reporte = DB::connection('sqlsrv')->select($this->getQuery(), 
                [$cod_empr]
            );

            return View::make('comprassincpe/ajax/areportecomprassincpe', [
                'lista_reporte' => $lista_reporte,
                'idopcion'      => $idopcion,
                'ajax'          => true
            ]);

        } catch (\Exception $e) {
            Log::error("Error en Reporte Compras Sin CPE: " . $e->getMessage());
            return "<div class='alert alert-danger'>Error al ejecutar el reporte: " . $e->getMessage() . "</div>";
        }
    }

    public function actionDescargarExcelComprasSinCpe(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            $lista_reporte = DB::connection('sqlsrv')->select($this->getQuery(), 
                [$cod_empr]
            );

            $nombre_archivo = "Reporte_Compras_Sin_CPE_" . date('Ymd_His') . ".xlsx";
            $writer = WriterEntityFactory::createXLSXWriter();
            $writer->openToBrowser($nombre_archivo);

            $style_header = (new StyleBuilder())
                ->setFontBold()
                ->setFontSize(12)
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(Color::rgb(31, 82, 115)) // Azul oscuro
                ->setCellAlignment(CellAlignment::CENTER)
                ->build();

            $headers = [];
            if(count($lista_reporte) > 0) {
                $headers = array_keys((array)$lista_reporte[0]);
            } else {
                $headers = ['Sin Datos'];
            }
            
            // Convert to upper case headers
            $headers = array_map('strtoupper', $headers);

            $header_row = WriterEntityFactory::createRowFromArray($headers, $style_header);
            $writer->addRow($header_row);

            $style_row = (new StyleBuilder())->setFontSize(10)->build();

            if(count($lista_reporte) > 0) {
                foreach ($lista_reporte as $item) {
                    $data_row = array_values((array)$item);
                    $row = WriterEntityFactory::createRowFromArray($data_row, $style_row);
                    $writer->addRow($row);
                }
            } else {
                $row = WriterEntityFactory::createRowFromArray(['No se encontraron registros.'], $style_row);
                $writer->addRow($row);
            }

            $writer->close();
            exit;

        } catch (\Exception $e) {
            return back()->with('errorurl', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}

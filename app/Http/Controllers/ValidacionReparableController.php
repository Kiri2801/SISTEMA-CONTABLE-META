<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use App\Modelos\CONPeriodo;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;

class ValidacionReparableController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;

    public function actionListarValidacionReparables($idopcion = '')
    {
        View::share('titulo', 'Validación y Corrección de Asientos Reparables');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $this->anio ?? date('Y');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable($cod_empr);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $cod_empr)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->all();

        $combo_estados = [
            'INCONSISTENTES'           => '⚠️ Solo Inconsistentes (A corregir)',
            'TODOS'                    => '📋 Todos los Documentos',
            'DUPLICIDAD_GASTO'         => '🔴 Duplicidad: Compra + Reparable (sin reversión)',
            'REVERSION_HUERFANA'       => '🔴 Reversión Huérfana (sin reparable activo)',
            'REVERSION_HUERFANA_TOTAL' => '🔴 Reversión Huérfana Total',
            'ASIENTOS_DUPLICADOS'      => '🟡 Asientos Duplicados',
            'CORRECTO'                 => '🟢 Correctos',
        ];

        return View::make('compras/validacionreparable', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $combo_anio_pc,
            'combo_periodo' => $combo_periodo,
            'combo_estados' => $combo_estados,
            'anio'          => $anio,
            'sel_periodo'   => '',
            'sel_estado'    => 'INCONSISTENTES',
            'ajax'          => true,
        ]);
    }

    public function actionAjaxComboPeriodo(Request $request)
    {
        $anio = $request['anio'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $periodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $cod_empr)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->get();

        $output = '<option value="">(TODOS LOS PERIODOS)</option>';
        foreach ($periodos as $p) {
            $output .= '<option value="' . $p->COD_PERIODO . '">' . $p->TXT_NOMBRE . '</option>';
        }

        return response()->json(['html' => $output]);
    }

    private function getQueryData($cod_empr, $anio, $periodo_id = '')
    {
        $sql = "
        WITH TBL_ASIENTOS_GLOBAL AS (
            SELECT 
                AST.COD_ASIENTO,
                AST.COD_PERIODO,
                AST.TXT_REFERENCIA,
                AST.COD_CATEGORIA_TIPO_ASIENTO,
                AST.TXT_CATEGORIA_TIPO_ASIENTO,
                AST.TXT_GLOSA,
                AST.FEC_ASIENTO,
                AST.CAN_TOTAL_DEBE,
                AST.CAN_TOTAL_HABER,
                AST.TXT_EMPR_CLI,
                PER.COD_MES,
                PER.COD_ANIO,
                PER.TXT_NOMBRE AS NOM_PERIODO,
                CASE 
                    WHEN AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' AND AST.TXT_GLOSA NOT LIKE '%reparable%' AND AST.TXT_GLOSA NOT LIKE '%reversion%' THEN 'COMPRAS'
                    WHEN AST.TXT_GLOSA LIKE '%reparable%' AND AST.TXT_GLOSA NOT LIKE '%reversion%' THEN 'REPARABLES'
                    WHEN AST.TXT_GLOSA LIKE '%reparable%' AND AST.TXT_GLOSA LIKE '%reversion%' THEN 'REPARABLES_REV'
                    ELSE 'OTROS'
                END AS TIPO_ASIENTO_GRUPO
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN CON.PERIODO (NOLOCK) PER ON PER.COD_PERIODO = AST.COD_PERIODO
            WHERE AST.TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO'
              AND AST.COD_ESTADO = 1
              AND PER.COD_EMPR = ?
              AND PER.COD_ANIO = ?
        ),
        TBL_AGRUPACION AS (
            SELECT 
                G.TXT_REFERENCIA,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'COMPRAS' THEN 1 END) AS CANT_COMPRAS,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'OTROS' THEN 1 END) AS CANT_OTROS,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES' THEN 1 END) AS CANT_REPARABLES,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES_REV' THEN 1 END) AS CANT_REPARABLES_REV,
                
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'COMPRAS' THEN G.COD_ASIENTO END) AS COD_ASIENTO_COMPRA,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'OTROS' THEN G.COD_ASIENTO END) AS COD_ASIENTO_OTRO,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES' THEN G.COD_ASIENTO END) AS COD_ASIENTO_REPARABLE,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES_REV' THEN G.COD_ASIENTO END) AS COD_ASIENTO_REPARABLE_REV,

                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'COMPRAS' THEN G.NOM_PERIODO END) AS PERIODO_COMPRA_NOM,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'OTROS' THEN G.NOM_PERIODO END) AS PERIODO_OTRO_NOM,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES' THEN G.NOM_PERIODO END) AS PERIODO_REPARABLE_NOM,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES_REV' THEN G.NOM_PERIODO END) AS PERIODO_REPARABLE_REV_NOM,

                MAX(G.TXT_EMPR_CLI) AS PROVEEDOR,
                MAX(G.CAN_TOTAL_DEBE) AS TOTAL_DOC,

                MAX(CASE WHEN ? = '' OR G.COD_PERIODO = ? THEN 1 ELSE 0 END) AS TIENE_EN_PERIODO
            FROM TBL_ASIENTOS_GLOBAL G
            GROUP BY G.TXT_REFERENCIA
        )
        SELECT 
            A.*,
            FE.SERIE,
            FE.NUMERO,
            FE.FEC_VENTA as FEC_EMISION,
            FE.RZ_PROVEEDOR,
            FE.TXT_REPARABLE,
            FE.IND_REPARABLE,
            CASE 
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES >= 1 AND A.CANT_REPARABLES_REV = 0 
                    THEN 'DUPLICIDAD_GASTO'
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 
                    THEN 'REVERSION_HUERFANA'
                WHEN A.CANT_COMPRAS = 0 AND A.CANT_OTROS = 0 AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 
                    THEN 'REVERSION_HUERFANA_TOTAL'
                WHEN A.CANT_REPARABLES > 1 OR A.CANT_REPARABLES_REV > 1 
                    THEN 'ASIENTOS_DUPLICADOS'
                ELSE 'CORRECTO'
            END AS ESTADO_DIAGNOSTICO,
            CASE 
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES >= 1 AND A.CANT_REPARABLES_REV = 0 
                    THEN A.COD_ASIENTO_REPARABLE
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 
                    THEN A.COD_ASIENTO_REPARABLE_REV
                WHEN A.CANT_COMPRAS = 0 AND A.CANT_OTROS = 0 AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 
                    THEN A.COD_ASIENTO_REPARABLE_REV
                ELSE ''
            END AS ASIENTO_A_ANULAR,
            CASE 
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES >= 1 AND A.CANT_REPARABLES_REV = 0 
                    THEN 'ANULAR_REPARABLE'
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 
                    THEN 'ANULAR_REVERSION'
                WHEN A.CANT_COMPRAS = 0 AND A.CANT_OTROS = 0 AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 
                    THEN 'ANULAR_REVERSION'
                ELSE ''
            END AS ACCION_SUGERIDA
        FROM TBL_AGRUPACION A
        LEFT JOIN FE_DOCUMENTO (NOLOCK) FE ON FE.ID_DOCUMENTO = A.TXT_REFERENCIA
        WHERE A.TIENE_EN_PERIODO = 1
        ORDER BY A.TXT_REFERENCIA;
        ";

        return DB::connection('sqlsrv')->select($sql, [
            $cod_empr,
            $anio,
            $periodo_id ?? '',
            $periodo_id ?? ''
        ]);
    }

    public function actionAjaxListaValidacionReparables(Request $request)
    {
        $idopcion = $request['idopcion'] ?? '';
        $anio = $request['anio'] ?? date('Y');
        $periodo_id = $request['periodo_id'] ?? '';
        $estado_filtro = $request['estado_filtro'] ?? 'INCONSISTENTES';
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            $todos_documentos = $this->getQueryData($cod_empr, $anio, $periodo_id);

            // Calcular KPIs
            $kpi_total = count($todos_documentos);
            $kpi_correctos = 0;
            $kpi_duplicidad = 0;
            $kpi_reversion_huerfana = 0;
            $kpi_duplicados = 0;

            foreach ($todos_documentos as $doc) {
                if ($doc->ESTADO_DIAGNOSTICO === 'CORRECTO') {
                    $kpi_correctos++;
                } elseif ($doc->ESTADO_DIAGNOSTICO === 'DUPLICIDAD_GASTO') {
                    $kpi_duplicidad++;
                } elseif ($doc->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA' || $doc->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA_TOTAL') {
                    $kpi_reversion_huerfana++;
                } elseif ($doc->ESTADO_DIAGNOSTICO === 'ASIENTOS_DUPLICADOS') {
                    $kpi_duplicados++;
                }
            }

            $kpi_inconsistentes = $kpi_duplicidad + $kpi_reversion_huerfana + $kpi_duplicados;

            // Filtrar según el estado seleccionado
            $lista_filtrada = array_filter($todos_documentos, function ($doc) use ($estado_filtro) {
                if ($estado_filtro === 'TODOS') {
                    return true;
                }
                if ($estado_filtro === 'INCONSISTENTES') {
                    return $doc->ESTADO_DIAGNOSTICO !== 'CORRECTO';
                }
                if ($estado_filtro === 'REVERSION_HUERFANA') {
                    return $doc->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA' || $doc->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA_TOTAL';
                }
                return $doc->ESTADO_DIAGNOSTICO === $estado_filtro;
            });

            return View::make('compras/ajax/alistavalidacionreparable', [
                'lista_documentos'   => array_values($lista_filtrada),
                'kpi_total'          => $kpi_total,
                'kpi_correctos'      => $kpi_correctos,
                'kpi_inconsistentes' => $kpi_inconsistentes,
                'kpi_duplicidad'     => $kpi_duplicidad,
                'kpi_reversion'      => $kpi_reversion_huerfana,
                'kpi_duplicados'     => $kpi_duplicados,
                'idopcion'           => $idopcion,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxListaValidacionReparables: " . $e->getMessage());
            return "<div class='alert alert-danger'><i class='mdi mdi-alert-circle'></i> Error al consultar validación de reparables: " . $e->getMessage() . "</div>";
        }
    }

    public function actionAjaxAnularAsientoReparable(Request $request)
    {
        $cod_asiento = trim($request['cod_asiento'] ?? '');
        $txt_referencia = trim($request['txt_referencia'] ?? '');
        $motivo = $request['motivo'] ?? 'Corrección de Asiento Inconsistente (Validación Reparables)';

        if (empty($cod_asiento)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Código de asiento no especificado.'
            ], 400);
        }

        $usuario_id = Session::get('usuario_meta')->id ?? 'ADMIN';
        $fecha_aud = date('Ymd H:i:s');

        DB::connection('sqlsrv')->beginTransaction();
        try {
            // Verificar existencia
            $asiento = DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->first();

            if (!$asiento) {
                DB::connection('sqlsrv')->rollBack();
                return response()->json([
                    'status'  => 'error',
                    'message' => "El asiento $cod_asiento no existe."
                ], 404);
            }

            if ($asiento->COD_ESTADO == 0) {
                DB::connection('sqlsrv')->rollBack();
                return response()->json([
                    'status'  => 'warning',
                    'message' => "El asiento $cod_asiento ya se encuentra anulado."
                ]);
            }

            // Desactivar movimientos
            DB::connection('sqlsrv')->table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->update([
                    'COD_ESTADO'            => 0,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id,
                    'FEC_USUARIO_MODIF_AUD' => $fecha_aud,
                ]);

            // Desactivar cabecera de asiento
            DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->update([
                    'COD_ESTADO'            => 0,
                    'IND_ANULADO'           => 1,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id,
                    'FEC_USUARIO_MODIF_AUD' => $fecha_aud,
                ]);

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'status'      => 'success',
                'cod_asiento' => $cod_asiento,
                'message'     => "El asiento $cod_asiento ha sido anulado correctamente."
            ]);

        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error("Error al anular asiento $cod_asiento: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Error al anular asiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxAnularAsientosReparablesLote(Request $request)
    {
        $asientos = $request['asientos'] ?? [];

        if (empty($asientos) || !is_array($asientos)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No se seleccionaron asientos para anular.'
            ], 400);
        }

        $usuario_id = Session::get('usuario_meta')->id ?? 'ADMIN';
        $fecha_aud = date('Ymd H:i:s');
        $anulados_count = 0;

        DB::connection('sqlsrv')->beginTransaction();
        try {
            foreach ($asientos as $cod_asiento) {
                $cod_asiento = trim($cod_asiento);
                if (empty($cod_asiento)) continue;

                DB::connection('sqlsrv')->table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO', $cod_asiento)
                    ->where('COD_ESTADO', 1)
                    ->update([
                        'COD_ESTADO'            => 0,
                        'COD_USUARIO_MODIF_AUD' => $usuario_id,
                        'FEC_USUARIO_MODIF_AUD' => $fecha_aud,
                    ]);

                $updated = DB::connection('sqlsrv')->table('WEB.asientos')
                    ->where('COD_ASIENTO', $cod_asiento)
                    ->where('COD_ESTADO', 1)
                    ->update([
                        'COD_ESTADO'            => 0,
                        'IND_ANULADO'           => 1,
                        'COD_USUARIO_MODIF_AUD' => $usuario_id,
                        'FEC_USUARIO_MODIF_AUD' => $fecha_aud,
                    ]);

                if ($updated > 0) {
                    $anulados_count++;
                }
            }

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'status'  => 'success',
                'count'   => $anulados_count,
                'message' => "Se anularon con éxito $anulados_count asiento(s) inconsistente(s)."
            ]);

        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error("Error en anulación por lote: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Error durante la anulación por lote: ' . $e->getMessage()
            ], 500);
        }
    }

    public function actionExcelValidacionReparables(Request $request)
    {
        $anio = $request['anio'] ?? date('Y');
        $periodo_id = $request['periodo_id'] ?? '';
        $estado_filtro = $request['estado_filtro'] ?? 'TODOS';
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            $todos_documentos = $this->getQueryData($cod_empr, $anio, $periodo_id);

            // Filtrar según el estado seleccionado
            $lista_filtrada = array_filter($todos_documentos, function ($doc) use ($estado_filtro) {
                if ($estado_filtro === 'TODOS') return true;
                if ($estado_filtro === 'INCONSISTENTES') return $doc->ESTADO_DIAGNOSTICO !== 'CORRECTO';
                if ($estado_filtro === 'REVERSION_HUERFANA') return $doc->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA' || $doc->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA_TOTAL';
                return $doc->ESTADO_DIAGNOSTICO === $estado_filtro;
            });

            $nombre_archivo = "Validacion_Reparables_" . Session::get('empresas_meta')->NOM_EMPR . "_" . date('Ymd_His') . ".xlsx";
            $writer = WriterEntityFactory::createXLSXWriter();
            $writer->openToBrowser($nombre_archivo);

            $style_header = (new StyleBuilder())
                ->setFontBold()
                ->setFontSize(11)
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(Color::rgb(29, 58, 109))
                ->setCellAlignment(CellAlignment::CENTER)
                ->build();

            $cabecera = [
                'ID REFERENCIA',
                'SERIE',
                'NUMERO',
                'FECHA EMISIÓN',
                'PROVEEDOR',
                'ASIENTO COMPRA',
                'PERIODO COMPRA',
                'ASIENTO REPARABLE',
                'PERIODO REPARABLE',
                'ASIENTO REVERSIÓN',
                'PERIODO REVERSIÓN',
                'DIAGNÓSTICO',
                'ASIENTO A ANULAR',
                'ACCIÓN SUGERIDA'
            ];

            $row_header = WriterEntityFactory::createRowFromArray($cabecera, $style_header);
            $writer->addRow($row_header);

            foreach ($lista_filtrada as $d) {
                $fila = [
                    $d->TXT_REFERENCIA ?? '',
                    $d->SERIE ?? '',
                    $d->NUMERO ?? '',
                    !empty($d->FEC_EMISION) ? date('d/m/Y', strtotime($d->FEC_EMISION)) : '',
                    trim($d->RZ_PROVEEDOR ?? $d->PROVEEDOR ?? ''),
                    $d->COD_ASIENTO_COMPRA ?? $d->COD_ASIENTO_OTRO ?? '',
                    $d->PERIODO_COMPRA_NOM ?? $d->PERIODO_OTRO_NOM ?? '',
                    $d->COD_ASIENTO_REPARABLE ?? '',
                    $d->PERIODO_REPARABLE_NOM ?? '',
                    $d->COD_ASIENTO_REPARABLE_REV ?? '',
                    $d->PERIODO_REPARABLE_REV_NOM ?? '',
                    $d->ESTADO_DIAGNOSTICO ?? '',
                    $d->ASIENTO_A_ANULAR ?? '',
                    $d->ACCION_SUGERIDA ?? '',
                ];
                $writer->addRow(WriterEntityFactory::createRowFromArray($fila));
            }

            $writer->close();
            exit;

        } catch (\Exception $e) {
            Log::error("Error en actionExcelValidacionReparables: " . $e->getMessage());
            return redirect()->back()->with('error', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}


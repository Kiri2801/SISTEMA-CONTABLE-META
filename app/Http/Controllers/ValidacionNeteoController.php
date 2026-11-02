<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use App\Modelos\CONPeriodo;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBCuentaContable;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ComprasTraits;
use App\Traits\ItfTraits;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;

class ValidacionNeteoController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use ComprasTraits;
    use ItfTraits;

    /**
     * Vista principal de la pantalla de Validación y Neteo de Cuentas (IGV / ITF)
     */
    public function actionListarValidacionNeteo($idopcion = '')
    {
        View::share('titulo', 'Validación y Neteo de Cuentas (Reversión IGV e ITF)');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $this->anio ?? date('Y');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable($cod_empr);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $periodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $cod_empr)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->get();

        $combo_periodo = ['0' => '(TODOS LOS MESES DEL AÑO)'];
        foreach ($periodos as $p) {
            $combo_periodo[$p->COD_MES] = $p->TXT_NOMBRE;
        }

        $combo_impuesto = [
            'TODO' => '🔍 Todos los Impuestos (IGV 401161 e ITF 401811)',
            'IGV'  => '📋 Reversión IGV Compras (Cuenta 401161)',
            'ITF'  => '🏦 Regularización ITF Bancos (Cuenta 401811)',
        ];

        $combo_estados = [
            'INCONSISTENCIAS' => '⚠️ Solo Inconsistencias (A Corregir / Descuadrados)',
            'TODOS'           => '📋 Todos los Registros',
            'FALTA_REVERSION' => '🔴 Pendientes de Revertir / Provisionar',
            'DUPLICADOS'      => '🟡 Asientos Duplicados',
            'NETEADO'         => '🟢 Neteados Correctamente (Saldo 0)',
        ];

        return View::make('contabilidad/validacionneteo', [
            'idopcion'       => $idopcion,
            'combo_anio_pc'  => $combo_anio_pc,
            'combo_periodo'  => $combo_periodo,
            'combo_impuesto' => $combo_impuesto,
            'combo_estados'  => $combo_estados,
            'anio'           => $anio,
            'sel_mes'        => 0,
            'sel_impuesto'   => 'TODO',
            'sel_estado'     => 'INCONSISTENCIAS',
            'ajax'           => true,
        ]);
    }

    /**
     * AJAX para recargar combo de períodos al cambiar año
     */
    public function actionAjaxComboPeriodo(Request $request)
    {
        $anio = $request['anio'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $periodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $cod_empr)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->get();

        $output = '<option value="0">(TODOS LOS MESES DEL AÑO)</option>';
        foreach ($periodos as $p) {
            $output .= '<option value="' . $p->COD_MES . '">' . $p->TXT_NOMBRE . '</option>';
        }

        return response()->json(['html' => $output]);
    }

    /**
     * Ejecuta el Stored Procedure de validación de neteo
     */
    private function ejecutarSpValidacionNeteo($cod_empr, $anio, $mes, $tipo_impuesto, $tipo_listado)
    {
        $sql = "SET NOCOUNT ON; EXEC [WEB].[VALIDAR_NETEO_REVERSIONES_IGV_ITF] 
                @COD_EMPR = ?, 
                @COD_ANIO = ?, 
                @COD_MES = ?, 
                @TIPO_IMPUESTO = ?, 
                @TIPO_LISTADO = ?";

        return DB::connection('sqlsrv')->select($sql, [
            $cod_empr,
            (int)$anio,
            (int)$mes,
            $tipo_impuesto,
            $tipo_listado
        ]);
    }

    /**
     * AJAX que carga la grilla y los KPIs de neteo
     */
    public function actionAjaxBuscarValidacionNeteo(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $request['anio'] ?? date('Y');
        $mes = (int)($request['mes'] ?? 0);
        $tipo_impuesto = $request['tipo_impuesto'] ?? 'TODO';
        $filtro_estado = $request['filtro_estado'] ?? 'INCONSISTENCIAS';
        $idopcion = $request['idopcion'] ?? '';

        try {
            // 1. Obtener Resumen / KPIs por cuenta
            $resumen = $this->ejecutarSpValidacionNeteo($cod_empr, $anio, $mes, $tipo_impuesto, 'RESUMEN');

            // 2. Obtener Detalle de transacciones
            $detalle = $this->ejecutarSpValidacionNeteo($cod_empr, $anio, $mes, $tipo_impuesto, 'DETALLE');

            // 3. Filtrar según estado seleccionado
            $detalle_filtrado = array_filter($detalle, function ($d) use ($filtro_estado) {
                if ($filtro_estado === 'TODOS') return true;
                if ($filtro_estado === 'INCONSISTENCIAS') return $d->ESTADO_NETEO !== 'NETEADO';
                if ($filtro_estado === 'FALTA_REVERSION') {
                    return in_array($d->ESTADO_NETEO, ['FALTA_REVERSION', 'FALTA_ASIENTO_ITF']);
                }
                if ($filtro_estado === 'DUPLICADOS') {
                    return in_array($d->ESTADO_NETEO, ['REVERSION_DUPLICADA', 'ASIENTO_ITF_DUPLICADO']);
                }
                if ($filtro_estado === 'NETEADO') return $d->ESTADO_NETEO === 'NETEADO';
                return true;
            });

            // Separar listas por impuesto para pestañas
            $lista_igv = [];
            $lista_itf = [];
            foreach ($detalle_filtrado as $d) {
                if ($d->TIPO_IMPUESTO === 'IGV') {
                    $lista_igv[] = $d;
                } else {
                    $lista_itf[] = $d;
                }
            }

            return View::make('contabilidad/ajax/alistavalidacionneteo', [
                'resumen'       => $resumen,
                'lista_igv'     => array_values($lista_igv),
                'lista_itf'     => array_values($lista_itf),
                'tipo_impuesto' => $tipo_impuesto,
                'filtro_estado' => $filtro_estado,
                'idopcion'      => $idopcion,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxBuscarValidacionNeteo: " . $e->getMessage());
            return "<div class='alert alert-danger'><i class='mdi mdi-alert-circle'></i> Error al consultar validación de neteo: " . $e->getMessage() . "</div>";
        }
    }

    /**
     * Revertir IGV de una compra individual
     */
    public function actionAjaxRevertirIgvIndividual(Request $request)
    {
        $cod_asiento = trim($request['cod_asiento'] ?? '');

        if (empty($cod_asiento)) {
            return response()->json(['status' => 'error', 'message' => 'Código de asiento de compra no especificado.'], 400);
        }

        try {
            DB::connection('sqlsrv')->statement("SET NOCOUNT ON; EXEC [WEB].[APLICAR_REVERSION_COMPRA_IGV] @cod_asiento = ?", [$cod_asiento]);

            return response()->json([
                'status'  => 'success',
                'message' => "Se generó con éxito el asiento de reversión de IGV para la compra $cod_asiento."
            ]);
        } catch (\Exception $e) {
            Log::error("Error al revertir IGV compra $cod_asiento: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Error al generar reversión: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Revertir IGV en lote para múltiples compras seleccionadas
     */
    public function actionAjaxRevertirIgvLote(Request $request)
    {
        $asientos = $request['asientos'] ?? [];

        if (empty($asientos) || !is_array($asientos)) {
            return response()->json(['status' => 'error', 'message' => 'No se seleccionaron compras para revertir.'], 400);
        }

        $exitosos = 0;
        $errores = [];

        foreach ($asientos as $cod_asiento) {
            $cod_asiento = trim($cod_asiento);
            if (empty($cod_asiento)) continue;

            try {
                DB::connection('sqlsrv')->statement("SET NOCOUNT ON; EXEC [WEB].[APLICAR_REVERSION_COMPRA_IGV] @cod_asiento = ?", [$cod_asiento]);
                $exitosos++;
            } catch (\Exception $e) {
                $errores[] = "$cod_asiento: " . $e->getMessage();
                Log::error("Error en lote reversión compra $cod_asiento: " . $e->getMessage());
            }
        }

        return response()->json([
            'status'   => 'success',
            'count'    => $exitosos,
            'errores'  => $errores,
            'message'  => "Se procesaron con éxito $exitosos reversión(es) de IGV." . (count($errores) > 0 ? " Hubo " . count($errores) . " fallos." : "")
        ]);
    }

    /**
     * Genera asiento de regularización de gasto ITF para una operación bancaria individual
     */
    public function actionAjaxGenerarItfIndividual(Request $request)
    {
        $cod_operacion = trim($request['cod_operacion_caja'] ?? '');

        if (empty($cod_operacion)) {
            return response()->json(['status' => 'error', 'message' => 'Código de operación bancaria no especificado.'], 400);
        }

        $res = $this->generarAsientoGastoItfOperacion($cod_operacion);
        if ($res['status'] === 'success') {
            return response()->json($res);
        } else {
            return response()->json($res, 500);
        }
    }

    /**
     * Genera asientos de gasto ITF en lote para múltiples operaciones bancarias
     */
    public function actionAjaxGenerarItfLote(Request $request)
    {
        $operaciones = $request['operaciones'] ?? [];

        if (empty($operaciones) || !is_array($operaciones)) {
            return response()->json(['status' => 'error', 'message' => 'No se seleccionaron operaciones para procesar.'], 400);
        }

        $exitosos = 0;
        $errores = [];

        foreach ($operaciones as $cod_operacion) {
            $cod_operacion = trim($cod_operacion);
            if (empty($cod_operacion)) continue;

            $res = $this->generarAsientoGastoItfOperacion($cod_operacion);
            if ($res['status'] === 'success') {
                $exitosos++;
            } else {
                $errores[] = "$cod_operacion: " . $res['message'];
            }
        }

        return response()->json([
            'status'  => 'success',
            'count'   => $exitosos,
            'errores' => $errores,
            'message' => "Se generaron $exitosos asiento(s) de gasto ITF con éxito." . (count($errores) > 0 ? " Hubo " . count($errores) . " fallos." : "")
        ]);
    }

    /**
     * Lógica contable para generar el asiento de diario de ITF (641201 / 401811 / 979112 / 791101)
     */
    private function generarAsientoGastoItfOperacion($cod_operacion)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario_id = Session::get('usuario_meta')->id ?? 'ADMIN';

        // 1. Obtener datos de la operación bancaria y su asiento de banco
        $op = DB::connection('sqlsrv')->table('TES.OPERACION_CAJA as OC')
            ->leftJoin('TES.CAJA_BANCO as CB', 'CB.COD_CAJA_BANCO', '=', 'OC.COD_CAJA_BANCO')
            ->where('OC.COD_OPERACION_CAJA', $cod_operacion)
            ->first();

        if (!$op) {
            return ['status' => 'error', 'message' => "Operación $cod_operacion no encontrada en TES.OPERACION_CAJA."];
        }

        // Buscar el asiento de banco para heredar período y monto
        $ast_banco = DB::connection('sqlsrv')->table('WEB.asientos as AST')
            ->join('WEB.asientomovimientos as MOV', 'MOV.COD_ASIENTO', '=', 'AST.COD_ASIENTO')
            ->where('AST.TXT_REFERENCIA', $cod_operacion)
            ->where('AST.COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000002')
            ->where('AST.COD_ESTADO', 1)
            ->where('MOV.COD_ESTADO', 1)
            ->where('MOV.TXT_CUENTA_CONTABLE', '401811')
            ->select('AST.*', 'MOV.CAN_DEBE_MN', 'MOV.CAN_DEBE_ME')
            ->first();

        if (!$ast_banco) {
            return ['status' => 'error', 'message' => "No se encontró asiento de banco activo con cuenta 401811 para la operación $cod_operacion."];
        }

        $monto_mn = (float)$ast_banco->CAN_DEBE_MN;
        if ($monto_mn <= 0) {
            $monto_mn = (float)$op->CAN_HABER_MN;
        }

        $periodo_id = $ast_banco->COD_PERIODO;
        $periodo = CONPeriodo::where('COD_PERIODO', $periodo_id)->first();
        if (!$periodo) {
            return ['status' => 'error', 'message' => "Período $periodo_id no encontrado."];
        }

        $anio = $periodo->COD_ANIO;
        $banco_nombre = trim($op->TXT_CAJA_BANCO ?? $op->TXT_BANCO ?? 'BANCOS');
        $glosa = "304S - ITF / $banco_nombre";
        $fecha_asiento = substr($periodo->FEC_FIN, 0, 10);
        $tipo_cambio = (float)($ast_banco->CAN_TIPO_CAMBIO > 0 ? $ast_banco->CAN_TIPO_CAMBIO : 3.36);
        $monto_me = ($tipo_cambio > 0) ? round($monto_mn / $tipo_cambio, 4) : 0;

        // 2. Resolver cuentas contables para el año
        $cuenta_64 = WEBCuentaContable::where('empresa_id', $cod_empr)->where('anio', $anio)->where('nro_cuenta', '641201')->first();
        $cuenta_40 = WEBCuentaContable::where('empresa_id', $cod_empr)->where('anio', $anio)->where('nro_cuenta', '401811')->first();
        $cuenta_97 = WEBCuentaContable::where('empresa_id', $cod_empr)->where('anio', $anio)->where('nro_cuenta', '979112')->first();
        $cuenta_79 = WEBCuentaContable::where('empresa_id', $cod_empr)->where('anio', $anio)->where('nro_cuenta', '791101')->first();

        if (!$cuenta_64 || !$cuenta_40) {
            return ['status' => 'error', 'message' => "No se encontraron configuradas las cuentas 641201 o 401811 para el año $anio."];
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            // Verificar si ya existe diario activo para evitar duplicar
            $existe_diario = DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('TXT_REFERENCIA', $cod_operacion)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                ->where('COD_ESTADO', 1)
                ->first();

            if ($existe_diario) {
                DB::connection('sqlsrv')->rollBack();
                return ['status' => 'warning', 'message' => "La operación $cod_operacion ya cuenta con asiento diario activo ({$existe_diario->COD_ASIENTO})."];
            }

            // Crear Cabecera Asiento Diario
            $asiento_id = $this->gn_crear_asiento_contable(
                'I',
                '',
                $cod_empr,
                'CEN0000000000001',
                $periodo_id,
                'TAS0000000000007', // DIARIO
                'DIARIO',
                '',
                $fecha_asiento,
                $glosa,
                'IACHTE0000000025', // CONFIRMADO
                'CONFIRMADO',
                'MON0000000000001',
                'SOLES',
                $tipo_cambio,
                $monto_mn,
                $monto_mn,
                '',
                '',
                '0',
                '1CIX00000816', // ASIENTO MODELO ITF
                'TES.OPERACION_CAJA',
                $cod_operacion,
                '1',
                $usuario_id,
                'PROVISION',
                'ITF',
                '',
                $banco_nombre,
                '',
                '',
                '',
                '',
                '',
                '',
                '0',
                '0',
                '',
                '',
                '',
                '',
                $fecha_asiento,
                '0'
            );

            // Crear Movimientos
            // Línea 1: 641201 (Debe)
            $this->gn_crear_detalle_asiento_contable('I', '', $cod_empr, 'CEN0000000000001', $asiento_id, $cuenta_64->id, $cuenta_64->nro_cuenta, $cuenta_64->nombre, $monto_mn, 0, $monto_me, 0, 1, '', '0', '', $cod_operacion, '1', $usuario_id, '', '');

            // Línea 2: 401811 (Haber)
            $this->gn_crear_detalle_asiento_contable('I', '', $cod_empr, 'CEN0000000000001', $asiento_id, $cuenta_40->id, $cuenta_40->nro_cuenta, $cuenta_40->nombre, 0, $monto_mn, 0, $monto_me, 2, '', '0', '', $cod_operacion, '1', $usuario_id, '', '');

            // Línea 3: 979112 (Destino Debe) si existe
            if ($cuenta_97) {
                $this->gn_crear_detalle_asiento_contable('I', '', $cod_empr, 'CEN0000000000001', $asiento_id, $cuenta_97->id, $cuenta_97->nro_cuenta, $cuenta_97->nombre, $monto_mn, 0, $monto_me, 0, 3, '', '0', '', $cod_operacion, '1', $usuario_id, '', '');
            }

            // Línea 4: 791101 (Destino Haber) si existe
            if ($cuenta_79) {
                $this->gn_crear_detalle_asiento_contable('I', '', $cod_empr, 'CEN0000000000001', $asiento_id, $cuenta_79->id, $cuenta_79->nro_cuenta, $cuenta_79->nombre, 0, $monto_mn, 0, $monto_me, 4, '', '0', '', $cod_operacion, '1', $usuario_id, '', '');
            }

            DB::connection('sqlsrv')->commit();

            return [
                'status'      => 'success',
                'cod_asiento' => $asiento_id,
                'message'     => "Se generó con éxito el asiento de gasto ITF $asiento_id para la operación $cod_operacion."
            ];

        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error("Error al generar asiento ITF para $cod_operacion: " . $e->getMessage());
            return ['status' => 'error', 'message' => 'Error al crear asiento: ' . $e->getMessage()];
        }
    }

    /**
     * Anula un asiento duplicado (de reversión de IGV o de gasto ITF)
     */
    public function actionAjaxAnularReversionDuplicada(Request $request)
    {
        $cod_asiento = trim($request['cod_asiento'] ?? '');
        $usuario_id = Session::get('usuario_meta')->id ?? 'ADMIN';
        $fecha_aud = date('Ymd H:i:s');

        if (empty($cod_asiento)) {
            return response()->json(['status' => 'error', 'message' => 'Código de asiento duplicado no especificado.'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            DB::connection('sqlsrv')->table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->where('COD_ESTADO', 1)
                ->update([
                    'COD_ESTADO'            => 0,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id,
                    'FEC_USUARIO_MODIF_AUD' => $fecha_aud,
                ]);

            DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->where('COD_ESTADO', 1)
                ->update([
                    'COD_ESTADO'            => 0,
                    'IND_ANULADO'           => 1,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id,
                    'FEC_USUARIO_MODIF_AUD' => $fecha_aud,
                ]);

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'status'  => 'success',
                'message' => "El asiento duplicado $cod_asiento ha sido anulado con éxito. El saldo de la cuenta se ha restablecido."
            ]);

        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error("Error al anular asiento duplicado $cod_asiento: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Error al anular: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Exportación de reporte a Excel con Spout
     */
    public function actionExcelValidacionNeteo(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $request['anio'] ?? date('Y');
        $mes = (int)($request['mes'] ?? 0);
        $tipo_impuesto = $request['tipo_impuesto'] ?? 'TODO';
        $filtro_estado = $request['filtro_estado'] ?? 'TODOS';

        try {
            $resumen = $this->ejecutarSpValidacionNeteo($cod_empr, $anio, $mes, $tipo_impuesto, 'RESUMEN');
            $detalle = $this->ejecutarSpValidacionNeteo($cod_empr, $anio, $mes, $tipo_impuesto, 'DETALLE');

            // Filtrar según estado
            $detalle_filtrado = array_filter($detalle, function ($d) use ($filtro_estado) {
                if ($filtro_estado === 'TODOS') return true;
                if ($filtro_estado === 'INCONSISTENCIAS') return $d->ESTADO_NETEO !== 'NETEADO';
                if ($filtro_estado === 'FALTA_REVERSION') return in_array($d->ESTADO_NETEO, ['FALTA_REVERSION', 'FALTA_ASIENTO_ITF']);
                if ($filtro_estado === 'DUPLICADOS') return in_array($d->ESTADO_NETEO, ['REVERSION_DUPLICADA', 'ASIENTO_ITF_DUPLICADO']);
                if ($filtro_estado === 'NETEADO') return $d->ESTADO_NETEO === 'NETEADO';
                return true;
            });

            $nombre_archivo = "Validacion_Neteo_IGV_ITF_" . Session::get('empresas_meta')->NOM_EMPR . "_" . date('Ymd_His') . ".xlsx";
            $writer = WriterEntityFactory::createXLSXWriter();
            $writer->openToBrowser($nombre_archivo);

            $style_header = (new StyleBuilder())
                ->setFontBold()
                ->setFontSize(11)
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(Color::rgb(29, 58, 109))
                ->setCellAlignment(CellAlignment::CENTER)
                ->build();

            // Cabecera
            $cabecera = [
                'IMPUESTO',
                'CUENTA',
                'PERÍODO',
                'DOCUMENTO / OP',
                'FECHA',
                'PROVEEDOR / BANCO',
                'ASIENTO ORIGEN',
                'TOTAL DEBE (ORIGEN)',
                'ASIENTO REVERSIÓN',
                'ASIENTO DUPLICADO',
                'TOTAL HABER (REVERSIÓN)',
                'SALDO DIFERENCIA',
                'CANT REVERSIONES',
                'ESTADO NETEO',
                'ACCIÓN SUGERIDA',
                'EXPLICACIÓN DIAGNÓSTICO'
            ];

            $writer->addRow(WriterEntityFactory::createRowFromArray($cabecera, $style_header));

            foreach ($detalle_filtrado as $d) {
                $fila = [
                    $d->TIPO_IMPUESTO,
                    $d->CUENTA_CONTABLE,
                    $d->NOM_PERIODO,
                    $d->DOCUMENTO,
                    !empty($d->FECHA) ? date('d/m/Y', strtotime($d->FECHA)) : '',
                    $d->ENTIDAD,
                    $d->COD_ASIENTO_ORIGEN,
                    (float)$d->MONTO_ORIGEN_DEBE,
                    $d->COD_ASIENTO_REVERSION,
                    $d->COD_ASIENTO_REVERSION_DUP,
                    (float)$d->MONTO_REVERSION_HABER,
                    (float)$d->DIFERENCIA_SALDO,
                    (int)$d->CANT_REVERSIONES,
                    $d->ESTADO_NETEO,
                    $d->ACCION_SUGERIDA,
                    $d->EXPLICACION_DIAGNOSTICO,
                ];
                $writer->addRow(WriterEntityFactory::createRowFromArray($fila));
            }

            $writer->close();
            exit;

        } catch (\Exception $e) {
            Log::error("Error en actionExcelValidacionNeteo: " . $e->getMessage());
            return redirect()->back()->with('error', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}


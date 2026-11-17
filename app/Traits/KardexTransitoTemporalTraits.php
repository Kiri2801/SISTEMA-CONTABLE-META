<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Modelos\ALMRegistroKardex;
use App\Modelos\ALMSaldoInicialKardex;
use App\Modelos\WEBKardexSaldo;
use DateTime;

/**
 * Trait especializado para la gestión modular y automatizada de Kardex TRÁNSITO y TEMPORAL por proceso y zona.
 * Sigue el principio de Responsabilidad Única (S.O.L.I.D.) y garantiza Cero Regresión.
 *
 * Flujo:
 * Kardex [Proceso] (Origen) >> Transito [Proceso] (Origen) >> Temporal [Proceso] (Destino)
 */
trait KardexTransitoTemporalTraits
{
    /**
     * Determina si una operación corresponde a una transferencia entre sedes de producto terminado / subproductos (no local).
     * Excluye transferencias locales y movimientos de materiales, envases o suministros.
     *
     * @param string $operacion
     * @param string|null $tipCon
     * @return bool
     */
    public function esTransferenciaEntreSedes($operacion, $tipCon = null)
    {
        $ope = strtoupper(trim((string)$operacion));

        // Debe contener TRANSFERENCIA y no ser LOCAL ni de PROPIETARIO
        if (stripos($ope, 'TRANSFERENCIA') === false
            || stripos($ope, 'LOCAL') !== false
            || stripos($ope, 'PROPIETARIO') !== false) {
            return false;
        }

        // Excluir expresamente transferencias de materiales, envases o suministros auxiliares
        if (stripos($ope, 'MATERIALES') !== false || stripos($ope, 'SUMINISTROS') !== false) {
            return false;
        }

        // Excluir si el tipo de concepto es expresamente de materiales / envases / fertilizantes
        if (!empty($tipCon) && in_array(strtoupper(trim($tipCon)), ['ENV', 'FER', 'BOB', 'MAT'])) {
            return false;
        }

        return true;
    }

    /**
     * Normaliza el nombre del proceso base eliminando prefijos de TRANSITO_ o TEMPORAL_.
     *
     * @param string $proceso
     * @return string
     */
    public function normalizarNombreProcesoBase($proceso)
    {
        $proc = strtoupper(trim(str_replace(' ', '', (string)$proceso)));
        if (empty($proc) || $proc === 'TEMPORAL' || $proc === 'TODOS' || $proc === 'SIN_PROCESO') {
            return 'PILADO';
        }

        // Remover prefijos existentes si ya los tuviera
        if (strpos($proc, 'TRANSITO_') === 0) {
            $proc = substr($proc, 9);
        } elseif (strpos($proc, 'TRANSITO') === 0) {
            $proc = substr($proc, 8);
        }

        if (strpos($proc, 'TEMPORAL_') === 0) {
            $proc = substr($proc, 9);
        } elseif (strpos($proc, 'TEMPORAL') === 0) {
            $proc = substr($proc, 8);
        }

        return !empty($proc) ? $proc : 'PILADO';
    }

    /**
     * Obtiene la clave de proceso para el Kardex de Tránsito.
     * Ej. PILADO -> TRANSITO_PILADO, COMERCIALIZACION -> TRANSITO_COMERCIALIZACION
     *
     * @param string $procesoBase
     * @return string
     */
    public function obtenerNombreProcesoTransito($procesoBase)
    {
        $base = $this->normalizarNombreProcesoBase($procesoBase);
        return 'TRANSITO_' . $base;
    }

    /**
     * Obtiene la clave de proceso para el Kardex Temporal.
     * Ej. PILADO -> TEMPORAL_PILADO, COMERCIALIZACION -> TEMPORAL_COMERCIALIZACION
     *
     * @param string $procesoBase
     * @return string
     */
    public function obtenerNombreProcesoTemporal($procesoBase)
    {
        $base = $this->normalizarNombreProcesoBase($procesoBase);
        return 'TEMPORAL_' . $base;
    }

    /**
     * Resuelve el proceso y costo de origen de una transferencia de ingreso entrante a una sede destino.
     *
     * @param array $row Fila del registro inventario / tb_DatosKardex de entrada
     * @return array [proceso, costo, registro_salida, centro_salida, fecha_salida, cantidad_salida]
     */
    public function resolverProcesoSalidaTransferencia($row)
    {
        $codRegInv   = $row["COD_REGISTRO_INVENTARIO"] ?? '';
        $codProducto = $row["COD_PRODUCTO"] ?? '';
        $codEmpr     = $row["COD_EMPR"] ?? '';
        $ordenRef    = trim($row["ORDEN_REF"] ?? '');
        $codLote     = trim($row["COD_LOTE"] ?? '');

        // 1. PRIORIDAD: Buscar la Salida por Transferencia por ORDEN_REF en ALM.REGISTRO_KARDEX
        if (!empty($ordenRef)) {
            $salidaRef = DB::connection('sqlsrv')->selectOne("
                SELECT TOP 1 R.TIPO_KX, R.CAN_PRECIO_COSTO, R.COD_REGISTRO_INVENTARIO, R.COD_CENTRO, R.FEC_EMISION, R.CAN_PRODUCTO, R.COD_LOTE
                FROM ALM.REGISTRO_KARDEX R (NOLOCK)
                INNER JOIN dbo.tb_DatosKardex D (NOLOCK) ON R.COD_REGISTRO_INVENTARIO = D.COD_REGISTRO_INVENTARIO
                WHERE D.ORDEN_REF = ?
                  AND D.TIPO = 'S'
                  AND D.COD_PRODUCTO = ?
                  AND D.COD_EMPR = ?
                  AND R.TIPO = 'S'
                  AND R.TIPO_KX NOT LIKE 'TRANSITO_%'
                  AND R.COD_ACTIVO = 1
                ORDER BY R.FEC_EMISION DESC
            ", [$ordenRef, $codProducto, $codEmpr]);

            if ($salidaRef && !empty($salidaRef->TIPO_KX)) {
                return [
                    'proceso'          => $this->normalizarNombreProcesoBase($salidaRef->TIPO_KX),
                    'costo'            => floatval($salidaRef->CAN_PRECIO_COSTO),
                    'registro_salida'  => $salidaRef->COD_REGISTRO_INVENTARIO,
                    'centro_salida'    => $salidaRef->COD_CENTRO,
                    'fecha_salida'     => $salidaRef->FEC_EMISION,
                    'cantidad_salida'  => floatval($salidaRef->CAN_PRODUCTO),
                    'lote_salida'      => $salidaRef->COD_LOTE ?? null,
                ];
            }
        }

        // 2. Trazabilidad vía CMP.REFERENCIA_ASOC (Flujo 4 saltos: OI -> GRR -> TPS -> OS -> Salida)
        if (!empty($codRegInv)) {
            $salidaAsoc4 = DB::connection('sqlsrv')->selectOne("
                SELECT TOP 1 KX.TIPO_KX, KX.CAN_PRECIO_COSTO, KX.COD_REGISTRO_INVENTARIO, KX.COD_CENTRO, KX.FEC_EMISION, KX.CAN_PRODUCTO, KX.COD_LOTE
                FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RII
                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     RFI ON RII.COD_ORDEN      = RFI.COD_TABLA
                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPL ON RFI.COD_TABLA_ASOC  = TPL.COD_TABLA
                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPS ON TPL.COD_TABLA_ASOC  = TPS.COD_TABLA
                INNER JOIN ALM.REGISTRO_INVENTARIO(NOLOCK) RIS ON TPS.COD_TABLA_ASOC  = RIS.COD_ORDEN
                INNER JOIN ALM.REGISTRO_KARDEX(NOLOCK)      KX  ON RIS.COD_REGISTRO_INVENTARIO = KX.COD_REGISTRO_INVENTARIO
                WHERE RII.COD_REGISTRO_INVENTARIO = ?
                  AND TPS.COD_TABLA_ASOC LIKE '%OS%'
                  AND RFI.COD_ESTADO = 1
                  AND TPL.COD_ESTADO = 1
                  AND RIS.COD_PRODUCTO = RII.COD_PRODUCTO
                  AND KX.TIPO = 'S'
                  AND KX.TIPO_KX NOT LIKE 'TRANSITO_%'
                  AND KX.COD_ACTIVO = 1
            ", [$codRegInv]);

            if ($salidaAsoc4 && !empty($salidaAsoc4->TIPO_KX)) {
                return [
                    'proceso'          => $this->normalizarNombreProcesoBase($salidaAsoc4->TIPO_KX),
                    'costo'            => floatval($salidaAsoc4->CAN_PRECIO_COSTO),
                    'registro_salida'  => $salidaAsoc4->COD_REGISTRO_INVENTARIO,
                    'centro_salida'    => $salidaAsoc4->COD_CENTRO,
                    'fecha_salida'     => $salidaAsoc4->FEC_EMISION,
                    'cantidad_salida'  => floatval($salidaAsoc4->CAN_PRODUCTO),
                    'lote_salida'      => $salidaAsoc4->COD_LOTE ?? null,
                ];
            }

            // Trazabilidad vía CMP.REFERENCIA_ASOC (Flujo directo 3 saltos: OI -> GRR -> OS -> Salida)
            $salidaAsoc3 = DB::connection('sqlsrv')->selectOne("
                SELECT TOP 1 KX.TIPO_KX, KX.CAN_PRECIO_COSTO, KX.COD_REGISTRO_INVENTARIO, KX.COD_CENTRO, KX.FEC_EMISION, KX.CAN_PRODUCTO, KX.COD_LOTE
                FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RII
                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     RFI ON RII.COD_ORDEN      = RFI.COD_TABLA
                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPL ON RFI.COD_TABLA_ASOC  = TPL.COD_TABLA
                INNER JOIN ALM.REGISTRO_INVENTARIO(NOLOCK) RIS ON TPL.COD_TABLA_ASOC  = RIS.COD_ORDEN
                INNER JOIN ALM.REGISTRO_KARDEX(NOLOCK)      KX  ON RIS.COD_REGISTRO_INVENTARIO = KX.COD_REGISTRO_INVENTARIO
                WHERE RII.COD_REGISTRO_INVENTARIO = ?
                  AND TPL.COD_TABLA_ASOC LIKE '%OS%'
                  AND RFI.COD_ESTADO = 1
                  AND TPL.COD_ESTADO = 1
                  AND RIS.COD_PRODUCTO = RII.COD_PRODUCTO
                  AND KX.TIPO = 'S'
                  AND KX.TIPO_KX NOT LIKE 'TRANSITO_%'
                  AND KX.COD_ACTIVO = 1
            ", [$codRegInv]);

            if ($salidaAsoc3 && !empty($salidaAsoc3->TIPO_KX)) {
                return [
                    'proceso'          => $this->normalizarNombreProcesoBase($salidaAsoc3->TIPO_KX),
                    'costo'            => floatval($salidaAsoc3->CAN_PRECIO_COSTO),
                    'registro_salida'  => $salidaAsoc3->COD_REGISTRO_INVENTARIO,
                    'centro_salida'    => $salidaAsoc3->COD_CENTRO,
                    'fecha_salida'     => $salidaAsoc3->FEC_EMISION,
                    'cantidad_salida'  => floatval($salidaAsoc3->CAN_PRODUCTO),
                    'lote_salida'      => $salidaAsoc3->COD_LOTE ?? null,
                ];
            }
        }

        // 3. Búsqueda por Lote específico si aplica
        if (!empty($codLote) && $codLote !== '0000000000000000') {
            $salidaLote = DB::connection('sqlsrv')->selectOne("
                SELECT TOP 1 KX.TIPO_KX, KX.CAN_PRECIO_COSTO, KX.COD_REGISTRO_INVENTARIO, KX.COD_CENTRO, KX.FEC_EMISION, KX.CAN_PRODUCTO, KX.COD_LOTE
                FROM ALM.REGISTRO_KARDEX(NOLOCK) KX
                WHERE KX.COD_EMPR = ?
                  AND KX.COD_PRODUCTO = ?
                  AND KX.COD_LOTE = ?
                  AND KX.TIPO = 'S'
                  AND KX.OPERACION LIKE '%TRANSFERENCIA%'
                  AND KX.TIPO_KX NOT LIKE 'TRANSITO_%'
                  AND KX.COD_ACTIVO = 1
                ORDER BY KX.FEC_EMISION DESC
            ", [$codEmpr, $codProducto, $codLote]);

            if ($salidaLote && !empty($salidaLote->TIPO_KX)) {
                return [
                    'proceso'          => $this->normalizarNombreProcesoBase($salidaLote->TIPO_KX),
                    'costo'            => floatval($salidaLote->CAN_PRECIO_COSTO),
                    'registro_salida'  => $salidaLote->COD_REGISTRO_INVENTARIO,
                    'centro_salida'    => $salidaLote->COD_CENTRO,
                    'fecha_salida'     => $salidaLote->FEC_EMISION,
                    'cantidad_salida'  => floatval($salidaLote->CAN_PRODUCTO),
                    'lote_salida'      => $salidaLote->COD_LOTE ?? null,
                ];
            }
        }

        // 4. Fallback: Si el registro ya trae proceso asignado o de lo contrario PILADO
        $procFallback = !empty($row["PROCESO"]) && $row["PROCESO"] !== 'TEMPORAL'
            ? $this->normalizarNombreProcesoBase($row["PROCESO"])
            : 'PILADO';

        return [
            'proceso'          => $procFallback,
            'costo'            => floatval($row["CAN_PRECIO_COSTO"] ?? 0),
            'registro_salida'  => null,
            'centro_salida'    => null,
            'fecha_salida'     => null,
            'cantidad_salida'  => 0,
            'lote_salida'      => null,
        ];
    }

    /**
     * Calcula una fecha de auditoría agregando un desfase en segundos (+1 segundo por defecto).
     * Mantiene los milisegundos si están presentes y permite ordenar cronológicamente
     * los registros generados de tránsito después del movimiento físico original.
     *
     * @param string|\DateTimeInterface|null $fechaBase
     * @param int $segundos
     * @return string
     */
    private function calcularFechaAuditoriaConDesfase($fechaBase, $segundos = 1)
    {
        if (empty($fechaBase)) {
            return date('Y-m-d H:i:s');
        }

        try {
            if ($fechaBase instanceof \DateTimeInterface) {
                $dt = clone $fechaBase;
            } else {
                $strFecha = trim((string)$fechaBase);
                if (strlen($strFecha) === 10) {
                    $strFecha .= ' 00:00:00';
                }
                $dt = new \DateTime($strFecha);
            }

            $sign = $segundos >= 0 ? "+{$segundos}" : "{$segundos}";
            $dt->modify("{$sign} second");

            $micro = $dt->format('u');
            if ($micro > 0) {
                return $dt->format('Y-m-d H:i:s.v');
            }

            return $dt->format('Y-m-d H:i:s');
        } catch (\Throwable $th) {
            $ts = strtotime((string)$fechaBase);
            if ($ts !== false) {
                return date('Y-m-d H:i:s', $ts + $segundos);
            }
            return date('Y-m-d H:i:s');
        }
    }

    /**
     * Registra automáticamente la ENTRADA a TRÁNSITO en la sede origen cuando sale una transferencia entre sedes.
     * Con la misma información de la salida: centro de origen, cantidad, costo unitario y fecha.
     *
     * @param array $rowSalida Datos del registro de salida
     * @param string $procesoBase Proceso de donde salió (ej. PILADO)
     * @param float $costoUnitario Costo unitario asignado
     * @param float $cantidad Cantidad transferida
     * @return ALMRegistroKardex|null
     */
    public function registrarEntradaTransitoOrigen($rowSalida, $procesoBase, $costoUnitario, $cantidad)
    {
        try {
            $tipoKxTransito = $this->obtenerNombreProcesoTransito($procesoBase);
            $codRegInv      = $rowSalida["COD_REGISTRO_INVENTARIO"] ?? '';
            $codEmpr        = $rowSalida["COD_EMPR"] ?? '';
            $codCentro      = $rowSalida["COD_CENTRO"] ?? '';
            $codProducto    = $rowSalida["COD_PRODUCTO"] ?? '';
            $fechaOperar    = $rowSalida["FEC_EMISION"] ?? date('Y-m-d');

            if (empty($codRegInv) || empty($codProducto) || $cantidad <= 0) {
                return null;
            }

            $fecAud = !empty($rowSalida["FEC_USUARIO_CREA_AUD"])
                ? $rowSalida["FEC_USUARIO_CREA_AUD"]
                : (!empty($rowSalida["FEC_USUARIO_CREADO"])
                    ? $rowSalida["FEC_USUARIO_CREADO"]
                    : (!empty($rowSalida["FEC_EMISION"])
                        ? $rowSalida["FEC_EMISION"] . ' 00:00:00'
                        : date('Y-m-d H:i:s')));
            $fecUsuarioCreado = $this->calcularFechaAuditoriaConDesfase($fecAud, 1);

            // 1. Registrar o actualizar movimiento en ALM.REGISTRO_KARDEX
            $regTransito = ALMRegistroKardex::where('COD_REGISTRO_INVENTARIO', $codRegInv)
                ->where('COD_PRODUCTO', $codProducto)
                ->where('COD_EMPR', $codEmpr)
                ->where('COD_CENTRO', $codCentro)
                ->where('TIPO_KX', $tipoKxTransito)
                ->where('TIPO', 'E')
                ->where('COD_ACTIVO', 1)
                ->first();

            if (!$regTransito) {
                $regTransito = new ALMRegistroKardex();
                $regTransito->COD_REGISTRO_INVENTARIO = $codRegInv;
                $regTransito->TIPO                    = 'E';
                $regTransito->TIPO_KX                 = $tipoKxTransito;
                $regTransito->MES                     = $rowSalida["MES"] ?? date('F');
                $regTransito->FEC_EMISION             = $fechaOperar;
                $regTransito->NRO_SERIE               = $rowSalida["NRO_DOC"] ?? '';
                $regTransito->NRO_PROCESO             = $rowSalida["NRO_PROCESO"] ?? '';
                $regTransito->OPERACION               = 'INGRESO A TRANSITO POR TRANSFERENCIA';
                $regTransito->RUC                     = $rowSalida["RUC"] ?? '';
                $regTransito->CLIENTE                 = $rowSalida["CLIENTE"] ?? 'TRANSITO INTERNO';
                $regTransito->COD_EMPR                = $codEmpr;
                $regTransito->COD_CENTRO              = $codCentro;
                $regTransito->CAN_PRODUCTO            = $cantidad;
                $regTransito->CAN_PRECIO_COSTO        = $costoUnitario;
                $regTransito->COD_PRODUCTO            = $codProducto;
                $regTransito->NOM_PRODUCTO            = $rowSalida["NOM_PRODUCTO"] ?? '';
                $regTransito->NOM_CENTRO              = $rowSalida["NOM_CENTRO"] ?? '';
                $regTransito->COD_MOVIMIENTO          = $rowSalida["COD_MOVIMIENTO"] ?? '';
                $regTransito->COD_LOTE                = $rowSalida["COD_LOTE"] ?? '0000000000000000';
                $regTransito->COD_ALMACEN             = $rowSalida["COD_ALMACEN"] ?? '';
                $regTransito->COD_ACTIVO              = 1;
                $regTransito->FEC_USUARIO_CREADO      = $fecUsuarioCreado;
                $regTransito->COD_PRODUCCION          = $rowSalida["COD_PRODUCCION"] ?? '';
                $regTransito->ORDEN_REF               = $rowSalida["ORDEN_REF"] ?? '';
                $regTransito->save();
            } else {
                $regTransito->CAN_PRODUCTO        = $cantidad;
                $regTransito->CAN_PRECIO_COSTO    = $costoUnitario;
                $regTransito->FEC_EMISION         = $fechaOperar;
                $regTransito->FEC_USUARIO_CREADO  = $fecUsuarioCreado;
                $regTransito->OPERACION           = 'INGRESO A TRANSITO POR TRANSFERENCIA';
                $regTransito->save();
            }

            // 2. Actualizar o crear saldo en ALM.SALDO_INICIAL_KARDEX
            $this->actualizarSaldoInicialTransitoTemporal(
                $codEmpr,
                $codCentro,
                $rowSalida["COD_ALMACEN"] ?? '',
                $rowSalida["NOM_ALMACEN"] ?? '',
                $codProducto,
                $rowSalida["NOM_PRODUCTO"] ?? '',
                $rowSalida["COD_FAMILIA"] ?? '',
                $rowSalida["COD_LOTE"] ?? '0000000000000000',
                $tipoKxTransito,
                $fechaOperar,
                $cantidad, // Suma stock en tránsito
                $costoUnitario,
                'E'
            );

            // 3. Actualizar saldo acumulado en WEB.kardex_saldo
            if (method_exists($this, 'LlenarKardexSaldo')) {
                $this->LlenarKardexSaldo($codEmpr, $codCentro, $codProducto, $tipoKxTransito, $cantidad, $costoUnitario, $fechaOperar);
            }

            return $regTransito;
        } catch (\Throwable $e) {
            Log::error("Error en registrarEntradaTransitoOrigen: " . $e->getMessage(), [
                'row' => $rowSalida
            ]);
            return null;
        }
    }

    /**
     * Registra la SALIDA de TRÁNSITO en la sede origen cuando la transferencia es recibida en destino.
     * Descarga el Kardex de Tránsito en el origen garantizando cuadre en cero al completarse la recepción.
     *
     * @param array $rowIngreso Datos del registro de ingreso en destino
     * @param string $procesoBase Proceso base resuelto (ej. PILADO)
     * @param float $costoUnitario Costo unitario
     * @param float $cantidad Cantidad recibida
     * @param array $salidaInfo Información de la salida resuelta
     * @return ALMRegistroKardex|null
     */
    public function registrarSalidaTransitoOrigen($rowIngreso, $procesoBase, $costoUnitario, $cantidad, $salidaInfo = [])
    {
        try {
            $tipoKxTransito = $this->obtenerNombreProcesoTransito($procesoBase);
            $codRegInvIng   = $rowIngreso["COD_REGISTRO_INVENTARIO"] ?? '';
            $codEmpr        = $rowIngreso["COD_EMPR"] ?? '';
            $codProducto    = $rowIngreso["COD_PRODUCTO"] ?? '';
            $fechaOperar    = $rowIngreso["FEC_EMISION"] ?? date('Y-m-d');

            // Centro origen de donde salió el tránsito
            $codCentroOrigen = $salidaInfo['centro_salida'] ?? null;
            if (empty($codCentroOrigen)) {
                // Si no se proporcionó, buscar centro origen por la orden de referencia
                $ordenRef = trim($rowIngreso["ORDEN_REF"] ?? '');
                if (!empty($ordenRef)) {
                    $codCentroOrigen = DB::connection('sqlsrv')->table('dbo.tb_DatosKardex')
                        ->where('ORDEN_REF', $ordenRef)
                        ->where('TIPO', 'S')
                        ->where('COD_PRODUCTO', $codProducto)
                        ->value('COD_CENTRO');
                }
            }

            if (empty($codCentroOrigen) || $cantidad <= 0) {
                return null;
            }

            // Clave única para el movimiento de descarga de tránsito
            $codRegSalidaTransito = !empty($salidaInfo['registro_salida']) ? $salidaInfo['registro_salida'] : $codRegInvIng;

            $fecAud = !empty($rowIngreso["FEC_USUARIO_CREA_AUD"])
                ? $rowIngreso["FEC_USUARIO_CREA_AUD"]
                : (!empty($rowIngreso["FEC_USUARIO_CREADO"])
                    ? $rowIngreso["FEC_USUARIO_CREADO"]
                    : (!empty($rowIngreso["FEC_EMISION"])
                        ? $rowIngreso["FEC_EMISION"] . ' 00:00:00'
                        : date('Y-m-d H:i:s')));
            $fecUsuarioCreado = $this->calcularFechaAuditoriaConDesfase($fecAud, 1);

            $loteSalidaTransito = (!empty($rowIngreso["COD_LOTE"]) && $rowIngreso["COD_LOTE"] !== '0000000000000000')
                ? $rowIngreso["COD_LOTE"]
                : (!empty($salidaInfo['lote_salida']) ? $salidaInfo['lote_salida'] : '0000000000000000');

            // 1. Registrar o actualizar salida en ALM.REGISTRO_KARDEX en el centro ORIGEN
            $regDescarga = ALMRegistroKardex::where('COD_REGISTRO_INVENTARIO', $codRegSalidaTransito)
                ->where('COD_PRODUCTO', $codProducto)
                ->where('COD_EMPR', $codEmpr)
                ->where('COD_CENTRO', $codCentroOrigen)
                ->where('TIPO_KX', $tipoKxTransito)
                ->where('TIPO', 'S')
                ->where('COD_ACTIVO', 1)
                ->first();

            if (!$regDescarga) {
                $regDescarga = new ALMRegistroKardex();
                $regDescarga->COD_REGISTRO_INVENTARIO = $codRegSalidaTransito;
                $regDescarga->TIPO                    = 'S';
                $regDescarga->TIPO_KX                 = $tipoKxTransito;
                $regDescarga->MES                     = $rowIngreso["MES"] ?? date('F');
                $regDescarga->FEC_EMISION             = $fechaOperar;
                $regDescarga->NRO_SERIE               = $rowIngreso["NRO_DOC"] ?? '';
                $regDescarga->NRO_PROCESO             = $rowIngreso["NRO_PROCESO"] ?? '';
                $regDescarga->OPERACION               = 'SALIDA DE TRANSITO POR RECEPCION EN DESTINO';
                $regDescarga->RUC                     = $rowIngreso["RUC"] ?? '';
                $regDescarga->CLIENTE                 = $rowIngreso["NOM_CENTRO"] ?? 'DESTINO';
                $regDescarga->COD_EMPR                = $codEmpr;
                $regDescarga->COD_CENTRO              = $codCentroOrigen;
                $regDescarga->CAN_PRODUCTO            = $cantidad;
                $regDescarga->CAN_PRECIO_COSTO        = $costoUnitario;
                $regDescarga->COD_PRODUCTO            = $codProducto;
                $regDescarga->NOM_PRODUCTO            = $rowIngreso["NOM_PRODUCTO"] ?? '';
                $regDescarga->NOM_CENTRO              = $rowIngreso["NOM_CENTRO"] ?? '';
                $regDescarga->COD_MOVIMIENTO          = $rowIngreso["COD_MOVIMIENTO"] ?? '';
                $regDescarga->COD_LOTE                = $loteSalidaTransito;
                $regDescarga->COD_ALMACEN             = $rowIngreso["COD_ALMACEN"] ?? '';
                $regDescarga->COD_ACTIVO              = 1;
                $regDescarga->FEC_USUARIO_CREADO      = $fecUsuarioCreado;
                $regDescarga->COD_PRODUCCION          = $rowIngreso["COD_PRODUCCION"] ?? '';
                $regDescarga->ORDEN_REF               = $rowIngreso["ORDEN_REF"] ?? '';
                $regDescarga->save();
            } else {
                $regDescarga->CAN_PRODUCTO        = $cantidad;
                $regDescarga->CAN_PRECIO_COSTO    = $costoUnitario;
                $regDescarga->FEC_EMISION         = $fechaOperar;
                $regDescarga->FEC_USUARIO_CREADO  = $fecUsuarioCreado;
                $regDescarga->COD_LOTE            = $loteSalidaTransito;
                $regDescarga->OPERACION           = 'SALIDA DE TRANSITO POR RECEPCION EN DESTINO';
                $regDescarga->save();
            }

            // 2. Descargar saldo en ALM.SALDO_INICIAL_KARDEX del centro ORIGEN
            $this->actualizarSaldoInicialTransitoTemporal(
                $codEmpr,
                $codCentroOrigen,
                $rowIngreso["COD_ALMACEN"] ?? '',
                $rowIngreso["NOM_ALMACEN"] ?? '',
                $codProducto,
                $rowIngreso["NOM_PRODUCTO"] ?? '',
                $rowIngreso["COD_FAMILIA"] ?? '',
                $rowIngreso["COD_LOTE"] ?? '0000000000000000',
                $tipoKxTransito,
                $fechaOperar,
                $cantidad, // Resta del tránsito en origen
                $costoUnitario,
                'S'
            );

            // 3. Actualizar saldo acumulado en WEB.kardex_saldo del centro ORIGEN
            if (method_exists($this, 'LlenarKardexSaldo')) {
                $this->LlenarKardexSaldo($codEmpr, $codCentroOrigen, $codProducto, $tipoKxTransito, -$cantidad, $costoUnitario, $fechaOperar);
            }

            return $regDescarga;
        } catch (\Throwable $e) {
            Log::error("Error en registrarSalidaTransitoOrigen: " . $e->getMessage(), [
                'row' => $rowIngreso
            ]);
            return null;
        }
    }

    /**
     * Actualiza o crea el registro en ALM.SALDO_INICIAL_KARDEX para un proceso de Tránsito o Temporal.
     */
    protected function actualizarSaldoInicialTransitoTemporal($codEmpr, $codCentro, $codAlmacen, $nomAlmacen, $codProducto, $nomProducto, $codFamilia, $codLote, $procesoNom, $fechaOperar, $cantidad, $costoUnitario, $tipoMov = 'E')
    {
        $fechaActualAud = $this->fechaactual ?? date('Y-m-d H:i:s');

        $inicial = ALMSaldoInicialKardex::where('FEC_ACTIVO', '<=', $fechaOperar)
            ->where('IND_ACTIVO', 1)
            ->where('COD_EMPR', $codEmpr)
            ->where('COD_CENTRO', $codCentro)
            ->where('COD_PRODUCTO', $codProducto)
            ->where('NOM_MAQ', $procesoNom)
            ->orderBy('FEC_ACTIVO', 'desc')
            ->first();

        if ($inicial) {
            $canActual = floatval($inicial->CAN_FIN_MAT ?? 0);
            $nuevaCant = ($tipoMov === 'E') ? ($canActual + $cantidad) : max(0, $canActual - $cantidad);

            $fec_mov_f = DateTime::createFromFormat('Y-m-d', $inicial->FEC_ACTIVO)->format('Y-m-d');
            $fec_op_f  = DateTime::createFromFormat('Y-m-d', $fechaOperar)->format('Y-m-d');

            if ($fec_mov_f === $fec_op_f) {
                $inicial->CAN_FIN_MAT = $nuevaCant;
                $inicial->CAN_COSTO   = $costoUnitario;
                $inicial->FEC_MODIF   = $fechaActualAud;
                $inicial->save();
            } else {
                $inicial->IND_ACTIVO = 0;
                $inicial->FEC_MODIF  = $fechaActualAud;
                $inicial->save();

                $existeMismaFecha = ALMSaldoInicialKardex::where('FEC_ACTIVO', $fechaOperar)
                    ->where('COD_EMPR', $codEmpr)
                    ->where('COD_CENTRO', $codCentro)
                    ->where('COD_PRODUCTO', $codProducto)
                    ->where('NOM_MAQ', $procesoNom)
                    ->first();

                if ($existeMismaFecha) {
                    $canExiste = ($existeMismaFecha->IND_ACTIVO == 1 && floatval($existeMismaFecha->CAN_FIN_MAT) > 0)
                        ? floatval($existeMismaFecha->CAN_FIN_MAT)
                        : max(floatval($existeMismaFecha->CAN_FIN_MAT), $canActual);
                    $existeMismaFecha->CAN_FIN_MAT = ($tipoMov === 'E') ? ($canExiste + $cantidad) : max(0, $canExiste - $cantidad);
                    $existeMismaFecha->CAN_COSTO   = $costoUnitario;
                    $existeMismaFecha->IND_ACTIVO  = 1;
                    $existeMismaFecha->FEC_MODIF   = $fechaActualAud;
                    $existeMismaFecha->save();
                } else {
                    $nuevo = new ALMSaldoInicialKardex();
                    $nuevo->fill($inicial->getAttributes());
                    $nuevo->exists      = false;
                    $nuevo->NOM_MAQ     = $procesoNom;
                    $nuevo->CAN_FIN_MAT = $nuevaCant;
                    $nuevo->CAN_COSTO   = $costoUnitario;
                    $nuevo->IND_ACTIVO  = 1;
                    $nuevo->FEC_ACTIVO  = $fechaOperar;
                    $nuevo->FEC_MODIF   = $fechaActualAud;
                    $nuevo->save();
                }
            }
        } else {
            // No existía saldo previo para este proceso
            $nuevo = new ALMSaldoInicialKardex();
            $nuevo->COD_EMPR     = $codEmpr;
            $nuevo->COD_CENTRO   = $codCentro;
            $nuevo->COD_ALMACEN  = $codAlmacen;
            $nuevo->NOM_ALMACEN  = $nomAlmacen;
            $nuevo->COD_PRODUCTO = $codProducto;
            $nuevo->NOM_PRODUCTO = $nomProducto;
            $nuevo->COD_FAMILIA  = $codFamilia;
            $nuevo->COD_LOTE     = $codLote;
            $nuevo->NOM_MAQ      = $procesoNom;
            $nuevo->CAN_FIN_MAT  = ($tipoMov === 'E') ? $cantidad : 0;
            $nuevo->CAN_COSTO    = $costoUnitario;
            $nuevo->IND_ACTIVO   = 1;
            $nuevo->FEC_ACTIVO   = $fechaOperar;
            $nuevo->FEC_MODIF    = $fechaActualAud;
            $nuevo->save();
        }
    }
}


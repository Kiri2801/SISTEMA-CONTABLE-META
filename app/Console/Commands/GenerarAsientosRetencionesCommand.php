<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class GenerarAsientosRetencionesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'retenciones:generar-asientos 
                            {--empresa= : Código de la empresa (IACHEM0000007086 o IACHEM0000010394 o vacío para todas)}
                            {--anio= : Año fiscal (ej. 2026)}
                            {--mes= : Mes fiscal (01 a 12 o vacío para todo el año)}
                            {--fec_inicio= : Fecha de inicio (YYYY-MM-DD)}
                            {--fec_fin= : Fecha de fin (YYYY-MM-DD)}
                            {--documento= : Código de documento contable de retención específico}
                            {--usuario=ADMIN : Código del usuario que realiza la operación}
                            {--prefijo_asiento=ASISLC : Prefijo del asiento contable}
                            {--prefijo_movimiento=ASISLD : Prefijo de los movimientos}
                            {--regenerar : Si se indica, inactiva los asientos existentes y los vuelve a generar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera masiva y óptimamente los asientos contables de comprobantes de retención de IGV (TDO0000000000040)';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $empresa = $this->option('empresa') ?? '';
        $anio = $this->option('anio') ?? '';
        $mes = $this->option('mes') ?? '';
        $fec_inicio = $this->option('fec_inicio');
        $fec_fin = $this->option('fec_fin');
        $documento = $this->option('documento') ?? '';
        $usuario = $this->option('usuario') ?? 'ADMIN';
        $prefijo_asiento = $this->option('prefijo_asiento') ?? 'ASISLC';
        $prefijo_movimiento = $this->option('prefijo_movimiento') ?? 'ASISLD';
        $regenerar = $this->option('regenerar') ? 1 : 0;

        // Si no se pasaron fechas ni año/mes ni documento, por defecto el año actual
        if (empty($fec_inicio) && empty($anio) && empty($documento)) {
            $anio = date('Y');
        }

        $this->info("================================================================================");
        $this->info(" GENERACIÓN OPTIMIZADA DE ASIENTOS DE RETENCIONES DE IGV (TDO0000000000040)");
        $this->info(" Empresa:     " . (empty($empresa) ? 'TODAS LAS EMPRESAS' : $empresa));
        if (!empty($documento)) {
            $this->info(" Documento:   {$documento}");
        } elseif (!empty($fec_inicio) && !empty($fec_fin)) {
            $this->info(" Rango Fecha: {$fec_inicio} al {$fec_fin}");
        } else {
            $this->info(" Período:     Año {$anio}" . (!empty($mes) ? " - Mes {$mes}" : " (Todo el año)"));
        }
        $this->info(" Prefijos:    Asiento [{$prefijo_asiento}] | Movimiento [{$prefijo_movimiento}]");
        $this->info(" Usuario:     {$usuario}");
        $this->info(" Modo:        " . ($regenerar ? 'REGENERACIÓN (Inactiva previos)' : 'SÓLO PENDIENTES / FALTANTES'));
        $this->info("================================================================================");

        try {
            $t0 = microtime(true);
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
                @COD_EMPR = ?,
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_ANIO = ?,
                @COD_MES = ?,
                @COD_DOCUMENTO = ?,
                @COD_USUARIO = ?,
                @PREFIJO_ASIENTO = ?,
                @PREFIJO_MOVIMIENTO = ?,
                @REGENERAR = ?");

            $stmt->bindParam(1, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(2, $fec_inicio, PDO::PARAM_STR);
            $stmt->bindParam(3, $fec_fin, PDO::PARAM_STR);
            $stmt->bindParam(4, $anio, PDO::PARAM_STR);
            $stmt->bindParam(5, $mes, PDO::PARAM_STR);
            $stmt->bindParam(6, $documento, PDO::PARAM_STR);
            $stmt->bindParam(7, $usuario, PDO::PARAM_STR);
            $stmt->bindParam(8, $prefijo_asiento, PDO::PARAM_STR);
            $stmt->bindParam(9, $prefijo_movimiento, PDO::PARAM_STR);
            $stmt->bindParam(10, $regenerar, PDO::PARAM_INT);

            $this->info("Ejecutando procedimiento almacenado [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]...");
            $stmt->execute();

            $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->nextRowset();
            $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $elapsed = round(microtime(true) - $t0, 3);

            if (!empty($summary) && isset($summary[0]['STATUS'])) {
                $status = $summary[0]['STATUS'];
                if ($status === 'SUCCESS') {
                    $total_asientos = $summary[0]['TOTAL_ASIENTOS_GENERADOS'] ?? 0;
                    $total_monto = number_format((float)($summary[0]['TOTAL_MONTO_RETENCION_MN'] ?? 0), 2);
                    $mensaje = $summary[0]['MENSAJE'] ?? '';

                    $this->info(" RESULTADO: [SUCCESS]");
                    $this->info(" {$mensaje}");
                    $this->info(" Asientos generados: {$total_asientos}");
                    $this->info(" Monto total (S/.):  S/ {$total_monto}");
                    $this->info(" Tiempo empleado:    {$elapsed} segundos");

                    if (!empty($details) && count($details) <= 50) {
                        $headers = ['Asiento', 'Nro Asiento', 'Empresa', 'Documento', 'Comprobante', 'Fecha', 'Moneda', 'Total Soles', 'Proveedor'];
                        $rows = [];
                        foreach ($details as $d) {
                            $rows[] = [
                                $d['COD_ASIENTO'] ?? '',
                                $d['NRO_ASIENTO'] ?? '',
                                $d['COD_EMPR'] ?? '',
                                $d['COD_DOCUMENTO'] ?? '',
                                $d['COMPROBANTE'] ?? '',
                                $d['FEC_EMISION'] ?? '',
                                $d['MONEDA'] ?? '',
                                number_format((float)($d['TOTAL_SOLES'] ?? 0), 2),
                                substr($d['PROVEEDOR'] ?? '', 0, 30)
                            ];
                        }
                        $this->table($headers, $rows);
                    } elseif (!empty($details)) {
                        $this->info(" (Se generaron " . count($details) . " asientos. Se omite la tabla completa por tamaño)");
                    }
                } else {
                    $this->error(" ERROR: " . ($summary[0]['ERROR_MSG'] ?? 'Error desconocido'));
                }
            } else {
                $this->warn("No se devolvió resumen de ejecución.");
            }

        } catch (\Exception $e) {
            $this->error("Error crítico durante la ejecución: " . $e->getMessage());
        }
    }
}

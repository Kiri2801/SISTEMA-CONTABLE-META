<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class GenerarAsientosLiquidacionesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'liquidaciones:generar-asientos 
                            {empresa : Código de la empresa (IACHEM0000007086 o IACHEM0000010394)}
                            {fec_inicio : Fecha de inicio (YYYY-MM-DD)}
                            {fec_fin : Fecha de fin (YYYY-MM-DD)}
                            {--usuario=ADMIN : Código del usuario que realiza la operación}
                            {--regenerar : Si se indica, inactiva los asientos existentes y los vuelve a generar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera masivamente los asientos contables de liquidaciones de compra faltantes (anticipos, deducciones y estándar)';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $empresa = $this->argument('empresa');
        $fec_inicio = $this->argument('fec_inicio');
        $fec_fin = $this->argument('fec_fin');
        $usuario = $this->option('usuario');
        $regenerar = $this->option('regenerar') ? 1 : 0;

        $this->info("================================================================================");
        $this->info(" GENERACIÓN MASIVA DE ASIENTOS DE LIQUIDACIONES DE COMPRA");
        $this->info(" Empresa:     {$empresa}");
        $this->info(" Rango Fecha: {$fec_inicio} al {$fec_fin}");
        $this->info(" Usuario:     {$usuario}");
        $this->info(" Modo:        " . ($regenerar ? 'REGENERACIÓN (Inactiva previos)' : 'SÓLO PENDIENTES / FALTANTES'));
        $this->info("================================================================================");

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = ?");

            $stmt->bindParam(1, $fec_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fec_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(4, $usuario, PDO::PARAM_STR);
            $stmt->bindParam(5, $regenerar, PDO::PARAM_INT);
            
            $this->info("Ejecutando procedimiento almacenado [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]...");
            $stmt->execute();

            $all_results = [];
            do {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $all_results[] = $rows;
                }
            } while ($stmt->nextRowset());

            $final = !empty($all_results) ? end($all_results) : [];
            $res = !empty($final) ? $final[0] : null;

            if ($res && isset($res['status']) && $res['status'] === 'SUCCESS') {
                $this->info("--------------------------------------------------------------------------------");
                $this->info(" Estado:                 " . $res['status']);
                $this->info(" Liquidaciones Totales:  " . ($res['total_procesados'] ?? 0));
                $this->info(" - Anticipos Puros:      " . ($res['total_anticipos'] ?? 0));
                $this->info(" - Deducciones / Bajas:  " . ($res['total_deducciones'] ?? 0));
                $this->info(" - Estándar:             " . ($res['total_estandar'] ?? 0));
                $this->info(" Total Asientos Creados: " . ($res['total_asientos_creados'] ?? 0));
                $this->info(" Mensaje:                " . ($res['mensaje'] ?? ''));
                $this->info("--------------------------------------------------------------------------------");
            } else {
                $this->error("Ocurrió un error en la ejecución:");
                $this->error(print_r($res, true));
            }

            return 0;
        } catch (\Exception $e) {
            $this->error("Excepción: " . $e->getMessage());
            return 1;
        }
    }
}

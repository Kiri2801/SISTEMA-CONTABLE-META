<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use PDO;

use App\Modelos\ProcesarKardex;

use App\Traits\ProduccionLineal;
use App\Traits\HojaCostoTraits;
use App\Traits\CostoProduccionTraits;
use App\Traits\CostoProduccionValidacionTraits;
use App\Traits\CostoProduccionRecalculoTraits;
use App\Traits\CostoProduccionRecalculoCostoServTraits;
use App\Traits\ResumenCostoProduccionTraits;
use App\Traits\ComparacionCostoProduccionTraits;
use App\Traits\CostoProduccionTraitsContable;
use App\Traits\CostoProducciondetalleMesTraits;
use App\Traits\KardexMatAuxiliaresTraits;
use App\Traits\CostoCascaraTraits;
use App\Traits\CostoMaquilaTraits;
use App\Traits\GestionHistoricoKardexTrait;

class ProcesarKardexFondoCommand extends Command
{
    use ProduccionLineal;
    use HojaCostoTraits;
    use CostoProduccionTraits;
    use CostoProduccionValidacionTraits;
    use CostoProduccionRecalculoTraits;
    use CostoProduccionRecalculoCostoServTraits;
    use ResumenCostoProduccionTraits;
    use ComparacionCostoProduccionTraits;
    use CostoProduccionTraitsContable;
    use CostoProducciondetalleMesTraits;
    use KardexMatAuxiliaresTraits;
    use CostoCascaraTraits;
    use CostoMaquilaTraits;
    use GestionHistoricoKardexTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kardex:procesar-fondo {id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Procesa Kardex (Cáscara y Maquilas) en segundo plano para el histórico indicado';

    public $funciones;
    public $inicio;
    public $fin;
    public $anio;
    public $mes;
    public $dia;
    public $prefijomaestro;
    public $fechaActual;
    public $fechaactual;
    public $array_empresas;
    public $anio_inicio;
    public $historico_proceso_id = null;

    public function __construct()
    {
        parent::__construct();
        $this->funciones = new \App\Biblioteca\Funcion();
        $fecha = new \DateTime();
        $fecha->modify('first day of this month');
        $anio = date("Y");
        $mes = date("n");
        $dia = date("d");

        $this->fechaactual    = date('d-m-Y H:i:s');
        $this->fechaActual    = date('d-m-Y H:i:s');
        $this->inicio         = date_format(date_create($fecha->format('Y-m-d')), 'd-m-Y');
        $this->fin            = date_format(date_create(date('Y-m-d')), 'd-m-Y');
        $this->anio           = $anio;
        $this->mes            = $mes;
        $this->dia            = $dia;
        $this->prefijomaestro = $this->funciones->prefijomaestra();
        $this->array_empresas = ['IACHEM0000007086', 'IACHEM0000010394'];
        $this->anio_inicio    = 2022;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Asegurar que el proceso continúe en el servidor aunque se cierre la sesión
        ignore_user_abort(true);
        set_time_limit(0);

        $id = $this->argument('id');
        $this->historico_proceso_id = $id;
        $historico = ProcesarKardex::find($id);

        if (!$historico) {
            $this->error("No se encontró el registro histórico con ID: {$id}");
            return 1;
        }

        // Si ya terminó, evitar doble ejecución
        if ($historico->estado === 'EXITOSO' || $historico->estado === 'FALLIDO') {
            $this->info("El proceso #{$id} ya se encuentra en estado: {$historico->estado}");
            return 0;
        }

        $cod_empr     = $historico->cod_empr;
        $anio         = (int)$historico->anio;
        $mes          = (int)$historico->mes;
        $fecha_ini    = $historico->fecha_ini ? date('Y-m-d', strtotime($historico->fecha_ini)) : date('Y-m-01', strtotime("$anio-$mes-01"));
        $fecha_fin    = $historico->fecha_fin ? date('Y-m-d', strtotime($historico->fecha_fin)) : date('Y-m-t', strtotime("$anio-$mes-01"));
        $tipo_proceso = $historico->tipo_proceso ?? 'COMPLETO';

        if ($cod_empr === 'TOD') {
            $aEmpresa = ['IACHEM0000007086', 'IACHEM0000010394'];
        } else {
            $aEmpresa = [$cod_empr];
        }

        $cod_centro = $historico->cod_centro ?? 'TOD';
        if (!empty($cod_centro) && $cod_centro !== 'TOD') {
            $aCentro = [$cod_centro];
        } else {
            $aCentro = [
                'CEN0000000000001',
                'CEN0000000000004',
                'CEN0000000000006',
                'CEN0000000000002',
            ];
        }

        $startTime        = microtime(true);
        $totalProcCascara = (int)($historico->registros_cascara ?? 0);
        $totalProcMaquila = (int)($historico->registros_maquila ?? 0);

        $ejecutarCascara  = ($tipo_proceso === 'COMPLETO' || $tipo_proceso === 'CASCARA');
        $ejecutarMaquilas = ($tipo_proceso === 'COMPLETO' || $tipo_proceso === 'MAQUILAS');
        $nomCentroTexto   = ($cod_centro !== 'TOD' && !empty($historico->nom_centro)) ? " | Centro: {$historico->nom_centro}" : "";
        $descTipo         = (($tipo_proceso === 'COMPLETO') ? 'Completo (Cáscara y Maquilas)' : (($tipo_proceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas')) . $nomCentroTexto;

        // Aislar salidas HTML de los traits
        ob_start();

        try {
            /*************************************************************************
             * PASO PREVIO: GESTIÓN DE HISTÓRICO DE SALDOS Y LIMPIEZA DE PERIODO
             * 1. Si NO existe backup para este (año, mes, empresas):
             *    Guarda los saldos iniciales limpios en ALM.SALDO_INICIAL_KARDEX_HISTORICO
             *    y WEB.KardexSaldoHistorico.
             * 2. Si YA existe backup (reproceso del mismo mes por 2da+ vez):
             *    Restaura los saldos antiguos guardados desde las tablas históricas.
             * 3. Limpia las tablas transaccionales del periodo a procesar:
             *    ALM.REGISTRO_KARDEX, WEB.costo_materia_prima, WEB.costo_produccion_detalle.
             *    (No se crean tablas dinámicas por mes _01, _02, etc.)
             *************************************************************************/
            $historico->update([
                'estado'      => 'EN_PROCESO',
                'etapa_fallo' => 'PREPARACION_SALDOS',
                'mensaje'     => 'Preparando saldos y limpiando tablas del periodo...'
            ]);

            $accionSaldos = $this->prepararPeriodoKardexConHistorico(
                $mes,
                $anio,
                $fecha_ini,
                $fecha_fin,
                $aEmpresa,
                $aCentro,
                $tipo_proceso
            );

            $msgSaldos = ($accionSaldos === 'RESPALDO_CREADO')
                ? 'Saldos iniciales respaldados en tablas históricas.'
                : 'Saldos restaurados desde el respaldo histórico previo (reproceso).';

            $historico->update([
                'mensaje' => "{$msgSaldos} Tablas del periodo preparadas para recálculo."
            ]);

            /*************************************************************************
             * FASE 1: PROCESAR CÁSCARA (Materia Prima)
             *************************************************************************/
            if ($ejecutarCascara) {
                $historico->update([
                    'estado'      => 'EN_PROCESO',
                    'etapa_fallo' => 'CASCARA',
                    'mensaje'     => 'Ejecutando Fase 1: Procesar Arroz Cáscara (Materia Prima)...'
                ]);

                // Recorrer empresas y centros para Cáscara
                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) {
                        $empActual = $aEmpresa[$i];
                        $cenActual = $aCentro[$j];

                        $historico->update([
                            'mensaje' => "Fase 1: Costeando Cáscara para Empresa: {$empActual} | Centro: {$cenActual}..."
                        ]);

                        if (method_exists($this, 'LlenarMateriaPrimaKardexCascaraProceso')) {
                            $cant = $this->LlenarMateriaPrimaKardexCascaraProceso(
                                $empActual,
                                $cenActual,
                                $fecha_ini,
                                $fecha_fin,
                                "1"
                            );
                            $totalProcCascara += (int)$cant;
                        }
                    }
                }

                // Sincronizar saldos de cierre para Cáscara
                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) {
                        if (method_exists($this, 'SincronizarCierreMesKardexCascara')) {
                            $this->SincronizarCierreMesKardexCascara($aEmpresa[$i], $aCentro[$j], $fecha_ini, $fecha_fin);
                        }
                    }
                }

                // Validación de compras Cuenta 201111 vs Kardex
                $resumenValidacion = [];
                for ($i = 0; $i < count($aEmpresa); $i++) {
                    $empActual = $aEmpresa[$i];
                    if (method_exists($this, 'ConciliarComprasCuenta201111')) {
                        $resCta = $this->ConciliarComprasCuenta201111($empActual, $fecha_ini, $fecha_fin);
                        $resumenValidacion[] = "Empresa {$empActual}: Coinciden {$resCta['cant_coinciden']}, Solo Kardex {$resCta['cant_solo_kardex']}, Solo Cta 201111 {$resCta['cant_solo_contable']}";
                    }
                }
                $textoValidacion = !empty($resumenValidacion) ? " | Cruce Compras Cta 201111: " . implode('; ', $resumenValidacion) : "";

                $historico->update([
                    'registros_cascara' => $totalProcCascara,
                    'mensaje'           => "Fase 1 (Cáscara) finalizada exitosamente ({$totalProcCascara} registros).{$textoValidacion}"
                ]);
            }

            /*************************************************************************
             * FASE 2: PROCESAR MAQUILAS (Productos Terminados y Procesos de Maquila)
             *************************************************************************/
            if ($ejecutarMaquilas) {
                $historico->update([
                    'estado'      => 'EN_PROCESO',
                    'etapa_fallo' => 'MAQUILAS',
                    'mensaje'     => ($ejecutarCascara ? 'Fase 1 completada. ' : '') . 'Ejecutando Fase 2: Procesar Maquilas...'
                ]);

                // 1) Modo Recálculo: 1 - Normal
                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) {
                        $empActual = $aEmpresa[$i];
                        $cenActual = $aCentro[$j];

                        $historico->update([
                            'mensaje' => "Fase 2: Costeando PT y Maquilas (Modo 1) para Empresa: {$empActual} | Centro: {$cenActual}..."
                        ]);

                        if (method_exists($this, 'ValidarYReasignarDepreciacionSinProduccion')) {
                            $this->ValidarYReasignarDepreciacionSinProduccion($empActual, $cenActual, $fecha_ini, $fecha_fin);
                        }

                        if (method_exists($this, 'LlenarMateriaPrimaKardexMaquilaProceso')) {
                            $cant = $this->LlenarMateriaPrimaKardexMaquilaProceso(
                                $empActual,
                                $cenActual,
                                $fecha_ini,
                                $fecha_fin,
                                "1"
                            );
                            $totalProcMaquila += (int)$cant;
                        } elseif (method_exists($this, 'LlenarMateriaPrimaKardex')) {
                            $this->LlenarMateriaPrimaKardex($empActual, $cenActual, $fecha_ini, $fecha_fin, "1");
                        }

                        if (method_exists($this, 'GuardarCostoProduccion')) {
                            $this->GuardarCostoProduccion($empActual, $cenActual, $mes, $anio);
                        }
                    }
                }

                // 2) Modo Recálculo: 2 - Servicios Facturados
                $sedes_validas = [];
                if (method_exists($this, 'ServiciosFacturacionEmpresaSede')) {
                    $stmt = $this->ServiciosFacturacionEmpresaSede($fecha_ini);
                    $empr_sede = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                    foreach ($empr_sede as $row) {
                        $codEmprFact = trim($row["COD_EMPR"]);
                        $codCentroFact = trim($row["COD_CENTRO"]);
                        if (in_array($codEmprFact, $aEmpresa) && in_array($codCentroFact, $aCentro)) {
                            $sedes_validas[] = $row;
                        }
                    }
                }

                if (count($sedes_validas) > 0) {
                    foreach ($sedes_validas as $row) {
                        $codEmprFact = trim($row["COD_EMPR"]);
                        $codCentroFact = trim($row["COD_CENTRO"]);

                        $historico->update([
                            'mensaje' => "Fase 2: Procesando Modo 2 (Facturación) para Empresa: {$codEmprFact} | Centro: {$codCentroFact}..."
                        ]);

                        // Restaurar saldos para esta sede directamente desde la tabla histórica (protegiendo Cáscara si aplica)
                        $this->restaurarHistoricoSaldos($mes, $anio, [$codEmprFact], [$codCentroFact], $tipo_proceso);

                        if (method_exists($this, 'LlenarMateriaPrimaKardexMaquilaProceso')) {
                            $this->LlenarMateriaPrimaKardexMaquilaProceso(
                                $codEmprFact,
                                $codCentroFact,
                                $fecha_ini,
                                $fecha_fin,
                                "2"
                            );
                        } elseif (method_exists($this, 'LlenarMateriaPrimaKardex')) {
                            $this->LlenarMateriaPrimaKardex($codEmprFact, $codCentroFact, $fecha_ini, $fecha_fin, "2");
                        }
                    }
                }

                // Sincronizar saldos de cierre para Maquilas
                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) {
                        if (method_exists($this, 'SincronizarCierreMesKardex')) {
                            $this->SincronizarCierreMesKardex($aEmpresa[$i], $aCentro[$j], $fecha_ini, $fecha_fin);
                        }
                    }
                }

                // Generar Asientos Contables para PT y Maquilas
                $historico->update([
                    'estado'      => 'EN_PROCESO',
                    'etapa_fallo' => 'ASIENTOS_CONTABLES',
                    'mensaje'     => 'Kardex finalizado. Generando asientos contables automáticos (PT y Maquilas)...'
                ]);

                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) {
                        $empActual = $aEmpresa[$i];
                        $cenActual = $aCentro[$j];
                        $nomCentroMapa = ['CEN0000000000001' => 'Chiclayo', 'CEN0000000000002' => 'Lima', 'CEN0000000000004' => 'Rioja', 'CEN0000000000006' => 'Bellavista'];
                        $nomSedeTxt = $nomCentroMapa[$cenActual] ?? $cenActual;

                        $this->actualizarAvanceFondo(95, "Sede {$nomSedeTxt}: Generando asientos contables automáticos (PT y Maquilas) (95%)...", 'ASIENTOS_CONTABLES');

                        if (method_exists($this, 'GenerarAsientosKardexMaquila')) {
                            $this->GenerarAsientosKardexMaquila($empActual, $cenActual, $fecha_ini, $fecha_fin);
                        }
                    }
                }
            }

            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            // Limpiar históricos posteriores (>= mes + 1) y guardar el cierre actual como histórico inicial del mes siguiente
            if (method_exists($this, 'actualizarHistoricoMesSiguiente')) {
                $this->actualizarHistoricoMesSiguiente($mes, $anio, $aEmpresa, $aCentro);
            }

            $elapsed = round(microtime(true) - $startTime, 2);

            $msgFinal = "Procesamiento [{$descTipo}] finalizado exitosamente en {$elapsed} seg.";
            if ($ejecutarCascara) $msgFinal .= " (Cáscara: {$totalProcCascara} regs).";
            if ($ejecutarMaquilas) $msgFinal .= " (Maquilas: {$totalProcMaquila} regs).";

            $historico->update([
                'estado'            => 'EXITOSO',
                'etapa_fallo'       => null,
                'mensaje'           => $msgFinal,
                'motivo_error'      => null,
                'registros_cascara' => $totalProcCascara,
                'registros_maquila' => $totalProcMaquila,
                'tiempo_segundos'   => $elapsed,
                'fecha_termino'     => Carbon::now(),
            ]);

            $this->info("Proceso #{$id} completado con éxito.");
            return 0;

        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            // Limpiar históricos posteriores (>= mes + 1) y guardar el cierre actual como histórico inicial del mes siguiente
            if (method_exists($this, 'actualizarHistoricoMesSiguiente')) {
                $this->actualizarHistoricoMesSiguiente($mes, $anio, $aEmpresa, $aCentro);
            }

            $elapsed = round(microtime(true) - $startTime, 2);
            $etapaFallo = $historico->etapa_fallo ?? 'PROCESAMIENTO';
            $motivo = "Error: " . $e->getMessage() . " [Archivo: " . $e->getFile() . " en línea: " . $e->getLine() . "]";

            $historico->update([
                'estado'            => 'FALLIDO',
                'etapa_fallo'       => $etapaFallo,
                'mensaje'           => "El proceso se cayó durante la etapa '{$etapaFallo}': " . $e->getMessage(),
                'motivo_error'      => $motivo,
                'registros_cascara' => $totalProcCascara,
                'registros_maquila' => $totalProcMaquila,
                'tiempo_segundos'   => $elapsed,
                'fecha_termino'     => Carbon::now(),
            ]);

            $this->error("Proceso #{$id} cayó en la etapa {$etapaFallo}: " . $e->getMessage());
            return 1;
        }
    }

    /**
     * Consulta auxiliar para sedes con servicios facturados
     */
    public function ServiciosFacturacionEmpresaSede($fec_ini)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.SERVICIOS_FACTURADO_EMPR_SEDE @FEC_INI = ?');
        $stmt->bindParam(1, $fec_ini, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Actualiza el porcentaje y mensaje de avance en tiempo real en la base de datos (segundo plano)
     */
    public function actualizarAvanceFondo($porcentaje, $mensaje, $etapa = null)
    {
        if (!empty($this->historico_proceso_id)) {
            try {
                $datosUpdate = [
                    'mensaje'    => $mensaje,
                    'updated_at' => DB::raw('GETDATE()')
                ];
                if (!empty($etapa)) {
                    $datosUpdate['etapa_fallo'] = $etapa;
                }
                DB::connection('sqlsrv')->table('WEB.historico_proceso_kardex')
                    ->where('id', $this->historico_proceso_id)
                    ->update($datosUpdate);
            } catch (\Throwable $th) {
                // Silencioso para no detener el cálculo de kardex si hay contención temporal
            }
        }
    }
}

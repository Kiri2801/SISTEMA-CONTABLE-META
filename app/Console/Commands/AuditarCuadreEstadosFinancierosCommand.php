<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;
use PDO;
use App\Modelos\CONPeriodo;

class AuditarCuadreEstadosFinancierosCommand extends Command
{
    /**
     * Nombre y firma del comando Artisan.
     *
     * @var string
     */
    protected $signature = 'finanzas:auditar-cuadre 
                            {--empresa= : Código o RUC de la empresa (opcional, default Comercial e Internacional)} 
                            {--anio= : Año a evaluar (opcional, default año actual)} 
                            {--mes_ini=1 : Mes inicial a evaluar (default 1)} 
                            {--mes_fin= : Mes final a evaluar (opcional, default mes actual o último mes activo)} 
                            {--correo=adrian.idrogo.colmenares@gmail.com : Destinatario principal del correo de alerta} 
                            {--cc= : Correos en copia separados por coma (opcional)} 
                            {--forzar-correo : Enviar el correo de reporte incluso si todos los estados cuadran}';

    /**
     * Descripción del comando.
     *
     * @var string
     */
    protected $description = 'Genera los 4 estados financieros (Balance de Comprobación, G&P Naturaleza, G&P Función, Situación Financiera), verifica su cuadre integral y envía una alerta por correo en caso de descuadre.';

    /**
     * Tolerancia en soles para considerar descuadre (permite redondeos menores de centavos estándar).
     *
     * @var float
     */
    protected $toleranciaCentavos = 0.50;

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Ejecuta el comando de auditoría contable.
     */
    public function handle()
    {
        set_time_limit(0);

        $this->info("==========================================================================");
        $this->info(" AUDITORÍA INTEGRAL DE CUADRE DE ESTADOS FINANCIEROS (4 REPORTES)");
        $this->info(" Fecha y Hora: " . Carbon::now()->format('d/m/Y H:i:s'));
        $this->info("==========================================================================");

        // 1. Determinar empresas a auditar
        $catalogoEmpresas = [
            'IACHEM0000007086' => [
                'cod' => 'IACHEM0000007086',
                'ruc' => '20600004027',
                'nombre' => 'INDUAMERICA COMERCIAL S.A.C.'
            ],
            'IACHEM0000010394' => [
                'cod' => 'IACHEM0000010394',
                'ruc' => '20602740278',
                'nombre' => 'INDUAMERICA INTERNACIONAL S.A.C.'
            ]
        ];

        $filtroEmpresa = trim((string)$this->option('empresa'));
        $empresasSeleccionadas = [];

        if (!empty($filtroEmpresa)) {
            $encontrada = false;
            foreach ($catalogoEmpresas as $item) {
                if ($item['cod'] === $filtroEmpresa || $item['ruc'] === $filtroEmpresa || stripos($item['nombre'], $filtroEmpresa) !== false) {
                    $empresasSeleccionadas[$item['cod']] = $item;
                    $encontrada = true;
                    break;
                }
            }
            if (!$encontrada) {
                // Si pasaron un código directo de STD.EMPRESA
                $emprDb = DB::table('STD.EMPRESA')->where('COD_EMPR', $filtroEmpresa)->first();
                if ($emprDb) {
                    $empresasSeleccionadas[$emprDb->COD_EMPR] = [
                        'cod' => $emprDb->COD_EMPR,
                        'ruc' => $emprDb->NRO_DOCUMENTO ?? '',
                        'nombre' => $emprDb->NOM_EMPR
                    ];
                } else {
                    $this->error("Empresa '$filtroEmpresa' no encontrada en el catálogo ni en la base de datos.");
                    return 1;
                }
            }
        } else {
            $empresasSeleccionadas = $catalogoEmpresas;
        }

        // 2. Determinar Año y Rango de Meses
        $anio = (int)($this->option('anio') ?: Carbon::now()->year);
        $mesIni = (int)($this->option('mes_ini') ?: 1);

        $mesFinOption = $this->option('mes_fin');
        if (!empty($mesFinOption)) {
            $mesFin = (int)$mesFinOption;
        } else {
            // Si el año es el actual, usar el mes actual
            $mesActual = Carbon::now()->month;
            if ($anio === Carbon::now()->year) {
                $mesFin = $mesActual;
            } else {
                $mesFin = 12;
            }
        }

        $mesesNombres = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Setiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        $nombreMesIni = $mesesNombres[$mesIni] ?? "Mes $mesIni";
        $nombreMesFin = $mesesNombres[$mesFin] ?? "Mes $mesFin";

        $this->info("Parámetros: Año = $anio | Meses: $nombreMesIni ($mesIni) a $nombreMesFin ($mesFin)");
        $this->info("Empresas a evaluar: " . count($empresasSeleccionadas));

        $resultadosAuditoria = [];
        $totalDescuadradas = 0;
        $totalCuadradas = 0;

        foreach ($empresasSeleccionadas as $empresa) {
            $this->line("");
            $this->info("--------------------------------------------------------------------------");
            $this->info(" PROCESANDO: {$empresa['nombre']} ({$empresa['cod']})");
            $this->info("--------------------------------------------------------------------------");

            try {
                $resAudit = $this->auditarEmpresa($empresa, $anio, $mesIni, $mesFin);
                $resultadosAuditoria[] = $resAudit;

                if ($resAudit['estado'] === 'DESCUADRA') {
                    $totalDescuadradas++;
                    $this->error(" [ALERTA] Se encontraron DESCUADRES (Mayor diferencia: S/ " . number_format($resAudit['mayor_diferencia'], 2) . ")");
                } else {
                    $totalCuadradas++;
                    $this->info(" [OK] Los 4 reportes CUADRAN perfectamente.");
                }
            } catch (Exception $e) {
                $this->error(" Error al auditar {$empresa['nombre']}: " . $e->getMessage());
                Log::error("Error en finanzas:auditar-cuadre para {$empresa['cod']}: " . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);

                // Registrar como descuadre o fallo
                $resultadosAuditoria[] = [
                    'cod_empr' => $empresa['cod'],
                    'nom_empr' => $empresa['nombre'],
                    'estado' => 'DESCUADRA',
                    'mayor_diferencia' => 999999.99,
                    'reportes' => [
                        'balance_comprobacion' => ['activo' => 0, 'pasivo_pat' => 0, 'res_balance' => 0, 'nat_perdidas' => 0, 'nat_ganancias' => 0, 'res_naturaleza' => 0, 'fun_perdidas' => 0, 'fun_ganancias' => 0, 'res_funcion' => 0],
                        'gp_naturaleza' => ['resultado' => 0],
                        'gp_funcion' => ['resultado' => 0],
                        'situacion_financiera' => ['activo' => 0, 'pasivo' => 0, 'patrimonio' => 0, 'pasivo_patrimonio' => 0, 'utilidad_ejercicio' => 0],
                    ],
                    'validaciones' => [
                        [
                            'nombre' => 'Ejecución del Cálculo',
                            'valor_a' => 'ERROR',
                            'valor_b' => substr($e->getMessage(), 0, 80),
                            'diferencia' => 999999.99,
                            'cuadra' => false,
                            'mensaje' => 'Excepción durante la ejecución: ' . $e->getMessage()
                        ]
                    ]
                ];
                $totalDescuadradas++;
            }
        }

        // 3. Evaluar envío de Alerta por Correo
        $debeEnviarCorreo = ($totalDescuadradas > 0) || $this->option('forzar-correo');
        $destinatarioPrincipal = trim((string)$this->option('correo'));
        $ccOption = trim((string)$this->option('cc'));
        $destinatariosCC = !empty($ccOption) ? array_map('trim', explode(',', $ccOption)) : [];

        $this->line("");
        $this->info("==========================================================================");
        $this->info(" RESUMEN GENERAL: Cuadradas: $totalCuadradas | Descuadradas: $totalDescuadradas");
        $this->info("==========================================================================");

        if ($debeEnviarCorreo) {
            $destinatarios = array_filter([$destinatarioPrincipal]);
            $this->info("Enviando correo de alerta a: " . implode(', ', $destinatarios) . (!empty($destinatariosCC) ? " (CC: " . implode(', ', $destinatariosCC) . ")" : ""));

            $dataMail = [
                'fecha_auditoria' => Carbon::now()->format('d/m/Y H:i:s'),
                'anio' => $anio,
                'mes_ini' => $mesIni,
                'mes_fin' => $mesFin,
                'nombre_mes_ini' => $nombreMesIni,
                'nombre_mes_fin' => $nombreMesFin,
                'total_empresas' => count($empresasSeleccionadas),
                'total_descuadradas' => $totalDescuadradas,
                'total_cuadradas' => $totalCuadradas,
                'resultados_auditoria' => $resultadosAuditoria,
            ];

            try {
                $asunto = ($totalDescuadradas > 0)
                    ? "[ALERTA CONTABLE] Descuadre Detectado en Estados Financieros ({$totalDescuadradas} Empresa(s)) - Periodo {$nombreMesIni}-{$nombreMesFin} {$anio}"
                    : "[CONCILIACIÓN EXITOSA] Estados Financieros Cuadrados - Periodo {$nombreMesIni}-{$nombreMesFin} {$anio}";

                Mail::send('emails.alerta_descuadre_financiero', $dataMail, function ($message) use ($destinatarios, $destinatariosCC, $asunto) {
                    $message->to($destinatarios)
                            ->from('alertassys@induamerica.com.pe', 'Sistema Contable META')
                            ->subject($asunto);

                    if (!empty($destinatariosCC)) {
                        $message->cc($destinatariosCC);
                    }
                });

                $this->info(" Correo enviado satisfactoriamente a {$destinatarioPrincipal}.");
            } catch (Exception $e) {
                $this->warn(" [AVISO] No se pudo enviar el correo de alerta: " . $e->getMessage());
                Log::warning("Aviso al enviar correo de alerta descuadre financiero: " . $e->getMessage());
            }
        } else {
            $this->info(" Todos los estados financieros cuadran perfectamente. No se envía alerta por correo (Use --forzar-correo si desea recibir el informe de todas formas).");
        }

        return 0;
    }

    /**
     * Audita una empresa individualmente y retorna el diagnóstico completo.
     *
     * @param array $empresa
     * @param int $anio
     * @param int $mesIni
     * @param int $mesFin
     * @return array
     */
    protected function auditarEmpresa(array $empresa, int $anio, int $mesIni, int $mesFin): array
    {
        $codEmpr = $empresa['cod'];

        // Obtener periodos involucrados
        $periodos = CONPeriodo::where('COD_ANIO', $anio)
            ->where('COD_EMPR', $codEmpr)
            ->where('COD_MES', '>=', $mesIni)
            ->where('COD_MES', '<=', $mesFin)
            ->orderBy('COD_MES', 'ASC')
            ->pluck('COD_PERIODO')
            ->toArray();

        if (empty($periodos)) {
            throw new Exception("No se encontraron periodos contables registrados para el año $anio entre los meses $mesIni y $mesFin.");
        }

        $cadenaClean = implode(',', $periodos);
        $cadenaQuoted = "'" . implode("','", $periodos) . "'";

        // -------------------------------------------------------------
        // 1. REPORTE 1: BALANCE DE COMPROBACIÓN
        // -------------------------------------------------------------
        $this->line(" -> [1/4] Consultando Balance de Comprobación...");
        $stmtBC = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA 
            @COD_ANIO = ?,
            @COD_EMPRESA = ?,
            @COD_PERIODO_INI = ?,
            @COD_PERIODO_FIN = ?,
            @ENVIO = ?');
        $envioF = 'F';
        $stmtBC->bindParam(1, $anio, PDO::PARAM_STR);
        $stmtBC->bindParam(2, $codEmpr, PDO::PARAM_STR);
        $stmtBC->bindParam(3, $mesIni, PDO::PARAM_STR);
        $stmtBC->bindParam(4, $mesFin, PDO::PARAM_STR);
        $stmtBC->bindParam(5, $envioF, PDO::PARAM_STR);
        $stmtBC->execute();
        $footerBC = $stmtBC->fetchAll(PDO::FETCH_ASSOC);

        $bcTotales = $footerBC[0] ?? [];

        $bcActivo = (float)($bcTotales['BALANCE_ACTIVO'] ?? 0);
        $bcPasivoPat = (float)($bcTotales['BALANCE_PASIVO_PAT'] ?? 0);
        $bcResBalance = round($bcActivo - $bcPasivoPat, 4);

        $bcNatPerd = (float)($bcTotales['ESTADO_NATURALEZA_PERDIDAS'] ?? 0);
        $bcNatGan = (float)($bcTotales['ESTADO_NATURALEZA_GANANCIAS'] ?? 0);
        $bcResNat = round($bcNatGan - $bcNatPerd, 4);

        $bcFunPerd = (float)($bcTotales['ESTADO_FUNCION_PERDIDAS'] ?? 0);
        $bcFunGan = (float)($bcTotales['ESTADO_FUNCION_GANANCIAS'] ?? 0);
        $bcResFun = round($bcFunGan - $bcFunPerd, 4);

        // -------------------------------------------------------------
        // 2. REPORTE 2 & 3: ESTADO DE RESULTADOS (NATURALEZA Y FUNCIÓN)
        // -------------------------------------------------------------
        $this->line(" -> [2/4] Regenerando y consultando Estado de Resultados (G&P)...");
        DB::statement("EXEC WEB.CREAR_ESTADO_DE_RESULTADOS_V2 
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @CLASE_REPORTE = 'ALL',
            @TIPO_REPORTE = 'ALL',
            @COD_ANIO = ?", [
            $cadenaClean,
            $codEmpr,
            $anio
        ]);

        // Naturaleza ('N')
        $stmtN = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ESTADO_DE_RESULTADOS
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @CLASE_REPORTE = ?,
            @TIPO_REPORTE = ?');
        $claseN = 'N'; $tipoRes = '';
        $stmtN->bindParam(1, $cadenaQuoted, PDO::PARAM_STR);
        $stmtN->bindParam(2, $codEmpr, PDO::PARAM_STR);
        $stmtN->bindParam(3, $claseN, PDO::PARAM_STR);
        $stmtN->bindParam(4, $tipoRes, PDO::PARAM_STR);
        $stmtN->execute();
        $rowsN = [];
        do {
            if ($stmtN->columnCount() > 0) {
                $res = $stmtN->fetchAll(PDO::FETCH_ASSOC);
                if ($res) { $rowsN = $res; break; }
            }
        } while ($stmtN->nextRowset());

        $ernResultado = 0.0;
        foreach ($rowsN as $r) {
            $tit = trim($r['TITULO'] ?? '');
            if (in_array($tit, ['TOTAL RESULTADO ANTES DE IMPUESTOS', 'TOTAL RESULTADOS ANTES DE IMPUESTOS', 'TOTAL RESULTADO DEL EJERCICIO'])) {
                $ernResultado = (float)($r['ACUMULADO'] ?? 0);
                break;
            }
        }

        // Función ('F')
        $this->line(" -> [3/4] Consultando Estado de Resultados por Función...");
        $stmtF = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ESTADO_DE_RESULTADOS
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @CLASE_REPORTE = ?,
            @TIPO_REPORTE = ?');
        $claseF = 'F';
        $stmtF->bindParam(1, $cadenaQuoted, PDO::PARAM_STR);
        $stmtF->bindParam(2, $codEmpr, PDO::PARAM_STR);
        $stmtF->bindParam(3, $claseF, PDO::PARAM_STR);
        $stmtF->bindParam(4, $tipoRes, PDO::PARAM_STR);
        $stmtF->execute();
        $rowsF = [];
        do {
            if ($stmtF->columnCount() > 0) {
                $res = $stmtF->fetchAll(PDO::FETCH_ASSOC);
                if ($res) { $rowsF = $res; break; }
            }
        } while ($stmtF->nextRowset());

        $erfResultado = 0.0;
        foreach ($rowsF as $r) {
            $tit = trim($r['TITULO'] ?? '');
            if (in_array($tit, ['TOTAL RESULTADOS ANTES DE IMPUESTOS', 'TOTAL RESULTADO ANTES DE IMPUESTOS', 'TOTAL RESULTADO DEL EJERCICIO'])) {
                $erfResultado = (float)($r['ACUMULADO'] ?? 0);
                break;
            }
        }

        // -------------------------------------------------------------
        // 4. REPORTE 4: ESTADO DE SITUACIÓN FINANCIERA (BALANCE GENERAL)
        // -------------------------------------------------------------
        $this->line(" -> [4/4] Regenerando y consultando Estado de Situación Financiera...");
        DB::statement("EXEC WEB.CREAR_ESTADO_FINANCIERO_AUXILIAR_V2 
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @COD_ANIO = ?", [
            $cadenaClean,
            $codEmpr,
            $anio
        ]);

        $stmtSF = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @TIPO_REPORTE = ?');
        $stmtSF->bindParam(1, $cadenaQuoted, PDO::PARAM_STR);
        $stmtSF->bindParam(2, $codEmpr, PDO::PARAM_STR);
        $stmtSF->bindParam(3, $tipoRes, PDO::PARAM_STR);
        $stmtSF->execute();
        $rowsSF = $stmtSF->fetchAll(PDO::FETCH_ASSOC);

        $sfTotalActivo = 0.0;
        $sfTotalPasivo = 0.0;
        $sfTotalPatrimonio = 0.0;
        $sfTotalPasivoPatrimonio = 0.0;
        $sfUtilidadEjercicio = 0.0;
        $ultimoPeriodo = end($periodos);

        foreach ($rowsSF as $r) {
            $tit = trim($r['TITULO'] ?? '');
            $valUltimo = isset($r[$ultimoPeriodo]) ? (float)$r[$ultimoPeriodo] : 0.0;

            if ($tit === 'TOTAL ACTIVO') {
                $sfTotalActivo = $valUltimo;
            } elseif ($tit === 'TOTAL PASIVO') {
                $sfTotalPasivo = $valUltimo;
            } elseif ($tit === 'TOTAL PATRIMONIO NETO') {
                $sfTotalPatrimonio = $valUltimo;
            } elseif ($tit === 'TOTAL PASIVO Y PATRIMONIO NETO') {
                $sfTotalPasivoPatrimonio = $valUltimo;
            } elseif ($tit === 'Utilidades del ejercicio') {
                $sfUtilidadEjercicio = $valUltimo;
            }
        }

        // -------------------------------------------------------------
        // 5. VALIDACIONES Y PUNTOS DE CONTROL DE CUADRE
        // -------------------------------------------------------------
        $validaciones = [];
        $hayDescuadre = false;
        $mayorDiferencia = 0.0;

        // [Punto 1] G&P Función vs G&P Naturaleza
        $diff1 = round(abs($erfResultado - $ernResultado), 2);
        $cuadra1 = $diff1 <= $this->toleranciaCentavos;
        if (!$cuadra1) { $hayDescuadre = true; }
        $mayorDiferencia = max($mayorDiferencia, $diff1);
        $validaciones[] = [
            'nombre' => 'G&P Función vs G&P Naturaleza',
            'valor_a' => $erfResultado,
            'valor_b' => $ernResultado,
            'diferencia' => $diff1,
            'cuadra' => $cuadra1,
            'mensaje' => $cuadra1 ? 'Cuadra perfectamente' : 'Discrepancia entre la utilidad por función y por naturaleza.'
        ];

        // [Punto 2] BC Naturaleza vs BC Función
        $diff2 = round(abs($bcResNat - $bcResFun), 2);
        $cuadra2 = $diff2 <= $this->toleranciaCentavos;
        if (!$cuadra2) { $hayDescuadre = true; }
        $mayorDiferencia = max($mayorDiferencia, $diff2);
        $validaciones[] = [
            'nombre' => 'Balance Comprobación: Nat. vs Fun.',
            'valor_a' => $bcResNat,
            'valor_b' => $bcResFun,
            'diferencia' => $diff2,
            'cuadra' => $cuadra2,
            'mensaje' => $cuadra2 ? 'Cuadra perfectamente' : 'Descuadre en las columnas de resultado del Balance de Comprobación.'
        ];

        // [Punto 3] BC Balance (Inventario) vs BC Naturaleza
        $diff3 = round(abs($bcResBalance - $bcResNat), 2);
        $cuadra3 = $diff3 <= $this->toleranciaCentavos;
        if (!$cuadra3) { $hayDescuadre = true; }
        $mayorDiferencia = max($mayorDiferencia, $diff3);
        $validaciones[] = [
            'nombre' => 'Balance Comprobación: Inventario vs Naturaleza',
            'valor_a' => $bcResBalance,
            'valor_b' => $bcResNat,
            'diferencia' => $diff3,
            'cuadra' => $cuadra3,
            'mensaje' => $cuadra3 ? 'Cuadra perfectamente' : 'Descuadre entre la diferencia Activo-Pasivo y el resultado por Naturaleza en BC.'
        ];

        // [Punto 4] G&P Naturaleza vs BC Naturaleza
        $diff4 = round(abs($ernResultado - $bcResNat), 2);
        $cuadra4 = $diff4 <= $this->toleranciaCentavos;
        if (!$cuadra4) { $hayDescuadre = true; }
        $mayorDiferencia = max($mayorDiferencia, $diff4);
        $validaciones[] = [
            'nombre' => 'G&P Naturaleza vs BC Naturaleza',
            'valor_a' => $ernResultado,
            'valor_b' => $bcResNat,
            'diferencia' => $diff4,
            'cuadra' => $cuadra4,
            'mensaje' => $cuadra4 ? 'Cuadra perfectamente' : 'El Estado de Resultados por Naturaleza difiere del Balance de Comprobación.'
        ];

        // [Punto 5] G&P Función vs BC Función
        $diff5 = round(abs($erfResultado - $bcResFun), 2);
        $cuadra5 = $diff5 <= $this->toleranciaCentavos;
        if (!$cuadra5) { $hayDescuadre = true; }
        $mayorDiferencia = max($mayorDiferencia, $diff5);
        $validaciones[] = [
            'nombre' => 'G&P Función vs BC Función',
            'valor_a' => $erfResultado,
            'valor_b' => $bcResFun,
            'diferencia' => $diff5,
            'cuadra' => $cuadra5,
            'mensaje' => $cuadra5 ? 'Cuadra perfectamente' : 'El Estado de Resultados por Función difiere del Balance de Comprobación.'
        ];

        // [Punto 6] Situación Financiera: Activo vs (Pasivo + Patrimonio)
        $diff6 = round(abs(abs($sfTotalActivo) - abs($sfTotalPasivoPatrimonio)), 2);
        $cuadra6 = $diff6 <= $this->toleranciaCentavos;
        if (!$cuadra6) { $hayDescuadre = true; }
        $mayorDiferencia = max($mayorDiferencia, $diff6);
        $validaciones[] = [
            'nombre' => 'Situación Financiera: Activo vs Pasivo+Patrimonio',
            'valor_a' => abs($sfTotalActivo),
            'valor_b' => abs($sfTotalPasivoPatrimonio),
            'diferencia' => $diff6,
            'cuadra' => $cuadra6,
            'mensaje' => $cuadra6 ? 'Ecuación contable cuadrada' : 'El Total Activo no cuadra con el Total Pasivo y Patrimonio Neto.'
        ];

        // [Punto 7] Situación Financiera (Resultado en Patrimonio) vs G&P Función
        $diff7 = round(abs(abs($sfUtilidadEjercicio) - abs($erfResultado)), 2);
        $cuadra7 = $diff7 <= $this->toleranciaCentavos;
        if (!$cuadra7) { $hayDescuadre = true; }
        $mayorDiferencia = max($mayorDiferencia, $diff7);
        $validaciones[] = [
            'nombre' => 'Situación Financiera (Utilidad) vs G&P',
            'valor_a' => abs($sfUtilidadEjercicio),
            'valor_b' => abs($erfResultado),
            'diferencia' => $diff7,
            'cuadra' => $cuadra7,
            'mensaje' => $cuadra7 ? 'Resultado integrado correctamente' : 'La utilidad reflejada en el balance general difiere del resultado del ejercicio.'
        ];

        return [
            'cod_empr' => $codEmpr,
            'nom_empr' => $empresa['nombre'],
            'estado' => $hayDescuadre ? 'DESCUADRA' : 'CUADRA',
            'mayor_diferencia' => $mayorDiferencia,
            'reportes' => [
                'balance_comprobacion' => [
                    'activo' => $bcActivo,
                    'pasivo_pat' => $bcPasivoPat,
                    'res_balance' => $bcResBalance,
                    'nat_perdidas' => $bcNatPerd,
                    'nat_ganancias' => $bcNatGan,
                    'res_naturaleza' => $bcResNat,
                    'fun_perdidas' => $bcFunPerd,
                    'fun_ganancias' => $bcFunGan,
                    'res_funcion' => $bcResFun,
                ],
                'gp_naturaleza' => [
                    'resultado' => $ernResultado
                ],
                'gp_funcion' => [
                    'resultado' => $erfResultado
                ],
                'situacion_financiera' => [
                    'activo' => abs($sfTotalActivo),
                    'pasivo' => abs($sfTotalPasivo),
                    'patrimonio' => abs($sfTotalPatrimonio),
                    'pasivo_patrimonio' => abs($sfTotalPasivoPatrimonio),
                    'utilidad_ejercicio' => abs($sfUtilidadEjercicio),
                ],
            ],
            'validaciones' => $validaciones
        ];
    }
}

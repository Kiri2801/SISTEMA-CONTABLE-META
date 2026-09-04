<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;
use App\Modelos\WEBRhDiscrepancia;

class AuditarRHDiario extends Command
{
    /**
     * Nombre y firma del comando Artisan.
     *
     * @var string
     */
    protected $signature = 'rh:auditar-diario 
                            {--empresa= : RUC específico a auditar (opcional)} 
                            {--desde= : Fecha inicio DD/MM/YYYY (opcional, default 1er día de mes)}
                            {--hasta= : Fecha fin DD/MM/YYYY (opcional, default hoy)}
                            {--correo=andres.uchofen@induamerica.com.pe : Destinatario del correo}';

    /**
     * Descripción del comando.
     *
     * @var string
     */
    protected $description = 'Audita diariamente Recibos por Honorarios en SUNAT Clave SOL, actualiza WEB.rh_discrepancias y envía correo de alerta.';

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Ejecuta el comando de auditoría.
     */
    public function handle()
    {
        $this->info("==========================================================================");
        $this->info(" INICIANDO AUDITORÍA DIARIA DE RECIBOS POR HONORARIOS - SUNAT vs OSIRIS");
        $this->info(" Fecha y Hora: " . Carbon::now()->format('d/m/Y H:i:s'));
        $this->info("==========================================================================");

        // ---------------------------------------------------------------------
        // CONFIGURACIÓN DE CORREOS: DESTINATARIOS PRINCIPALES (TO) Y COPIA (CC)
        // ---------------------------------------------------------------------
        $destinatarios = [
            'hamilton.ruiz@induamerica.com.pe',
            'lucely.gallardo@induamerica.com.pe',
        ];

        $destinatarios_cc = [
            'jose.neciosup@induamerica.com.pe',
            'andres.uchofen@induamerica.com.pe',
        ];

        // Si se pasa un correo específico por parámetro CLI (--correo), agregarlo a la lista
        if ($this->option('correo') && !in_array($this->option('correo'), $destinatarios)) {
            $destinatarios[] = $this->option('correo');
        }

        // Limpiar elementos vacíos
        $destinatarios = array_values(array_filter($destinatarios));
        $destinatarios_cc = array_values(array_filter($destinatarios_cc));

        // Ventana móvil de 30 días hacia atrás para no dejar ningún vacío entre cortes diarios
        $fecha_desde = $this->option('desde') ?: Carbon::now()->subDays(30)->format('d/m/Y');
        $fecha_hasta = $this->option('hasta') ?: Carbon::now()->format('d/m/Y');
        $filtro_empresa = $this->option('empresa');

        // Empresas a auditar
        $empresas_config = [
            '20602740278' => 'INDUAMERICA INTERNACIONAL S.A.C.',
            '20600004027' => 'INDUAMERICA COMERCIAL S.A.C.',
        ];

        if (!empty($filtro_empresa) && isset($empresas_config[$filtro_empresa])) {
            $empresas_config = [$filtro_empresa => $empresas_config[$filtro_empresa]];
        }

        $nodeExe = 'C:\\laragon\\bin\\nodejs\\node-v22\\node.exe';
        if (!file_exists($nodeExe)) {
            $nodeExe = 'node';
        }

        $scriptPath = base_path('scripts/sunat_rh/extraer_rh.js');
        if (!file_exists($scriptPath)) {
            $this->error("No se encontró el script de extracción en: {$scriptPath}");
            return 1;
        }

        $empresas_con_discrepancias = [];
        $ids_notificados_hoy = [];
        $total_hoy = 0;
        $total_acumulado = 0;
        $monto_total_hoy = 0;

        foreach ($empresas_config as $ruc => $nombre_empresa) {
            $this->info("\n>>> Procesando Empresa: {$nombre_empresa} (RUC: {$ruc})");

            // Obtener datos de la empresa en OSIRIS
            $dbEmpresaList = DB::select("SELECT TOP 1 COD_EMPR, NOM_EMPR, NRO_DOCUMENTO FROM STD.EMPRESA WHERE NRO_DOCUMENTO = ? AND COD_ESTADO = 1", [(string)$ruc]);
            if (empty($dbEmpresaList)) {
                $this->warn("  [ADVERTENCIA] No se encontró la empresa con RUC {$ruc} en STD.EMPRESA. Omitiendo.");
                continue;
            }
            $empresa_id = $dbEmpresaList[0]->COD_EMPR;

            // 1. Ejecutar robot de extracción para la empresa
            $this->info("  -> Conectando a SUNAT Clave SOL ({$fecha_desde} al {$fecha_hasta})...");
            $cmd = "\"{$nodeExe}\" \"{$scriptPath}\" --ruc={$ruc} --desde={$fecha_desde} --hasta={$fecha_hasta} --headless=true 2>&1";
            
            $output = [];
            $returnCode = 0;
            $handle = popen($cmd, 'r');
            if ($handle) {
                while (!feof($handle)) {
                    $line = fgets($handle);
                    if ($line === false) continue;
                    $output[] = $line;
                    $trimmed = trim($line);
                    if (!empty($trimmed)) {
                        $json = json_decode($trimmed, true);
                        if ($json && isset($json['message'])) {
                            $this->line("     [SUNAT] {$json['message']}");
                        }
                    }
                }
                $returnCode = pclose($handle);
            } else {
                exec($cmd, $output, $returnCode);
            }

            $resultadoJson = null;
            for ($i = count($output) - 1; $i >= 0; $i--) {
                $line = trim($output[$i]);
                if (substr($line, 0, 1) === '{' && substr($line, -1) === '}') {
                    $decoded = json_decode($line, true);
                    if ($decoded && isset($decoded['success'])) {
                        $resultadoJson = $decoded;
                        break;
                    }
                }
            }

            if (!$resultadoJson || empty($resultadoJson['success'])) {
                $errorMsg = ($resultadoJson && isset($resultadoJson['error'])) ? $resultadoJson['error'] : 'Error en extracción SUNAT.';
                $this->error("  [ERROR] Falló la extracción para RUC {$ruc}: {$errorMsg}");
                continue;
            }

            $filePath = $resultadoJson['filePath'];
            if (!file_exists($filePath)) {
                $this->warn("  [AVISO] No se generó archivo de resultados para RUC {$ruc}.");
                continue;
            }

            // 2. Procesar el archivo descargado de SUNAT
            $fileLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (count($fileLines) <= 1) {
                $this->info("  -> SUNAT no reportó comprobantes anulados/revertidos para este período.");
                @unlink($filePath);
                continue;
            }

            // Descartar cabecera
            array_shift($fileLines);

            $sunat_docs = [];
            foreach ($fileLines as $line) {
                $cols = explode('|', $line);
                if (count($cols) < 7) continue;

                $serie_numero = trim($cols[2]);
                $estado = trim($cols[3]);
                $ruc_emisor = trim($cols[5]);
                $razon_social = trim($cols[6]);
                $monto = isset($cols[12]) ? (float)str_replace(',', '', trim($cols[12])) : 0;
                $fec_emision = trim($cols[0]);

                $partesDoc = explode('-', $serie_numero);
                $serie = isset($partesDoc[0]) ? trim($partesDoc[0]) : '';
                $numero = isset($partesDoc[1]) ? (string)ltrim(trim($partesDoc[1]), '0') : '';

                $key = "{$ruc_emisor}|{$serie}|{$numero}";
                $sunat_docs[$key] = [
                    'serie' => $serie,
                    'numero' => $numero,
                    'ruc_emisor' => $ruc_emisor,
                    'razon_social' => $razon_social,
                    'monto' => $monto,
                    'fec_emision' => $fec_emision,
                    'estado' => $estado,
                ];
            }

            // 3. Consultar comprobantes en OSIRIS en estado "ENVIADO"
            $query = "
                SELECT 
                    DC.COD_DOCUMENTO_CTBLE AS CODIGO_SISTEMA,
                    EM.NRO_DOCUMENTO AS RUC_PROVEEDOR,
                    EM.NOM_EMPR AS NOM_PROVEEDOR,
                    DC.NRO_SERIE AS SERIE_SISTEMA,
                    DC.NRO_DOC AS NRO_DOC_SISTEMA,
                    DC.FEC_EMISION AS FEC_EMISION_SISTEMA,
                    DC.CAN_TOTAL AS TOTAL_SISTEMA,
                    C_EST.NOM_CATEGORIA AS ESTADO_SISTEMA,
                    DC.COD_CATEGORIA_ESTADO_DOC_CTBLE
                FROM CMP.DOCUMENTO_CTBLE (NOLOCK) DC
                INNER JOIN STD.EMPRESA (NOLOCK) EM ON DC.COD_EMPR_EMISOR = EM.COD_EMPR
                LEFT JOIN CMP.CATEGORIA (NOLOCK) C_EST ON DC.COD_CATEGORIA_ESTADO_DOC_CTBLE = C_EST.COD_CATEGORIA
                WHERE 
                    DC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000002'
                    AND DC.COD_ESTADO = 1
                    AND DC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000009' -- ENVIADO
                    AND DC.COD_EMPR = ?
            ";

            $local_docs = DB::select($query, [$empresa_id]);
            $this->info("  -> Comprobantes ENVIADOS en OSIRIS: " . count($local_docs));

            $discrepancias_empresa = [];
            $ahora = Carbon::now();
            $hoy_str = $ahora->format('Y-m-d');

            // 4. Comparar y sincronizar con WEB.rh_discrepancias
            foreach ($local_docs as $local) {
                $rProv = trim($local->RUC_PROVEEDOR);
                $sDoc = trim($local->SERIE_SISTEMA);
                $nDoc = (string)ltrim(trim($local->NRO_DOC_SISTEMA), '0');
                $key = "{$rProv}|{$sDoc}|{$nDoc}";

                if (isset($sunat_docs[$key])) {
                    $sData = $sunat_docs[$key];
                    $estadoSunat = $sData['estado'];

                    // Excluir NO ANULADO
                    if (strpos($estadoSunat, 'NO ANULADO') !== false) {
                        continue;
                    }
                    if (strpos($estadoSunat, 'REVERTIDO') === false && strpos($estadoSunat, 'ANULADO') === false) {
                        continue;
                    }

                    // Formato de fecha de emisión
                    $fecEmisionSql = null;
                    if (!empty($sData['fec_emision'])) {
                        try {
                            $fecEmisionSql = Carbon::createFromFormat('d/m/Y', $sData['fec_emision'])->format('Y-m-d');
                        } catch (Exception $e) {
                            $fecEmisionSql = null;
                        }
                    }

                    // Buscar si ya existe en la base de datos de auditoría
                    $registroExistente = DB::table('WEB.rh_discrepancias')
                        ->where('RUC_EMPRESA', $ruc)
                        ->where('RUC_PROVEEDOR', $rProv)
                        ->where('SERIE', $sDoc)
                        ->where('NRO_DOC', $nDoc)
                        ->first();

                    $estadoAuditoria = 'HOY';
                    $esNuevoParaNotificar = false;

                    if (!$registroExistente) {
                        // Nuevo registro detectado hoy
                        $newId = WEBRhDiscrepancia::generarSiguienteId($ruc, $nombre_empresa);
                        DB::table('WEB.rh_discrepancias')->insert([
                            'id' => $newId,
                            'COD_EMPR' => $empresa_id,
                            'RUC_EMPRESA' => $ruc,
                            'NOM_EMPRESA' => $nombre_empresa,
                            'COD_DOCUMENTO_CTBLE' => $local->CODIGO_SISTEMA,
                            'RUC_PROVEEDOR' => $rProv,
                            'NOM_PROVEEDOR' => $local->NOM_PROVEEDOR,
                            'SERIE' => $sDoc,
                            'NRO_DOC' => $nDoc,
                            'FEC_EMISION' => $fecEmisionSql,
                            'CAN_TOTAL' => $local->TOTAL_SISTEMA,
                            'ESTADO_SUNAT' => $estadoSunat,
                            'ESTADO_OSIRIS' => 'ENVIADO',
                            'IND_REGULARIZADO' => 0,
                            'FEC_DETECCION' => $ahora,
                            'FEC_REGULARIZACION' => null,
                            'FEC_ULTIMA_EVALUACION' => $ahora,
                            'CANT_NOTIFICACIONES' => 0,
                            'COD_USUARIO_CREA' => 'AUTOMATICO',
                            'FEC_CREA' => $ahora,
                        ]);
                        $estadoAuditoria = 'HOY';
                        $total_hoy++;
                        $esNuevoParaNotificar = true;
                        $ids_notificados_hoy[] = $newId;
                    } else {
                        // Ya existía
                        $fDeteccion = Carbon::parse($registroExistente->FEC_DETECCION)->format('Y-m-d');
                        if ($fDeteccion === $hoy_str) {
                            $estadoAuditoria = 'HOY';
                            $total_hoy++;
                            // Si aún no ha sido notificado por correo
                            if ((int)$registroExistente->CANT_NOTIFICACIONES === 0) {
                                $esNuevoParaNotificar = true;
                                $ids_notificados_hoy[] = $registroExistente->id;
                            }
                        } else {
                            $estadoAuditoria = 'ACUMULADO';
                            $total_acumulado++;
                        }

                        // Actualizar última evaluación
                        DB::table('WEB.rh_discrepancias')
                            ->where('id', $registroExistente->id)
                            ->update([
                                'FEC_ULTIMA_EVALUACION' => $ahora,
                                'ESTADO_OSIRIS' => 'ENVIADO',
                                'IND_REGULARIZADO' => 0,
                            ]);
                    }

                    // SOLO se incluye en la alerta de correo si es NUEVA de hoy (no notificada anteriormente)
                    if ($esNuevoParaNotificar) {
                        $discrepancias_empresa[] = [
                            'NOM_PROVEEDOR' => $local->NOM_PROVEEDOR,
                            'RUC_PROVEEDOR' => $rProv,
                            'SERIE' => $sDoc,
                            'NRO_DOC' => $nDoc,
                            'FEC_EMISION' => $fecEmisionSql,
                            'CAN_TOTAL' => (float)$local->TOTAL_SISTEMA,
                            'ESTADO_SUNAT' => $estadoSunat,
                            'ESTADO_OSIRIS' => 'ENVIADO',
                            'estado_auditoria' => 'HOY',
                        ];
                        $monto_total_hoy += (float)$local->TOTAL_SISTEMA;
                    }
                }
            }

            // 5. Verificar si algún documento previamente observado ya fue regularizado en OSIRIS
            $pendientesPrevios = DB::table('WEB.rh_discrepancias')
                ->where('RUC_EMPRESA', $ruc)
                ->where('IND_REGULARIZADO', 0)
                ->get();

            foreach ($pendientesPrevios as $reg) {
                if (!empty($reg->COD_DOCUMENTO_CTBLE)) {
                    $docCheck = DB::table('CMP.DOCUMENTO_CTBLE')
                        ->where('COD_DOCUMENTO_CTBLE', $reg->COD_DOCUMENTO_CTBLE)
                        ->select('COD_CATEGORIA_ESTADO_DOC_CTBLE')
                        ->first();

                    if ($docCheck && $docCheck->COD_CATEGORIA_ESTADO_DOC_CTBLE !== 'EDC0000000000009') {
                        // Ya no está en ENVIADO -> regularizado
                        DB::table('WEB.rh_discrepancias')
                            ->where('id', $reg->id)
                            ->update([
                                'IND_REGULARIZADO' => 1,
                                'FEC_REGULARIZACION' => $ahora,
                                'ESTADO_OSIRIS' => 'REGULARIZADO'
                            ]);
                        $this->info("  [REGULARIZADO] El comprobante {$reg->SERIE}-{$reg->NRO_DOC} fue regularizado en OSIRIS.");
                    }
                }
            }

            if (!empty($discrepancias_empresa)) {
                $empresas_con_discrepancias[] = [
                    'NOM_EMPR' => $nombre_empresa,
                    'NRO_DOCUMENTO' => $ruc,
                    'discrepancias' => $discrepancias_empresa,
                ];
                $this->warn("  -> Nuevas discrepancias para alertar de {$nombre_empresa}: " . count($discrepancias_empresa));
            } else {
                $this->info("  -> Sin nuevas discrepancias pendientes de notificar para {$nombre_empresa}.");
            }

            // Eliminar archivo descargado para mantener limpio el disco
            @unlink($filePath);
        }

        // 6. Decisión de envío de correo: SOLO SI HAY NUEVAS DETECTADAS HOY
        $total_a_notificar = count($ids_notificados_hoy);
        $this->info("\n==========================================================================");
        $this->info(" RESUMEN FINAL DE AUDITORÍA:");
        $this->info("   - Nuevos Detectados Hoy a Notificar : {$total_a_notificar}");
        $this->info("   - Acumulados Pendientes en Sistema : {$total_acumulado}");
        $this->info("   - Monto Nuevas Discrepancias        : S/ " . number_format($monto_total_hoy, 2));
        $this->info("==========================================================================");

        if ($total_a_notificar > 0) {
            $destinatariosStr = implode(', ', $destinatarios);
            $ccStr = !empty($destinatarios_cc) ? " | CC: " . implode(', ', $destinatarios_cc) : "";
            $this->info("-> Enviando correo de alerta de nuevas discrepancias a: {$destinatariosStr}{$ccStr}...");

            try {
                $dataMail = [
                    'fecha_hora_reporte' => Carbon::now()->format('d/m/Y H:i:s'),
                    'total_hoy' => $total_a_notificar,
                    'total_acumulado' => $total_acumulado,
                    'monto_total' => $monto_total_hoy,
                    'empresas_con_discrepancias' => $empresas_con_discrepancias,
                ];

                Mail::send('emails.rh_discrepancias', $dataMail, function ($message) use ($destinatarios, $destinatarios_cc, $total_a_notificar) {
                    $message->to($destinatarios)
                            ->from('alertassys@induamerica.com.pe', 'Sistema Contable META')
                            ->subject("[ALERTA RH SUNAT] {$total_a_notificar} Nuevos Recibos Revertidos Detectados - " . date('d/m/Y'));

                    if (!empty($destinatarios_cc)) {
                        $message->cc($destinatarios_cc);
                    }
                });

                // Incrementar contador de notificaciones solo para los registros que salieron en este correo
                DB::table('WEB.rh_discrepancias')
                    ->whereIn('id', $ids_notificados_hoy)
                    ->increment('CANT_NOTIFICACIONES');

                $this->info("[ÉXITO] Correo enviado satisfactoriamente a: {$destinatariosStr}{$ccStr}.");
            } catch (Exception $e) {
                $this->error("[ERROR AL ENVIAR CORREO] " . $e->getMessage());
                Log::error("Error al enviar correo de auditoria RH: " . $e->getMessage());
                return 1;
            }
        } else {
            $this->info("[SILENCIOSO] No se encontraron nuevas discrepancias en este corte. No se envía correo (los comprobantes acumulados permanecen registrados en el sistema web).");
        }

        $this->info("Auditoría diaria finalizada exitosamente.");
        return 0;
    }
}

<div id="modal-procesar-kardex" tabindex="-1" role="dialog" class="modal fade color-header color-header-primary">
    <div class="modal-dialog" style="width: 90%; max-width: 720px; margin: 30px auto; float: none;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close md-close"><span class="mdi mdi-close"></span></button>
                <h3 class="modal-title"><i class="mdi mdi-play-circle-outline"></i> Ejecutar Procesamiento de Kardex</h3>
            </div>
            <div class="modal-body form">
                <form method="POST" id="form_procesar_kardex" onsubmit="return false;">
                    {{ csrf_field() }}

                    <div class="alert alert-info" style="margin-bottom: 20px; border-left: 4px solid #0d6efd; background-color: #f0f7ff; color: #1e3a8a;">
                        <div class="icon" style="float: left; margin-right: 12px; font-size: 26px; line-height: 1;">
                            <span class="mdi mdi-information-outline"></span>
                        </div>
                        <div class="message" style="margin-left: 38px; font-size: 13px;">
                            <strong>Secuencia de Ejecución Garantizada:</strong><br>
                            1. <b>Fase 1: Procesar Cáscara:</b> Costeo especializado de Arroz Cáscara (Materia Prima).<br>
                            2. <b>Fase 2: Procesar Maquilas:</b> Costeo de Producto Terminado y Procesos de Maquila (Pilado, Mezcla, Reproceso, Embolsado, etc.).<br>
                            <i>Si ocurre alguna interrupción o error, se registrará automáticamente en el histórico indicando la etapa y el motivo del fallo.</i>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label style="font-weight: 600; color: #334155;">Empresa <span class="text-danger">*</span></label>
                                <select id="modal_cod_empr" name="cod_empr" class="form-control input-sm select2">
                                    @foreach($empresas as $key => $val)
                                        <option value="{{ $key }}" {{ $key == $cod_empr_sel ? 'selected="selected"' : '' }}>{{ $val }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label style="font-weight: 600; color: #334155;">Año <span class="text-danger">*</span></label>
                                <select id="modal_anio" name="anio" class="form-control input-sm select2">
                                    @foreach($anios as $y)
                                        <option value="{{ $y }}" {{ $y == $anioActual ? 'selected="selected"' : '' }}>{{ $y }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label style="font-weight: 600; color: #334155;">Mes <span class="text-danger">*</span></label>
                                <select id="modal_mes" name="mes" class="form-control input-sm select2">
                                    @foreach($meses as $num => $nom)
                                        <option value="{{ $num }}" {{ $num == $mesActual ? 'selected="selected"' : '' }}>{{ str_pad($num, 2, '0', STR_PAD_LEFT) }} - {{ $nom }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label style="font-weight: 600; color: #334155;">Procesos a Ejecutar <span class="text-danger">*</span></label>
                                <select id="modal_tipo_proceso" name="tipo_proceso" class="form-control input-sm select2">
                                    <option value="COMPLETO" selected="selected">Ambos Procesos (1° Cáscara y después Maquilas) - Recomendado</option>
                                    <option value="CASCARA">Solo Cáscara (Materia Prima)</option>
                                    <option value="MAQUILAS">Solo Maquilas (PT y Procesos)</option>
                                </select>
                                <div id="alerta_validacion_cascara" style="margin-top: 8px; font-size: 12px; color: #0369a1; background: #e0f2fe; padding: 8px 12px; border-radius: 4px; border-left: 3px solid #0284c7; display: flex; align-items: center; gap: 8px;">
                                    <span class="mdi mdi-shield-check" style="font-size: 18px; color: #0284c7;"></span>
                                    <span>Al seleccionar <b>Solo Cáscara</b>, se validará la concordancia contable de compras con la <b>Cuenta 241111</b> antes de confirmar la ejecución.</span>
                                </div>
                                <div id="alerta_validacion_maquilas" style="margin-top: 8px; font-size: 12px; color: #1e3a8a; background: #eff6ff; padding: 8px 12px; border-radius: 4px; border-left: 3px solid #3b82f6; display: none; align-items: center; gap: 8px;">
                                    <span class="mdi mdi-buffer" style="font-size: 18px; color: #2563eb;"></span>
                                    <span>Al seleccionar <b>Solo Maquilas (PT)</b>, se validarán las cuentas de Producto Terminado comenzando por la <b>Clase 90 (Costo vs Prorrateado)</b> antes de confirmar la ejecución.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label style="font-weight: 600; color: #334155;">Centro / Sede (Opcional)</label>
                                <select id="modal_cod_centro" name="cod_centro" class="form-control input-sm select2">
                                    @foreach($centros as $cKey => $cVal)
                                        <option value="{{ $cKey }}">{{ $cVal }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Indicador visual de ejecución en progreso -->
                    <div id="progreso_ejecucion_container" style="display: none; margin-top: 15px; padding: 15px; background: #1e293b; color: #f8fafc; border-radius: 6px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                            <span style="font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="mdi mdi-sync mdi-spin" style="font-size: 18px; color: #38bdf8;"></i>
                                <span id="texto_estado_progreso">Procesando Kardex en segundo plano...</span>
                            </span>
                            <span id="cronometro_progreso" style="font-family: monospace; color: #94a3b8; font-size: 13px;">00:00</span>
                        </div>
                        <div class="progress" style="height: 10px; margin-bottom: 5px; background: #334155; border-radius: 5px; overflow: hidden;">
                            <div class="progress-bar progress-bar-striped active" role="progressbar" id="barra_progreso_kardex" style="width: 100%; background: linear-gradient(90deg, #38bdf8, #818cf8);"></div>
                        </div>
                        <p style="font-size: 11px; color: #cbd5e1; margin: 5px 0 0 0;">
                            ⚠️ <i>Por favor espere. El proceso costea secuencialmente Cáscara y Maquilas para los centros seleccionados.</i>
                        </p>
                    </div>

                </form>
            </div>
            <div class="modal-footer" style="display: flex; justify-content: flex-end; align-items: center; flex-wrap: wrap; gap: 8px;">
                <button type="button" data-dismiss="modal" class="btn btn-default md-close" id="btn_cancelar_modal_procesar">Cerrar</button>
                <button type="button" id="btn_ejecutar_kardex" class="btn btn-success" style="font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                    <span class="mdi mdi-checkbox-marked-circle-outline" id="icono_btn_ejecutar"></span>
                    <span id="texto_btn_ejecutar">Validar y Procesar</span>
                </button>
            </div>
        </div>
    </div>
</div>

<div id="modal-detalle-proceso" tabindex="-1" role="dialog" class="modal fade color-header color-header-danger">
    <div class="modal-dialog" style="width: 90%; max-width: 820px; margin: 30px auto; float: none;">
        <div class="modal-content">
            <div class="modal-header" id="modal_detalle_header">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close md-close"><span class="mdi mdi-close"></span></button>
                <h3 class="modal-title" id="modal_detalle_titulo"><i class="mdi mdi-file-document-box"></i> Detalle de Ejecución de Kardex</h3>
            </div>
            <div class="modal-body" style="font-size: 13px; line-height: 1.6;">
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-6">
                        <p style="margin: 3px 0;"><b>ID Proceso:</b> <span id="det_id">-</span></p>
                        <p style="margin: 3px 0;"><b>Tipo:</b> <span id="det_tipo_proceso" class="label label-primary" style="font-size: 11px;">-</span></p>
                        <p style="margin: 3px 0;"><b>Empresa:</b> <span id="det_empresa">-</span></p>
                        <p style="margin: 3px 0;"><b>Periodo:</b> <span id="det_periodo">-</span></p>
                        <p style="margin: 3px 0;"><b>Usuario Ejecutor:</b> <span id="det_usuario">-</span></p>
                    </div>
                    <div class="col-md-6">
                        <p style="margin: 3px 0;"><b>Estado:</b> <span id="det_badge_estado">-</span></p>
                        <p style="margin: 3px 0;"><b>Etapa del Fallo:</b> <span id="det_etapa_fallo" style="color: #dc2626; font-weight: 600;">-</span></p>
                        <p style="margin: 3px 0;"><b>Duración:</b> <span id="det_duracion">-</span></p>
                        <p style="margin: 3px 0;"><b>Fecha Inicio:</b> <span id="det_fecha_inicio">-</span></p>
                    </div>
                </div>

                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-6">
                        <div style="background: #f1f5f9; padding: 10px; border-radius: 6px; border-left: 4px solid #10b981;">
                            <span style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 600;">Registros Cáscara</span>
                            <h4 id="det_reg_cascara" style="margin: 4px 0 0 0; color: #047857; font-weight: 700;">0</h4>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div style="background: #f1f5f9; padding: 10px; border-radius: 6px; border-left: 4px solid #3b82f6;">
                            <span style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 600;">Registros Maquilas</span>
                            <h4 id="det_reg_maquila" style="margin: 4px 0 0 0; color: #1d4ed8; font-weight: 700;">0</h4>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label style="font-weight: 600; color: #334155;">Mensaje del Sistema:</label>
                    <div id="det_mensaje" style="padding: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; font-family: sans-serif;"></div>
                </div>

                <div class="form-group" id="contenedor_motivo_error" style="display: none;">
                    <label style="font-weight: 600; color: #991b1b;">Motivo de la Caída / Stack Trace Técnico:</label>
                    <pre id="det_motivo_error" style="background: #1e1e1e; color: #f87171; border: 1px solid #7f1d1d; border-radius: 5px; padding: 12px; font-size: 12px; max-height: 220px; overflow-y: auto; white-space: pre-wrap; word-break: break-all;"></pre>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-info btn-abrir-validacion-desde-detalle" style="background: #0284c7; border-color: #0284c7; color: white;">
                    <i class="mdi mdi-checkbox-marked-circle-outline"></i> Validar Compras Cuenta 201111
                </button>
                <button type="button" class="btn btn-primary btn-abrir-validacion-pt-desde-detalle" style="background: #2563eb; border-color: #2563eb; color: white;">
                    <i class="mdi mdi-buffer"></i> Validar Cuentas PT (Clase 90)
                </button>
                <button type="button" data-dismiss="modal" class="btn btn-default md-close">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Conciliación de Compras Cuenta 201111 vs Kardex -->
<div class="modal fade" id="modal-conciliacion-compras-201111" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="width: 94%; max-width: 1400px; margin: 30px auto;">
        <div class="modal-content" id="modal_conciliacion_content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <div class="modal-body text-center" style="padding: 50px;">
                <i class="mdi mdi-refresh mdi-spin" style="font-size: 40px; color: #0284c7;"></i>
                <p style="margin-top: 15px; font-weight: 600; color: #334155;">Cargando conciliación de compras de la cuenta 201111...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Conciliación de Cuentas PT (Clase 90 y siguientes) -->
<div class="modal fade" id="modal-conciliacion-pt" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="width: 95%; max-width: 1450px; margin: 25px auto;">
        <div class="modal-content" id="modal_conciliacion_pt_content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <div class="modal-body text-center" style="padding: 50px;">
                <i class="mdi mdi-refresh mdi-spin" style="font-size: 40px; color: #0284c7;"></i>
                <p style="margin-top: 15px; font-weight: 600; color: #334155;">Cargando validación de cuentas para Producto Terminado (Clase 90)...</p>
            </div>
        </div>
    </div>
</div>


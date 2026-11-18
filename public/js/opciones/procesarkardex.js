/**
 * JS Exclusivo para la opción "Procesar Kardex"
 * Gestiona la ejecución desacoplada en segundo plano de Cáscara y Maquilas,
 * monitoreo en tiempo real con banner dinámico, y consulta del histórico.
 */
$(document).ready(function () {
    var dataTableHistorico = null;
    var timerInterval = null;
    var pollingInterval = null;
    var secondsElapsed = 0;
    var activeProcessId = null;

    // 1. Cargar historial y verificar si ya existe un proceso activo en el servidor
    ajaxListarHistorico();
    verificarProcesoActivo();

    // Eventos de filtros y botones de cabecera
    $('#btn_aplicar_filtro').on('click', function (e) {
        e.preventDefault();
        ajaxListarHistorico();
    });

    $('.btn-refrescar-historico').on('click', function (e) {
        e.preventDefault();
        ajaxListarHistorico();
        verificarProcesoActivo();
    });

    $('.btn-abrir-modal-proceso').on('click', function (e) {
        e.preventDefault();
        resetModalProcesar();
        $('#modal-procesar-kardex').modal('show');
    });

    // Acción de Ejecutar Proceso
    $('#btn_ejecutar_kardex').on('click', function (e) {
        e.preventDefault();
        ejecutarProcesamientoKardex();
    });

    // Validar Compras 201111 desde el modal de procesamiento de Kardex
    $('#btn_validar_modal_procesar').on('click', function (e) {
        e.preventDefault();
        var cod_empr = $('#modal_cod_empr').val();
        var anio = $('#modal_anio').val();
        var mes = $('#modal_mes').val();

        if (!cod_empr || !anio || !mes) {
            mostrarAlerta('warning', 'Validación', 'Por favor seleccione la empresa, año y mes en el formulario antes de validar.');
            return;
        }

        abrirModalValidacion201111(cod_empr, anio, mes);
    });

    // Cambio dinámico de tipo de proceso en el modal
    $('#modal_tipo_proceso').on('change', function () {
        actualizarBotonesSegunTipoProceso();
    });

    // Confirmar y Procesar Kardex desde el modal de validación (Cáscara o PT)
    $(document).on('click', '.btn-confirmar-procesar-desde-validacion', function (e) {
        e.preventDefault();

        var cod_empr = $('#modal-conciliacion-pt').data('cod_empr') || $('#modal-conciliacion-compras-201111').data('cod_empr') || $('#modal_cod_empr').val();
        var anio = $('#modal-conciliacion-pt').data('anio') || $('#modal-conciliacion-compras-201111').data('anio') || $('#modal_anio').val();
        var mes = $('#modal-conciliacion-pt').data('mes') || $('#modal-conciliacion-compras-201111').data('mes') || $('#modal_mes').val();
        var cod_centro = $('#modal_cod_centro').val() || '';
        var tipo_proceso = $('#modal_tipo_proceso').val() || 'COMPLETO';

        if (!cod_empr || !anio || !mes) {
            mostrarAlerta('warning', 'Atención', 'Seleccione la empresa y periodo a procesar.');
            return;
        }

        var nomEmpresa = $('#modal_cod_empr option[value="' + cod_empr + '"]').text() || cod_empr;
        var descTipo = (tipo_proceso === 'COMPLETO') ? 'Ambos Procesos (1° Cáscara y después Maquilas)' : ((tipo_proceso === 'CASCARA') ? 'Solo Cáscara (Materia Prima)' : 'Solo Maquilas (PT y Procesos)');

        var confirmacionTexto = "¿Confirma el inicio del procesamiento de Kardex?\n\n• Empresa: " + nomEmpresa + "\n• Periodo: " + anio + " - Mes " + pad(mes, 2) + "\n• Modalidad: " + descTipo + "\n\nEl proceso se ejecutará en segundo plano en el servidor. Podrá cerrar la ventana o navegar libremente.";

        if (!confirm(confirmacionTexto)) {
            return;
        }

        // Cerrar modales de validación y de configuración
        $('#modal-conciliacion-compras-201111').modal('hide');
        $('#modal-conciliacion-pt').modal('hide');
        $('#modal-procesar-kardex').modal('hide');

        despacharProcesamientoAjax({
            cod_empr: cod_empr,
            anio: anio,
            mes: mes,
            cod_centro: cod_centro,
            tipo_proceso: tipo_proceso
        });
    });

    // Validar Compras 201111 desde botón general
    $('.btn-abrir-validacion-201111').on('click', function (e) {
        e.preventDefault();
        var cod_empr = $('#filtro_cod_empr').val() || 'TOD';
        var anio = $('#filtro_anio').val() || new Date().getFullYear();
        var mes = $('#filtro_mes').val() || (new Date().getMonth() + 1);
        abrirModalValidacion201111(cod_empr, anio, mes);
    });

    // Validar Compras 201111 desde fila histórica
    $('#tabla_historico_kardex').on('click', '.btn-validar-fila-201111', function () {
        var cod_empr = $(this).data('empr');
        var anio = $(this).data('anio');
        var mes = $(this).data('mes');
        abrirModalValidacion201111(cod_empr, anio, mes);
    });

    // Validar Compras 201111 desde el modal de detalle
    $(document).on('click', '.btn-abrir-validacion-desde-detalle', function () {
        var cod_empr = $('#modal-detalle-proceso').data('empr') || 'TOD';
        var anio = $('#modal-detalle-proceso').data('anio');
        var mes = $('#modal-detalle-proceso').data('mes');
        abrirModalValidacion201111(cod_empr, anio, mes);
    });

    // Validar Cuentas PT desde el modal de detalle
    $(document).on('click', '.btn-abrir-validacion-pt-desde-detalle', function () {
        var cod_empr = $('#modal-detalle-proceso').data('empr') || 'TOD';
        var anio = $('#modal-detalle-proceso').data('anio');
        var mes = $('#modal-detalle-proceso').data('mes');
        abrirModalValidacionCuenta90(cod_empr, anio, mes);
    });

    // Acordeón por Cuentas en Modal de Validación PT (Expandir / Contraer)
    $(document).on('click', '.acordeon-cuenta-header', function (e) {
        // Evitar que clicks en elementos internos interfieran
        var $header = $(this);
        var $card = $header.closest('.acordeon-cuenta-card');
        var $body = $card.find('.acordeon-cuenta-body');
        var $chevron = $header.find('.acordeon-chevron-icon');

        $body.slideToggle(250, function () {
            if ($body.is(':visible')) {
                $chevron.removeClass('mdi-chevron-down').addClass('mdi-chevron-up');
                $header.addClass('acordeon-abierto');
            } else {
                $chevron.removeClass('mdi-chevron-up').addClass('mdi-chevron-down');
                $header.removeClass('acordeon-abierto');
            }
        });
    });

    // Expandir todo en el modal de PT
    $(document).on('click', '#btn-expandir-todo-pt', function () {
        $('.acordeon-cuenta-body').slideDown(250);
        $('.acordeon-chevron-icon').removeClass('mdi-chevron-down').addClass('mdi-chevron-up');
        $('.acordeon-cuenta-header').addClass('acordeon-abierto');
    });

    // Contraer todo en el modal de PT
    $(document).on('click', '#btn-contraer-todo-pt', function () {
        $('.acordeon-cuenta-body').slideUp(250);
        $('.acordeon-chevron-icon').removeClass('mdi-chevron-up').addClass('mdi-chevron-down');
        $('.acordeon-cuenta-header').removeClass('acordeon-abierto');
    });

    // Cambio de pestañas por cuenta en el modal de validación de PT (compatibilidad)
    $(document).on('click', '.btn-tab-cuenta-pt', function () {
        var target = $(this).data('target');
        $('.btn-tab-cuenta-pt').removeClass('active').css({
            'border-bottom': '3px solid transparent',
            'background': '#f1f5f9',
            'color': '#475569',
            'font-weight': '600'
        });
        $(this).addClass('active').css({
            'border-bottom': '3px solid #0284c7',
            'background': '#ffffff',
            'color': '#0f172a',
            'font-weight': '700'
        });
        $('.seccion-tab-cuenta-pt').hide();
        $('#' + target).show();
    });

    // Filtrar filas de conciliación de Cuenta 201111 en el modal de PT
    $(document).on('click', '.btn-filtro-conciliacion-201111', function () {
        var filter = $(this).data('filter');
        var empresa = $(this).data('empresa');
        $(this).closest('div').find('.btn-filtro-conciliacion-201111').removeClass('active');
        $(this).addClass('active');

        var $filas = $('#tabla_conciliacion_201111_' + empresa + ' tbody tr.fila-conciliacion-201111');
        if (filter === 'all') {
            $filas.show();
        } else {
            $filas.hide();
            $('#tabla_conciliacion_201111_' + empresa + ' tbody tr.fila-tipo-20-' + filter).show();
        }
    });

    // Filtrar filas de conciliación de Cuenta 201113 (Fertilizantes) en el modal de PT
    $(document).on('click', '.btn-filtro-conciliacion-201113', function () {
        var filter = $(this).data('filter');
        var empresa = $(this).data('empresa');
        $(this).closest('div').find('.btn-filtro-conciliacion-201113').removeClass('active');
        $(this).addClass('active');

        var $filas = $('#tabla_conciliacion_201113_' + empresa + ' tbody tr.fila-conciliacion-201113');
        if (filter === 'all') {
            $filas.show();
        } else {
            $filas.hide();
            $('#tabla_conciliacion_201113_' + empresa + ' tbody tr.fila-tipo-13-' + filter).show();
        }
    });

    // Filtrar filas de conciliación de Cuenta 261111 (Envases) en el modal de PT
    $(document).on('click', '.btn-filtro-conciliacion-261111', function () {
        var filter = $(this).data('filter');
        var empresa = $(this).data('empresa');
        $(this).closest('div').find('.btn-filtro-conciliacion-261111').removeClass('active');
        $(this).addClass('active');

        var $filas = $('#tabla_conciliacion_261111_' + empresa + ' tbody tr.fila-conciliacion-261111');
        if (filter === 'all') {
            $filas.show();
        } else {
            $filas.hide();
            $('#tabla_conciliacion_261111_' + empresa + ' tbody tr.fila-tipo-26-' + filter).show();
        }
    });

    // Filtrar filas de conciliación de Cuenta 261112 (Bobinas) en el modal de PT
    $(document).on('click', '.btn-filtro-conciliacion-261112', function () {
        var filter = $(this).data('filter');
        var empresa = $(this).data('empresa');
        $(this).closest('div').find('.btn-filtro-conciliacion-261112').removeClass('active');
        $(this).addClass('active');

        var $filas = $('#tabla_conciliacion_261112_' + empresa + ' tbody tr.fila-conciliacion-261112');
        if (filter === 'all') {
            $filas.show();
        } else {
            $filas.hide();
            $('#tabla_conciliacion_261112_' + empresa + ' tbody tr.fila-tipo-12-' + filter).show();
        }
    });

    // Filtrar filas de conciliación PT en el modal (Clase 90)
    $(document).on('click', '.btn-filtro-conciliacion-pt', function () {
        var filter = $(this).data('filter');
        var empresa = $(this).data('empresa');
        $(this).closest('div').find('.btn-filtro-conciliacion-pt').removeClass('active');
        $(this).addClass('active');

        var $filas = $('#tabla_conciliacion_pt_' + empresa + ' tbody tr.fila-conciliacion-pt');
        if (filter === 'all') {
            $filas.show();
        } else {
            $filas.hide();
            $('#tabla_conciliacion_pt_' + empresa + ' tbody tr.fila-tipo-pt-' + filter).show();
        }
    });

    // Filtrar filas de conciliación en el modal
    $(document).on('click', '.btn-filtro-conciliacion', function () {
        var filter = $(this).data('filter');
        var empresa = $(this).data('empresa');
        $(this).closest('div').find('.btn-filtro-conciliacion').removeClass('active');
        $(this).addClass('active');

        var $filas = $('#tabla_conciliacion_' + empresa + ' tbody tr.fila-conciliacion');
        if (filter === 'all') {
            $filas.show();
        } else {
            $filas.hide();
            $('#tabla_conciliacion_' + empresa + ' tbody tr.fila-tipo-' + filter).show();
        }
    });

    // Delegación de eventos para la tabla histórica
    $('#tabla_historico_kardex').on('click', '.btn-ver-detalle', function () {
        var id = $(this).data('id');
        verDetalleProceso(id);
    });

    $('#tabla_historico_kardex').on('click', '.btn-reintentar-proceso', function () {
        var cod_empr = $(this).data('empr');
        var anio = $(this).data('anio');
        var mes = $(this).data('mes');
        var tipo = $(this).data('tipo') || 'COMPLETO';

        resetModalProcesar();
        $('#modal_cod_empr').val(cod_empr).trigger('change');
        $('#modal_anio').val(anio).trigger('change');
        $('#modal_mes').val(mes).trigger('change');
        $('#modal_tipo_proceso').val(tipo).trigger('change');
        $('#modal-procesar-kardex').modal('show');
    });

    // Cancelar proceso desde la tabla o desde el banner
    $(document).on('click', '.btn-cancelar-proceso', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        var estado = $(this).data('estado');
        if (!id && activeProcessId) {
            id = activeProcessId;
        }
        cancelarProcesoKardex(id, estado);
    });

    /**
     * Carga el listado histórico de ejecuciones vía AJAX
     */
    function ajaxListarHistorico() {
        var cod_empr = $('#filtro_cod_empr').val();
        var anio = $('#filtro_anio').val();
        var mes = $('#filtro_mes').val();
        var tipo_proceso = $('#filtro_tipo_proceso').val();
        var estado = $('#filtro_estado').val();

        var $btn = $('#btn_aplicar_filtro');
        $btn.prop('disabled', true).html('<i class="mdi mdi-refresh mdi-spin"></i> Cargando...');

        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/historico',
            type: 'GET',
            data: {
                cod_empr: cod_empr,
                anio: anio,
                mes: mes,
                tipo_proceso: tipo_proceso,
                estado: estado
            },
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="mdi mdi-filter"></i> Filtrar');

                if (res.success) {
                    renderizarTablaHistorico(res.data);
                    actualizarMetricas(res.data);
                } else {
                    mostrarAlerta('error', 'Error', res.message || 'No se pudo cargar el histórico.');
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="mdi mdi-filter"></i> Filtrar');
                console.error("Error al obtener histórico:", xhr);
            }
        });
    }

    /**
     * Renderiza la tabla histórica con DataTables
     */
    function renderizarTablaHistorico(data) {
        if ($.fn.DataTable.isDataTable('#tabla_historico_kardex')) {
            $('#tabla_historico_kardex').DataTable().clear().destroy();
        }

        var tbodyHtml = '';
        $('#badge_total_filas').text(data.length + ' registros');

        if (!data || data.length === 0) {
            tbodyHtml = '<tr><td colspan="12" class="text-center" style="padding: 30px; color: #94a3b8;">' +
                '<i class="mdi mdi-information-outline" style="font-size: 36px;"></i><br>' +
                'No se encontraron ejecuciones registradas para los filtros seleccionados.</td></tr>';
            $('#tbody_historico_kardex').html(tbodyHtml);
            return;
        }

        $.each(data, function (idx, row) {
            var badgeEstado = '';
            if (row.estado === 'EXITOSO') {
                badgeEstado = '<span class="status-badge exitoso"><i class="mdi mdi-check"></i> Exitoso</span>';
            } else if (row.estado === 'FALLIDO') {
                badgeEstado = '<span class="status-badge fallido"><i class="mdi mdi-close"></i> Caído</span>';
            } else {
                badgeEstado = '<span class="status-badge proceso"><i class="mdi mdi-sync mdi-spin"></i> En Proceso</span>';
            }

            var badgeTipo = '<span class="label label-primary" style="font-size: 11px;">Ambos</span>';
            if (row.tipo_proceso === 'CASCARA') {
                badgeTipo = '<span class="label label-warning" style="font-size: 11px; background-color: #d97706;">Cáscara</span>';
            } else if (row.tipo_proceso === 'MAQUILAS') {
                badgeTipo = '<span class="label label-info" style="font-size: 11px; background-color: #0284c7;">Maquilas</span>';
            }

            var etapaText = row.etapa_fallo ? '<span style="color: #dc2626; font-weight: 600;">' + row.etapa_fallo + '</span>' : '<span style="color: #059669;">Completo</span>';
            var fechaInicioFormateada = row.fecha_inicio ? row.fecha_inicio.substring(0, 19) : (row.created_at ? row.created_at.substring(0, 19) : '-');

            var btnDetalle = '<button type="button" class="btn btn-xs ' + (row.estado === 'FALLIDO' ? 'btn-danger' : 'btn-default') + ' btn-ver-detalle" data-id="' + row.id + '" title="Ver Detalle / Motivo">' +
                '<i class="mdi ' + (row.estado === 'FALLIDO' ? 'mdi-alert-circle' : 'mdi-eye') + '"></i>' +
                '</button>';

            var btnValidar = '<button type="button" class="btn btn-xs btn-info btn-validar-fila-201111" data-empr="' + row.cod_empr + '" data-anio="' + row.anio + '" data-mes="' + row.mes + '" title="Validar Compras Cuenta 201111 vs Kardex" style="margin-left: 4px; background: #0284c7; border-color: #0284c7;">' +
                '<i class="mdi mdi-checkbox-marked-circle-outline"></i>' +
                '</button>';

            var btnReintentar = '<button type="button" class="btn btn-xs btn-primary btn-reintentar-proceso" data-empr="' + row.cod_empr + '" data-anio="' + row.anio + '" data-mes="' + row.mes + '" data-tipo="' + (row.tipo_proceso || 'COMPLETO') + '" title="Reintentar este periodo" style="margin-left: 4px;">' +
                '<i class="mdi mdi-replay"></i>' +
                '</button>';

            var btnCancelar = '<button type="button" class="btn btn-xs btn-danger btn-cancelar-proceso" data-id="' + row.id + '" data-estado="' + row.estado + '" title="' + (row.estado === 'EN_PROCESO' ? 'Cancelar y detener este proceso en ejecución' : 'Cancelar Proceso #' + row.id) + '" style="margin-left: 4px; background-color: #dc2626 !important; border-color: #b91c1c !important; color: #ffffff !important;">' +
                '<i class="mdi mdi-close-circle"></i>' +
                '</button>';

            var sedeHtml = row.nom_centro ? '<br><small style="color: #64748b;"><i class="mdi mdi-map-marker"></i> ' + row.nom_centro + '</small>' : '';

            tbodyHtml += '<tr>' +
                '<td><b>#' + row.id + '</b></td>' +
                '<td>' + fechaInicioFormateada + '</td>' +
                '<td><span title="' + (row.nom_empr || row.cod_empr) + '"><b>' + acortarTexto(row.nom_empr || row.cod_empr, 28) + '</b></span>' + sedeHtml + '</td>' +
                '<td><span class="label label-info" style="font-size: 11px;">' + row.anio + ' - ' + pad(row.mes, 2) + '</span></td>' +
                '<td>' + badgeTipo + '</td>' +
                '<td>' + badgeEstado + '</td>' +
                '<td>' + etapaText + '</td>' +
                '<td style="text-align: right; color: #047857; font-weight: 600;">' + (row.registros_cascara ? row.registros_cascara.toLocaleString() : 0) + '</td>' +
                '<td style="text-align: right; color: #1d4ed8; font-weight: 600;">' + (row.registros_maquila ? row.registros_maquila.toLocaleString() : 0) + '</td>' +
                '<td style="text-align: right;" data-order="' + (row.tiempo_segundos ? Number(row.tiempo_segundos) : 0) + '"><span title="' + (row.tiempo_segundos ? Number(row.tiempo_segundos).toFixed(1) + ' s' : '0 s') + '">' + formatearDuracionHorasMinutosSegundos(row.tiempo_segundos) + '</span></td>' +
                '<td><span style="font-size: 11px; color: #64748b;">' + (row.nom_usuario || row.cod_usuario || 'SISTEMA') + '</span></td>' +
                '<td style="text-align: center; white-space: nowrap;">' + btnDetalle + btnValidar + btnReintentar + btnCancelar + '</td>' +
                '</tr>';
        });

        $('#tbody_historico_kardex').html(tbodyHtml);

        dataTableHistorico = $('#tabla_historico_kardex').DataTable({
            order: [[0, 'desc']],
            pageLength: 15,
            lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
            language: {
                search: "Buscar en histórico:",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando _START_ a _END_ de _TOTAL_ ejecuciones",
                infoEmpty: "Mostrando 0 a 0 de 0 ejecuciones",
                infoFiltered: "(filtrado de _MAX_ registros en total)",
                zeroRecords: "No se encontraron ejecuciones coincidentes",
                paginate: {
                    first: "Primero",
                    last: "Último",
                    next: "Siguiente",
                    previous: "Anterior"
                }
            }
        });
    }

    /**
     * Actualiza las tarjetas métricas
     */
    function actualizarMetricas(data) {
        if (!data) return;
        var total = data.length;
        var exitosos = 0;
        var fallidos = 0;

        $.each(data, function (i, item) {
            if (item.estado === 'EXITOSO') exitosos++;
            if (item.estado === 'FALLIDO') fallidos++;
        });

        $('#card_total_procesos').text(total);
        $('#card_exitosos').text(exitosos);
        $('#card_fallidos').text(fallidos);

        if (total > 0) {
            var ult = data[0];
            $('#card_ultimo_proceso').text(ult.anio + '-' + pad(ult.mes, 2) + ' (' + ult.estado + ')');
        }
    }

    /**
     * Ejecuta o inicia el flujo de procesamiento de Kardex:
     * Si incluye Cáscara (COMPLETO o CASCARA), abre primero el modal de validación
     * para verificar la cuenta 201111 y requiere la confirmación expresa del usuario.
     * Si es solo Maquilas, pide confirmación directa y despacha.
     */
    function ejecutarProcesamientoKardex() {
        var cod_empr = $('#modal_cod_empr').val();
        var anio = $('#modal_anio').val();
        var mes = $('#modal_mes').val();
        var cod_centro = $('#modal_cod_centro').val() || '';
        var tipo_proceso = $('#modal_tipo_proceso').val() || 'COMPLETO';

        if (!cod_empr) {
            mostrarAlerta('warning', 'Validación', 'Por favor seleccione una empresa.');
            return;
        }
        if (!anio) {
            mostrarAlerta('warning', 'Validación', 'Por favor seleccione un año.');
            return;
        }
        if (!mes) {
            mostrarAlerta('warning', 'Validación', 'Por favor seleccione un mes.');
            return;
        }

        // Si se selecciona procesar solo Cáscara, primero debe validar la cuenta contable 241111
        if (tipo_proceso === 'CASCARA') {
            mostrarToast('info', 'Validando comprobantes de compras contra Cuenta 241111...');
            abrirModalValidacion201111(cod_empr, anio, mes);
            return;
        }

        // Si se selecciona procesar solo Maquilas (PT), primero valida las cuentas contables de PT comenzando por la 90
        if (tipo_proceso === 'MAQUILAS') {
            mostrarToast('info', 'Validando Cuentas de Producto Terminado (Clase 90 vs Prorrateado)...');
            abrirModalValidacionCuenta90(cod_empr, anio, mes);
            return;
        }

        // Si es COMPLETO o MAQUILAS: confirmación directa para iniciar el procesamiento
        var nomEmpresa = $('#modal_cod_empr option:selected').text();
        var nomMes = $('#modal_mes option:selected').text();
        var descTipo = (tipo_proceso === 'COMPLETO') ? 'Ambos Procesos (1° Cáscara y después Maquilas)' : 'Solo Maquilas (PT y Procesos)';
        var confirmacionTexto = "¿Está seguro de iniciar el procesamiento de Kardex?\n\n• Empresa: " + nomEmpresa + "\n• Periodo: " + anio + " - " + nomMes + "\n• Modalidad: " + descTipo + "\n\nEl proceso se ejecutará en segundo plano en el servidor. Podrá cerrar la ventana o navegar libremente.";

        if (!confirm(confirmacionTexto)) {
            return;
        }

        $('#modal-procesar-kardex').modal('hide');

        despacharProcesamientoAjax({
            cod_empr: cod_empr,
            anio: anio,
            mes: mes,
            cod_centro: cod_centro,
            tipo_proceso: tipo_proceso
        });
    }

    /**
     * Despacha la tarea de procesamiento en segundo plano en el servidor
     */
    function despacharProcesamientoAjax(params) {
        var token = $('input[name="_token"]').val();

        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/ejecutar',
            type: 'POST',
            data: {
                _token: token,
                cod_empr: params.cod_empr,
                anio: params.anio,
                mes: params.mes,
                cod_centro: params.cod_centro,
                tipo_proceso: params.tipo_proceso
            },
            dataType: 'json',
            success: function (res) {
                if (res.success && res.data) {
                    mostrarToast('info', 'Proceso iniciado en segundo plano. Puede cambiar de pantalla libremente.');
                    mostrarBannerProcesoActivo(res.data);
                    iniciarPollingMonitoreo(res.data.id);
                    ajaxListarHistorico();
                } else {
                    mostrarAlerta('warning', 'Atención', res.message || 'No se pudo iniciar el proceso.');
                    ajaxListarHistorico();
                }
            },
            error: function (xhr) {
                var msgError = 'Ocurrió un error al despachar el proceso en segundo plano.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msgError = xhr.responseJSON.message;
                }
                mostrarAlerta('error', 'Error', msgError);
            }
        });
    }

    /**
     * Verifica al cargar la vista si existe algún proceso ejecutándose en segundo plano
     */
    function verificarProcesoActivo() {
        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/proceso-activo',
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success && res.data && res.data.estado === 'EN_PROCESO') {
                    // Hay un proceso activo: mostrar el banner y seguir monitoreando
                    mostrarBannerProcesoActivo(res.data);
                    iniciarPollingMonitoreo(res.data.id);
                } else {
                    // No hay procesos activos: ocultar banner si estaba visible
                    detenerCronometro();
                    detenerPollingMonitoreo();
                    $('#banner_proceso_activo').slideUp();
                }
            },
            error: function () {
                // Silencioso en caso de error de red
            }
        });
    }

    /**
     * Muestra y actualiza el banner dinámico superior con los datos del proceso en curso
     */
    function mostrarBannerProcesoActivo(p) {
        activeProcessId = p.id;
        $('#banner_badge_id').text('#' + p.id);
        $('#btn_cancelar_banner').data('id', p.id);
        var infoPeriodo = 'Empresa: ' + (p.nom_empr || p.cod_empr) + ' | Periodo: ' + p.anio + '-' + pad(p.mes, 2);
        if (p.nom_centro) {
            infoPeriodo += ' | Sede: ' + p.nom_centro;
        }
        $('#banner_empresa_periodo').text(infoPeriodo);

        var descTipo = (p.tipo_proceso === 'COMPLETO') ? 'Ambos (Cáscara y Maquilas)' : ((p.tipo_proceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas');
        $('#banner_tipo_proceso').text(descTipo);

        actualizarProgresoVisual(p.mensaje || 'Procesando en segundo plano...', p.etapa_fallo || 'EN PROCESO');

        // Calcular segundos ya transcurridos desde que inició en el servidor de forma segura
        secondsElapsed = 0;
        if (p.fecha_inicio) {
            var strFecha = (p.fecha_inicio + '').trim();
            var parsed = Date.parse(strFecha);
            if (isNaN(parsed)) {
                parsed = Date.parse(strFecha.replace(' ', 'T'));
            }
            if (isNaN(parsed)) {
                parsed = Date.parse(strFecha.replace(/-/g, '/').replace('T', ' '));
            }
            if (!isNaN(parsed)) {
                var ahora = new Date().getTime();
                secondsElapsed = Math.max(0, Math.floor((ahora - parsed) / 1000));
            }
        }
        if (isNaN(secondsElapsed) || secondsElapsed < 0) {
            secondsElapsed = 0;
        }

        iniciarCronometro();
        $('#banner_proceso_activo').slideDown();
    }

    /**
     * Actualiza el porcentaje y la barra de progreso del banner según el mensaje del backend
     */
    function actualizarProgresoVisual(mensaje, etapa) {
        if (mensaje) {
            $('#banner_texto_avance').text(mensaje);
            // Detectar porcentaje del formato "(XX.X%)" o "(XX%)"
            var match = mensaje.match(/\((\d+(\.\d+)?)%\)/);
            if (match && match[1]) {
                var pct = parseFloat(match[1]);
                pct = Math.min(100, Math.max(0, pct));
                $('#banner_barra_progreso').css('width', pct + '%');
                $('#banner_porcentaje_num').text(pct.toFixed(1) + '%');
            } else if (etapa === 'PREPARACION_SALDOS') {
                $('#banner_barra_progreso').css('width', '5%');
                $('#banner_porcentaje_num').text('5%');
            } else if (etapa === 'ASIENTOS_CONTABLES') {
                $('#banner_barra_progreso').css('width', '95%');
                $('#banner_porcentaje_num').text('95%');
            }
        }
        if (etapa) {
            var textoBadge = etapa;
            if (etapa === 'ASIENTOS_CONTABLES') {
                textoBadge = 'ASIENTOS CONTABLES';
            }
            $('#banner_etapa_badge').text(textoBadge);
        }
    }

    /**
     * Monitoreo periódico (polling cada 3.5 segundos) para consultar el avance del proceso
     */
    function iniciarPollingMonitoreo(id) {
        detenerPollingMonitoreo();

        pollingInterval = setInterval(function () {
            $.ajax({
                url: getBaseUrl() + '/procesar-kardex/detalle/' + id,
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res.success && res.data) {
                        var d = res.data;

                        if (d.estado === 'EN_PROCESO') {
                            // Sigue corriendo: actualizar mensaje de avance y etapa en el banner
                            actualizarProgresoVisual(d.mensaje || 'Procesando en segundo plano...', d.etapa_fallo || 'EN CURSO');
                        } else if (d.estado === 'EXITOSO') {
                            // Proceso culminado exitosamente
                            detenerPollingMonitoreo();
                            detenerCronometro();
                            $('#banner_barra_progreso').css('width', '100%');
                            $('#banner_porcentaje_num').text('100%');
                            $('#banner_proceso_activo').slideUp();
                            mostrarAlerta('success', '¡Proceso Completado con Éxito!', d.mensaje);
                            ajaxListarHistorico();
                        } else if (d.estado === 'FALLIDO') {
                            // Proceso caído por error
                            detenerPollingMonitoreo();
                            detenerCronometro();
                            $('#banner_proceso_activo').slideUp();
                            mostrarAlerta('error', 'Proceso Caído / Interrumpido', d.mensaje);
                            ajaxListarHistorico();
                            setTimeout(function () {
                                verDetalleProceso(d.id);
                            }, 900);
                        }
                    }
                },
                error: function () {
                    // Silencioso en reintentos periódicos
                }
            });
        }, 3500);
    }

    function detenerPollingMonitoreo() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
            pollingInterval = null;
        }
    }

    /**
     * Muestra la ventana modal con el detalle completo del proceso y motivo de caída si la hubo
     */
    function verDetalleProceso(id) {
        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/detalle/' + id,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success && res.data) {
                    var d = res.data;
                    var descTipoDet = (d.tipo_proceso === 'COMPLETO') ? 'Ambos (Cáscara y Maquilas)' : ((d.tipo_proceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas');

                    $('#det_id').text('#' + d.id);
                    $('#det_tipo_proceso').text(descTipoDet);
                    $('#det_empresa').text(d.nom_empr || d.cod_empr);
                    $('#det_periodo').text(d.anio + ' - ' + pad(d.mes, 2));
                    $('#det_usuario').text(d.nom_usuario || d.cod_usuario || 'SISTEMA');

                    // Guardar datos en el modal para validaciones posteriores
                    $('#modal-detalle-proceso').data('empr', d.cod_empr).data('anio', d.anio).data('mes', d.mes);

                    if (d.estado === 'EXITOSO') {
                        $('#det_badge_estado').html('<span class="status-badge exitoso"><i class="mdi mdi-check"></i> Exitoso</span>');
                        $('#modal_detalle_header').removeClass('color-header-danger color-header-warning').addClass('color-header-success');
                        $('#det_etapa_fallo').html('<span style="color: #059669;">Sin caídas (100% completado)</span>');
                        $('#contenedor_motivo_error').hide();
                    } else if (d.estado === 'FALLIDO') {
                        $('#det_badge_estado').html('<span class="status-badge fallido"><i class="mdi mdi-close"></i> Caído</span>');
                        $('#modal_detalle_header').removeClass('color-header-success color-header-warning').addClass('color-header-danger');
                        $('#det_etapa_fallo').text(d.etapa_fallo || 'NO ESPECIFICADA');
                        $('#det_motivo_error').text(d.motivo_error || 'No se registró detalle técnico.');
                        $('#contenedor_motivo_error').show();
                    } else {
                        $('#det_badge_estado').html('<span class="status-badge proceso"><i class="mdi mdi-sync mdi-spin"></i> En Proceso</span>');
                        $('#modal_detalle_header').removeClass('color-header-success color-header-danger').addClass('color-header-warning');
                        $('#det_etapa_fallo').text(d.etapa_fallo || 'En ejecución...');
                        $('#contenedor_motivo_error').hide();
                    }

                    $('#det_duracion').text(formatearDuracionHorasMinutosSegundos(d.tiempo_segundos) + (d.tiempo_segundos ? ' (' + Number(d.tiempo_segundos).toFixed(1) + 's)' : ''));
                    $('#det_fecha_inicio').text(d.fecha_inicio || d.created_at || '-');
                    $('#det_reg_cascara').text(d.registros_cascara ? Number(d.registros_cascara).toLocaleString() : '0');
                    $('#det_reg_maquila').text(d.registros_maquila ? Number(d.registros_maquila).toLocaleString() : '0');
                    $('#det_mensaje').text(d.mensaje || 'Sin mensaje adicional.');

                    $('#modal-detalle-proceso').modal('show');
                } else {
                    mostrarAlerta('error', 'Error', 'No se pudo obtener el detalle del proceso.');
                }
            },
            error: function () {
                mostrarAlerta('error', 'Error', 'Error de red al consultar el detalle.');
            }
        });
    }

    /**
     * Resetea el formulario del modal de procesamiento
     */
    function resetModalProcesar() {
        $('#btn_ejecutar_kardex').prop('disabled', false);
        $('#btn_cancelar_modal_procesar').prop('disabled', false);
        $('#modal_tipo_proceso').val('COMPLETO').trigger('change');
        $('#modal_cod_empr, #modal_anio, #modal_mes, #modal_tipo_proceso, #modal_cod_centro').prop('disabled', false);
        actualizarBotonesSegunTipoProceso();
    }

    /**
     * Ajusta la visibilidad del botón de validación de la cuenta y el texto del botón principal
     * según si el proceso seleccionado es Solo Cáscara, Ambos Procesos o Solo Maquilas.
     */
    function actualizarBotonesSegunTipoProceso() {
        var tipo = $('#modal_tipo_proceso').val() || 'COMPLETO';
        if (tipo === 'CASCARA') {
            $('#alerta_validacion_cascara').slideDown();
            $('#alerta_validacion_maquilas').slideUp();
            $('#icono_btn_ejecutar').attr('class', 'mdi mdi-checkbox-marked-circle-outline');
            $('#texto_btn_ejecutar').text('Validar y Procesar');
        } else if (tipo === 'MAQUILAS') {
            $('#alerta_validacion_cascara').slideUp();
            $('#alerta_validacion_maquilas').slideDown();
            $('#icono_btn_ejecutar').attr('class', 'mdi mdi-checkbox-marked-circle-outline');
            $('#texto_btn_ejecutar').text('Validar y Procesar');
        } else {
            // COMPLETO
            $('#alerta_validacion_cascara').slideUp();
            $('#alerta_validacion_maquilas').slideUp();
            $('#icono_btn_ejecutar').attr('class', 'mdi mdi-play');
            $('#texto_btn_ejecutar').text('Iniciar Procesamiento');
        }
    }

    /**
     * Cronómetro en tiempo real para indicar duración en el banner
     */
    function iniciarCronometro() {
        detenerCronometro();
        actualizarTextoCronometro();
        timerInterval = setInterval(function () {
            secondsElapsed++;
            actualizarTextoCronometro();
        }, 1000);
    }

    function actualizarTextoCronometro() {
        if (isNaN(secondsElapsed) || secondsElapsed < 0) {
            secondsElapsed = 0;
        }
        var horas = Math.floor(secondsElapsed / 3600);
        var mins = Math.floor((secondsElapsed % 3600) / 60);
        var secs = secondsElapsed % 60;
        var textoTiempo = (horas > 0 ? pad(horas, 2) + ':' : '') + pad(mins, 2) + ':' + pad(secs, 2);
        $('#banner_cronometro').text(textoTiempo);
        $('#cronometro_progreso').text(textoTiempo);
    }

    function detenerCronometro() {
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
        secondsElapsed = 0;
    }

    /**
     * Abre y carga el modal de validación y conciliación de compras de la cuenta 201111 vs Kardex
     */
    function abrirModalValidacion201111(cod_empr, anio, mes) {
        // Almacenar los parámetros en el elemento modal para usarlos al confirmar
        $('#modal-conciliacion-compras-201111')
            .data('cod_empr', cod_empr)
            .data('anio', anio)
            .data('mes', mes);

        $('#modal_conciliacion_content').html(
            '<div class="modal-body text-center" style="padding: 50px;">' +
            '<i class="mdi mdi-refresh mdi-spin" style="font-size: 40px; color: #0284c7;"></i>' +
            '<p style="margin-top: 15px; font-weight: 600; color: #334155;">Cargando conciliación de compras de la Cuenta 241111...</p>' +
            '</div>'
        );
        $('#modal-conciliacion-compras-201111').modal('show');

        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/validar-compras-201111',
            type: 'POST',
            data: {
                _token: $('input[name="_token"]').val(),
                cod_empr: cod_empr,
                anio: anio,
                mes: mes
            },
            dataType: 'json',
            success: function (res) {
                if (res.success && res.data && res.data.html) {
                    $('#modal_conciliacion_content').html(res.data.html);
                } else {
                    $('#modal_conciliacion_content').html(
                        '<div class="modal-body text-center" style="padding: 40px; color: #dc2626;">' +
                        '<i class="mdi mdi-alert-circle" style="font-size: 40px;"></i>' +
                        '<p style="margin-top: 10px; font-weight: 600;">' + (res.message || 'No se pudo cargar la conciliación.') + '</p>' +
                        '</div>'
                    );
                }
            },
            error: function (xhr) {
                var err = 'Error al consultar la conciliación de compras.';
                if (xhr.responseJSON && xhr.responseJSON.message) err = xhr.responseJSON.message;
                $('#modal_conciliacion_content').html(
                    '<div class="modal-body text-center" style="padding: 40px; color: #dc2626;">' +
                    '<i class="mdi mdi-alert-circle" style="font-size: 40px;"></i>' +
                    '<p style="margin-top: 10px; font-weight: 600;">' + err + '</p>' +
                    '</div>'
                );
            }
        });
    }

    /**
     * Abre y carga el modal de validación de Cuentas Contables para Producto Terminado (PT),
     * comenzando por la Cuenta Clase 90 (Costo Producción vs Prorrateado)
     */
    function abrirModalValidacionCuenta90(cod_empr, anio, mes) {
        $('#modal-conciliacion-pt')
            .data('cod_empr', cod_empr)
            .data('anio', anio)
            .data('mes', mes);

        $('#modal_conciliacion_pt_content').html(
            '<div class="modal-body text-center" style="padding: 50px;">' +
            '<i class="mdi mdi-refresh mdi-spin" style="font-size: 40px; color: #0284c7;"></i>' +
            '<p style="margin-top: 15px; font-weight: 600; color: #334155;">Consultando Balance General y Cuentas Clase 90 vs Prorrateado...</p>' +
            '</div>'
        );
        $('#modal-conciliacion-pt').modal('show');

        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/validar-cuentas-pt',
            type: 'POST',
            data: {
                _token: $('input[name="_token"]').val(),
                cod_empr: cod_empr,
                anio: anio,
                mes: mes
            },
            dataType: 'json',
            success: function (res) {
                if (res.success && res.data && res.data.html) {
                    $('#modal_conciliacion_pt_content').html(res.data.html);
                } else {
                    $('#modal_conciliacion_pt_content').html(
                        '<div class="modal-body text-center" style="padding: 40px; color: #dc2626;">' +
                        '<i class="mdi mdi-alert-circle" style="font-size: 40px;"></i>' +
                        '<p style="margin-top: 10px; font-weight: 600;">' + (res.message || 'No se pudo cargar la validación de cuentas para PT.') + '</p>' +
                        '</div>'
                    );
                }
            },
            error: function (xhr) {
                var err = 'Error al consultar la validación de cuentas para PT.';
                if (xhr.responseJSON && xhr.responseJSON.message) err = xhr.responseJSON.message;
                $('#modal_conciliacion_pt_content').html(
                    '<div class="modal-body text-center" style="padding: 40px; color: #dc2626;">' +
                    '<i class="mdi mdi-alert-circle" style="font-size: 40px;"></i>' +
                    '<p style="margin-top: 10px; font-weight: 600;">' + err + '</p>' +
                    '</div>'
                );
            }
        });
    }

    /**
     * Obtiene el prefijo de ruta base
     */
    function getBaseUrl() {
        var carp = $('#carpeta').val();
        if (carp) return carp;
        var meta = $('meta[name="base-url"]').attr('content');
        if (meta) return meta;
        var pathname = window.location.pathname;
        if (pathname.indexOf('/meta') === 0) return '/meta';
        return '';
    }

    function pad(num, size) {
        var s = num + "";
        while (s.length < size) s = "0" + s;
        return s;
    }

    /**
     * Formatea un valor en segundos a horas, minutos y segundos (ej. 00h 02m 35s)
     */
    function formatearDuracionHorasMinutosSegundos(segundos) {
        if (segundos === null || segundos === undefined || segundos === '' || isNaN(segundos)) {
            return '00h 00m 00s';
        }
        var total = Math.round(Number(segundos));
        if (total < 0) total = 0;
        var horas = Math.floor(total / 3600);
        var mins = Math.floor((total % 3600) / 60);
        var secs = total % 60;
        return pad(horas, 2) + 'h ' + pad(mins, 2) + 'm ' + pad(secs, 2) + 's';
    }

    function acortarTexto(texto, limite) {
        if (!texto) return '';
        if (texto.length <= limite) return texto;
        return texto.substring(0, limite) + '...';
    }

    function mostrarToast(tipo, mensaje) {
        if (typeof Swal !== 'undefined' && Swal.mixin) {
            var Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4500,
                timerProgressBar: true
            });
            Toast.fire({
                icon: tipo,
                title: mensaje
            });
        } else {
            console.log(mensaje);
        }
    }

    function mostrarAlerta(tipo, titulo, mensaje) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: tipo,
                title: titulo,
                text: mensaje,
                confirmButtonColor: '#2563eb'
            });
        } else {
            alert(titulo + ":\n" + mensaje);
        }
    }

    /**
     * Cancela y detiene un proceso de Kardex en ejecución
     */
    function cancelarProcesoKardex(id, estado) {
        if (!id) return;

        if (estado && estado !== 'EN_PROCESO') {
            if (typeof Swal !== 'undefined' && Swal.fire) {
                Swal.fire({
                    title: 'Proceso #' + id + ' ya finalizado',
                    text: 'Este proceso ya culminó con estado "' + estado + '" y no se encuentra en ejecución.',
                    type: 'info',
                    confirmButtonColor: '#2563eb',
                    confirmButtonText: 'Entendido'
                });
            } else {
                alert('El proceso #' + id + ' ya se encuentra en estado ' + estado + ' y no está en ejecución.');
            }
            return;
        }

        var mensajeConfirmacion = "¿Está seguro de cancelar y detener el procesamiento de Kardex #" + id + "?\n\n" +
            "• Se detendrá inmediatamente el proceso en el servidor.\n" +
            "• Se restaurarán los saldos iniciales del periodo.\n" +
            "• Se limpiarán los registros calculados parcialmente.\n\n" +
            "¿Desea continuar?";

        if (typeof Swal !== 'undefined' && Swal.fire) {
            Swal.fire({
                title: '¿Cancelar Proceso #' + id + '?',
                text: 'Se detendrá la ejecución en el servidor, se restaurarán los saldos iniciales y se limpiarán los cálculos parciales.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="mdi mdi-close-circle"></i> Sí, Cancelar Proceso',
                cancelButtonText: 'No, Continuar'
            }).then(function (result) {
                if (result.value) {
                    ejecutarCancelacionAjax(id);
                }
            });
        } else {
            if (confirm(mensajeConfirmacion)) {
                ejecutarCancelacionAjax(id);
            }
        }
    }

    function ejecutarCancelacionAjax(id) {
        var token = $('input[name="_token"]').val();

        // Mostrar indicador visual de carga mientras se cancela y restauran los saldos
        if (typeof Swal !== 'undefined' && Swal.fire) {
            Swal.fire({
                title: 'Cancelando proceso #' + id + '...',
                text: 'Deteniendo subprocesos y restaurando saldos del periodo. Por favor espere...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                onBeforeOpen: function () {
                    Swal.showLoading();
                }
            });
        }

        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/cancelar/' + id,
            type: 'POST',
            data: {
                _token: token
            },
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    detenerPollingMonitoreo();
                    detenerCronometro();
                    activeProcessId = null;
                    $('#banner_proceso_activo').slideUp();

                    if (typeof Swal !== 'undefined' && Swal.fire) {
                        Swal.fire({
                            title: '¡Proceso Cancelado!',
                            text: res.message || 'El proceso ha sido detenido y los saldos restaurados exitosamente.',
                            type: 'success',
                            confirmButtonColor: '#2563eb'
                        });
                    } else {
                        alert(res.message || 'El proceso ha sido cancelado exitosamente.');
                    }

                    ajaxListarHistorico();
                } else {
                    if (typeof Swal !== 'undefined' && Swal.fire) {
                        Swal.fire({
                            title: 'Atención',
                            text: res.message || 'No se pudo cancelar el proceso.',
                            type: 'warning'
                        });
                    } else {
                        alert(res.message || 'No se pudo cancelar el proceso.');
                    }
                    ajaxListarHistorico();
                }
            },
            error: function (xhr) {
                var msg = 'Ocurrió un error al intentar cancelar el proceso.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                if (typeof Swal !== 'undefined' && Swal.fire) {
                    Swal.fire({
                        title: 'Error',
                        text: msg,
                        type: 'error'
                    });
                } else {
                    alert(msg);
                }
                ajaxListarHistorico();
            }
        });
    }

    /* ==========================================================================
       GESTIÓN DE ASIGNACIÓN DE CIF PRODUCCIÓN (CLASE 90)
       ========================================================================== */
    var listaPendientesCifActual = [];

    // 1. Abrir Modal de Asignación Cif
    $(document).on('click', '.btn-asignar-cif', function (e) {
        e.preventDefault();

        var cod_empr = $(this).data('empresa') || '';
        var anio = $(this).data('anio') || '';
        var mes = $(this).data('mes') || '';
        var cuenta = $(this).data('cuenta') || '';
        var nombre = $(this).data('nombre') || '';
        var diferencia = parseFloat($(this).data('diferencia')) || 0;
        var contable = parseFloat($(this).data('saldo-contable')) || 0;
        var prorrateo = parseFloat($(this).data('costo-prorateado')) || 0;

        // Limpiar estado y cache
        listaPendientesCifActual = [];

        // Rellenar campos hidden
        $('#asig_cod_empr').val(cod_empr);
        $('#asig_anio').val(anio);
        $('#asig_mes').val(mes);
        $('#asig_cuenta').val(cuenta);
        $('#asig_modo').val('nuevo');
        $('#asig_referencia').val('');

        // Rellenar tarjeta resumen
        $('#asig_txt_cuenta').text(cuenta);
        $('#asig_txt_nombre').text(nombre);
        $('#asig_txt_diferencia').text('S/ ' + Math.abs(diferencia).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#asig_txt_contable').text('S/ ' + contable.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#asig_txt_prorrateado').text('S/ ' + prorrateo.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

        // Rellenar formulario por defecto
        $('#asig_saldo').val(Math.abs(diferencia).toFixed(2));
        $('#asig_serie_numero').val('');
        $('#asig_ruc_dni').val('');
        $('#asig_nombre_empresa').val('');
        $('#asig_nombre').val(nombre);
        $('#asig_proceso').val('');
        $('#asig_proceso_otro').val('');
        $('#div-proceso-otro').hide();
        $('#asig_cod_centro').val('CEN0000000000001'); // CHICLAYO por defecto

        // Reiniciar selector de pendientes
        $('#asig_sel_pendiente').html('<option value="">-- [Crear nuevo registro independiente] --</option>');
        $('#contenedor-pendientes-sin-proceso').hide();

        // Abrir modal inmediatamente para feedback visual
        $('#modal-asignar-cif-produccion').modal('show');

        // Consultar al backend si existen comprobantes registrados en Cif_Produccion sin proceso
        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/cif-produccion/obtener-pendientes',
            type: 'GET',
            data: {
                cod_empr: cod_empr,
                anio: anio,
                mes: mes,
                cuenta: cuenta
            },
            dataType: 'json',
            success: function (res) {
                if (res.success && res.data && res.data.pendientes && res.data.pendientes.length > 0) {
                    listaPendientesCifActual = res.data.pendientes;
                    var opts = '<option value="">-- [Crear nuevo registro independiente] --</option>';

                    $.each(res.data.pendientes, function (idx, item) {
                        var doc = item.SERIE_NUMERO ? item.SERIE_NUMERO : (item.referencia ? item.referencia : 'S/N');
                        var prov = item.NOMBRE_EMPRESA ? (' | ' + item.NOMBRE_EMPRESA.substring(0, 30)) : '';
                        var mnt = parseFloat(item.saldo) || 0;
                        opts += '<option value="' + item.referencia + '">Doc: ' + doc + ' (S/ ' + mnt.toFixed(2) + ')' + prov + '</option>';
                    });

                    $('#asig_sel_pendiente').html(opts);
                    $('#contenedor-pendientes-sin-proceso').slideDown();

                    // Si hay exactamente un pendiente, seleccionarlo por comodidad
                    if (res.data.pendientes.length === 1) {
                        $('#asig_sel_pendiente').val(res.data.pendientes[0].referencia).trigger('change');
                    }
                }
            },
            error: function (xhr) {
                console.error('Error al consultar comprobantes pendientes:', xhr);
            }
        });
    });

    // 2. Cambio en el selector de comprobantes pendientes
    $(document).on('change', '#asig_sel_pendiente', function () {
        var ref = $(this).val();

        if (ref && listaPendientesCifActual.length > 0) {
            var item = listaPendientesCifActual.find(function (p) {
                return p.referencia === ref;
            });

            if (item) {
                $('#asig_modo').val('actualizar');
                $('#asig_referencia').val(item.referencia);
                $('#asig_saldo').val(parseFloat(item.saldo).toFixed(2));
                $('#asig_serie_numero').val(item.SERIE_NUMERO || '');
                $('#asig_ruc_dni').val(item.RUC_DNI || '');
                $('#asig_nombre_empresa').val(item.NOMBRE_EMPRESA || '');
                $('#asig_nombre').val(item.nombre || $('#asig_txt_nombre').text());

                if (item.COD_CENTRO) {
                    $('#asig_cod_centro').val(item.COD_CENTRO);
                }
                return;
            }
        }

        // Si seleccionó "Crear nuevo registro independiente"
        $('#asig_modo').val('nuevo');
        $('#asig_referencia').val('');
        var dif = $('#asig_txt_diferencia').text().replace(/[^\d.]/g, '');
        if (dif) {
            $('#asig_saldo').val(parseFloat(dif).toFixed(2));
        }
        $('#asig_serie_numero').val('');
        $('#asig_ruc_dni').val('');
        $('#asig_nombre_empresa').val('');
        $('#asig_nombre').val($('#asig_txt_nombre').text());
    });

    // 3. Proceso "OTRO"
    $(document).on('change', '#asig_proceso', function () {
        if ($(this).val() === 'OTRO') {
            $('#div-proceso-otro').slideDown();
            $('#asig_proceso_otro').focus();
        } else {
            $('#div-proceso-otro').slideUp();
        }
    });

    // 4. Guardar Asignación de Cif Producción vía AJAX
    $(document).on('submit', '#form-asignar-cif-produccion', function (e) {
        e.preventDefault();

        var cod_empr = $('#asig_cod_empr').val();
        var anio = $('#asig_anio').val();
        var mes = $('#asig_mes').val();
        var cuenta = $('#asig_cuenta').val();
        var modo = $('#asig_modo').val() || 'nuevo';
        var referencia = $('#asig_referencia').val() || '';
        var cod_centro = $('#asig_cod_centro').val();
        var proceso = $('#asig_proceso').val();
        var saldo = parseFloat($('#asig_saldo').val()) || 0;
        var serie_num = $.trim($('#asig_serie_numero').val());
        var ruc_dni = $.trim($('#asig_ruc_dni').val());
        var nom_empr = $.trim($('#asig_nombre_empresa').val());
        var nombre = $.trim($('#asig_nombre').val());

        // Validaciones en cliente
        if (!cod_centro) {
            mostrarAlerta('warning', 'Validación', 'Seleccione un Centro de Costo.');
            $('#asig_cod_centro').focus();
            return;
        }

        if (!proceso) {
            mostrarAlerta('warning', 'Validación', 'Seleccione el Proceso al que se asignará el costo.');
            $('#asig_proceso').focus();
            return;
        }

        if (proceso === 'OTRO') {
            proceso = $.trim($('#asig_proceso_otro').val()).toUpperCase();
            if (!proceso) {
                mostrarAlerta('warning', 'Validación', 'Especifique el nombre del proceso personalizado.');
                $('#asig_proceso_otro').focus();
                return;
            }
        }

        if (saldo <= 0) {
            mostrarAlerta('warning', 'Validación', 'El importe o saldo debe ser mayor a 0.00.');
            $('#asig_saldo').focus();
            return;
        }

        var $btnSubmit = $('#btn-guardar-asignacion-cif');
        var btnHtmlOriginal = $btnSubmit.html();
        $btnSubmit.prop('disabled', true).html('<i class="mdi mdi-refresh mdi-spin"></i> Guardando...');

        $.ajax({
            url: getBaseUrl() + '/procesar-kardex/cif-produccion/guardar-asignacion',
            type: 'POST',
            data: {
                _token: $('input[name="_token"]').val(),
                cod_empr: cod_empr,
                anio: anio,
                mes: mes,
                cuenta: cuenta,
                modo: modo,
                referencia: referencia,
                cod_centro: cod_centro,
                proceso: proceso,
                saldo: saldo,
                serie_numero: serie_num,
                ruc_dni: ruc_dni,
                nombre_empresa: nom_empr,
                nombre: nombre
            },
            dataType: 'json',
            success: function (res) {
                $btnSubmit.prop('disabled', false).html(btnHtmlOriginal);

                if (res.success) {
                    $('#modal-asignar-cif-produccion').modal('hide');
                    mostrarToast('success', res.message || 'Asignación registrada exitosamente.');

                    // Recargar automáticamente el modal de conciliación de cuentas PT para reflejar el cambio
                    if (cod_empr && anio && mes) {
                        abrirModalValidacionCuenta90(cod_empr, anio, mes);
                    }
                } else {
                    mostrarAlerta('error', 'Error al Guardar', res.message || 'No se pudo guardar la asignación.');
                }
            },
            error: function (xhr) {
                $btnSubmit.prop('disabled', false).html(btnHtmlOriginal);
                var errMsg = 'Ocurrió un error inesperado al procesar la solicitud.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errMsg = xhr.responseJSON.message;
                }
                mostrarAlerta('error', 'Error en el Servidor', errMsg);
            }
        });
    });

});

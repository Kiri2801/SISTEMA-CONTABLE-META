$(function () {
    // Evento para prevenir el clic en el botón de Conciliar si está desactivado
    $(".archivople").on('click', '#btn-conciliar-top', function (e) {
        if ($(this).hasClass('disabled')) {
            e.preventDefault();
            return false;
        }
    });

    // Evento al cambiar el año
    $(".archivople").on('change', '#anio', function () {
        var anio = $(this).val();
        var _token = $("#token").val();
        var carpeta = $("#carpeta").val();

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-combo-periodo-xanio-xempresa",
            data: { _token: _token, anio: anio },
            success: function (data) {
                $(".ajax_anio").html(data);
                if ($("#periodo_id").length > 0) {
                    $('#periodo_id').select2();
                    // Personalizar el label dinámico para que coincida con el diseño
                    $(".ajax_anio_wrapper label").html('<i class="mdi mdi-timer-sand"></i> Período Contable:');
                    verificarCargaExistente();
                }
            },
            error: function (data) {
                console.log('Error:', data);
            }
        });
    });

    // Evento al cambiar periodo o tipo de asiento
    $(".archivople").on('change', '#periodo_id, #tipo_asiento_id', function () {
        verificarCargaExistente();
    });

    // Función principal para verificar si existe carga en base de datos
    function verificarCargaExistente() {
        let anio = $('#anio').val();
        let periodo_id = $('#periodo_id').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let _token = $('#token').val();
        let carpeta = $('#carpeta').val();
        if (anio !== '' && periodo_id !== '' && typeof periodo_id !== 'undefined' && tipo_asiento_id !== '') {
            let data = {
                _token: _token,
                anio: anio,
                periodo_id: periodo_id,
                tipo_asiento_id: tipo_asiento_id
            };

            $.ajax({
                url: carpeta + "/ajax-verificar-carga-existente-nava",
                type: "POST",
                data: data,
                success: function (response) {
                    if (response.existe) {
                        // Activamos el botón superior y mostramos éxito
                        $('#btn-conciliar-top').removeClass('disabled');
                        $('.div_verificar_carga').html(`
                            <div class="col-xs-12">
                                <div class="badge-status badge-success-premium">
                                    <i class="mdi mdi-check-circle" style="font-size: 20px; margin-right: 8px;"></i>
                                    <b>¡Data Lista!</b> Se detectó la ${response.mensaje}. Puede conciliar ahora.
                                </div>
                            </div>
                        `);
                    } else {
                        // Desactivamos el botón superior y mostramos aviso
                        $('#btn-conciliar-top').addClass('disabled');
                        let diag = response.total_empresa > 0 
                            ? `<br><small style="color: #666;">(Diagnóstico: Se hallaron ${response.total_empresa} registros totales para tu empresa, pero ninguno para estos filtros específicos.)</small>`
                            : `<br><small style="color: #666;">(Diagnóstico: No hay registros para esta empresa en la tabla de Nava.)</small>`;
                        
                        $('.div_verificar_carga').html(`
                            <div class="col-xs-12">
                                <div class="badge-status badge-warning-premium">
                                    <i class="mdi mdi-alert-circle-outline" style="font-size: 20px; margin-right: 8px;"></i>
                                    <b>Sin Carga detectada:</b> Debe subir el archivo Excel para este período antes de conciliar.
                                    ${diag}
                                </div>
                            </div>
                        `);
                    }
                }
            });
        } else {
            // Estado por defecto
            $('#btn-conciliar-top').addClass('disabled');
            $('.div_verificar_carga').html('');
        }
    }

    // Inicializar verificación al cargar la página
    setTimeout(function() {
        verificarCargaExistente();
    }, 500);

    // Manejador para el botón de descarga principal
    $(".archivople").on('click', '.descargararchivo', function (e) {
        if ($(this).hasClass('disabled')) {
            e.preventDefault();
            return false;
        }
        var data_archivo = $(this).attr('data_archivo');
        $('#data_archivo').val(data_archivo);
        $('#formdescargar').submit();
    });
});

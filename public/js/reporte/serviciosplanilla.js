$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    // Búsqueda AJAX de servicios de planilla y sus cuentas contables
    $(".reporteserviciosplanilla").on('click', '.buscarserviciosplanilla', function (event) {
        event.preventDefault();

        let _token = $('#token').val() || $('input[name="_token"]').val();
        let idopcion = $('#idopcion').val();
        let cod_empr = $('#cod_empr').val();
        let fecha_inicio = $('#fecha_inicio').val();
        let fecha_fin = $('#fecha_fin').val();
        let estado_cuenta = $('#estado_cuenta').val();

        if (!fecha_inicio) {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (!fecha_fin) {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        let data = {
            _token: _token,
            idopcion: idopcion,
            cod_empr: cod_empr,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
            estado_cuenta: estado_cuenta
        };

        ajax_normal(data, "/ajax-reporte-servicios-planilla");
    });

    // Envío del formulario para descarga de archivo Excel
    $(".reporteserviciosplanilla").on('click', '.descargararchivo', function (event) {
        event.preventDefault();

        let fecha_inicio = $('#fecha_inicio').val();
        let fecha_fin = $('#fecha_fin').val();

        if (!fecha_inicio) {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (!fecha_fin) {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        $('#formdescargar').submit();
    });

    // Abrir Modal para cambiar cuenta de gasto
    $(".reporteserviciosplanilla").on('click', '.btn-cambiar-cuenta', function (event) {
        event.preventDefault();

        let _token = $('#token').val() || $('input[name="_token"]').val();
        let cod_producto = $(this).attr('data-producto');
        let servicio = $(this).attr('data-servicio');
        let cod_empr = $(this).attr('data-cod-empr') || $('#cod_empr').val();
        let fecha_inicio = $('#fecha_inicio').val() || '2026-01-01';
        let ejercicio = fecha_inicio.split('-')[0];

        let data = {
            _token: _token,
            cod_producto: cod_producto,
            servicio: servicio,
            cod_empr: cod_empr,
            ejercicio: ejercicio
        };

        ajax_modal(data, "/ajax-modal-cambiar-cuenta-gasto", "modal-cambiar-cuenta", "modal-cambiar-cuenta-container");
    });

    // Guardar cambio de cuenta de gasto
    $("#modal-cambiar-cuenta").on('click', '.btn-guardar-cuenta-gasto', function (event) {
        event.preventDefault();

        let _token = $('#token').val() || $('input[name="_token"]').val();
        let cod_producto = $('#modal_cod_producto').val();
        let cod_empr = $('#modal_cod_empr').val();
        let ejercicio = $('#modal_ejercicio').val();
        let cuenta_id = $('#modal_cuenta_contable_id').val();

        let data = {
            _token: _token,
            cod_producto: cod_producto,
            cod_empr: cod_empr,
            ejercicio: ejercicio,
            cuenta_id: cuenta_id
        };

        abrircargando();
        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-guardar-cuenta-gasto",
            data: data,
            dataType: "json",
            success: function (res) {
                cerrarcargando();
                if (res.error) {
                    alerterrorajax(res.mensaje);
                } else {
                    alertasuccesajax(res.mensaje);
                    $('#modal-cambiar-cuenta').niftyModal('hide');
                    // Refrescar la tabla para reflejar la nueva cuenta y estado
                    $('.buscarserviciosplanilla').trigger('click');
                }
            },
            error: function (xhr) {
                cerrarcargando();
                error500(xhr);
            }
        });
    });

});

$(document).ready(function () {
    let _token = $('#token').val();

    // Trigger Search
    $(document).on('click', '#buscar_conciliacion', function (e) {
        e.preventDefault();
        let fechainicio = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();
        let cod_centro = $('#cod_centro').val();
        let txt_referencia = $('#txt_referencia').val();
        let cod_caja_banco = $('#cod_caja_banco').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        if (!fechainicio || !fechafin) {
            alerterrorajax("Debe seleccionar un rango de fechas válido.");
            return;
        }

        $("#seccion-detalle-operacion").slideUp(200);

        abrircargando();
        $.ajax({
            type: "POST",
            url: typeof url_buscar_conciliacion !== 'undefined' ? url_buscar_conciliacion : '/ajax-buscar-conciliacion-operacion-caja-banco',
            data: {
                _token: _token,
                fechainicio: fechainicio,
                fechafin: fechafin,
                cod_centro: cod_centro,
                txt_referencia: txt_referencia,
                cod_caja_banco: cod_caja_banco,
                idopcion: idopcion
            },
            success: function (response) {
                cerrarcargando();
                $('.listajax').html(response);
            },
            error: function (response) {
                cerrarcargando();
                alerterrorajax("Ocurrió un error al realizar la búsqueda de conciliación.");
            }
        });
    });

    // Dynamic Filter Change
    $(document).on('change', '#txt_referencia', function (e) {
        let txt_referencia = $(this).val();
        let _token = $('#token').val();

        let url_ajax = typeof url_combo_caja_banco !== 'undefined' ? url_combo_caja_banco : '/ajax-combo-caja-banco-xreferencia';

        $.ajax({
            type: "POST",
            url: url_ajax,
            data: {
                _token: _token,
                txt_referencia: txt_referencia
            },
            success: function (response) {
                $('.ajax_caja_banco').html(response);
                if (typeof select2 !== 'undefined') {
                    $(".select2").select2();
                }
            }
        });
    });

    // Single-Page Open Operation Detail (Operativo & Contable)
    $(document).on('click', '.fila-operacion-clickable', function (e) {
        e.preventDefault();
        let $row = $(this);
        let cod_operacion = $row.attr('data-cod-operacion');
        if (!cod_operacion) return;

        $row.addClass('info').siblings().removeClass('info');

        let _token = $('#token').val();
        let data = {
            _token: _token,
            cod_operacion: cod_operacion
        };

        let url_ajax = typeof url_detalle_operacion !== 'undefined' ? url_detalle_operacion : '/ajax-detalle-operacion-caja-banco';

        abrircargando();
        $.ajax({
            type: "POST",
            url: url_ajax,
            data: data,
            success: function (response) {
                cerrarcargando();
                $("#seccion-detalle-operacion .panel-body-detalle-inline").html(response);
                $("#seccion-detalle-operacion").slideDown(300);

                $('html, body').animate({
                    scrollTop: $("#seccion-detalle-operacion").offset().top - 70
                }, 500);
            },
            error: function (response) {
                cerrarcargando();
                alerterrorajax("Error al cargar el detalle de la operación.");
            }
        });
    });

    // Close Detail Section
    $(document).on('click', '.btn-cerrar-detalle-inline', function (e) {
        e.preventDefault();
        $("#seccion-detalle-operacion").slideUp(200);
        $(".tabla-conciliacion-custom tbody tr").removeClass('info');
    });
});

$(document).ready(function () {
    var _token = $('#token').val() || $('input[name="_token"]').val();
    var carpeta = $('#carpeta').val() || '';

    // Evento buscar saldo por procesar
    $(document).on('click', '.buscar_saldo_proceso', function (e) {
        e.preventDefault();

        var fechahasta = $('#fechahasta').val();
        var cod_empr   = $('#cod_empr').val();
        var cod_centro = $('#cod_centro').val();
        var proceso    = $('#proceso').val();
        var idopcion   = $('#idopcion').val();
        var token_val  = $('#token').val() || $('input[name="_token"]').val();
        var carpeta_val = $('#carpeta').val() || '';

        if (!fechahasta) {
            if (typeof alertar_warning === 'function') {
                alertar_warning('La Fecha Hasta es un campo obligatorio.');
            } else if (typeof alerterrorajax === 'function') {
                alerterrorajax('La Fecha Hasta es un campo obligatorio.');
            } else {
                alert('La Fecha Hasta es un campo obligatorio.');
            }
            return false;
        }

        if (typeof abrircargando === 'function') {
            abrircargando();
        }

        $.ajax({
            type: "POST",
            url: carpeta_val + '/ajax-buscar-saldo-kardex-procesos',
            data: {
                _token: token_val,
                fechahasta: fechahasta,
                cod_empr: cod_empr,
                cod_centro: cod_centro,
                proceso: proceso,
                idopcion: idopcion
            },
            dataType: "json",
            success: function (data) {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                if (data.success) {
                    $('.listajax').html(data.data);
                } else {
                    if (typeof alertar_warning === 'function') {
                        alertar_warning(data.message);
                    } else if (typeof alerterrorajax === 'function') {
                        alerterrorajax(data.message);
                    } else {
                        alert(data.message);
                    }
                }
            },
            error: function (xhr, status, error) {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                if (typeof error500 === 'function') {
                    error500(xhr);
                } else {
                    alert('Ocurrió un error inesperado al consultar los saldos.');
                }
            }
        });
    });

    // Evento descargar Excel
    $(document).on('click', '.descargar_excel_saldo_proceso', function (e) {
        e.preventDefault();

        var fechahasta = $('#fechahasta').val();
        var cod_empr   = $('#cod_empr').val();
        var cod_centro = $('#cod_centro').val();
        var proceso    = $('#proceso').val();
        var idopcion   = $('#idopcion').val();
        var carpeta_val = $('#carpeta').val() || '';

        if (!fechahasta) {
            if (typeof alertar_warning === 'function') {
                alertar_warning('La Fecha Hasta es un campo obligatorio.');
            } else {
                alert('La Fecha Hasta es un campo obligatorio.');
            }
            return false;
        }

        var url_excel = carpeta_val + '/descargar-excel-saldo-kardex-procesos?fechahasta=' + fechahasta +
            '&cod_empr=' + cod_empr +
            '&cod_centro=' + cod_centro +
            '&proceso=' + proceso +
            '&idopcion=' + idopcion;

        window.location.href = url_excel;
    });
});

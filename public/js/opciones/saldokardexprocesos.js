$(document.getElementById("saldokardexprocesos_js")).ready(function () {
    var _token = $('#token').val();

    // Evento buscar saldo por procesar
    $('.buscar_saldo_proceso').on('click', function (e) {
        e.preventDefault();

        var fechahasta = $('#fechahasta').val();
        var cod_empr   = $('#cod_empr').val();
        var cod_centro = $('#cod_centro').val();
        var proceso    = $('#proceso').val();
        var idopcion   = $('#idopcion').val();

        if (!fechahasta) {
            alertar_warning('La Fecha Hasta es un campo obligatorio.');
            return false;
        }

        abrircargando();

        $.ajax({
            type: "POST",
            url: url + '/ajax-buscar-saldo-kardex-procesos',
            data: {
                _token: _token,
                fechahasta: fechahasta,
                cod_empr: cod_empr,
                cod_centro: cod_centro,
                proceso: proceso,
                idopcion: idopcion
            },
            success: function (data) {
                cerrarcargando();
                if (data.success) {
                    $('.listajax').html(data.data);
                } else {
                    alertar_warning(data.message);
                }
            },
            error: function (data) {
                cerrarcargando();
                alertar_error('Ocurrió un error inesperado al consultar los saldos.');
            }
        });
    });

    // Evento descargar Excel
    $('.descargar_excel_saldo_proceso').on('click', function (e) {
        e.preventDefault();

        var fechahasta = $('#fechahasta').val();
        var cod_empr   = $('#cod_empr').val();
        var cod_centro = $('#cod_centro').val();
        var proceso    = $('#proceso').val();
        var idopcion   = $('#idopcion').val();

        if (!fechahasta) {
            alertar_warning('La Fecha Hasta es un campo obligatorio.');
            return false;
        }

        var url_excel = url + '/descargar-excel-saldo-kardex-procesos?fechahasta=' + fechahasta +
            '&cod_empr=' + cod_empr +
            '&cod_centro=' + cod_centro +
            '&proceso=' + proceso +
            '&idopcion=' + idopcion;

        window.location.href = url_excel;
    });
});

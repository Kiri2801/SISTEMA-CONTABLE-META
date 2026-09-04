$(document).ready(function () {

    // Evento buscar saldo por procesar (escuchador delegado en documento y contenedor)
    $(document).on('click', '.buscar_saldo_proceso', function (e) {
        e.preventDefault();

        var fechahasta   = $('#fechahasta').val();
        var cod_empr     = $('#cod_empr').val();
        var cod_centro   = $('#cod_centro').val();
        var proceso      = $('#proceso').val();
        var idopcion_val = $('#idopcion').val();
        var token_val    = $('#token').val() || $('input[name="_token"]').val();
        var carpeta_val  = $('#carpeta').val() || '';

        if (carpeta_val.endsWith('/')) {
            carpeta_val = carpeta_val.slice(0, -1);
        }

        if (!fechahasta) {
            if (typeof alertar_warning === 'function') { alertar_warning('La Fecha Hasta es obligatoria.'); }
            else if (typeof alerterrorajax === 'function') { alerterrorajax('La Fecha Hasta es obligatoria.'); }
            else { alert('La Fecha Hasta es obligatoria.'); }
            return false;
        }

        if (typeof abrircargando === 'function') { abrircargando(); }

        $.ajax({
            type: "POST",
            url: carpeta_val + '/ajax-buscar-saldo-kardex-procesos',
            data: {
                _token: token_val,
                fechahasta: fechahasta,
                cod_empr: cod_empr,
                cod_centro: cod_centro,
                proceso: proceso,
                idopcion: idopcion_val
            },
            dataType: "json",
            success: function (response) {
                if (typeof cerrarcargando === 'function') { cerrarcargando(); }
                if (response.success) {
                    $(".listajax").html(response.data);
                } else {
                    if (typeof alertar_warning === 'function') { alertar_warning(response.message); }
                    else if (typeof alerterrorajax === 'function') { alerterrorajax(response.message); }
                    else { alert(response.message); }
                }
            },
            error: function (xhr, status, error) {
                if (typeof cerrarcargando === 'function') { cerrarcargando(); }
                if (typeof error500 === 'function') { error500(xhr); }
                else { alert('Ocurrió un error inesperado al consultar los saldos.'); }
            }
        });
    });

    // Evento descargar Excel
    $(document).on('click', '.descargar_excel_saldo_proceso', function (e) {
        e.preventDefault();

        var fechahasta   = $('#fechahasta').val();
        var cod_empr     = $('#cod_empr').val();
        var cod_centro   = $('#cod_centro').val();
        var proceso      = $('#proceso').val();
        var idopcion_val = $('#idopcion').val();
        var carpeta_val  = $('#carpeta').val() || '';

        if (carpeta_val.endsWith('/')) {
            carpeta_val = carpeta_val.slice(0, -1);
        }

        if (!fechahasta) {
            if (typeof alertar_warning === 'function') { alertar_warning('La Fecha Hasta es obligatoria.'); }
            else { alert('La Fecha Hasta es obligatoria.'); }
            return false;
        }

        var url_excel = carpeta_val + '/descargar-excel-saldo-kardex-procesos?fechahasta=' + fechahasta +
            '&cod_empr=' + cod_empr +
            '&cod_centro=' + cod_centro +
            '&proceso=' + proceso +
            '&idopcion=' + idopcion_val;

        window.location.href = url_excel;
    });

});

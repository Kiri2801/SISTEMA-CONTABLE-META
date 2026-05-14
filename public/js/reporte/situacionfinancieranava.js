$(document).ready(function () {

    let carpeta = $("#carpeta").val();
    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();

    $(".situacionfinanciera").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let file_excel = $('#file_excel')[0].files[0];

        // VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id === '') {
            alerterrorajax("Seleccione un periodo inicio.");
            return false;
        }
        if (periodo_fin_id === '') {
            alerterrorajax("Seleccione un periodo fin.");
            return false;
        }
        if (!file_excel) {
            alerterrorajax("Debe importar un archivo Excel antes de descargar.");
            return false;
        }

        $('#formdescargar').submit();

    });


    $(".situacionfinanciera").on('click', '.buscarsf', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let reporte = $('#reporte').val();
        let file_excel = $('#file_excel')[0].files[0];

        // VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id === '') {
            alerterrorajax("Seleccione un periodo inicio.");
            return false;
        }
        if (periodo_fin_id === '') {
            alerterrorajax("Seleccione un periodo fin.");
            return false;
        }
        if (!file_excel) {
            alerterrorajax("Debe importar un archivo Excel antes de buscar.");
            return false;
        }

        let formData = new FormData();
        formData.append('_token', _token);
        formData.append('anio', anio);
        formData.append('periodo_inicio_id', periodo_inicio_id);
        formData.append('periodo_fin_id', periodo_fin_id);
        formData.append('idopcion', idopcion);
        formData.append('reporte', reporte);
        formData.append('file_excel', file_excel);

        $(".listajax").html("");
        $(".excelajax").html("");
        $('.nav-tabs a[href="#reporte_tab"]').tab('show');
        abrircargando();

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-buscar-situacion-financiera-nava",
            data: formData,
            processData: false,
            contentType: false,
            success: function (data) {
                cerrarcargando();
                // Separar el contenido por el marcador si existe
                var partes = data.split('<!-- EXCEL_DATA_START -->');
                $(".listajax").html(partes[0]);
                if (partes.length > 1) {
                    $(".excelajax").html(partes[1]);
                }
            },
            error: function (data) {
                cerrarcargando();
                error500(data);
            }
        });
    });


    $(".situacionfinanciera").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();

        //VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio")

    });


});

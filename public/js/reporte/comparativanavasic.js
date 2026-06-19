$(document).ready(function () {

    let carpeta = $("#carpeta").val();
    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();

    $(".comparativanavasic").on('click', '.descargararchivo', function (event) {

        event.preventDefault();
        let fecha_fin = $('#fecha_fin').val();
        let tc_venta = $('#tc_venta').val();
        let tc_compra = $('#tc_compra').val();

        // VALIDACIONES
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha de corte.");
            return false;
        }
        if (tc_venta === '') {
            alerterrorajax("Ingrese el tipo de cambio venta.");
            return false;
        }
        if (tc_compra === '') {
            alerterrorajax("Ingrese el tipo de cambio compra.");
            return false;
        }

        $('#formdescargar').submit();

    });


    $(".comparativanavasic").on('click', '.buscarreporte', function (event) {

        event.preventDefault();
        let fecha_fin = $('#fecha_fin').val();
        let tc_venta = $('#tc_venta').val();
        let tc_compra = $('#tc_compra').val();

        // VALIDACIONES
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha de corte.");
            return false;
        }
        if (tc_venta === '') {
            alerterrorajax("Ingrese el tipo de cambio venta.");
            return false;
        }
        if (tc_compra === '') {
            alerterrorajax("Ingrese el tipo de cambio compra.");
            return false;
        }

        let formData = new FormData();
        formData.append('_token', _token);
        formData.append('fecha_fin', fecha_fin);
        formData.append('tc_venta', tc_venta);
        formData.append('tc_compra', tc_compra);
        formData.append('idopcion', idopcion);

        $(".listajax").html("");
        abrircargando();

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-buscar-comparativa-nava-sic",
            data: formData,
            processData: false,
            contentType: false,
            success: function (data) {
                cerrarcargando();
                $(".listajax").html(data);
            },
            error: function (data) {
                cerrarcargando();
                error500(data);
            }
        });
    });

});

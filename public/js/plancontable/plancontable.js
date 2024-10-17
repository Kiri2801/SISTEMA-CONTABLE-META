$(document).ready(function () {

    var carpeta = $("#carpeta").val();

    $(".plancontable").on('click', '.buscarplancontable', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        //validacioones
        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            idopcion: idopcion,
        };
        ajax_normal(data, "/ajax-plan-contable");

    });

    $(".plancontable").on('click', '.agregarcuentaplan', function (e) {

        let _token = $('#token').val();
        let cuenta_contable_id = '';
        let idopcion = $('#idopcion').val();
        let anio = $('#anio').val();
        let envio = 'A'

        data = {
            _token: _token,
            cuenta_contable_id: cuenta_contable_id,
            idopcion: idopcion,
            anio: anio,
            envio: envio
        };
        ajax_modal(data, "/ajax-modal-configuracion-plan-contable",
            "modal-configuracion-plan-contable", "modal-configuracion-plan-contable-container");

    });

    $(".plancontable").on('dblclick', '.dobleclickpc', function (e) {

        let _token = $('#token').val();
        let cuenta_contable_id = $(this).attr('data_cuenta_contable_id');
        let idopcion = $('#idopcion').val();
        let anio = $('#anio').val();
        let envio = 'M'

        data = {
            _token: _token,
            cuenta_contable_id: cuenta_contable_id,
            idopcion: idopcion,
            anio: anio,
            envio: envio
        };
        ajax_modal(data, "/ajax-modal-configuracion-plan-contable",
            "modal-configuracion-plan-contable", "modal-configuracion-plan-contable-container");

    });


});

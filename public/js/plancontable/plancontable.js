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

    $(".plancontable").on('click', '.descargarplancontable', function () {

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
        $("#formdescargar").submit();

    });

    $(document).on('change', '#cuenta_contable_superior', function(event) {
        //console.log($("#cuenta_contable_superior option:selected").text());
        //console.log($('#cuenta_contable_superior').val());
        //console.log($('#envio').val());
        let envio = $('#envio').val();
        let nro_cuenta_superior = $('#cuenta_contable_superior').val();
        let min = 0;
        let max = 0;
        switch (nro_cuenta_superior.length) {
            case 2:
                min = 2;
                max = 6;
                break;
            case 3:
                min = 3;
                max = 6;
                break;
            case 4:
                min = 4;
                max = 6;
                break;
            case 5:
                min = 5;
                max = 6;
                break;
        }
        if(envio === 'A'){
            $('#nro_cuenta').val(nro_cuenta_superior);
            $('#nro_cuenta').attr( 'minlength',min);
            $('#nro_cuenta').attr( 'maxlength',max);
        }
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

        $(".select4").select2(); //reasignacion de estilos de clase
        $(".select2").select2({
            width: '100%'
        });

    });

    /*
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
        console.log(data);
        ajax_modal(data, "/ajax-modal-configuracion-plan-contable",
            "modal-configuracion-plan-contable", "modal-configuracion-plan-contable-container");

    });
     */

    $(".plancontable").on('click', '.dobleclickpc', function (e) {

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
        //console.log(data);
        //ajax_modal(data, "/ajax-modal-configuracion-plan-contable",
        //    "modal-configuracion-plan-contable", "modal-configuracion-plan-contable-container");
        ajax_normal_combo(data, "/ajax-modal-configuracion-plan-contable-fijo", "listadetalleajax")
    });


});

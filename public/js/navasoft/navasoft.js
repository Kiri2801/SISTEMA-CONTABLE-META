$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    $(".navasoft").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let _token = $('#token').val();

        //VALIDACIONES

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa", "ajax_anio")

    });
    $(".navasoft").on('click', '.buscardet', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();
        let estado_migracion_id = $('#estado_migracion_id').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        //VALIDACIONES

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (tipo_asiento_id == '') {
            alerterrorajax("Seleccione un tipo de asiento.");
            return false;
        }
        if (estado_migracion_id == '') {
            alerterrorajax("Seleccione un estado migración.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            tipo_asiento_id: tipo_asiento_id,
            periodo_id: periodo_id,
            estado_migracion_id: estado_migracion_id,
            idopcion: idopcion,
        };

        ajax_normal(data, "/ajax-buscar-lista-navasotf");

    });


    $(".navasoft").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();
        let estado_migracion_id = $('#estado_migracion_id').val();
        //let idopcion = $('#idopcion').val();
        //let _token = $('#token').val();

        //VALIDACIONES

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (tipo_asiento_id == '') {
            alerterrorajax("Seleccione un tipo de asiento.");
            return false;
        }
        if (estado_migracion_id == '') {
            alerterrorajax("Seleccione un estado migración.");
            return false;
        }

        $('#formdescargar').submit();

    });

    $(".navasoft").on('click', '.descargararchivomigrado', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();
        let estado_migracion_id = $('#estado_migracion_id').val();
        //let idopcion = $('#idopcion').val();
        //let _token = $('#token').val();

        $('#migrado').val('1');

        //VALIDACIONES

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (tipo_asiento_id == '') {
            alerterrorajax("Seleccione un tipo de asiento.");
            return false;
        }
        if (estado_migracion_id == '') {
            alerterrorajax("Seleccione un estado migración.");
            return false;
        }


        $('#formdescargar').submit();

    });


});


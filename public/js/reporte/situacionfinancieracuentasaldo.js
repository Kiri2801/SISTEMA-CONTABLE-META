$(document).ready(function () {

    let carpeta = $("#carpeta").val();
    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();

    $(".sfcuentasaldo").on('click', '.descargararchivo', function (event) {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let tipo_excel = $(this).attr('data-tipo');
        $('#tipo_excel').val(tipo_excel);

        //VALIDACIONES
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
        if ($(".listajax").html().trim() === "") {
            alerterrorajax("Primero debe generar el reporte en pantalla antes de descargar el Excel.");
            return false;
        }

        $('#formdescargar').submit();

    });


    $(".sfcuentasaldo").on('click', '.buscarcsc', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();

        //VALIDACIONES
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

        data = {
            _token: _token,
            anio: anio,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            idopcion: idopcion,
        };

        ajax_normal(data, "/ajax-buscar-situacion-financiera-cuenta-saldo");

    });


    $(".sfcuentasaldo").on('change', '#anio', function () {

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


    // PRECARGA EN SEGUNDO PLANO: Cuando el usuario cambia el periodo, vamos calculando el SP pesado
    $(".sfcuentasaldo").on('change', '#periodo_fin_id', function () {
        let periodo_fin_id = $(this).val();
        if(periodo_fin_id === '') return;

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-preload-situacion-financiera-cuenta-saldo',
            data: {
                _token: _token,
                periodo_fin_id: periodo_fin_id
            },
            success: function(response) {
                console.log("Precarga de SP completada en background.");
            }
        });
    });

});

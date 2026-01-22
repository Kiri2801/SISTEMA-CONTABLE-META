$(document).ready(function () {

    let carpeta = $("#carpeta").val();


    $(".analisisgastos").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let cuenta_inicio_id = $('#cuenta_contable_id').val();
        let cuenta_fin_id = $('#cuenta_contable_fin_id').val();

        let cuenta_text = $("#cuenta_contable_id option:selected").text();
        let cuenta_fin_text = $("#cuenta_contable_fin_id option:selected").text();
        let numero_inicio = parseInt(cuenta_text.split(" ")[0]);
        let numero_fin = parseInt(cuenta_fin_text.split(" ")[0]);

        let periodo_text = $("#periodo_inicio_id option:selected").text();
        let periodo_text_fin = $("#periodo_fin_id option:selected").text();
        let numero_periodo_ini = parseInt((periodo_text.split(")")[0]).split("(")[1]);
        let numero_periodo_fin = parseInt((periodo_text_fin.split(")")[0]).split("(")[1]);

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

        if (cuenta_inicio_id === '') {
            alerterrorajax("Seleccione una cuenta inicio.");
            return false;
        }

        if (cuenta_fin_id === '') {
            alerterrorajax("Seleccione una cuenta fin.");
            return false;
        }

        if (numero_inicio > numero_fin) {
            alerterrorajax("La cuenta de inicio debe ser menor a la cuenta de fin.");
            return false;
        }

        if (numero_periodo_ini > numero_periodo_fin) {
            alerterrorajax("El periodo inicio debe ser menor al periodo fin.");
            return false;
        }

        $('#formdescargar').submit();

    });


    $(".analisisgastos").on('click', '.buscaranalisis', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let cuenta_inicio_id = $('#cuenta_contable_id').val();
        let cuenta_fin_id = $('#cuenta_contable_fin_id').val();

        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        let cuenta_text = $("#cuenta_contable_id option:selected").text();
        let cuenta_fin_text = $("#cuenta_contable_fin_id option:selected").text();
        let numero_inicio = parseInt(cuenta_text[0]);
        let numero_fin = parseInt(cuenta_fin_text[0]);

        let periodo_text = $("#periodo_inicio_id option:selected").text();
        let periodo_text_fin = $("#periodo_fin_id option:selected").text();
        let numero_periodo_ini = parseInt((periodo_text.split(")")[0]).split("(")[1]);
        let numero_periodo_fin = parseInt((periodo_text_fin.split(")")[0]).split("(")[1]);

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

        if (cuenta_inicio_id === '') {
            alerterrorajax("Seleccione una cuenta inicio.");
            return false;
        }

        if (cuenta_fin_id === '') {
            alerterrorajax("Seleccione una cuenta fin.");
            return false;
        }

        if (numero_inicio > numero_fin) {
            alerterrorajax("La cuenta de inicio debe ser menor a la cuenta de fin.");
            return false;
        }

        if (numero_periodo_ini > numero_periodo_fin) {
            alerterrorajax("El periodo inicio debe ser menor al periodo fin.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            idopcion: idopcion,
            cuenta_contable_id: cuenta_inicio_id,
            cuenta_contable_fin_id: cuenta_fin_id
        };
        ajax_normal(data, "/ajax-analisis-gastos");

    });


    $(".analisisgastos").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let _token = $('#token').val();

        if (anio === '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio")

    });

    $(".analisisgastos").on('change', '#nivel', function () {

        event.preventDefault();
        let nivel = $('#nivel').val();
        let _token = $('#token').val();

        if (nivel === '') {
            alerterrorajax("Seleccione un nivel.");
            return false;
        }

        data = {
            _token: _token,
            nivel: nivel
        };

        ajax_normal_combo(data, "/ajax-combo-cuentacontable-xnivel-gastos", "ajax_cuentas_nivel")

    });


});

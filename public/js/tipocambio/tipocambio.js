$(document).ready(function () {

    var carpeta = $("#carpeta").val();

    $(".tipocambio").on('click', '.btn-upload', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let mes = $('#mes').val();

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (mes == '') {
            alerterrorajax("Seleccione un mes.");
            return false;
        }

        abrircargando();

    });

    $(".tipocambio").on('click', '.buscartipocambio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let mes = $('#mes').val();

        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        //validacioones
        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (mes == '') {
            alerterrorajax("Seleccione un mes.");
            return false;
        }
        data = {
            _token: _token,
            anio: anio,
            mes: mes,
            idopcion: idopcion,
        };
        ajax_normal(data, "/ajax-tipo-cambio");

    });

    $(".tipocambio").on('keypress keyup keydown', '.tipocambio_edit', function (e) {
        let cabecera_tabla_tr = $(this).parents('.fila_tipo_cambio');
        let nombre = $(cabecera_tabla_tr).attr('data_edit_tipo_cambio', '1');
    });


    $(".tipocambio").on('click', '.guardarcambios', function () {

        event.preventDefault();
        let _token = $('#token').val();
        let anio = $('#anio').val();
        let mes = $('#mes').val();

        $('input[type=search]').val('').change();
        $("#nso").DataTable().search("").draw();
        let data_tipo_cambio = datatipocambio_edit();
        if (data_tipo_cambio.length <= 0) {
            alerterrorajax("Por lo menos edite un tipo de cambio.");
            return false;
        }

        data = {
            _token: _token,
            data_tipo_cambio: data_tipo_cambio,
            anio: anio,
            mes: mes,
        };

        ajax_normal(data, "/ajax-guardar-configuracion-tipo-cambio");

    });


    function datatipocambio_edit() {

        let data = [];

        $(".tablatipocambio tbody tr").each(function () {

            let data_fecha_tipo_cambio = $(this).attr('data_fecha_tipo_cambio');
            let data_edit_tipo_cambio = $(this).attr('data_edit_tipo_cambio');
            let can_compra_sbs = $(this).find('#CAN_COMPRA_SBS').val();
            let can_venta_sbs = $(this).find('#CAN_VENTA_SBS').val();


            if (data_edit_tipo_cambio == '1') {
                data.push({
                    fecha_tipo_cambio: data_fecha_tipo_cambio,
                    can_compra_sbs: can_compra_sbs,
                    can_venta_sbs: can_venta_sbs,
                });
            }

        });
        return data;
    }


});

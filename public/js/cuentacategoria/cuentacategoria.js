$(document).ready(function () {

    let carpeta = $("#carpeta").val();


    $(".cuentacategoria").on('change', '#tipo_producto_id', function () {

        event.preventDefault();
        let categoria_producto_id = $('#tipo_producto_id').val();
        let _token = $('#token').val();


        data = {
            _token: _token,
            categoria_producto_id: categoria_producto_id
        };


        ajax_normal_combo(data, "/ajax-familia-subfamilia", "ajax_categoria")

    });

    $(".cuentacategoria").on('change', '#familia_id', function () {

        event.preventDefault();
        let familia_id = $('#familia_id').val();
        let _token = $('#token').val();


        data = {
            _token: _token,
            familia_id: familia_id
        };


        ajax_normal_combo(data, "/ajax-subfamilia-xfamilia", "ajax_categoria")

    });

    $(".cuentacategoria").on('click', '.buscarcuentacategoria', function () {

        event.preventDefault();
        let sub_categoria_id = $('#subfamilia_id').val();
        let categoria_producto_id = $('#familia_id').val();
        let tipo_id = $('#tipo_producto_id').val();

        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();
        let anio = $('#anio').val();

        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        data = {
            _token: _token,
            subfamilia_id: sub_categoria_id,
            familia_id: categoria_producto_id,
            tipo_id: tipo_id,
            anio: anio,
            idopcion: idopcion
        };
        ajax_normal(data, "/ajax-listar-cuenta-categoria");

    });

    $(".cuentacategoria").on('dblclick', '.dobleclickpc', function (e) {

        let _token = $('#token').val();
        let data_configuracion_id = $(this).attr('data_configuracion_id');
        let data_txt_categoria = $(this).attr('data_txt_categoria');
        let idopcion = $('#idopcion').val();
        let array_productos = [];

        data = {
            _token: _token,
            data_configuracion_id: data_configuracion_id,
            data_txt_categoria: data_txt_categoria,
            idopcion: idopcion,
            array_productos: array_productos
        };

        ajax_modal(data, "/ajax-listar-detalle-cuenta-categoria",
            "modal-configuracion-cuenta-contable", "modal-configuracion-cuenta-contable-container");

    });

    $(".cuentacategoria").on('click', '.agregarcuentacontable', function () {
        let _token = $('#token').val();
        let data_configuracion_id = $(this).attr('data_configuracion_id');
        let data_txt_categoria = $(this).attr('data_txt_categoria');
        let idopcion = $('#idopcion').val();
        let array_productos = dataenviar();

        data = {
            _token: _token,
            data_configuracion_id: data_configuracion_id,
            data_txt_categoria: data_txt_categoria,
            idopcion: idopcion,
            array_productos: array_productos
        };
        ajax_modal(data, "/ajax-listar-detalle-cuenta-categoria",
            "modal-configuracion-cuenta-contable", "modal-configuracion-cuenta-contable-container");

    });

    $(".cuentacategoria").on('click', '.btn-guardar-configuracion', function () {

        let codigo_contable = $('#codigo_contable').val();
        let cuenta_contable_rel_id = $('#cuenta_contable_rel_id').val();
        let cuenta_contable_ter_id = $('#cuenta_contable_ter_id').val();
        let cuenta_contable_compra_id = $('#cuenta_contable_compra_id').val();
        let cuenta_contable_existencia_ne_id = $('#cuenta_contable_existencia_ne_id').val();
        let cuenta_contable_existencia_id = $('#cuenta_contable_existencia_id').val();
        let cuenta_contable_gasto_id = $('#cuenta_contable_gasto_id').val();
        let cuenta_contable_costo_id = $('#cuenta_contable_costo_id').val();
        let cuenta_contable_consumo_id = $('#cuenta_contable_consumo_id').val();
        let cuenta_contable_costo_venta_ne_id = $('#cuenta_contable_costo_venta_ne_id').val();
        let cuenta_contable_ter_ne_id = $('#cuenta_contable_ter_ne_id').val();
        let cuenta_contable_rel_ne_id = $('#cuenta_contable_rel_ne_id').val();
        let cuenta_contable_costo_venta_id = $('#cuenta_contable_costo_venta_id').val();
        let array_productos = $('#array_productos').val();
        let _token = $('#token').val();

        //cerrar modal
        $('#modal-configuracion-cuenta-contable').niftyModal('hide');

        data = {
            codigo_contable: codigo_contable,
            _token: _token,
            cuenta_contable_rel_id: cuenta_contable_rel_id,
            cuenta_contable_ter_id: cuenta_contable_ter_id,
            cuenta_contable_compra_id: cuenta_contable_compra_id,
            cuenta_contable_existencia_ne_id: cuenta_contable_existencia_ne_id,
            cuenta_contable_existencia_id: cuenta_contable_existencia_id,
            cuenta_contable_gasto_id: cuenta_contable_gasto_id,
            cuenta_contable_costo_id: cuenta_contable_costo_id,
            cuenta_contable_consumo_id: cuenta_contable_consumo_id,
            cuenta_contable_costo_venta_ne_id: cuenta_contable_costo_venta_ne_id,
            cuenta_contable_ter_ne_id: cuenta_contable_ter_ne_id,
            cuenta_contable_rel_ne_id: cuenta_contable_rel_ne_id,
            cuenta_contable_costo_venta_id: cuenta_contable_costo_venta_id,
            array_productos: array_productos
        };

        ajax_normal_guardar_lista(data, "/ajax-guardar-categoria-cuenta-contable", "buscarcuentacategoria");

    });

});

function dataenviar() {
    let data = [];
    $(".listatabla tr").each(function () {

        let nombre = $(this).find('.input_asignar').attr('id');

        let check;
        let data_servicio_meta_osiris_id;

        if (nombre != 'todo_asignar') {

            check = $(this).find('.input_asignar');
            data_configuracion_id = $(this).attr('data_configuracion_id');
            data_txt_categoria = $(this).attr('data_txt_categoria');
            if ($(check).is(':checked')) {
                data.push({
                    data_configuracion_id: data_configuracion_id,
                    data_txt_categoria: data_txt_categoria
                });
            }
        }
    });
    return data;
}
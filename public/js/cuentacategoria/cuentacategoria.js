$(document).ready(function () {

    var carpeta = $("#carpeta").val();


    $(".cuentacategoria").on('change', '#tipo_producto_id', function () {

        event.preventDefault();
        var categoria_producto_id = $('#tipo_producto_id').val();
        var _token = $('#token').val();


        data = {
            _token: _token,
            categoria_producto_id: categoria_producto_id
        };


        ajax_normal_combo(data, "/ajax-familia-subfamilia", "ajax_categoria")

    });

    $(".cuentacategoria").on('change', '#familia_id', function () {

        event.preventDefault();
        var familia_id = $('#familia_id').val();
        var _token = $('#token').val();


        data = {
            _token: _token,
            familia_id: familia_id
        };


        ajax_normal_combo(data, "/ajax-subfamilia-xfamilia", "ajax_categoria")

    });

    $(".cuentacategoria").on('click', '.buscarcuentacategoria', function () {

        event.preventDefault();
        var sub_categoria_id = $('#subfamilia_id').val();
        var categoria_producto_id = $('#familia_id').val();
        var tipo_id = $('#tipo_producto_id').val();

        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();
        var anio = $('#anio').val();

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

        var _token = $('#token').val();
        var data_configuracion_id = $(this).attr('data_configuracion_id');
        var data_txt_categoria = $(this).attr('data_txt_categoria');
        var idopcion = $('#idopcion').val();

        data = {
            _token: _token,
            data_configuracion_id: data_configuracion_id,
            data_txt_categoria: data_txt_categoria,
            idopcion: idopcion,
        };
        ajax_modal(data, "/ajax-listar-detalle-cuenta-categoria",
            "modal-configuracion-cuenta-contable", "modal-configuracion-cuenta-contable-container");

    });

/*
    $(".configuracionproducto").on('click', '.agregarcuentacontable', function () {

        var _token = $('#token').val();
        var array_productos = dataenviar();
        var idopcion = $('#idopcion').val();
        var nro_asiento = $('#nro_asiento').val();


        if (array_productos.length <= 0) {
            alerterrorajax('Seleccione por lo menos una fila');
            return false;
        }

        data = {
            _token: _token,
            array_productos: array_productos,
            idopcion: idopcion,
            nro_asiento: nro_asiento,
        };

        ajax_modal(data, "/ajax-modal-configuracion-producto-cuenta-contable",
            "modal-configuracion-producto-cuenta-contable", "modal-configuracion-producto-cuenta-contable-container");

    });

    $(".configuracionproducto").on('change', '#nivel', function () {

        event.preventDefault();
        var nivel = $('#nivel').val();
        var _token = $('#token').val();
        //validacioones
        if (nivel == '') {
            alerterrorajax("Seleccione un nivel.");
            return false;
        }
        data = {
            _token: _token,
            nivel: nivel
        };

        ajax_normal_combo(data, "/ajax-combo-cuentacontable-xnivel", "ajax_nivel");

    });
*/
    $(".cuentacategoria").on('click', '.btn-guardar-configuracion', function () {

        var codigo_contable = $('#codigo_contable').val();
        var cuenta_contable_rel_id = $('#cuenta_contable_rel_id').val();
        var cuenta_contable_ter_id = $('#cuenta_contable_ter_id').val();
        var cuenta_contable_compra_id = $('#cuenta_contable_compra_id').val();
        var cuenta_contable_existencia_ne_id = $('#cuenta_contable_existencia_ne_id').val();
        var cuenta_contable_existencia_id = $('#cuenta_contable_existencia_id').val();
        var cuenta_contable_gasto_id = $('#cuenta_contable_gasto_id').val();
        var cuenta_contable_costo_id = $('#cuenta_contable_costo_id').val();
        var cuenta_contable_consumo_id = $('#cuenta_contable_consumo_id').val();
        var cuenta_contable_costo_venta_ne_id = $('#cuenta_contable_costo_venta_ne_id').val();
        var cuenta_contable_ter_ne_id = $('#cuenta_contable_ter_ne_id').val();
        var cuenta_contable_rel_ne_id = $('#cuenta_contable_rel_ne_id').val();
        var cuenta_contable_costo_venta_id = $('#cuenta_contable_costo_venta_id').val();

        var _token = $('#token').val();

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
            cuenta_contable_costo_venta_id: cuenta_contable_costo_venta_id
        };

        ajax_normal_guardar_lista(data, "/ajax-guardar-categoria-cuenta-contable", "buscarcuentacategoria");

    });
/*
    $(".configuracionproducto").on('click', '.btn-guardar-configuracion-inter', function () {

        var array_productos = $('#array_productos').val();

        var cuenta_contable_rel_id = $('#cuenta_contable_rel_id').val();
        var cuenta_contable_ter_id = $('#cuenta_contable_ter_id').val();
        var cuenta_contable_rel_sv_id = $('#cuenta_contable_rel_sv_id').val();
        var cuenta_contable_ter_sv_id = $('#cuenta_contable_ter_sv_id').val();

        var cuenta_contable_venta_aigv_relacionada_id = $('#cuenta_contable_venta_aigv_relacionada_id').val();
        var cuenta_contable_venta_aigv_tercero_id = $('#cuenta_contable_venta_aigv_tercero_id').val();

        var cuenta_contable_compra_id = $('#cuenta_contable_compra_id').val();

        var ind_venta_compra = $('#ind_venta_compra').val();
        var anio = $('#anio').val();
        var empresa_id = $('#empresa_id').val();
        var _token = $('#token').val();
        var swivap = '0';
        var swigv = '0';
        //validacioones1
        if (ind_venta_compra == '1') {

            if (cuenta_contable_rel_id != '' || cuenta_contable_ter_id != '' || cuenta_contable_rel_sv_id != '' || cuenta_contable_ter_sv_id != '') {
                swivap = '1';
            }
            if (cuenta_contable_venta_aigv_relacionada_id != '' || cuenta_contable_venta_aigv_tercero_id != '') {
                swigv = '1';
            }

            if (swivap == '1' && swigv == '1') {
                alerterrorajax("Solo seleccione una configuracion ya sea para IVAP o AFECTA, INAFECTA.");
                return false;
            }
            if (swivap == '1') {
                if (cuenta_contable_rel_id != '' && cuenta_contable_ter_id == '') {
                    alerterrorajax("Seleccione una cuenta contable tercero.");
                    return false;
                }
                if (cuenta_contable_ter_id != '' && cuenta_contable_rel_id == '') {
                    alerterrorajax("Seleccione una cuenta contable relacionada.");
                    return false;
                }
                if (cuenta_contable_rel_sv_id != '' && cuenta_contable_ter_sv_id == '') {
                    alerterrorajax("Seleccione una cuenta contable tercero segunda venta.");
                    return false;
                }
                if (cuenta_contable_ter_sv_id != '' && cuenta_contable_rel_sv_id == '') {
                    alerterrorajax("Seleccione una cuenta contable relacionada segunda venta.");
                    return false;
                }
            }

            if (swigv == '1') {
                if (cuenta_contable_venta_aigv_relacionada_id != '' && cuenta_contable_venta_aigv_tercero_id == '') {
                    alerterrorajax("Seleccione una cuenta contable tercero.");
                    return false;
                }
                if (cuenta_contable_venta_aigv_tercero_id != '' && cuenta_contable_venta_aigv_relacionada_id == '') {
                    alerterrorajax("Seleccione una cuenta contable relacionada.");
                    return false;
                }
            }

        }


        //cerrar modal
        $('#modal-configuracion-producto-cuenta-contable').niftyModal('hide');

        data = {
            _token: _token,
            cuenta_contable_rel_id: cuenta_contable_rel_id,
            cuenta_contable_ter_id: cuenta_contable_ter_id,
            cuenta_contable_rel_sv_id: cuenta_contable_rel_sv_id,
            cuenta_contable_ter_sv_id: cuenta_contable_ter_sv_id,
            cuenta_contable_venta_aigv_relacionada_id: cuenta_contable_venta_aigv_relacionada_id,
            cuenta_contable_venta_aigv_tercero_id: cuenta_contable_venta_aigv_tercero_id,

            cuenta_contable_compra_id: cuenta_contable_compra_id,
            ind_venta_compra: ind_venta_compra,
            anio: anio,
            array_productos: array_productos,
        };


        ajax_normal_guardar_lista(data, "/ajax-guardar-cuenta-contable-inter", "buscarproducto");

    });


    $(".configuracionproducto").on('click', '.btn-guardar-configuracion-cm', function () {

        var array_productos = $('#array_productos').val();
        var codigo_migracion = $('#codigo_migracion').val();
        var anio = $('#anio').val();
        var _token = $('#token').val();
        //validacioones
        if (codigo_migracion == '') {
            alerterrorajax("Ingrese un codigo de migracion.");
            return false;
        }

        //cerrar modal
        $('#modal-configuracion-producto-cuenta-contable').niftyModal('hide');

        data = {
            _token: _token,
            codigo_migracion: codigo_migracion,
            array_productos: array_productos,
            anio: anio,
        };

        ajax_normal_guardar_lista(data, "/ajax-guardar-codigo-migracion", "buscarproducto");

    });
*/
});
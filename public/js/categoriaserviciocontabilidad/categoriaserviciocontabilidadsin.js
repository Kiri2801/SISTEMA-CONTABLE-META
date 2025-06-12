$(document).ready(function () {

    var carpeta = $("#carpeta").val();

    $(".serviciometaosiris").on('change', '#anio', function () {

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

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa", "ajax_anio")

    });

    $(".serviciometaosiris").on('click', '.buscarserviciometaosiris', function () {

        event.preventDefault();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();
        let anio = $('#anio').val();
        let periodo = $('#periodo_id').val();

        if (anio === '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }

        data = {
            _token: _token,
            idopcion: idopcion,
            periodo: periodo,
            anio: anio
        };

        ajax_normal(data, "/ajax-listar-servicio-contabilidad-osiris-compras");

    });

    $(".serviciometaosiris").on('change', '#categoria', function () {

        event.preventDefault();
        let idopcion = $('#idopcion').val();
        let categoria = $('#categoria').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            idopcion: idopcion,
            categoria: categoria
        };

        ajax_normal_combo(data, "/ajax-listar-servicio-categoria", "ajax_servicio")

    });

    $(".serviciometaosiris").on('click', '.agregarserviciometaosiris', function (e) {

        let _token = $('#token').val();
        let data_servicio_meta_osiris_id = '';
        let idopcion = $('#idopcion').val();
        let indicador = 1;
        let array_productos = [];

        data = {
            _token: _token,
            data_servicio_meta_osiris_id: data_servicio_meta_osiris_id,
            idopcion: idopcion,
            indicador: indicador,
            array_productos: array_productos
        };

        ajax_modal(data, "/ajax-listar-detalle-servicio-contabilidad-osiris",
            "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");

    });

    //$(".serviciometaosiris").on('dblclick', '.dobleclickpc', function (e) {
    $(".serviciometaosiris").on('click', '.dobleclickpc', function (e) {

        let _token = $('#token').val();
        let data_servicio_meta_osiris_id = $(this).attr('data_servicio_meta_osiris_id');
        let data_estado_id = $(this).attr('data_estado_id');
        let idopcion = $('#idopcion').val();
        let indicador = 2;
        let array_productos = [];

        data = {
            _token: _token,
            data_servicio_meta_osiris_id: data_servicio_meta_osiris_id,
            idopcion: idopcion,
            indicador: indicador,
            array_productos: array_productos
        };

        console.log(data);

        if (data_estado_id == 0) {
            alerterrorajax("LOS REGISTROS ELIMINADOS YA NO PUEDEN SER MODIFICADOS");
            return false;
        }

        ajax_modal(data, "/ajax-listar-detalle-servicio-contabilidad-osiris",
            "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");

    });

    $(".serviciometaosiris").on('click', '.clickdocasociados', function (e) {

        let _token = $('#token').val();
        let data_servicio_meta_osiris_id = $(this).attr('data_servicio_meta_osiris_id');
        let data_servicio_osiris_id = $(this).attr('data_servicio_osiris_id');
        let data_estado_id = $(this).attr('data_estado_id');
        let id_opcion = $('#idopcion').val();
        let periodo = $('#periodo_id').val();
        let ind_compra_venta = 'C';

        data = {
            _token: _token,
            data_servicio_meta_osiris_id: data_servicio_meta_osiris_id,
            id_opcion: id_opcion,
            periodo: periodo,
            data_servicio_osiris_id: data_servicio_osiris_id,
            ind_compra_venta: ind_compra_venta
        };

        console.log(data);

        if (data_estado_id == 0) {
            alerterrorajax("LOS REGISTROS ELIMINADOS YA NO PUEDEN SER MODIFICADOS");
            return false;
        }

        ajax_modal(data, "/ajax-listar-detalle-documentos-asociados",
            "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");

    });

    $(".serviciometaosiris").on('change', '#categoria_enviar_id', function () {

        event.preventDefault();
        let idopcion = $('#idopcion').val();
        let categoria_enviar_id = $('#categoria_enviar_id').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            idopcion: idopcion,
            categoria_enviar_id: categoria_enviar_id
        };

        ajax_normal_combo(data, "/ajax-listar-servicio-categoria-modal", "ajaxservicio")

    });

    $(".serviciometaosiris").on('click', '.agregarcuentacontable', function () {

        let _token = $('#token').val();
        let array_productos = dataenviar();
        let idopcion = $('#idopcion').val();
        let data_servicio_meta_osiris_id = '';
        let indicador = 2;

        if (array_productos.length <= 0) {
            alerterrorajax('Seleccione por lo menos una fila');
            return false;
        }

        data = {
            _token: _token,
            array_productos: array_productos,
            idopcion: idopcion,
            indicador: indicador,
            data_servicio_meta_osiris_id: data_servicio_meta_osiris_id,
        };

        ajax_modal(data, "/ajax-listar-detalle-servicio-contabilidad-osiris",
            "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");

    });

    $(".serviciometaosiris").on('click', '.btn-eliminar-servicio-contabilidad-osiris', function () {
        let indicador = 3;
        let data_servicio_contabilidad_osiris_id = $('#servicio_contabilidad_osiris_id').val();
        let categoria_enviar_id = $('#categoria_enviar_id').val();
        let servicio_enviar_id = $('#servicio_enviar_id').val();
        let anio = $('#anio').val();
        //let servicio_osiris_enviar_id = $('#servicio_osiris_enviar_id').val();
        let tipo_producto_id = $('#tipo_producto_id').val();
        let familia_id = $('#familia_id').val();
        let subfamilia_id = $('#subfamilia_id').val();
        let elementoActivo = document.querySelector('input[name="activo"]:checked');
        let estado_servicio = elementoActivo.getAttribute("value");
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
        let cuenta_contable_gasto_no_emitido_id = $('#cuenta_contable_gasto_no_emitida_id').val();
        let cuenta_contable_costo_no_emitido_id = $('#cuenta_contable_costo_no_emitida_id').val();
        let cuenta_contable_compra_gasto_admin_id = $('#cuenta_contable_compra_gasto_admin_id').val();
        let cuenta_contable_compra_gasto_venta_id = $('#cuenta_contable_compra_gasto_venta_id').val();
        let cuenta_contable_compra_gasto_prod_id = $('#cuenta_contable_compra_gasto_prod_id').val();
        let elementoIndicador = document.querySelector('input[name="indicadores"]:checked');
        let indicador_elemento = elementoIndicador.getAttribute("value");
        let array_productos = $('#array_productos').val();
        let _token = $('#token').val();

        //cerrar modal
        $('#modal-configuracion-cuenta-contable').niftyModal('hide');

        data = {
            _token: _token,
            data_servicio_contabilidad_osiris_id: data_servicio_contabilidad_osiris_id,
            indicador: indicador,
            servicio_enviar_id: servicio_enviar_id,
            //servicio_osiris_enviar_id: servicio_osiris_enviar_id,
            tipo_producto_id: tipo_producto_id,
            familia_id: familia_id,
            subfamilia_id: subfamilia_id,
            estado_servicio: estado_servicio,
            categoria_enviar_id: categoria_enviar_id,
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
            cuenta_contable_gasto_no_emitido_id: cuenta_contable_gasto_no_emitido_id,
            cuenta_contable_costo_no_emitido_id: cuenta_contable_costo_no_emitido_id,
            cuenta_contable_compra_gasto_admin_id: cuenta_contable_compra_gasto_admin_id,
            cuenta_contable_compra_gasto_venta_id: cuenta_contable_compra_gasto_venta_id,
            cuenta_contable_compra_gasto_prod_id: cuenta_contable_compra_gasto_prod_id,
            indicador_elemento: indicador_elemento,
            array_productos: array_productos,
            anio: anio
        };

        // ajax_modal(data, "/ajax-guardar-servicio-contabilidad-osiris",
        //     "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");
        ajax_normal_guardar_lista(data, "/ajax-guardar-servicio-contabilidad-osiris", "buscarserviciometaosiris");

    });

    $(".serviciometaosiris").on('click', '.btn-guardar-servicio-contabilidad-osiris', function () {
        let indicador = $('#ind_registro').val();
        let data_servicio_contabilidad_osiris_id = $('#servicio_contabilidad_osiris_id').val();
        let categoria_enviar_id = $('#categoria_enviar_id').val();
        let servicio_enviar_id = $('#servicio_enviar_id').val();
        let anio = $('#anio').val();
        //let servicio_osiris_enviar_id = $('#servicio_osiris_enviar_id').val();
        let tipo_producto_id = $('#tipo_producto_id').val();
        let familia_id = $('#familia_id').val();
        let subfamilia_id = $('#subfamilia_id').val();
        let elementoActivo = document.querySelector('input[name="activo"]:checked');
        let estado_servicio = elementoActivo.getAttribute("value");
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
        let cuenta_contable_gasto_no_emitido_id = $('#cuenta_contable_gasto_no_emitida_id').val();
        let cuenta_contable_costo_no_emitido_id = $('#cuenta_contable_costo_no_emitida_id').val();
        let cuenta_contable_compra_gasto_admin_id = $('#cuenta_contable_compra_gasto_admin_id').val();
        let cuenta_contable_compra_gasto_venta_id = $('#cuenta_contable_compra_gasto_venta_id').val();
        let cuenta_contable_compra_gasto_prod_id = $('#cuenta_contable_compra_gasto_prod_id').val();

        //energia
        let cuenta_contable_energia_prod_id = $('#cuenta_contable_energia_prod_id').val();
        let porcentaje_producccion = $('#porcentaje_producccion').val();
        let cuenta_contable_energia_admi_id = $('#cuenta_contable_energia_admi_id').val();
        let porcentaje_administracion = $('#porcentaje_administracion').val();

        //transporte
        let cuenta_contable_costo_transporte_ne_id = $('#cuenta_contable_costo_transporte_ne_id').val();
        let cuenta_contable_gasto_transporte_ne_id = $('#cuenta_contable_gasto_transporte_ne_id').val();
        let cuenta_contable_costo_transporte_cascara_id = $('#cuenta_contable_costo_transporte_cascara_id').val();
        let cuenta_contable_gasto_transporte_cascara_id = $('#cuenta_contable_gasto_transporte_cascara_id').val();
        let cuenta_contable_costo_transporte_pt_id = $('#cuenta_contable_costo_transporte_pt_id').val();
        let cuenta_contable_gasto_transporte_pt_id = $('#cuenta_contable_gasto_transporte_pt_id').val();
        let cuenta_contable_costo_transporte_pacas_id = $('#cuenta_contable_costo_transporte_pacas_id').val();
        let cuenta_contable_gasto_transporte_pacas_id = $('#cuenta_contable_gasto_transporte_pacas_id').val();
        let cuenta_contable_costo_transporte_envases_id = $('#cuenta_contable_costo_transporte_envases_id').val();
        let cuenta_contable_gasto_transporte_envases_id = $('#cuenta_contable_gasto_transporte_envases_id').val();
        let cuenta_contable_costo_transporte_fertilizantes_id = $('#cuenta_contable_costo_transporte_fertilizantes_id').val();
        let cuenta_contable_gasto_transporte_fertilizantes_id = $('#cuenta_contable_gasto_transporte_fertilizantes_id').val();
        let cuenta_contable_costo_transporte_suministros_id = $('#cuenta_contable_costo_transporte_suministros_id').val();
        let cuenta_contable_gasto_transporte_suministros_id = $('#cuenta_contable_gasto_transporte_suministros_id').val();

        //estiba
        let cuenta_contable_costo_ne_id = $('#cuenta_contable_costo_ne_id').val();
        let cuenta_contable_gasto_ne_id = $('#cuenta_contable_gasto_ne_id').val();
        let cuenta_contable_costo_cascara_id = $('#cuenta_contable_costo_cascara_id').val();
        let cuenta_contable_gasto_cascara_id = $('#cuenta_contable_gasto_cascara_id').val();
        let cuenta_contable_costo_pt_id = $('#cuenta_contable_costo_pt_id').val();
        let cuenta_contable_gasto_pt_id = $('#cuenta_contable_gasto_pt_id').val();
        let cuenta_contable_costo_pacas_id = $('#cuenta_contable_costo_pacas_id').val();
        let cuenta_contable_gasto_pacas_id = $('#cuenta_contable_gasto_pacas_id').val();
        let cuenta_contable_costo_envases_id = $('#cuenta_contable_costo_envases_id').val();
        let cuenta_contable_gasto_envases_id = $('#cuenta_contable_gasto_envases_id').val();
        let cuenta_contable_costo_fertilizantes_id = $('#cuenta_contable_costo_fertilizantes_id').val();
        let cuenta_contable_gasto_fertilizantes_id = $('#cuenta_contable_gasto_fertilizantes_id').val();
        let cuenta_contable_costo_suministros_id = $('#cuenta_contable_costo_suministros_id').val();
        let cuenta_contable_gasto_suministros_id = $('#cuenta_contable_gasto_suministros_id').val();

        let elementoIndicador = document.querySelector('input[name="indicadores"]:checked');
        let indicador_elemento = elementoIndicador.getAttribute("value");
        let array_productos = $('#array_productos').val();
        let _token = $('#token').val();

        if ((servicio_enviar_id === '' || servicio_enviar_id === null || servicio_enviar_id === undefined) && array_productos === '') {
            alerterrorajax("Seleccione la sub familia o servicio Contabilidad.");
            return false;
        }

        if ((categoria_enviar_id === '' || categoria_enviar_id === null || categoria_enviar_id === undefined) && array_productos === '') {
            alerterrorajax("Seleccione la familia o categoría Contabilidad.");
            return false;
        }

        if (tipo_producto_id === '' || tipo_producto_id === null || tipo_producto_id === undefined) {
            alerterrorajax("Seleccione el Tipo de Material.");
            return false;
        }

        if (familia_id === '' || familia_id === null || familia_id === undefined) {
            alerterrorajax("Seleccione la familia o categoría Osiris.");
            return false;
        }

        if (subfamilia_id === '' || subfamilia_id === null || subfamilia_id === undefined) {
            alerterrorajax("Seleccione la sub familia o servicio Osiris.");
            return false;
        }

        let marcador_costo = 0;
        let marcador_gasto = 0;
        let marcador_costo_ne = 0;
        let marcador_gasto_ne = 0;
        let marcador_centro = 0;
        let marcador_energia = 0;
        let porcentaje_energia = 0;

        if(indicador_elemento == 0) {

            if((cuenta_contable_costo_ne_id == null && cuenta_contable_costo_ne_id === undefined)) {
                marcador_costo_ne = 1;
            }
            if((cuenta_contable_gasto_ne_id == null && cuenta_contable_gasto_ne_id === undefined)) {
                marcador_gasto_ne = 1;
            }

            if(marcador_costo_ne == 1 && marcador_gasto_ne == 1) {
                alerterrorajax("Seleccione alguna cuenta contable costos no emitida / gastos no emitida para Estiba.");
                return false;
            }

            if((cuenta_contable_costo_cascara_id == null && cuenta_contable_costo_cascara_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_cascara_id == null && cuenta_contable_gasto_cascara_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_pt_id == null && cuenta_contable_costo_pt_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_pt_id == null && cuenta_contable_gasto_pt_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_pacas_id == null && cuenta_contable_costo_pacas_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_pacas_id == null && cuenta_contable_gasto_pacas_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_envases_id == null && cuenta_contable_costo_envases_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_envases_id == null && cuenta_contable_gasto_envases_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_fertilizantes_id == null && cuenta_contable_costo_fertilizantes_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_fertilizantes_id == null && cuenta_contable_gasto_fertilizantes_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_suministros_id == null && cuenta_contable_costo_suministros_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_suministros_id == null && cuenta_contable_gasto_suministros_id === undefined)) {
                marcador_gasto++;
            }

            if(marcador_costo == 5 && marcador_gasto == 5) {
                alerterrorajax("Seleccione alguna cuenta contable costos emitida / gastos emitida para Estiba.");
                return false;
            }
        }

        marcador_costo = 0;
        marcador_gasto = 0;
        marcador_costo_ne = 0;
        marcador_gasto_ne = 0;

        if(indicador_elemento == 1) {
            if((cuenta_contable_costo_transporte_ne_id == null && cuenta_contable_costo_transporte_ne_id === undefined)) {
                marcador_costo_ne = 1;
            }
            if((cuenta_contable_gasto_transporte_ne_id == null && cuenta_contable_gasto_transporte_ne_id === undefined)) {
                marcador_gasto_ne = 1;
            }

            if(marcador_costo_ne == 1 && marcador_gasto_ne == 1) {
                alerterrorajax("Seleccione alguna cuenta contable costos no emitida / gastos no emitida para Estiba.");
                return false;
            }

            if((cuenta_contable_costo_transporte_cascara_id == null && cuenta_contable_costo_transporte_cascara_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_transporte_cascara_id == null && cuenta_contable_gasto_transporte_cascara_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_transporte_pt_id == null && cuenta_contable_costo_transporte_pt_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_transporte_pt_id == null && cuenta_contable_gasto_transporte_pt_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_transporte_pacas_id == null && cuenta_contable_costo_transporte_pacas_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_transporte_pacas_id == null && cuenta_contable_gasto_transporte_pacas_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_transporte_envases_id == null && cuenta_contable_costo_transporte_envases_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_transporte_envases_id == null && cuenta_contable_gasto_transporte_envases_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_transporte_fertilizantes_id == null && cuenta_contable_costo_transporte_fertilizantes_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_transporte_fertilizantes_id == null && cuenta_contable_gasto_transporte_fertilizantes_id === undefined)) {
                marcador_gasto++;
            }
            if((cuenta_contable_costo_transporte_suministros_id == null && cuenta_contable_costo_transporte_suministros_id === undefined)) {
                marcador_costo++;
            }
            if((cuenta_contable_gasto_transporte_suministros_id == null && cuenta_contable_gasto_transporte_suministros_id === undefined)) {
                marcador_gasto++;
            }

            if(marcador_costo == 5 && marcador_gasto == 5) {
                alerterrorajax("Seleccione alguna cuenta contable costos emitida / gastos emitida para Estiba.");
                return false;
            }
        }

        if(indicador_elemento == 2) {
            if(cuenta_contable_compra_gasto_admin_id == null && cuenta_contable_compra_gasto_admin_id === undefined) {
                marcador_centro++;
            }
            if(cuenta_contable_compra_gasto_venta_id == null && cuenta_contable_compra_gasto_venta_id === undefined) {
                marcador_centro++;
            }
            if(cuenta_contable_compra_gasto_prod_id == null && cuenta_contable_compra_gasto_prod_id === undefined) {
                marcador_centro++;
            }
            if(marcador_centro>=2) {
                alerterrorajax("Seleccione dos o mas cuentas de destino costo / gasto");
                return false;
            }
        }

        if(indicador_elemento == 3) {
            if(cuenta_contable_energia_prod_id == null && cuenta_contable_energia_prod_id === undefined) {
                marcador_energia++;
            }
            if(cuenta_contable_energia_admi_id == null && cuenta_contable_energia_admi_id === undefined) {
                marcador_energia++;
            }

            console.log(porcentaje_producccion);
            console.log(porcentaje_administracion);
            console.log(porcentaje_producccion + porcentaje_administracion);

            porcentaje_energia = parseFloat(porcentaje_producccion) + parseFloat(porcentaje_administracion);

            console.log(porcentaje_energia);
            console.log(porcentaje_energia !== 100.00);

            if(porcentaje_energia !== 100.00){
                alerterrorajax("El % de energía para Producción y Administrativos de sumar 100%");
                return false;
            }

            if(marcador_energia>=1) {
                alerterrorajax("Seleccione la cuenta energía para Producción y Administrativos");
                return false;
            }
        }

        //cerrar modal
        $('#modal-configuracion-cuenta-contable').niftyModal('hide');

        data = {
            _token: _token,
            data_servicio_contabilidad_osiris_id: data_servicio_contabilidad_osiris_id,
            indicador: indicador,
            servicio_enviar_id: servicio_enviar_id,
            tipo_producto_id: tipo_producto_id,
            familia_id: familia_id,
            subfamilia_id: subfamilia_id,
            estado_servicio: estado_servicio,
            categoria_enviar_id: categoria_enviar_id,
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
            cuenta_contable_gasto_no_emitido_id: cuenta_contable_gasto_no_emitido_id,
            cuenta_contable_costo_no_emitido_id: cuenta_contable_costo_no_emitido_id,
            cuenta_contable_compra_gasto_admin_id: cuenta_contable_compra_gasto_admin_id,
            cuenta_contable_compra_gasto_venta_id: cuenta_contable_compra_gasto_venta_id,
            cuenta_contable_compra_gasto_prod_id: cuenta_contable_compra_gasto_prod_id,
            indicador_elemento: indicador_elemento,
            array_productos: array_productos,
            cuenta_contable_energia_prod_id: cuenta_contable_energia_prod_id,
            porcentaje_producccion: porcentaje_producccion,
            cuenta_contable_energia_admi_id: cuenta_contable_energia_admi_id,
            porcentaje_administracion: porcentaje_administracion,
            cuenta_contable_costo_transporte_ne_id: cuenta_contable_costo_transporte_ne_id,
            cuenta_contable_gasto_transporte_ne_id: cuenta_contable_gasto_transporte_ne_id,
            cuenta_contable_costo_transporte_cascara_id: cuenta_contable_costo_transporte_cascara_id,
            cuenta_contable_gasto_transporte_cascara_id: cuenta_contable_gasto_transporte_cascara_id,
            cuenta_contable_costo_transporte_pt_id: cuenta_contable_costo_transporte_pt_id,
            cuenta_contable_gasto_transporte_pt_id: cuenta_contable_gasto_transporte_pt_id,
            cuenta_contable_costo_transporte_pacas_id: cuenta_contable_costo_transporte_pacas_id,
            cuenta_contable_gasto_transporte_pacas_id: cuenta_contable_gasto_transporte_pacas_id,
            cuenta_contable_costo_transporte_envases_id: cuenta_contable_costo_transporte_envases_id,
            cuenta_contable_gasto_transporte_envases_id: cuenta_contable_gasto_transporte_envases_id,
            cuenta_contable_costo_transporte_fertilizantes_id: cuenta_contable_costo_transporte_fertilizantes_id,
            cuenta_contable_gasto_transporte_fertilizantes_id: cuenta_contable_gasto_transporte_fertilizantes_id,
            cuenta_contable_costo_transporte_suministros_id: cuenta_contable_costo_transporte_suministros_id,
            cuenta_contable_gasto_transporte_suministros_id: cuenta_contable_gasto_transporte_suministros_id,
            cuenta_contable_costo_ne_id: cuenta_contable_costo_ne_id,
            cuenta_contable_gasto_ne_id: cuenta_contable_gasto_ne_id,
            cuenta_contable_costo_cascara_id: cuenta_contable_costo_cascara_id,
            cuenta_contable_gasto_cascara_id: cuenta_contable_gasto_cascara_id,
            cuenta_contable_costo_pt_id: cuenta_contable_costo_pt_id,
            cuenta_contable_gasto_pt_id: cuenta_contable_gasto_pt_id,
            cuenta_contable_costo_pacas_id: cuenta_contable_costo_pacas_id,
            cuenta_contable_gasto_pacas_id: cuenta_contable_gasto_pacas_id,
            cuenta_contable_costo_envases_id: cuenta_contable_costo_envases_id,
            cuenta_contable_gasto_envases_id: cuenta_contable_gasto_envases_id,
            cuenta_contable_costo_fertilizantes_id: cuenta_contable_costo_fertilizantes_id,
            cuenta_contable_gasto_fertilizantes_id: cuenta_contable_gasto_fertilizantes_id,
            cuenta_contable_costo_suministros_id: cuenta_contable_costo_suministros_id,
            cuenta_contable_gasto_suministros_id: cuenta_contable_gasto_suministros_id,
            anio: anio
        };
/*
        console.log(data);

        ajax_modal(data, "/ajax-guardar-servicio-contabilidad-osiris",
            "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");
 */
        ajax_normal_guardar_lista(data, "/ajax-guardar-servicio-contabilidad-osiris", "buscarserviciometaosiris");

    });

    /*
    $(".serviciometaosiris").on('click', '.btn-eliminar-servicio-contabilidad-osiris', function () {
        let indicador = 3;
        let data_servicio_contabilidad_osiris_id = $('#servicio_contabilidad_osiris_id').val();
        let categoria_enviar_id = $('#categoria_enviar_id').val();
        let servicio_enviar_id = $('#servicio_enviar_id').val();
        //let servicio_osiris_enviar_id = $('#servicio_osiris_enviar_id').val();
        let tipo_producto_id = $('#tipo_producto_id').val();
        let familia_id = $('#familia_id').val();
        let subfamilia_id = $('#subfamilia_id').val();
        let elementoActivo = document.querySelector('input[name="activo"]:checked');
        let estado_servicio = elementoActivo.getAttribute("value");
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
        let cuenta_contable_gasto_no_emitido_id = $('#cuenta_contable_gasto_no_emitida_id').val();
        let cuenta_contable_costo_no_emitido_id = $('#cuenta_contable_costo_no_emitida_id').val();
        let cuenta_contable_compra_gasto_admin_id = $('#cuenta_contable_compra_gasto_admin_id').val();
        let cuenta_contable_compra_gasto_venta_id = $('#cuenta_contable_compra_gasto_venta_id').val();
        let cuenta_contable_compra_gasto_prod_id = $('#cuenta_contable_compra_gasto_prod_id').val();
        let elementoIndicador = document.querySelector('input[name="indicadores"]:checked');
        let indicador_elemento = elementoIndicador.getAttribute("value");
        let array_productos = $('#array_productos').val();
        let _token = $('#token').val();

        //cerrar modal
        $('#modal-configuracion-cuenta-contable').niftyModal('hide');

        data = {
            _token: _token,
            data_servicio_contabilidad_osiris_id: data_servicio_contabilidad_osiris_id,
            indicador: indicador,
            servicio_enviar_id: servicio_enviar_id,
            //servicio_osiris_enviar_id: servicio_osiris_enviar_id,
            tipo_producto_id: tipo_producto_id,
            familia_id: familia_id,
            subfamilia_id: subfamilia_id,
            estado_servicio: estado_servicio,
            categoria_enviar_id: categoria_enviar_id,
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
            cuenta_contable_gasto_no_emitido_id: cuenta_contable_gasto_no_emitido_id,
            cuenta_contable_costo_no_emitido_id: cuenta_contable_costo_no_emitido_id,
            cuenta_contable_compra_gasto_admin_id: cuenta_contable_compra_gasto_admin_id,
            cuenta_contable_compra_gasto_venta_id: cuenta_contable_compra_gasto_venta_id,
            cuenta_contable_compra_gasto_prod_id: cuenta_contable_compra_gasto_prod_id,
            indicador_elemento: indicador_elemento,
            array_productos: array_productos
        };

        // ajax_modal(data, "/ajax-guardar-servicio-contabilidad-osiris",
        //     "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");
        ajax_normal_guardar_lista(data, "/ajax-guardar-servicio-contabilidad-osiris", "buscarserviciometaosiris");

    });

    $(".serviciometaosiris").on('click', '.btn-guardar-servicio-contabilidad-osiris', function () {
        let indicador = $('#ind_registro').val();
        let data_servicio_contabilidad_osiris_id = $('#servicio_contabilidad_osiris_id').val();
        let categoria_enviar_id = $('#categoria_enviar_id').val();
        let servicio_enviar_id = $('#servicio_enviar_id').val();
        //let servicio_osiris_enviar_id = $('#servicio_osiris_enviar_id').val();
        let tipo_producto_id = $('#tipo_producto_id').val();
        let familia_id = $('#familia_id').val();
        let subfamilia_id = $('#subfamilia_id').val();
        let elementoActivo = document.querySelector('input[name="activo"]:checked');
        let estado_servicio = elementoActivo.getAttribute("value");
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
        let cuenta_contable_gasto_no_emitido_id = $('#cuenta_contable_gasto_no_emitida_id').val();
        let cuenta_contable_costo_no_emitido_id = $('#cuenta_contable_costo_no_emitida_id').val();
        let cuenta_contable_compra_gasto_admin_id = $('#cuenta_contable_compra_gasto_admin_id').val();
        let cuenta_contable_compra_gasto_venta_id = $('#cuenta_contable_compra_gasto_venta_id').val();
        let cuenta_contable_compra_gasto_prod_id = $('#cuenta_contable_compra_gasto_prod_id').val();

        //energia
        let cuenta_contable_energia_prod_id = $('#cuenta_contable_energia_prod_id').val();
        let porcentaje_producccion = $('#porcentaje_producccion').val();
        let cuenta_contable_energia_admi_id = $('#cuenta_contable_energia_admi_id').val();
        let porcentaje_administracion = $('#porcentaje_administracion').val();

        //transporte
        let cuenta_contable_costo_transporte_ne_id = $('#cuenta_contable_costo_transporte_ne_id').val();
        let cuenta_contable_gasto_transporte_ne_id = $('#cuenta_contable_gasto_transporte_ne_id').val();
        let cuenta_contable_costo_transporte_cascara_id = $('#cuenta_contable_costo_transporte_cascara_id').val();
        let cuenta_contable_gasto_transporte_cascara_id = $('#cuenta_contable_gasto_transporte_cascara_id').val();
        let cuenta_contable_costo_transporte_pt_id = $('#cuenta_contable_costo_transporte_pt_id').val();
        let cuenta_contable_gasto_transporte_pt_id = $('#cuenta_contable_gasto_transporte_pt_id').val();
        let cuenta_contable_costo_transporte_pacas_id = $('#cuenta_contable_costo_transporte_pacas_id').val();
        let cuenta_contable_gasto_transporte_pacas_id = $('#cuenta_contable_gasto_transporte_pacas_id').val();
        let cuenta_contable_costo_transporte_envases_id = $('#cuenta_contable_costo_transporte_envases_id').val();
        let cuenta_contable_gasto_transporte_envases_id = $('#cuenta_contable_gasto_transporte_envases_id').val();
        let cuenta_contable_costo_transporte_fertilizantes_id = $('#cuenta_contable_costo_transporte_fertilizantes_id').val();
        let cuenta_contable_gasto_transporte_fertilizantes_id = $('#cuenta_contable_gasto_transporte_fertilizantes_id').val();
        let cuenta_contable_costo_transporte_suministros_id = $('#cuenta_contable_costo_transporte_suministros_id').val();
        let cuenta_contable_gasto_transporte_suministros_id = $('#cuenta_contable_gasto_transporte_suministros_id').val();

        //estiba
        let cuenta_contable_costo_ne_id = $('#cuenta_contable_costo_ne_id').val();
        let cuenta_contable_gasto_ne_id = $('#cuenta_contable_gasto_ne_id').val();
        let cuenta_contable_costo_cascara_id = $('#cuenta_contable_costo_cascara_id').val();
        let cuenta_contable_gasto_cascara_id = $('#cuenta_contable_gasto_cascara_id').val();
        let cuenta_contable_costo_pt_id = $('#cuenta_contable_costo_pt_id').val();
        let cuenta_contable_gasto_pt_id = $('#cuenta_contable_gasto_pt_id').val();
        let cuenta_contable_costo_pacas_id = $('#cuenta_contable_costo_pacas_id').val();
        let cuenta_contable_gasto_pacas_id = $('#cuenta_contable_gasto_pacas_id').val();
        let cuenta_contable_costo_envases_id = $('#cuenta_contable_costo_envases_id').val();
        let cuenta_contable_gasto_envases_id = $('#cuenta_contable_gasto_envases_id').val();
        let cuenta_contable_costo_fertilizantes_id = $('#cuenta_contable_costo_fertilizantes_id').val();
        let cuenta_contable_gasto_fertilizantes_id = $('#cuenta_contable_gasto_fertilizantes_id').val();
        let cuenta_contable_costo_suministros_id = $('#cuenta_contable_costo_suministros_id').val();
        let cuenta_contable_gasto_suministros_id = $('#cuenta_contable_gasto_suministros_id').val();

        let elementoIndicador = document.querySelector('input[name="indicadores"]:checked');
        let indicador_elemento = elementoIndicador.getAttribute("value");
        let array_productos = $('#array_productos').val();
        let _token = $('#token').val();

        if ((servicio_enviar_id === '' || servicio_enviar_id === null || servicio_enviar_id === undefined) && array_productos === '') {
            alerterrorajax("Seleccione la sub familia o servicio Contabilidad.");
            return false;
        }

        if ((categoria_enviar_id === '' || categoria_enviar_id === null || categoria_enviar_id === undefined) && array_productos === '') {
            alerterrorajax("Seleccione la familia o categoría Contabilidad.");
            return false;
        }

        if (tipo_producto_id === '' || tipo_producto_id === null || tipo_producto_id === undefined) {
            alerterrorajax("Seleccione el Tipo de Material.");
            return false;
        }

        if (familia_id === '' || familia_id === null || familia_id === undefined) {
            alerterrorajax("Seleccione la familia o categoría Osiris.");
            return false;
        }

        if (subfamilia_id === '' || subfamilia_id === null || subfamilia_id === undefined) {
            alerterrorajax("Seleccione la sub familia o servicio Osiris.");
            return false;
        }

        let marcador_costo = 0;
        let marcador_gasto = 0;
        let marcador_costo_ne = 0;
        let marcador_gasto_ne = 0;
        let marcador_centro = 0;
        let marcador_energia = 0;
        let procentaje_energia = 0;

        if (indicador_elemento == 0) {

            if ((cuenta_contable_costo_ne_id == null && cuenta_contable_costo_ne_id === undefined)) {
                marcador_costo_ne = 1;
            }
            if ((cuenta_contable_gasto_ne_id == null && cuenta_contable_gasto_ne_id === undefined)) {
                marcador_gasto_ne = 1;
            }

            if (marcador_costo_ne == 1 && marcador_gasto_ne == 1) {
                alerterrorajax("Seleccione alguna cuenta contable costos no emitida / gastos no emitida para Estiba.");
                return false;
            }

            if ((cuenta_contable_costo_cascara_id == null && cuenta_contable_costo_cascara_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_cascara_id == null && cuenta_contable_gasto_cascara_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_pt_id == null && cuenta_contable_costo_pt_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_pt_id == null && cuenta_contable_gasto_pt_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_pacas_id == null && cuenta_contable_costo_pacas_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_pacas_id == null && cuenta_contable_gasto_pacas_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_envases_id == null && cuenta_contable_costo_envases_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_envases_id == null && cuenta_contable_gasto_envases_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_fertilizantes_id == null && cuenta_contable_costo_fertilizantes_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_fertilizantes_id == null && cuenta_contable_gasto_fertilizantes_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_suministros_id == null && cuenta_contable_costo_suministros_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_suministros_id == null && cuenta_contable_gasto_suministros_id === undefined)) {
                marcador_gasto++;
            }

            if (marcador_costo == 5 && marcador_gasto == 5) {
                alerterrorajax("Seleccione alguna cuenta contable costos emitida / gastos emitida para Estiba.");
                return false;
            }
        }

        marcador_costo = 0;
        marcador_gasto = 0;
        marcador_costo_ne = 0;
        marcador_gasto_ne = 0;

        if (indicador_elemento == 1) {
            if ((cuenta_contable_costo_transporte_ne_id == null && cuenta_contable_costo_transporte_ne_id === undefined)) {
                marcador_costo_ne = 1;
            }
            if ((cuenta_contable_gasto_transporte_ne_id == null && cuenta_contable_gasto_transporte_ne_id === undefined)) {
                marcador_gasto_ne = 1;
            }

            if (marcador_costo_ne == 1 && marcador_gasto_ne == 1) {
                alerterrorajax("Seleccione alguna cuenta contable costos no emitida / gastos no emitida para Estiba.");
                return false;
            }

            if ((cuenta_contable_costo_transporte_cascara_id == null && cuenta_contable_costo_transporte_cascara_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_transporte_cascara_id == null && cuenta_contable_gasto_transporte_cascara_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_transporte_pt_id == null && cuenta_contable_costo_transporte_pt_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_transporte_pt_id == null && cuenta_contable_gasto_transporte_pt_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_transporte_pacas_id == null && cuenta_contable_costo_transporte_pacas_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_transporte_pacas_id == null && cuenta_contable_gasto_transporte_pacas_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_transporte_envases_id == null && cuenta_contable_costo_transporte_envases_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_transporte_envases_id == null && cuenta_contable_gasto_transporte_envases_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_transporte_fertilizantes_id == null && cuenta_contable_costo_transporte_fertilizantes_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_transporte_fertilizantes_id == null && cuenta_contable_gasto_transporte_fertilizantes_id === undefined)) {
                marcador_gasto++;
            }
            if ((cuenta_contable_costo_transporte_suministros_id == null && cuenta_contable_costo_transporte_suministros_id === undefined)) {
                marcador_costo++;
            }
            if ((cuenta_contable_gasto_transporte_suministros_id == null && cuenta_contable_gasto_transporte_suministros_id === undefined)) {
                marcador_gasto++;
            }

            if (marcador_costo == 5 && marcador_gasto == 5) {
                alerterrorajax("Seleccione alguna cuenta contable costos emitida / gastos emitida para Estiba.");
                return false;
            }
        }

        if (indicador_elemento == 2) {
            if (cuenta_contable_compra_gasto_admin_id == null && cuenta_contable_compra_gasto_admin_id === undefined) {
                marcador_centro++;
            }
            if (cuenta_contable_compra_gasto_venta_id == null && cuenta_contable_compra_gasto_venta_id === undefined) {
                marcador_centro++;
            }
            if (cuenta_contable_compra_gasto_prod_id == null && cuenta_contable_compra_gasto_prod_id === undefined) {
                marcador_centro++;
            }
            if (marcador_centro >= 2) {
                alerterrorajax("Seleccione dos o mas cuentas de destino costo / gasto");
                return false;
            }
        }

        if (indicador_elemento == 3) {
            if (cuenta_contable_energia_prod_id == null && cuenta_contable_energia_prod_id === undefined) {
                marcador_energia++;
            }
            if (cuenta_contable_energia_admi_id == null && cuenta_contable_energia_admi_id === undefined) {
                marcador_energia++;
            }

            procentaje_energia = porcentaje_producccion + porcentaje_administracion;

            if (procentaje_energia) {
                alerterrorajax("El % de energía para Producción y Administrativos de sumar 100%");
                return false;
            }

            if (marcador_energia >= 1) {
                alerterrorajax("Seleccione la cuenta energía para Producción y Administrativos");
                return false;
            }
        }
        //cerrar modal
        $('#modal-configuracion-cuenta-contable').niftyModal('hide');

        data = {
            _token: _token,
            data_servicio_contabilidad_osiris_id: data_servicio_contabilidad_osiris_id,
            indicador: indicador,
            servicio_enviar_id: servicio_enviar_id,
            // servicio_osiris_enviar_id: servicio_osiris_enviar_id,
            tipo_producto_id: tipo_producto_id,
            familia_id: familia_id,
            subfamilia_id: subfamilia_id,
            estado_servicio: estado_servicio,
            categoria_enviar_id: categoria_enviar_id,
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
            cuenta_contable_gasto_no_emitido_id: cuenta_contable_gasto_no_emitido_id,
            cuenta_contable_costo_no_emitido_id: cuenta_contable_costo_no_emitido_id,
            cuenta_contable_compra_gasto_admin_id: cuenta_contable_compra_gasto_admin_id,
            cuenta_contable_compra_gasto_venta_id: cuenta_contable_compra_gasto_venta_id,
            cuenta_contable_compra_gasto_prod_id: cuenta_contable_compra_gasto_prod_id,
            indicador_elemento: indicador_elemento,
            array_productos: array_productos,
            cuenta_contable_energia_prod_id: cuenta_contable_energia_prod_id,
            porcentaje_producccion: porcentaje_producccion,
            cuenta_contable_energia_admi_id: cuenta_contable_energia_admi_id,
            porcentaje_administracion: porcentaje_administracion,
            cuenta_contable_costo_transporte_ne_id: cuenta_contable_costo_transporte_ne_id,
            cuenta_contable_gasto_transporte_ne_id: cuenta_contable_gasto_transporte_ne_id,
            cuenta_contable_costo_transporte_cascara_id: cuenta_contable_costo_transporte_cascara_id,
            cuenta_contable_gasto_transporte_cascara_id: cuenta_contable_gasto_transporte_cascara_id,
            cuenta_contable_costo_transporte_pt_id: cuenta_contable_costo_transporte_pt_id,
            cuenta_contable_gasto_transporte_pt_id: cuenta_contable_gasto_transporte_pt_id,
            cuenta_contable_costo_transporte_pacas_id: cuenta_contable_costo_transporte_pacas_id,
            cuenta_contable_gasto_transporte_pacas_id: cuenta_contable_gasto_transporte_pacas_id,
            cuenta_contable_costo_transporte_envases_id: cuenta_contable_costo_transporte_envases_id,
            cuenta_contable_gasto_transporte_envases_id: cuenta_contable_gasto_transporte_envases_id,
            cuenta_contable_costo_transporte_fertilizantes_id: cuenta_contable_costo_transporte_fertilizantes_id,
            cuenta_contable_gasto_transporte_fertilizantes_id: cuenta_contable_gasto_transporte_fertilizantes_id,
            cuenta_contable_costo_transporte_suministros_id: cuenta_contable_costo_transporte_suministros_id,
            cuenta_contable_gasto_transporte_suministros_id: cuenta_contable_gasto_transporte_suministros_id,
            cuenta_contable_costo_ne_id: cuenta_contable_costo_ne_id,
            cuenta_contable_gasto_ne_id: cuenta_contable_gasto_ne_id,
            cuenta_contable_costo_cascara_id: cuenta_contable_costo_cascara_id,
            cuenta_contable_gasto_cascara_id: cuenta_contable_gasto_cascara_id,
            cuenta_contable_costo_pt_id: cuenta_contable_costo_pt_id,
            cuenta_contable_gasto_pt_id: cuenta_contable_gasto_pt_id,
            cuenta_contable_costo_pacas_id: cuenta_contable_costo_pacas_id,
            cuenta_contable_gasto_pacas_id: cuenta_contable_gasto_pacas_id,
            cuenta_contable_costo_envases_id: cuenta_contable_costo_envases_id,
            cuenta_contable_gasto_envases_id: cuenta_contable_gasto_envases_id,
            cuenta_contable_costo_fertilizantes_id: cuenta_contable_costo_fertilizantes_id,
            cuenta_contable_gasto_fertilizantes_id: cuenta_contable_gasto_fertilizantes_id,
            cuenta_contable_costo_suministros_id: cuenta_contable_costo_suministros_id,
            cuenta_contable_gasto_suministros_id: cuenta_contable_gasto_suministros_id
        };

        //console.log(data);

        //ajax_modal(data, "/ajax-guardar-servicio-contabilidad-osiris",
        //   "modal-servicio-contabilidad-osiris", "modal-servicio-contabilidad-osiris-container");

        ajax_normal_guardar_lista(data, "/ajax-guardar-servicio-contabilidad-osiris", "buscarserviciometaosiris");

    });
    */

    $(".serviciometaosiris").on('change', '#tipo_producto_id', function () {

        event.preventDefault();
        let categoria_producto_id = $('#tipo_producto_id').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            categoria_producto_id: categoria_producto_id
        };


        ajax_normal_combo(data, "/ajax-familia-subfamilia-contabilidad", "ajax_categoria")

    });

    $(".serviciometaosiris").on('change', '#familia_id', function () {

        event.preventDefault();
        let familia_id = $('#familia_id').val();
        let categoria_producto_id = $('#tipo_producto_id').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            familia_id: familia_id,
            categoria_producto_id: categoria_producto_id
        };


        ajax_normal_combo(data, "/ajax-subfamilia-xfamilia-contabilidad", "ajax_categoria")

    });

    $(".serviciometaosiris").on('change', '#tipo_producto_id_listar', function () {

        event.preventDefault();
        let categoria_producto_id = $('#tipo_producto_id_listar').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            categoria_producto_id: categoria_producto_id
        };


        ajax_normal_combo(data, "/ajax-familia-subfamilia-contabilidad-listar", "ajax_categoria_listar")

    });

    $(".serviciometaosiris").on('change', '#familia_id_listar', function () {

        event.preventDefault();
        let familia_id = $('#familia_id_listar').val();
        let categoria_producto_id = $('#tipo_producto_id_listar').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            familia_id: familia_id,
            categoria_producto_id: categoria_producto_id
        };


        ajax_normal_combo(data, "/ajax-subfamilia-xfamilia-contabilidad-listar", "ajax_categoria_listar")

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
            data_servicio_meta_osiris_id = $(this).attr('data_servicio_meta_osiris_id');
            if ($(check).is(':checked')) {
                data.push({
                    data_servicio_meta_osiris_id: data_servicio_meta_osiris_id
                });
            }
        }
    });
    return data;
}

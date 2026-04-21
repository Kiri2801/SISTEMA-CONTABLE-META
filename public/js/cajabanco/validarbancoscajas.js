$(document).ready(function () {

    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();

    $(".validarbancoscajas").on('click', '.buscarvbc', function () {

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

        ajax_normal(data, "/ajax-buscar-validar-bancos-cajas");

    });


    $(".validarbancoscajas").on('click', '.exportarvbc', function () {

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

        let idopcion = $('#idopcion').val();
        let rutae    = $('#rutae').val();
        $('#formvalidar').attr('action', rutae + "/" + idopcion);
        $('#formvalidar').attr('target', "_blank");
        $('#formvalidar').submit();

    });


    $(".validarbancoscajas").on('click', '.exportardetalladovbc', function () {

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

        let idopcion = $('#idopcion').val();
        let rutae    = $('#rutadetallado').val();
        $('#formvalidar').attr('action', rutae + "/" + idopcion);
        $('#formvalidar').attr('target', "_blank");
        $('#formvalidar').submit();

    });


    $(".validarbancoscajas").on('dblclick', '.double-click-asientos', function () {

        let nivel1 = $(this).attr('data-n1');
        let nivel2 = $(this).attr('data-n2');
        let nivel3 = $(this).attr('data-n3');
        let nom_empresa = $(this).attr('data-empr');
        let cod_cuenta  = $(this).attr('data-codcuenta');
        let v_contable  = $(this).attr('data-contable');
        let v_gestion   = $(this).attr('data-gestion');
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();

        data = {
            _token: _token,
            nivel1: nivel1,
            nivel2: nivel2,
            nivel3: nivel3,
            nom_empresa: nom_empresa,
            cod_cuenta: cod_cuenta,
            v_contable: v_contable,
            v_gestion: v_gestion,
            anio: anio,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            idopcion: idopcion,
        };

        let url = "/ajax-lista-asientos-bancos-cajas";

        // Abrir pestaña de asientos
        $('.nav-tabs a[href="#asientos"]').tab('show');

        // Cargar AJAX en la pestaña de asientos
        ajax_normal_seccion(data, url, "listasientos");

    });


    $('body').on('click', '.ver-detalle-asiento', function (event) {
        event.preventDefault();
        event.stopPropagation();
        let cod_asiento = $(this).attr('data-id');

        data = {
            _token: _token,
            cod_asiento: cod_asiento,
        };

        ajax_modal_actualizar(data, "/ajax-modal-detalle-asiento-bancos-cajas", "modal-detalle-asiento", "modal-detalle-asiento-container");
    });

    $('body').on('dblclick', '.ver-detalle-asiento-dbl', function (event) {
        event.preventDefault();
        event.stopPropagation();
        let cod_asiento = $(this).attr('data-id');

        data = {
            _token: _token,
            cod_asiento: cod_asiento,
        };

        ajax_modal_actualizar(data, "/ajax-modal-detalle-asiento-bancos-cajas", "modal-detalle-asiento", "modal-detalle-asiento-container");
    });


    $(".validarbancoscajas").on('change', '#anio', function () {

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


});

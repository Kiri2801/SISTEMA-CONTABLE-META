$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    $(".analisiscuentaempresa").on('change', '#empresa_id', function () {

        event.preventDefault();
        var proveedor = $('#empresa_id').val();
        var _token = $('#token').val();
        //validacioones
        if (proveedor === '' || proveedor === null) {
            alerterrorajax("Seleccione Cliente o Proveedor para cargar datos.");
            return false;
        }
        data = {
            _token: _token,
            tipo_busqueda: proveedor
        };

        ajax_normal_combo(data, "/ajax-combo-cliente-proveedor", "ajax_nivel")
    });

    $(".analisiscuentaempresa").on('change', '#nivel', function () {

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

        ajax_normal_combo(data, "/ajax-combo-cuentacontable-xnivel-analisis", "ajax_cuentas_nivel")

    });

    $(".analisiscuentaempresa").on('click', '.buscaranalisiscuentaempresa', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let tipo_empresa = $('#empresa_id').val();
        let cod_empresa_ini = $('#cliente_id_inicio').val();
        let cod_empresa_fin = $('#cliente_id_inicio').val();
        //let cod_empresa_fin = $('#cliente_id_fin').val();
        let ind_al_del = ''
        if ($("#almes").attr("checked") !== undefined) {
            ind_al_del = $('#almes').val();
        } else {
            ind_al_del = $('#delmes').val();
        }
        let mes = $('#mes').val();
        let cuentas = $('#cuenta_id').val();
        let cod_moneda = $('#moneda_id').val();
        let cod_orden = $('#orden_id').val();
        let cod_analisis = $('#analisis_id').val();

        /*
        if (cod_empresa_ini === '' || cod_empresa_ini === null || cod_empresa_ini === 'Seleccione cliente' || cod_empresa_ini === 'Seleccione proveedor') {
            alerterrorajax("Seleccione empresa inicio");
            return false;
        }
        if (cod_empresa_fin === '' || cod_empresa_fin === null || cod_empresa_ini === 'Seleccione cliente' || cod_empresa_ini === 'Seleccione proveedor') {
            alerterrorajax("Seleccione empresa fin");
            return false;
        }*/
        if (mes < 1 || mes > 12) {
            alerterrorajax("El mes no puede ser menor a cero o mayor a doce");
            return false;
        }
        if (cuentas.length <= 0) {
            alerterrorajax("Debe seleccionar al menos una cuenta");
            return false;
        }
        if (cod_moneda === 'Seleccione moneda') {
            alerterrorajax("Debe seleccionar moneda o seleccionar TODO");
            return false;
        }
        /*
                data = {
                    _token: _token,
                    idopcion: id_opcion,
                    tipo_empresa: tipo_empresa,
                    cod_empresa_ini: cod_empresa_ini,
                    cod_empresa_fin: cod_empresa_fin,
                    ind_al_del: ind_al_del,
                    mes: mes,
                    cuentas: cuentas,
                    cod_moneda: cod_moneda,
                    cod_orden: cod_orden,
                    cod_analisis: cod_analisis
                };

                ajax_normal(data, "/ajax-analisis-cuenta");
        */
        $('#formdescargar').submit();
    });

    $(".analisiscuentaempresa").on('click', '.buscaranalisiscuenta', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let tipo_empresa = $('#empresa_id').val();
        let cod_empresa_ini = $('#cliente_id_inicio').val();
        let cod_empresa_fin = $('#cliente_id_inicio').val();
        //let cod_empresa_fin = $('#cliente_id_fin').val();
        let ind_al_del = ''
        if ($("#almes").attr("checked") !== undefined) {
            ind_al_del = $('#almes').val();
        } else {
            ind_al_del = $('#delmes').val();
        }
        let mes = $('#mes').val();
        let cuentas = $('#cuenta_id').val();
        let cod_moneda = $('#moneda_id').val();
        let cod_orden = $('#orden_id').val();
        let cod_analisis = $('#analisis_id').val();

        /*
        if (cod_empresa_ini === '' || cod_empresa_ini === null || cod_empresa_ini === 'Seleccione cliente' || cod_empresa_ini === 'Seleccione proveedor') {
            alerterrorajax("Seleccione empresa inicio");
            return false;
        }
        if (cod_empresa_fin === '' || cod_empresa_fin === null || cod_empresa_ini === 'Seleccione cliente' || cod_empresa_ini === 'Seleccione proveedor') {
            alerterrorajax("Seleccione empresa fin");
            return false;
        }*/
        if (mes < 1 || mes > 12) {
            alerterrorajax("El mes no puede ser menor a cero o mayor a doce");
            return false;
        }
        if (cuentas.length <= 0) {
            alerterrorajax("Debe seleccionar al menos una cuenta");
            return false;
        }
        if (cod_moneda === 'Seleccione moneda') {
            alerterrorajax("Debe seleccionar moneda o seleccionar TODO");
            return false;
        }

        data = {
            _token: _token,
            idopcion: id_opcion,
            tipo_empresa: tipo_empresa,
            cod_empresa_ini: cod_empresa_ini,
            cod_empresa_fin: cod_empresa_fin,
            ind_al_del: ind_al_del,
            mes: mes,
            cuentas: cuentas,
            cod_moneda: cod_moneda,
            cod_orden: cod_orden,
            cod_analisis: cod_analisis
        };

        ajax_normal(data, "/ajax-analisis-cuenta");

    });

    $(".movimientocuenta").on('change', '#nivel', function () {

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

        ajax_normal_combo(data, "/ajax-combo-cuentacontable-xnivel", "ajax_nivel")

        $('.select3').select2({
            width: '100%'
        });

    });
    /*
        $(".analisiscuentaempresa").on('click', '#cliente', function () {

            var cliente = $('#cliente').val();
            var _token = $('#token').val();
            //validacioones
            if (cliente === '' || cliente === null) {
                alerterrorajax("Seleccione Cliente o Proveedor para cargar datos.");
                return false;
            }

            data = {
                _token: _token,
                tipo_busqueda: cliente
            };

            ajax_normal_combo(data, "/ajax-combo-cliente-proveedor", "ajax_nivel")
        });
    */

    $(".movimientocuenta").on('click', '.buscarmovimientocuenta', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        //let fecha_inicio = $('#startDate').val();
        //let fecha_fin = $('#endDate').val();
        let anio = $('#anio').val();
        let fecha_inicio = $('#periodo_inicio_id').val();
        let fecha_fin = $('#periodo_fin_id').val();
        let nro_cuenta = $('#cuenta_contable_id').val();
        let digitos = $('#digitos').val();

        if (fecha_inicio === '' || fecha_inicio === null) {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '' || fecha_fin === null) {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }
        if (nro_cuenta === '' || nro_cuenta === null) {
            alerterrorajax("Seleccione un numero de cuenta.");
            return false;
        }
        if (digitos <= 1) {
            alerterrorajax("La cantidad de digitos debe ser mayor o igual a 2.");
            return false;
        }

        data = {
            _token: _token,
            idopcion: id_opcion,
            anio: anio,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
            nro_cuenta: nro_cuenta,
            decimales: digitos
        };

        ajax_normal(data, "/ajax-movimiento-cuenta");

    });

    $(".movimientocuenta").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let _token = $('#token').val();

        //VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio");

        $('.select3').select2({
            width: '100%'
        });

    });

    $(".movimientocuenta").on('click', '.descargararchivo', function () {

        event.preventDefault();
        //let fecha_inicio = $('#startDate').val();
        //let fecha_fin = $('#endDate').val();
        let fecha_inicio = $('#periodo_inicio_id').val();
        let fecha_fin = $('#periodo_fin_id').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        $('#formdescargar').submit();

    });

});

$(document).ready(function () {

    var carpeta = $("#carpeta").val();


    $(".asiento").on('change', '#tipo_documento', function () {

        event.preventDefault();
        var tipo_documento = $('#tipo_documento').val();
        var _token = $('#token').val();

        data = {
            _token: _token,
            tipo_documento: tipo_documento
        };

        ajax_normal_combo(data, "/ajax-combo-tipo-documento-referencia-xtipodocumento", "ajax_tiporeferencia")

    });


    $(".asiento").on('change', '#anio', function () {

        event.preventDefault();
        var anio = $('#anio').val();
        var _token = $('#token').val();
        //validacioones
        if (anio == '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }
        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa", "ajax_anio")

    });

    $(".asiento").on('change', '#tipo_asiento_id', function () {

        event.preventDefault();
        var tipo_asiento_id = $('#tipo_asiento_id').val();
        var anio = $('#anio').val();
        var _token = $('#token').val();
        //validacioones
        if (tipo_asiento_id == '') {
            alerterrorajax("Seleccione un tipo asiento.");
            return false;
        }
        if (anio == '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }

        data = {
            _token: _token,
            tipo_asiento_id: tipo_asiento_id,
            anio: anio,
        };

        ajax_normal_combo(data, "/ajax-combo-cuentapagocobro-xtipoasiento", "ajax_cuentapagocuenta")

    });

    $(".asiento").on('click', '.tabpaso1', function () {

        $(".btn_guardar_asiento_cobro_pago").addClass("ocultar");
        return true;
    });


    $(".asiento").on('click', '.tabpaso2', function () {
        event.preventDefault();
        var sw = 0;
        var fechadocumento = $('#fechadocumento').val();
        var moneda_id = $('#moneda_id').val();
        var tipocambio = $('#tipocambio').val();


        var cuenta_referencia = $('#cuenta_referencia').val();
        //var tipo_documento      =   $('#tipo_documento').val();
        //var serie               =   $('#serie').val();
        //var nrocomprobante      =   $('#nrocomprobante').val();
        var glosa = '';


        $(".table-detalle-asientos-p-c .fila_asiento_p_c").each(function () {
            sw = 1;
            debugger;
            glosa = glosa + $(this).attr('data_txt_documento').trim() + ' ' + $(this).attr('data_moneda').trim() + ' ' + $(this).attr('data_serie').trim() + ' ' + $(this).attr('data_nro').trim() + ' // ' + $(this).attr('data_cliente').trim() + '//';

        });

        if (fechadocumento == '') {
            alerterrorajax("Seleccione un fecha documento.");
            return false;
        }
        if (moneda_id == '') {
            alerterrorajax("Seleccione una moneda.");
            return false;
        }
        if (tipocambio == '') {
            alerterrorajax("Ingrese un tipo cambio");
            return false;
        }
        if (cuenta_referencia == '') {
            alerterrorajax("Seleccione un cuenta referencia.");
            return false;
        }
        //if(tipo_documento ==''){ alerterrorajax("Seleccione un tipo documento."); return false;}
        //if(serie == ''){alerterrorajax("Ingrese una serie");return false;}
        //if(nrocomprobante == ''){alerterrorajax("Ingrese una nro comprobante");return false;}


        if (sw == 0) {
            alerterrorajax("No existe detalle de asientos");
            return false;
        }

        $("#glosa").val(glosa);
        $(".btn_guardar_asiento_cobro_pago").removeClass("ocultar");

        return true;


    });


    $(".asiento").on('click', '.btn_guardar_asiento_cobro_pago', function () {

        var sw = 0;


        var anio = $('#anio').val();
        var tipo_asiento_id = $('#tipo_asiento_id').val();
        var cuenta_id = $('#cuenta_id').val();
        var documento = $('#documento').val();
        var glosa = $('#glosa').val();

        if (anio == '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }
        if (tipo_asiento_id == '') {
            alerterrorajax("Seleccione una cancelar documento.");
            return false;
        }
        if (cuenta_id == '') {
            alerterrorajax("Ingrese un cuenta");
            return false;
        }

        if (documento == '') {
            alerterrorajax("Ingrese una documento");
            return false;
        }
        if (glosa == '') {
            alerterrorajax("Ingrese una glosa");
            return false;
        }

        return true;


    });


    $(".asiento").on('click', '.agregardetalleasiento', function () {
        event.preventDefault();
        var _token = $('#token').val();

        data = {
            _token: _token,
        };

        ajax_modal(data, "/ajax-modal-detalle-asiento-configuracion",
            "modal-asiento", "modal-asiento-container");

    });


    $(".asiento").on('click', '.buscarasientomodal', function () {
        event.preventDefault();
        var _token = $('#token').val();
        var cuenta_referencia = $('#cuenta_referencia').val();
        var tipo_documento = $('#tipo_documento').val();
        var serie = $('#serie').val();
        var nrocomprobante = $('#nrocomprobante').val();
        var nombreruc = $('#nombreruc').val();

        data = {
            _token: _token,
            cuenta_referencia: cuenta_referencia,
            tipo_documento: tipo_documento,
            serie: serie,
            nrocomprobante: nrocomprobante,
            nombreruc: nombreruc,
        };

        ajax_modal(data, "/ajax-modal-asientos-proveedor-cliente",
            "modal-asiento", "modal-asiento-container");

    });


    $(".asiento").on('change', '#nivel', function () {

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


    $(".asiento").on('click', '.btn-guardar-detalle-asiento', function () {
        event.preventDefault();
        let _token = $('#token').val();
        let nivel = $('#nivel').val();
        let partida_id = $('#partida_id').val();
        let monto = $('#monto').inputmask('unmaskedvalue');
        //let monto = $('#monto').val();
        //monto = monto.replace(",", "");
        debugger;
        let cuenta_contable_id = $('#cuenta_contable_id').val();
        let array_detalle_asiento = $('#array_detalle_asiento').val();
        let ultimalinea = parseInt($('#ultimalinea').val()) + 1;
        let cliente_id_ref = $('#cliente_id_ref').val();
        let documento_ref = $('#documento_ref').val();

        if (nivel === '') {
            alerterrorajax("Seleccione un nivel");
            return false;
        }
        if (partida_id === '') {
            alerterrorajax("Seleccione una partida");
            return false;
        }
        if (cuenta_contable_id === '') {
            alerterrorajax("Seleccione una cuenta contable");
            return false;
        }
        if (monto === '') {
            alerterrorajax("Ingrese un monto");
            return false;
        }

        $('#ultimalinea').val(ultimalinea);

        data = {
            _token: _token,
            nivel: nivel,
            partida_id: partida_id,
            cuenta_contable_id: cuenta_contable_id,
            monto: monto,
            array_detalle_asiento: array_detalle_asiento,
            ultimalinea: ultimalinea,
            cliente_id_ref: cliente_id_ref,
            documento_ref: documento_ref
        };

        ajax_normal(data, "/ajax-agregar-detalle-asiento");

        $('#modal-asiento').niftyModal('hide');

    });


    $(".asiento").on('click', '.eliminar-detalle-asiento', function () {

        event.preventDefault();
        var _token = $('#token').val();
        var fila = $(this).parents('.fila_pedido').attr('data_linea');
        var array_detalle_asiento = $('#array_detalle_asiento').val();

        data = {
            _token: _token,
            fila: fila,
            array_detalle_asiento: array_detalle_asiento,
        };

        ajax_normal(data, "/ajax-eliminar-detalle-asiento");


    });

    function validarBalance() {
        let totalDebe = 0;
        let totalHaber = 0;

        $('#reversion tbody tr').each(function () {
            let debe = $(this).find('td:eq(4)').text().replace(/,/g, '').trim();
            let haber = $(this).find('td:eq(5)').text().replace(/,/g, '').trim();

            totalDebe += parseFloat(debe) || 0;
            totalHaber += parseFloat(haber) || 0;
        });

        totalDebe = parseFloat(totalDebe.toFixed(2));
        totalHaber = parseFloat(totalHaber.toFixed(2));

        return {
            valido: totalDebe === totalHaber,
            debe: totalDebe,
            haber: totalHaber,
            diferencia: (totalDebe - totalHaber).toFixed(2)
        };
    }

    function crearNotificacion(mensaje, titulo = "Error", tipo = "red", boton = "btn-red") {
        $.alert({
            title: titulo,
            content: mensaje,
            type: tipo,
            buttons: {
                ok: {
                    text: 'OK',
                    btnClass: boton,
                }
            }
        });
    }

    $(".asiento").on('click', '.btn-confirmar-guardar-asiento', function () {
        let input = $('#cobranza');
        let resultado = validarBalance();

        if (!resultado.valido) {

            let mensaje =
                'El asiento no está balanceado\n' +
                'Debe: ' + resultado.debe + '\n' +
                'Haber: ' + resultado.haber + '\n' +
                'Diferencia: ' + resultado.diferencia;

            crearNotificacion(mensaje, "Error", "red", "btn-red")


            return false;
        }
        if ($(input).is(':checked')) {
            $('#pagocobro').val("1");
        } else {
            $('#pagocobro').val("0");
        }
        $("#formasiento").submit();
    });

    $(".asiento").on('click', '.btn_guardar_asiento', function () {
        var data = [];
        var sw = 0;
        var msj = '';

        var _token = $('#token').val();

        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var tipo_asiento_id = $('#tipo_asiento_id').val();
        var moneda_id = $('#moneda_id').val();
        var tipocambio = $('#tipocambio').val();
        var glosa = $('#glosa').val();
        var fechadocumento = $('#fechadocumento').val();


        $(".table-detalle-asientos .fila_pedido").each(function () {
            sw = 1;
        });

        if (anio == '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }
        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (tipo_asiento_id == '') {
            alerterrorajax("Seleccione un tipo asiento.");
            return false;
        }
        if (moneda_id == '') {
            alerterrorajax("Seleccione una moneda.");
            return false;
        }
        if (tipocambio == '') {
            alerterrorajax("Ingrese un tipo cambio");
            return false;
        }
        if (glosa == '') {
            alerterrorajax("Ingrese una glosa");
            return false;
        }
        if (fechadocumento == '') {
            alerterrorajax("Ingrese una fecha documento");
            return false;
        }

        if (sw == 0) {
            alerterrorajax("No existe detalle de asientos");
            return false;
        }

        data = {
            _token: _token,
        };

        ajax_modal(data, "/ajax-modal-confirmacion-guardar",
            "modal-asiento", "modal-asiento-container");


        return true;

    });


    $(".asiento").on('click', '.buscarasiento', function () {

        var data = [];
        var sw = 0;
        var msj = '';

        var _token = $('#token').val();
        var tipo_documento = $('#tipo_documento').val();
        var serie = $('#serie').val();
        var nrocomprobante = $('#nrocomprobante').val();
        var asiento_id = $('#cod_asiento').val();
        var array_cp = $('#array_cp').val();

        if (tipo_documento == '') {
            alerterrorajax("Seleccione un tipo documento.");
            return false;
        }
        if (serie == '') {
            alerterrorajax("Ingrese un serie");
            return false;
        }
        if (nrocomprobante == '') {
            alerterrorajax("Ingrese una nrocomprobante");
            return false;
        }


        data = {
            _token: _token,
            tipo_documento: tipo_documento,
            serie: serie,
            asiento_id: asiento_id,
            array_cp: array_cp,
            nrocomprobante: nrocomprobante
        };
        ajax_normal(data, "/ajax-buscar-asiento-pago-cobro");

    });


    $(".asiento").on('click', '.btn-asigna-asiento-pc', function () {

        var data = [];
        var sw = 0;
        var msj = '';
        var _token = $('#token').val();

        var array_item = dataenviar();
        var cuenta_referencia = $('#cuenta_referencia').val();
        var array_cp = $('#array_cp').val();

        if (array_item.length <= 0) {
            alerterrorajax('Seleccione por lo menos una fila');
            return false;
        }
        datastring = JSON.stringify(array_item);
        $('#modal-asiento').niftyModal('hide');

        data = {
            _token: _token,
            datastring: datastring,
            cuenta_referencia: cuenta_referencia,
            array_cp: array_cp,
        };
        ajax_normal(data, "/ajax-buscar-asiento-pago-cobro-cliente-proveedor");

    });


    // $(document).on('click', '.btn-listar-reporte-cascara', function (e) {

    $(".reporte_cascara").on('click', '.generarcostoproduccion_OBSOLETE_DISABLED', function (e) {


        let fechaini = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();
        let tipo = $(this).attr('m_tipo');
        let cod_empr = $('#cod_empr').val();
        let cod_centro = $('#cod_centro').val();
        let cod_proceso = $('#cod_proceso').val();

        let _token = $('#token').val();

        if (fechaini == '') { alerterrorajax("Seleccione una fecha inicio."); return false; }
        if (fechafin == '') { alerterrorajax("Seleccione un fecha fin."); return false; }
        if (cod_empr == '') { alerterrorajax("Seleccione una empresa."); return false; }
        //if(cod_centro ==''){ alerterrorajax("Seleccione un centro."); return false;}

        if (tipo == 'PRT' && cod_proceso == 'NIN') { alerterrorajax("Seleccione un proceso."); return false; }

        //href = $("#carpeta").val() + '/cargar-kardex-cascara/' + fechaini + '/' + fechafin + '/' + cod_empr + '/' + cod_centro + '/' + tipo + '/' + cod_proceso;
        href = '/cargar-kardex-cascara/' + fechaini + '/' + fechafin + '/' + cod_empr + '/' + cod_centro + '/' + tipo + '/' + cod_proceso;
        data = {
            _token: _token
        };

        /*
        abrircargando();

        $.ajax({
            type: "POST",
            url: href,
            data: data,
            success: function (response) {
                // Puedes acceder a los datos directamente
                let encabezados01 = response.encabezados_01;
                let datosFlatten01 = response.flatten_01;

                // Convierte el array de strings a un array de objetos para Grid.js
                const columnas = encabezados01.map(encabezado => ({
                    name: encabezado,
                    id: encabezado // Utiliza el encabezado como el ID de la columna para mapeo de datos
                }));

                // Transformar el array de objetos en un array de arrays de valores
                const datosParaGrid = datosFlatten01.map(fila => {
                    const filaArray = [];
                    // Itera hasta 25 (o el número máximo de columnas que tengas)
                    for (let i = 0; i <= 25; i++) {
                        filaArray.push(fila[i]);
                    }
                    return filaArray;
                });

                console.log(columnas);
                console.log(datosParaGrid);

                cerrarcargando();

                new gridjs.Grid({
                    columns: columnas,
                    data: datosParaGrid
                }).render(document.getElementById("listajax"));
            },
            error: function (data) {
                error500(data);
            }
        });
         */

        ajax_normal_combo(data, href, "listajax");

    });

    // @DPZ1
    $(".reporte_cascara").on('click', '.btn-listar-reporte-cascara', function (e) {

        let fechaini = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();
        let tipo = $(this).attr('m_tipo');
        let cod_empr = $('#cod_empr').val();
        let cod_centro = $('#cod_centro').val();
        let cod_proceso = $('#cod_proceso').val();

        let _token = $('#token').val();

        if (fechaini === '') {
            alerterrorajax("Seleccione una fecha inicio.");
            return false;
        }
        if (fechafin === '') {
            alerterrorajax("Seleccione un fecha fin.");
            return false;
        }
        if (cod_empr === '') {
            alerterrorajax("Seleccione una empresa.");
            return false;
        }
        if (cod_centro === '') {
            alerterrorajax("Seleccione un centro.");
            return false;
        }
        if (tipo === 'PRT' && cod_proceso === 'NIN') {
            alerterrorajax("Seleccione un proceso.");
            return false;
        }

                // Regla Chiclayo: si se selecciona Centro Chiclayo y Transito -> TRANSITO_CHICLAYO, si Temporal -> TEMPORAL_CHICLAYO
        if (cod_centro === 'CEN0000000000001') {
            if (cod_proceso === 'TRANSITO') {
                cod_proceso = 'TRANSITO_CHICLAYO';
            } else if (cod_proceso === 'TEMPORAL') {
                cod_proceso = 'TEMPORAL_CHICLAYO';
            }
        }

        href = $(this).attr('data-href') + '/' + fechaini + '/' + fechafin + '/' + cod_empr + '/' + cod_centro + '/' + tipo + '/' + cod_proceso;
        $(this).prop('href', href);
        return true;

    });

    $(document).on('click', '.generarcostoproduccion', function (e) {
        e.preventDefault();

        var fechaini = $('#fechainicio').val();
        var fechafin = $('#fechafin').val();
        var cod_centro = $('#cod_centro').val();
        var cod_proceso = $('#cod_proceso').val();
        var _token = $('#token').val();
        var carpeta = $('#carpeta').val();

        console.log("Buscar button clicked!", {
            fechainicio: fechaini,
            fechafin: fechafin,
            cod_centro: cod_centro,
            cod_proceso: cod_proceso,
            token: _token,
            carpeta: carpeta
        });

        if (fechaini == '') { alerterrorajax("Seleccione una fecha inicio."); return false; }
        if (fechafin == '') { alerterrorajax("Seleccione un fecha fin."); return false; }

        // Mostrar cargando
        $('.listajax').html(
            '<div style="text-align:center; padding: 40px 0;">' +
            '<i class="icon mdi mdi-spinner mdi-spin" style="font-size: 32px; color: #1b5e20;"></i>' +
            '<p style="margin-top: 10px; font-weight: bold; color: #555;">Procesando reporte (esto puede tomar unos segundos)...</p>' +
            '</div>'
        );

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-costo-produccion',
            data: {
                _token: _token,
                fechainicio: fechaini,
                fechafin: fechafin,
                cod_centro: cod_centro,
                cod_proceso: cod_proceso,
                tipo: 'HOC'
            },
            success: function (response) {
                console.log("Buscar response received:", response);
                if (response.success) {
                    $('.listajax').html(response.data);
                } else {
                    $('.listajax').html(
                        '<div class="alert alert-danger" style="margin-top: 15px;">' +
                        '<strong>Error: </strong>' + response.message +
                        '</div>'
                    );
                    if (typeof alerterrorajax === 'function') {
                        alerterrorajax(response.message);
                    }
                }
            },
            error: function (xhr, status, error) {
                console.error("Buscar AJAX error:", status, error, xhr);
                var errorMsg = "Ocurrió un error al procesar el reporte. Por favor intente de nuevo.";
                $('.listajax').html(
                    '<div class="alert alert-danger" style="margin-top: 15px;">' +
                    '<strong>Error: </strong>' + errorMsg +
                    '</div>'
                );
                if (typeof alerterrorajax === 'function') {
                    alerterrorajax(errorMsg);
                } else {
                    alert(errorMsg);
                }
            }
        });

        return false;
    });

    $(".resumen_costo").on('click', '.btn-listar-resumen-costo', function (e) {

        var fechaini = $('#fechainicio').val();
        var fechafin = $('#fechafin').val();
        var tipo = $(this).attr('m_tipo');
        //var cod_empr               = $('#cod_empr').val();
        var cod_centro = $('#cod_centro').val();

        var _token = $('#token').val();

        if (fechaini == '') { alerterrorajax("Seleccione una fecha inicio."); return false; }
        if (fechafin == '') { alerterrorajax("Seleccione un fecha fin."); return false; }
        //if(cod_empr ==''){ alerterrorajax("Seleccione una empresa."); return false;}

        href = $(this).attr('data-href') + '/' + fechaini + '/' + fechafin + '/' + cod_centro + '/' + tipo;
        $(this).prop('href', href);
        return true;

    });

    $(".resumen_costo").on('click', '.btn-mostrar-resumen', function (e) {
        e.preventDefault();

        var fechaini = $('#fechainicio').val();
        var fechafin = $('#fechafin').val();
        var cod_centro = $('#cod_centro').val();
        var tipo = $('#tipo_reporte').val();
        var token = $('#token').val();
        var carpeta = $('#carpeta').val();

        if (fechaini === '') {
            if (typeof alerterrorajax === 'function') { alerterrorajax("Seleccione una fecha inicio."); }
            else { alert("Seleccione una fecha inicio."); }
            return false;
        }

        if (fechafin === '') {
            if (typeof alerterrorajax === 'function') { alerterrorajax("Seleccione una fecha fin."); }
            else { alert("Seleccione una fecha fin."); }
            return false;
        }

        if (cod_centro === '') {
            if (typeof alerterrorajax === 'function') { alerterrorajax("Seleccione un centro de costo."); }
            else { alert("Seleccione un centro de costo."); }
            return false;
        }

        // Mostrar cargando
        $('#contenedor-tabla-resumen').html(
            '<div style="text-align:center; padding: 40px 0;">' +
            '<i class="icon mdi mdi-spinner mdi-spin" style="font-size: 32px; color: #1b5e20;"></i>' +
            '<p style="margin-top: 10px; font-weight: bold; color: #555;">Procesando reporte (esto puede tomar unos segundos)...</p>' +
            '</div>'
        );

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-resumen-costo',
            data: {
                _token: token,
                fechainicio: fechaini,
                fechafin: fechafin,
                cod_centro: cod_centro,
                tipo: tipo
            },
            success: function (response) {
                if (response.success) {
                    $('#contenedor-tabla-resumen').html(response.data);
                } else {
                    $('#contenedor-tabla-resumen').html(
                        '<div class="alert alert-danger" style="margin-top: 15px;">' +
                        '<strong>Error: </strong>' + response.message +
                        '</div>'
                    );
                    if (typeof alerterrorajax === 'function') {
                        alerterrorajax(response.message);
                    }
                }
            },
            error: function (xhr, status, error) {
                var errorMsg = "Ocurrió un error al procesar el reporte. Por favor intente de nuevo.";
                $('#contenedor-tabla-resumen').html(
                    '<div class="alert alert-danger" style="margin-top: 15px;">' +
                    '<strong>Error: </strong>' + errorMsg +
                    '</div>'
                );
                if (typeof alerterrorajax === 'function') {
                    alerterrorajax(errorMsg);
                } else {
                    alert(errorMsg);
                }
            }
        });

        return false;
    });

    $(document).on('keyup', '#filtrar-producto-val', function () {
        var query = $(this).val().toLowerCase().trim();

        if (query === '') {
            $('.row-producto').show();
            $('.row-total').show();
            $('.panel-lote').show();
        } else {
            $('.row-total').hide();
            $('.row-producto').each(function () {
                var prodName = $(this).attr('data-producto') || '';
                if (prodName.indexOf(query) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
            $('.panel-lote').each(function () {
                var listProducts = $(this).attr('data-productos') || '';
                if (listProducts.indexOf(query) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    });

    $(document).on('keyup', '#filtrar-producto-det', function () {
        var query = $(this).val().toLowerCase().trim();

        if (query === '') {
            // Mostrar todos los headers
            $('.col-det-header').show();
            $('.col-det-subheader').show();
            $('.col-det-total-header').show();

            // Mostrar todas las celdas
            $('.col-det-cell').show();
            $('.col-det-total-cell').show();

            // Mostrar todas las filas de productos, subtotales y totales
            $('.row-producto-det').show();
            $('.grupo-subtotal-det').show();
            $('.row-total-det').show();
        } else {
            // 1. Identificar las columnas coincidentes con el NRO_PRODUCCION
            var matchingCols = {};
            var hasMatchingCols = false;
            $('.col-det-subheader').each(function () {
                var nroPrdc = $(this).attr('data-nro-prdc') || '';
                var colIdx = $(this).attr('data-col-idx');
                if (nroPrdc.indexOf(query) !== -1) {
                    matchingCols[colIdx] = true;
                    hasMatchingCols = true;
                }
            });

            // 2. Ocultar todos los headers y celdas
            $('.col-det-header').hide();
            $('.col-det-subheader').hide();
            $('.col-det-total-header').hide();
            $('.col-det-cell').hide();
            $('.col-det-total-cell').hide();

            if (hasMatchingCols) {
                // 3. Mostrar solo los headers y celdas correspondientes a las columnas coincidentes
                for (var colIdx in matchingCols) {
                    $('.col-det-header[data-col-idx="' + colIdx + '"]').show();
                    $('.col-det-subheader[data-col-idx="' + colIdx + '"]').show();
                    $('.col-det-cell[data-col-idx="' + colIdx + '"]').show();
                }

                // 4. Filtrar las filas de productos: mostrar solo las que tengan un valor mayor que 0 en alguna de las columnas visibles
                $('.row-producto-det').each(function () {
                    var hasValue = false;
                    $(this).find('.col-det-cell').each(function () {
                        var cellIdx = $(this).attr('data-col-idx');
                        if (matchingCols[cellIdx]) {
                            var val = Math.abs(parseFloat($(this).attr('data-val') || 0));
                            if (val > 0.001) {
                                hasValue = true;
                            }
                        }
                    });

                    if (hasValue) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });

                // 5. Mostrar las filas de subtotales y totales (solo se verán los valores de la columna coincidente)
                $('.grupo-subtotal-det').show();
                $('.row-total-det').show();
            } else {
                // Si no hay ninguna columna coincidente, ocultamos todas las filas de productos, subtotales y totales
                $('.row-producto-det').hide();
                $('.grupo-subtotal-det').hide();
                $('.row-total-det').hide();
            }
        }
    });

    $(document).on('click', '.columna-op-clicable', function () {
        var op = $(this).attr('data-op');
        if (!op) return;

        // Resetear el modal body a cargando
        $('#modal-detalle-lote-body').html(
            '<div class="text-center" style="padding: 40px 0;">' +
            '<i class="mdi mdi-refresh mdi-spin" style="font-size: 32px; color: #0284c7;"></i>' +
            '<p style="margin-top: 15px; color: #64748b; font-weight: 600; font-size: 12px;">Cargando desglose de cálculos matemáticos...</p>' +
            '</div>'
        );

        // Mostrar el modal
        $('#modal-detalle-lote').modal('show');

        // Petición AJAX
        var path = $('#carpeta').val() + '/ajax-costo-produccion-lote';
        $.ajax({
            type: "POST",
            url: path,
            data: {
                _token: $('#token').val(),
                nro_produccion: op
            },
            success: function (response) {
                if (response.success) {
                    $('#modal-detalle-lote-body').html(response.html);
                    // Inicializar tooltips del modal si los hay
                    $('#modal-detalle-lote-body [data-toggle="tooltip"]').tooltip();
                } else {
                    $('#modal-detalle-lote-body').html(
                        '<div class="alert alert-danger" style="margin: 15px 0;">' +
                        '<strong>Error: </strong>' + response.message +
                        '</div>'
                    );
                }
            },
            error: function (xhr, status, error) {
                $('#modal-detalle-lote-body').html(
                    '<div class="alert alert-danger" style="margin: 15px 0;">' +
                    '<strong>Error: </strong> No se pudo procesar la solicitud para el lote ' + op + '.' +
                    '</div>'
                );
            }
        });
    });

});


function dataenviar() {
    var data = [];
    $(".listatabla tr").each(function () {
        nombre = $(this).find('.input_asignar').attr('id');
        if (nombre != 'todo_asignar') {

            check = $(this).find('.input_asignar');
            cod_asiento = $(this).attr('data_cod_asiento');

            if ($(check).is(':checked')) {
                data.push({
                    cod_asiento: cod_asiento
                });
            }
        }
    });
    return data;
}


function limpiar(valor, tipo = 'texto') {
    if (valor === null || valor === undefined) {
        if (tipo === 'fecha') return new Date();
        if (tipo === 'numero') return 0;
        return '';
    }

    if (tipo === 'numero') {
        let n = parseFloat(valor);
        return isNaN(n) ? 0 : n;
    }

    if (tipo === 'fecha') {
        let d = new Date(valor);
        return isNaN(d.getTime()) ? new Date() : d;
    }

    return valor.toString().trim();
}

$(document).ready(function () {

    // Ajustar cabeceras cuando se cambie a la pestaña "DETALLE"
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        let target = $(e.target).attr("href");
        if (target === "#astdetgeneral") {
            $('#asientodetalle').DataTable().columns.adjust();
        }
    });

    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();
    var carpeta = $('#carpeta').val() || '';


    $(".registrodiario").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();
        let codigo_asiento = $('#codigo_asiento').val();

        // Si se ingresa código de asiento, los otros campos no son obligatorios
        if (!codigo_asiento) {
            if (anio === '') {
                alerterrorajax("Seleccione un año.");
                return false;
            }
            if (periodo_id === '') {
                alerterrorajax("Seleccione un periodo.");
                return false;
            }
            if (tipo_asiento_id === '') {
                alerterrorajax("Seleccione un tipo de asiento.");
                return false;
            }
        }

        $('#formdescargar').submit();

    });

    $(".registrodiario").on('input', '#dia', function () {

        let valor = $(this).val();

        // Permitir solo números
        valor = valor.replace(/[^0-9]/g, '');
        $(this).val(valor);

        if (valor !== '') {
            let numero = parseInt(valor);

            if (numero < 1 || numero > 31) {
                $(this).val('');
                alerterrorajax("El día debe estar entre 1 y 31.");
            }
        }
    });

    $(".registrodiario").on('input', '#serie_numero', function () {

        let valor = $(this).val().toUpperCase();
        $(this).val(valor);

        // Formato: 4 caracteres alfanuméricos + guion + 11 números
        let regex = /^[A-Z0-9]{4}-\d{1,11}$/;

        if (valor === '') {
            $('#lbl_comprobante_error').hide();
            return;
        }

        if (!regex.test(valor)) {
            $('#lbl_comprobante_error').show();
        } else {
            $('#lbl_comprobante_error').hide();
        }
    });

    $(".registrodiario").on('input', '#tipo_documento', function () {

        let valor = $(this).val();

        // Elimina todo lo que no sea letra
        valor = valor.replace(/[^a-zA-Z]/g, '');

        $(this).val(valor);
    });

    $(".registrodiario").on('input', '#codigo_documento', function () {

        let valor = $(this).val();

        // Eliminar todo lo que no sea letra o número
        valor = valor.replace(/[^a-zA-Z0-9]/g, '');

        // Limitar a 16 caracteres
        if (valor.length > 16) {
            valor = valor.substring(0, 16);
        }

        $(this).val(valor);
    });

    $(".registrodiario").on('input', '#nro_cuenta', function () {

        let valor = $(this).val();

        // Permitir solo números
        valor = valor.replace(/[^0-9]/g, '');
        $(this).val(valor);

    });


    $(".registrodiario").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();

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


    $(".registrodiario").on('click', '.buscarregistrodiario', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();
        let dia = $('#dia').val();
        let tipo_documento = $('#tipo_documento').val();
        let numero_comprobante = $('#serie_numero').val();
        let codigo_documento = $('#codigo_documento').val();
        let cuenta = $('#nro_cuenta').val();
        let codigo_asiento = $('#codigo_asiento').val();

        // Si se ingresa código de asiento, los otros campos no son obligatorios
        if (!codigo_asiento) {
            if (anio === '') {
                alerterrorajax("Seleccione un año.");
                return false;
            }
            if (periodo_id === '') {
                alerterrorajax("Seleccione un periodo.");
                return false;
            }
            if (tipo_asiento_id === '') {
                alerterrorajax("Seleccione un tipo de asiento.");
                return false;
            }
        }

        data = {
            _token: _token,
            tipo_asiento_id: tipo_asiento_id,
            anio: anio,
            periodo_id: periodo_id,
            idopcion: idopcion,
            dia: dia,
            tipo_documento: tipo_documento,
            numero_comprobante: numero_comprobante,
            codigo_documento: codigo_documento,
            cuenta: cuenta,
            codigo_asiento: codigo_asiento
        };
        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        ajax_normal(data, "/ajax-registro-diario-buscar");

    });

    function seleccionarYVerAsiento(el) {
        let $row = $(el).closest('tr');
        let asiento_id = $row.attr('data_asiento_id') || $(el).attr('data_asiento_id');
        if (!asiento_id) {
            return;
        }

        $row.siblings().removeClass('selected active');
        $row.addClass('selected active');

        $('#operacion').val('modificar');
        $('.btn-anular-asiento').show();
        $('.btn-eliminar-asiento').show();

        let _token = $('#token').val();
        let ruta = "/modal-detalle-asiento";

        abrircargando();

        $.ajax({
            type: "POST",
            url: (typeof carpeta !== 'undefined' && carpeta ? carpeta : ($('#carpeta').val() || '')) + ruta,
            data: { _token: _token, asiento_id: asiento_id },
            success: function (res) {
                let asiento = (res && res.asiento) ? res.asiento : [];
                let asientomovimiento = (res && res.asientomovimiento) ? res.asientomovimiento : [];
                verAsiento(asiento, asientomovimiento, res ? res.formulario : 'C');
            },
            error: function (res) {
                cerrarcargando();
                error500(res);
            }
        });
    }

    $(".registrodiario").on('click', '.dobleclickpcfijo, .dobleclickpc, #asientoslistanuevo tbody tr', function (e) {
        seleccionarYVerAsiento(this);
    });

    $(".registrodiario").on('dblclick', '.dobleclickpcfijo, .dobleclickpc, #asientoslistanuevo tbody tr', function (e) {
        seleccionarYVerAsiento(this);
    });


    //no reparable

    $(".btn-cancelar-asiento").on('click', function (e) {

        event.preventDefault();
        $('#listone').addClass('active');
        $('#listtwo').removeClass('active');
        $('#listtree').removeClass('active');
        $('#astcabgeneral').addClass('active');
        $('#astcabcomplementario').removeClass('active');
        $('#astdetgeneral').removeClass('active');

        $('.pnlasientos').hide();

    });

    $(".btn-eliminar-asiento").on('click', function (e) {

        event.preventDefault();
        let _token = $('#token').val();
        let operacion = 'eliminar';
        let arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        let arrayCabecera = JSON.parse(document.getElementById("asiento_cabecera_compra").value);
        debugger;
        event.preventDefault();

        function ejecutarEliminacion(opcion) {
            $.ajax({
                type: "POST",
                url: carpeta + "/gestion-asiento",
                data: {
                    _token: _token,
                    cabecera: JSON.stringify(arrayCabecera),
                    detalle: JSON.stringify(arrayDetalle),
                    operacion: operacion,
                    opcion_eliminar: opcion
                },
                success: function (res) {

                    debugger;
                    crearNotificacion(res.mensaje, 'SUCCESS', 'green', 'btn-green');

                },
                error: function (res) {
                    debugger;
                    crearNotificacion(res.mensaje);
                }
            });
        }

        let tipoReferencia = (arrayCabecera && arrayCabecera.length > 0) ? arrayCabecera[0].TXT_TIPO_REFERENCIA : '';

        if (tipoReferencia === 'dbo.FE_DOCUMENTO') {
            $.confirm({
                title: '¿Confirma la Eliminación del Asiento?',
                content: 'El asiento tiene como referencia un documento de facturación electrónica (dbo.FE_DOCUMENTO). Elija una opción:',
                buttons: {
                    extornar: {
                        text: 'EXTORNAR TODA LA OPERACION',
                        btnClass: 'btn-red',
                        action: function () {
                            ejecutarEliminacion('extornar');
                        }
                    },
                    regresar: {
                        text: 'REGRESAR CONTABILIDAD',
                        btnClass: 'btn-blue',
                        action: function () {
                            ejecutarEliminacion('regresar');
                        }
                    },
                    eliminar_solo_asiento: {
                        text: 'ELIMINAR SOLO ASIENTO',
                        btnClass: 'btn-orange',
                        action: function () {
                            ejecutarEliminacion('eliminar_solo_asiento');
                        }
                    },
                    cancelar: {
                        text: 'Cancelar',
                        action: function () {
                            crearNotificacion('Se cancelo la Eliminación');
                        }
                    }
                }
            });
        } else {
            $.confirm({
                title: '¿Confirma la Eliminación del Asiento?',
                content: 'Eliminación del Asiento',
                buttons: {
                    confirmar: function () {
                        ejecutarEliminacion('extornar');
                    },
                    cancelar: function () {
                        crearNotificacion('Se cancelo la Eliminación');
                    }
                }
            });
        }

        $('#listone').addClass('active');
        $('#listtwo').removeClass('active');
        $('#listtree').removeClass('active');
        $('#astcabgeneral').addClass('active');
        $('#astcabcomplementario').removeClass('active');
        $('#astdetgeneral').removeClass('active');
        $('.pnlasientos').hide();
        $('#asientoslistanuevo').focus();
        document.querySelector('.buscarregistrodiario').click();

    });

    $(".btn-anular-asiento").on('click', function (e) {

        event.preventDefault();
        let _token = $('#token').val();
        let operacion = 'anular';
        let arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        let arrayCabecera = JSON.parse(document.getElementById("asiento_cabecera_compra").value);

        event.preventDefault();
        $.confirm({
            title: '¿Confirma la Anulación del Asiento?',
            content: 'Anulación del Asiento',
            buttons: {
                confirmar: function () {
                    $.ajax({
                        type: "POST",
                        url: carpeta + "/gestion-asiento",
                        data: {
                            _token: _token,
                            cabecera: JSON.stringify(arrayCabecera),
                            detalle: JSON.stringify(arrayDetalle),
                            operacion: operacion
                        },
                        success: function (res) {

                            debugger;
                            crearNotificacion(res.mensaje, 'SUCCESS', 'green', 'btn-green');

                        },
                        error: function (res) {
                            debugger;
                            crearNotificacion(res.mensaje);
                        }
                    });
                },
                cancelar: function () {
                    crearNotificacion('Se cancelo la Anulación');
                }
            }
        });

        $('#listone').addClass('active');
        $('#listtwo').removeClass('active');
        $('#listtree').removeClass('active');
        $('#astcabgeneral').addClass('active');
        $('#astcabcomplementario').removeClass('active');
        $('#astdetgeneral').removeClass('active');
        $('.pnlasientos').hide();
        $('#asientoslistanuevo').focus();
        document.querySelector('.buscarregistrodiario').click();

    });

    $(".diferencia-montos").on('click', function (e) {
        let totalDebeMN = 0;
        let totalHaberMN = 0;
        let totalDebeME = 0;
        let totalHaberME = 0;
        let diferencia = 0;
        //let diferenciaME = 0;
        let table = $('#asientodetalle').DataTable();
        let arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        //let data_asiento = $(this).attr("data");
        let array_text = "asiento_detalle_compra";
        let table_text = "#asientodetalle tbody tr";
        let totalAsiento = parseFloat(document.getElementById("total_xml").value.replaceAll(/[\$,]/g, "")) || 0;
        let totalAsientoOriginal = parseFloat(document.getElementById("total_xml").value.replaceAll(/[\$,]/g, "")) || 0;
        let moneda = $('#moneda_asiento').val();
        let tc = $('#tipo_cambio_asiento').val().replaceAll(/[\$,]/g, "");

        if (moneda === null || moneda.trim() === "") {
            crearNotificacion('No hay moneda seleccionada');
            return false;
        }

        if (!tc || parseFloat(tc) === 0) {
            crearNotificacion('El tipo de cambio no puede ser 0');
            return false;
        }

        //switch (data_asiento) {
        //    case 'C':
        arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        table = $('#asientodetalle').DataTable();
        array_text = "asiento_detalle_compra";
        table_text = "#asientodetalle tbody tr";
        totalAsiento = parseFloat(document.getElementById("total_xml").value.replaceAll(/[\$,]/g, "")) || 0;
        totalAsientoOriginal = parseFloat(document.getElementById("total_xml").value.replaceAll(/[\$,]/g, "")) || 0;
        //        break;
        //}

        // recorrer filas y acumular
        $(table_text).each(function () {
            let debeMN = parseFloat($(this).find("td:eq(3)").text().replaceAll(/[\$,]/g, "")) || 0; // Debe MN
            let haberMN = parseFloat($(this).find("td:eq(4)").text().replaceAll(/[\$,]/g, "")) || 0; // Haber MN
            let debeME = parseFloat($(this).find("td:eq(5)").text().replaceAll(/[\$,]/g, "")) || 0; // Debe ME
            let haberME = parseFloat($(this).find("td:eq(6)").text().replaceAll(/[\$,]/g, "")) || 0; // Haber ME

            totalDebeMN += debeMN;
            totalHaberMN += haberMN;
            totalDebeME += debeME;
            totalHaberME += haberME;
        });

        totalDebeMN = redondear4(totalDebeMN);
        totalHaberMN = redondear4(totalHaberMN);
        totalDebeME = redondear4(totalDebeME);
        totalHaberME = redondear4(totalHaberME);

        // calcular diferencia
        diferencia = totalHaberMN - totalDebeMN;

        diferencia = redondear4(diferencia);

        if (moneda === 'MON0000000000001') {
            totalAsiento = redondear4(totalAsientoOriginal);
        } else {
            totalAsiento = redondear4(totalAsientoOriginal * parseFloat(tc));
        }

        // si la diferencia es menor o igual a 0.1, ajustar
        if (Math.abs(diferencia) > 0 && Math.abs(diferencia) < 0.1) {

            // Recorrerlo
            for (let item of arrayDetalle) {
                if (totalAsiento > totalHaberMN || totalAsiento < totalHaberMN) {
                    if (!/^40/.test(item.TXT_CUENTA_CONTABLE) && parseFloat(item.CAN_HABER_MN) > 0.0000) {
                        if (totalAsiento > totalHaberMN) {
                            item.CAN_HABER_MN = redondear4(parseFloat(item.CAN_HABER_MN) + Math.abs(diferencia));
                        } else {
                            item.CAN_HABER_MN = redondear4(parseFloat(item.CAN_HABER_MN) - Math.abs(diferencia));
                        }
                        break; // ✅ Rompe el bucle
                    }
                }

                if (totalAsiento > totalDebeMN || totalAsiento < totalDebeMN) {
                    if (!/^40/.test(item.TXT_CUENTA_CONTABLE) && parseFloat(item.CAN_DEBE_MN) > 0.0000) {
                        if (totalAsiento > totalDebeMN) {
                            item.CAN_DEBE_MN = redondear4(parseFloat(item.CAN_DEBE_MN) + Math.abs(diferencia));
                        } else {
                            item.CAN_DEBE_MN = redondear4(parseFloat(item.CAN_DEBE_MN) - Math.abs(diferencia));
                        }
                        break; // ✅ Rompe el bucle
                    }
                }
            }

            document.getElementById(array_text).value = JSON.stringify(arrayDetalle);

            // recorrer filas y hacer el cambio
            $(table_text).each(function () {
                let fila = $(this);

                // obtenemos el índice de la fila
                let rowIdx = table.row(fila).index();

                // obtenemos el numero de cuenta
                let numero_cuenta = table.cell(rowIdx, 1).data();

                // ejemplo: obtener el valor actual de la columna 3 (Debe MN)
                let debeMN = parseFloat(table.cell(rowIdx, 3).data().replaceAll(/[\$,]/g, "")) || 0;
                let haberMN = parseFloat(table.cell(rowIdx, 4).data().replaceAll(/[\$,]/g, "")) || 0;

                if (totalAsiento > totalHaberMN || totalAsiento < totalHaberMN) {
                    if (!/^40/.test(numero_cuenta) && haberMN > 0.0000) {
                        let nuevoHaberMN = totalAsiento > totalHaberMN
                            ? haberMN + Math.abs(diferencia)
                            : haberMN - Math.abs(diferencia);

                        table.cell(rowIdx, 4).data(number_format(nuevoHaberMN, 4));
                        table.row(rowIdx).invalidate().draw(false);

                        return false; // ✅ Rompe el bucle de jQuery.each
                    }
                }

                if (totalAsiento > totalDebeMN || totalAsiento < totalDebeMN) {
                    if (!/^40/.test(numero_cuenta) && debeMN > 0.0000) {
                        let nuevoDebeMN = totalAsiento > totalDebeMN
                            ? debeMN + Math.abs(diferencia)
                            : debeMN - Math.abs(diferencia);

                        table.cell(rowIdx, 3).data(number_format(nuevoDebeMN, 4));
                        table.row(rowIdx).invalidate().draw(false);

                        return false; // ✅ Rompe el bucle de jQuery.each
                    }
                }
            });

            // redibujar la tabla → esto dispara footerCallback y recalcula totales
            table.columns.adjust().draw();

            crearNotificacion("🔄 Totales de Moneda Nacional ajustados automáticamente (diferencia menor o igual a 0.1).", "Success", "green", "btn-green");
        } else if (diferencia !== 0) {
            crearNotificacion("⚠️ Los totales de Moneda Nacional no cuadran. Diferencia: " + diferencia.toFixed(2));
        }

        // calcular diferencia
        diferencia = totalHaberME - totalDebeME;

        diferencia = redondear4(diferencia);

        if (moneda === 'MON0000000000001') {
            totalAsiento = redondear4(totalAsientoOriginal / parseFloat(tc));
        } else {
            totalAsiento = redondear4(totalAsientoOriginal);
        }

        // si la diferencia es menor o igual a 0.1, ajustar
        if (Math.abs(diferencia) > 0 && Math.abs(diferencia) < 0.1) {

            // Recorrerlo
            for (let item of arrayDetalle) {
                //if (totalAsiento > totalHaberME || totalAsiento < totalHaberME) {
                if (totalDebeME > totalHaberME || totalDebeME < totalHaberME) {
                    if (!/^40/.test(item.TXT_CUENTA_CONTABLE) && parseFloat(item.CAN_HABER_ME) > 0.0000) {
                        //if (totalAsiento > totalHaberME) {
                        if (totalDebeME > totalHaberME) {
                            item.CAN_HABER_ME = redondear4(parseFloat(item.CAN_HABER_ME) + Math.abs(diferencia));
                        } else {
                            item.CAN_HABER_ME = redondear4(parseFloat(item.CAN_HABER_ME) - Math.abs(diferencia));
                        }
                        break; // ✅ aquí se rompe el bucle
                    }
                }

                //if (totalAsiento > totalDebeME || totalAsiento < totalDebeME) {
                if (totalHaberME > totalDebeME || totalHaberME < totalDebeME) {
                    if (!/^40/.test(item.TXT_CUENTA_CONTABLE) && parseFloat(item.CAN_DEBE_ME) > 0.0000) {
                        //if (totalAsiento > totalDebeME) {
                        if (totalHaberME > totalDebeME) {
                            item.CAN_DEBE_ME = redondear4(parseFloat(item.CAN_DEBE_ME) + Math.abs(diferencia));
                        } else {
                            item.CAN_DEBE_ME = redondear4(parseFloat(item.CAN_DEBE_ME) - Math.abs(diferencia));
                        }
                        break; // ✅ aquí se rompe el bucle
                    }
                }
            }

            document.getElementById(array_text).value = JSON.stringify(arrayDetalle);

            // recorrer filas y hacer el cambio
            $(table_text).each(function (index) {
                let fila = $(this);
                let rowIdx = table.row(fila).index();
                let numero_cuenta = table.cell(rowIdx, 1).data();

                let debeME = parseFloat(table.cell(rowIdx, 5).data().replaceAll(/[\$,]/g, "")) || 0;
                let haberME = parseFloat(table.cell(rowIdx, 6).data().replaceAll(/[\$,]/g, "")) || 0;

                //if (totalAsiento > totalHaberME || totalAsiento < totalHaberME) {
                if (totalDebeME > totalHaberME || totalDebeME < totalHaberME) {
                    if (!/^40/.test(numero_cuenta) && haberME > 0) {
                        //let nuevoHaberME = totalAsiento > totalHaberME
                        let nuevoHaberME = totalDebeME > totalHaberME
                            ? haberME + Math.abs(diferencia)
                            : haberME - Math.abs(diferencia);

                        table.cell(rowIdx, 6).data(number_format(nuevoHaberME, 4));
                        table.row(rowIdx).invalidate().draw(false);

                        return false; // ✅ en jQuery .each, return false rompe el bucle
                    }
                }

                //if (totalAsiento > totalDebeME || totalAsiento < totalDebeME) {
                if (totalHaberME > totalDebeME || totalHaberME < totalDebeME) {
                    if (!/^40/.test(numero_cuenta) && debeME > 0) {
                        //let nuevoDebeME = totalAsiento > totalDebeME
                        let nuevoDebeME = totalHaberME > totalDebeME
                            ? debeME + Math.abs(diferencia)
                            : debeME - Math.abs(diferencia);

                        table.cell(rowIdx, 5).data(number_format(nuevoDebeME, 4));
                        table.row(rowIdx).invalidate().draw(false);

                        return false; // ✅ corta el bucle en jQuery
                    }
                }
            });

            // redibujar la tabla → esto dispara footerCallback y recalcula totales
            table.columns.adjust().draw();

            crearNotificacion("🔄 Totales de Moneda Extranjera ajustados automáticamente (diferencia menor o igual a 0.1).", "Success", "green", "btn-green");
        } else if (diferencia !== 0) {
            crearNotificacion("⚠️ Los totales de Moneda Extrajera no cuadran. Diferencia: " + diferencia.toFixed(2));
        }
    });

    $("#tipo_cambio_asiento").on('change', function (e) {
        let moneda = $('#moneda_asiento').val();
        let tc = $('#tipo_cambio_asiento').val();
        tc = tc ? tc.toString().replaceAll(/[\$,]/g, "") : "1";
        let detalleEl = document.getElementById("asiento_detalle_compra");
        if (!detalleEl || !detalleEl.value) return;

        let arrayDetalle = JSON.parse(detalleEl.value);

        if (moneda === null || moneda.trim() === "") {
            crearNotificacion('No hay moneda seleccionada');
            return false;
        }

        if (!tc || parseFloat(tc) === 0) {
            crearNotificacion('El tipo de cambio no puede ser 0');
            return false;
        }

        let tcNum = parseFloat(tc);

        // Recorrerlo y recalcular según la moneda principal
        arrayDetalle.forEach(item => {
            if (parseInt(item.COD_ESTADO) === 1) {
                if (moneda === 'MON0000000000001') {
                    // Soles: recalcular ME dividiendo por TC
                    item.CAN_DEBE_ME = redondear4((parseFloat(item.CAN_DEBE_MN) || 0) / tcNum);
                    item.CAN_HABER_ME = redondear4((parseFloat(item.CAN_HABER_MN) || 0) / tcNum);
                } else {
                    // Dólares: recalcular MN multiplicando por TC
                    item.CAN_DEBE_MN = redondear4((parseFloat(item.CAN_DEBE_ME) || 0) * tcNum);
                    item.CAN_HABER_MN = redondear4((parseFloat(item.CAN_HABER_ME) || 0) * tcNum);
                }
            }
        });

        refrescarTablaDetalle(arrayDetalle);
    });

    $("#moneda_asiento").on('change', function (e) {
        let moneda = $('#moneda_asiento').val();
        let tc = $('#tipo_cambio_asiento').val();
        tc = tc ? tc.toString().replaceAll(/[\$,]/g, "") : "1";
        let tcNum = parseFloat(tc) || 1;
        let detalleEl = document.getElementById("asiento_detalle_compra");
        if (!detalleEl || !detalleEl.value) return;

        let arrayDetalle = JSON.parse(detalleEl.value);
        if (!Array.isArray(arrayDetalle)) return;

        arrayDetalle.forEach(item => {
            if (parseInt(item.COD_ESTADO) === 1) {
                if (moneda === 'MON0000000000002') {
                    // Si pasó a dólares y ME estaba en 0 pero MN tiene valor, calcular ME
                    if ((parseFloat(item.CAN_DEBE_ME) || 0) === 0 && (parseFloat(item.CAN_HABER_ME) || 0) === 0) {
                        item.CAN_DEBE_ME = redondear4((parseFloat(item.CAN_DEBE_MN) || 0) / tcNum);
                        item.CAN_HABER_ME = redondear4((parseFloat(item.CAN_HABER_MN) || 0) / tcNum);
                    }
                } else {
                    // Si pasó a soles y MN estaba en 0 pero ME tiene valor, calcular MN
                    if ((parseFloat(item.CAN_DEBE_MN) || 0) === 0 && (parseFloat(item.CAN_HABER_MN) || 0) === 0) {
                        item.CAN_DEBE_MN = redondear4((parseFloat(item.CAN_DEBE_ME) || 0) * tcNum);
                        item.CAN_HABER_MN = redondear4((parseFloat(item.CAN_HABER_ME) || 0) * tcNum);
                    }
                }
            }
        });

        refrescarTablaDetalle(arrayDetalle);
    });

    $("#fecha_asiento").on('change', function (e) {

        let fecha = $('#fecha_asiento').val();
        let _token = $('#token').val();

        if (fecha === null || fecha.trim() === "") {
            crearNotificacion('No hay fecha seleccionada')
            return false;
        }

        $.ajax({
            type: "POST",
            url: carpeta + "/obtener-periodo-tipo-cambio",
            data: {_token: _token, fecha: fecha},
            success: function (res) {
                debugger;
                $('#tipo_cambio_asiento').val(res.tipoCambio);

                window.selects['anio_asiento'].setSelected(res.anio.trim());
                $('#anio_asiento').trigger('change');

                setTimeout(function () {
                    window.selects['periodo_asiento'].setSelected(res.periodo.trim())
                    $('#periodo_asiento').trigger('change');
                }, 1000);

            },
            error: function (res) {
                debugger;
                error500(res);
            }
        });

    });

    $(".btn-guardar-asiento").on('click', function () {

        event.preventDefault();
        let _token = $('#token').val();
        let operacion = $('#operacion').val();
        let arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        let arrayCabecera = JSON.parse(document.getElementById("asiento_cabecera_compra").value);
        let anio_asiento = $("#anio_asiento").val();
        let periodo_asiento = $("#periodo_asiento").val();
        let comprobante_asiento = $("#comprobante_asiento").val();
        let moneda_id_editar = $("#moneda_asiento").val();
        let tc_editar = $("#tipo_cambio_asiento").val();
        let proveedor_asiento = $("#empresa_asiento").val();
        let tipo_asiento = $("#tipo_asiento").val();
        let fecha_asiento = $("#fecha_asiento").val();
        let tipo_comprobante = $("#tipo_documento_asiento").val();
        let serie_comprobante = $("#serie_asiento").val();
        let numero_comprobante = $("#numero_asiento").val();
        let tipo_comprobante_ref = $("#tipo_documento_ref").val();
        let serie_comprobante_ref = $("#serie_ref_asiento").val();
        let numero_comprobante_ref = $("#numero_ref_asiento").val();
        let glosa_asiento = $("#glosa_asiento").val();
        let tipo_descuento = $("#tipo_descuento_asiento").val();
        let constancia_des = $("#const_detraccion_asiento").val();
        let fecha_des = $("#fecha_detraccion_asiento").val();
        let porcentaje_des = $("#porcentaje_detraccion").val();
        let total_des = $("#total_detraccion_asiento").val();

        let table = $('#asientodetalle').DataTable();

        let totalDebeMNStr = $(table.column(3).footer()).text().trim();
        let totalHaberMNStr = $(table.column(4).footer()).text().trim();
        let totalDebeMEStr = $(table.column(5).footer()).text().trim();
        let totalHaberMEStr = $(table.column(6).footer()).text().trim();

        let totalDebeMN = parseFloat(totalDebeMNStr.replace(/[\$,]/g, '')) || 0;
        let totalHaberMN = parseFloat(totalHaberMNStr.replace(/[\$,]/g, '')) || 0;
        let totalDebeME = parseFloat(totalDebeMEStr.replace(/[\$,]/g, '')) || 0;
        let totalHaberME = parseFloat(totalHaberMEStr.replace(/[\$,]/g, '')) || 0;

        let difMN = redondear4(Math.abs(totalDebeMN - totalHaberMN));
        let difME = redondear4(Math.abs(totalDebeME - totalHaberME));

        if (moneda_id_editar === 'MON0000000000002') {
            // Asiento en Dólares: Debe y Haber en ME deben cuadrar estrictamente (tolerancia max 0.01)
            if (difME > 0.01) {
                crearNotificacion('El asiento no cuadra: verifique los totales de moneda extranjera en el debe y haber (Diferencia: ' + (totalDebeME - totalHaberME).toFixed(4) + ')');
                return false;
            }
            if (difMN > 0.10) {
                crearNotificacion('El asiento no cuadra: verifique los totales de moneda nacional en el debe y haber (Diferencia: ' + (totalDebeMN - totalHaberMN).toFixed(4) + ')');
                return false;
            }
            // Ajustar pequeña diferencia de redondeo de tipo de cambio en MN si es menor o igual a 0.10
            if (difMN > 0 && difMN <= 0.10) {
                let difRealMN = redondear4(totalDebeMN - totalHaberMN);
                for (let i = arrayDetalle.length - 1; i >= 0; i--) {
                    let it = arrayDetalle[i];
                    if (parseInt(it.COD_ESTADO) === 1) {
                        if (parseFloat(it.CAN_HABER_MN) > 0) {
                            it.CAN_HABER_MN = redondear4(parseFloat(it.CAN_HABER_MN) + difRealMN);
                            break;
                        } else if (parseFloat(it.CAN_DEBE_MN) > 0) {
                            it.CAN_DEBE_MN = redondear4(parseFloat(it.CAN_DEBE_MN) - difRealMN);
                            break;
                        }
                    }
                }
                refrescarTablaDetalle(arrayDetalle);
            }
        } else {
            // Asiento en Soles: Debe y Haber en MN deben cuadrar estrictamente (tolerancia max 0.01)
            if (difMN > 0.01) {
                crearNotificacion('El asiento no cuadra: verifique los totales de moneda nacional en el debe y haber (Diferencia: ' + (totalDebeMN - totalHaberMN).toFixed(4) + ')');
                return false;
            }
            if (difME > 0.10) {
                crearNotificacion('El asiento no cuadra: verifique los totales de moneda extranjera en el debe y haber (Diferencia: ' + (totalDebeME - totalHaberME).toFixed(4) + ')');
                return false;
            }
            // Ajustar pequeña diferencia de conversión en ME si es menor o igual a 0.10
            if (difME > 0 && difME <= 0.10) {
                let difRealME = redondear4(totalDebeME - totalHaberME);
                for (let i = arrayDetalle.length - 1; i >= 0; i--) {
                    let it = arrayDetalle[i];
                    if (parseInt(it.COD_ESTADO) === 1) {
                        if (parseFloat(it.CAN_HABER_ME) > 0) {
                            it.CAN_HABER_ME = redondear4(parseFloat(it.CAN_HABER_ME) + difRealME);
                            break;
                        } else if (parseFloat(it.CAN_DEBE_ME) > 0) {
                            it.CAN_DEBE_ME = redondear4(parseFloat(it.CAN_DEBE_ME) - difRealME);
                            break;
                        }
                    }
                }
                refrescarTablaDetalle(arrayDetalle);
            }
        }

        // Array de campos obligatorios
        let campos = [
            {nombre: "Anio", valor: anio_asiento},
            {nombre: "Periodo", valor: periodo_asiento},
            {nombre: "Moneda", valor: moneda_id_editar},
            {nombre: "Tipo de Cambio", valor: tc_editar},
            {nombre: "Tipo Asiento", valor: tipo_asiento},
            {nombre: "Fecha", valor: fecha_asiento},
        ];

        // Solo para Compras y Ventas son estrictamente requeridos Comprobante, Proveedor, Tipo Doc, Serie y Número
        if (tipo_asiento === 'TAS0000000000004' || tipo_asiento === 'TAS0000000000003') {
            campos.push(
                {nombre: "Comprobante", valor: comprobante_asiento},
                {nombre: "Proveedor", valor: proveedor_asiento},
                {nombre: "Tipo Comprobante", valor: tipo_comprobante},
                {nombre: "Serie", valor: serie_comprobante},
                {nombre: "Número", valor: numero_comprobante}
            );
        }

        // Recorremos y validamos
        for (let campo of campos) {
            if (!campo.valor || campo.valor === "") {
                crearNotificacion('El campo ' + campo.nombre + ' no puede estar vacío.');
                return false; // Detiene la ejecución
            }
        }

        let base_imponible = 0.0000;
        let base_imponible_10 = 0.0000;
        let base_ivap = 0.0000;
        let base_inafecto = 0.0000;
        let base_exonerado = 0.0000;
        let total_igv = 0.0000;
        let total_ivap = 0.0000;
        let no_existe_cuenta_contable = false;

        // Recorrerlo
        arrayDetalle.forEach(item => {
            if (parseInt(item.COD_ESTADO) === 1) {
                if (
                    (!item.COD_CUENTA_CONTABLE || item.COD_CUENTA_CONTABLE.toString().trim() === '') &&
                    (!item.TXT_CUENTA_CONTABLE || item.TXT_CUENTA_CONTABLE.toString().trim() === '')
                ) {
                    no_existe_cuenta_contable = true;
                }
                switch (item.COD_DOC_CTBLE_REF) {
                    case 'AIGV':
                        if (item.COD_ORDEN_REF === '18') {
                            if (moneda_id_editar !== 'MON0000000000001') {
                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                            } else {
                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                            }
                        } else if (item.COD_ORDEN_REF === '10' || item.COD_ORDEN_REF === '10.5') {
                            if (moneda_id_editar !== 'MON0000000000001') {
                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                            } else {
                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                            }
                        }
                        break;
                    case 'IIGV':
                    case 'IIVAP':
                        if (moneda_id_editar !== 'MON0000000000001') {
                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                        } else {
                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                        }
                        break;
                    case 'EIGV':
                    case 'EIVAP':
                        if (moneda_id_editar !== 'MON0000000000001') {
                            base_exonerado = base_exonerado + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                        } else {
                            base_exonerado = base_exonerado + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                        }
                        break;
                    case 'AIVAP':
                        if (item.COD_ORDEN_REF === '4') {
                            if (moneda_id_editar !== 'MON0000000000001') {
                                base_ivap = base_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                            } else {
                                base_ivap = base_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                            }
                        }
                        break;
                }
                if (/^4011/.test(item.TXT_CUENTA_CONTABLE)) {
                    if (moneda_id_editar !== 'MON0000000000001') {
                        total_igv = total_igv + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                    } else {
                        total_igv = total_igv + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                    }
                }
                if (/^4018/.test(item.TXT_CUENTA_CONTABLE)) {
                    if (moneda_id_editar !== 'MON0000000000001') {
                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                    } else {
                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                    }
                }
            }
        });

        if (no_existe_cuenta_contable) {
            crearNotificacion('Revisa el detalle del asiento existe lineas sin cuenta contable');
            return false; // Detiene la ejecución
        }

        arrayCabecera.forEach(item => {
            item.COD_CATEGORIA_MONEDA = moneda_id_editar;
            item.CAN_TIPO_CAMBIO = Number(tc_editar.toString().replaceAll(/[\$,]/g, "")) || 0;
            item.FEC_ASIENTO = (fecha_asiento && fecha_asiento.trim() !== '') ? fecha_asiento : new Date().toISOString().split('T')[0];
            item.COD_PERIODO = periodo_asiento;
            item.COD_EMPR_CLI = proveedor_asiento;
            item.COD_CATEGORIA_TIPO_ASIENTO = tipo_asiento;
            item.COD_CATEGORIA_TIPO_DOCUMENTO = tipo_comprobante;
            item.NRO_SERIE = serie_comprobante;
            item.NRO_DOC = numero_comprobante;
            item.COD_CATEGORIA_TIPO_DOCUMENTO_REF = tipo_comprobante_ref;
            item.NRO_SERIE_REF = serie_comprobante_ref;
            item.NRO_DOC_REF = numero_comprobante_ref;
            item.TXT_GLOSA = glosa_asiento;
            item.COD_CATEGORIA_TIPO_DETRACCION = tipo_descuento;
            item.NRO_DETRACCION = constancia_des;
            item.FEC_DETRACCION = (fecha_des && fecha_des.trim() !== '') ? fecha_des : '1901-01-01';
            item.CAN_DESCUENTO_DETRACCION = Number(porcentaje_des) || 0;
            item.CAN_TOTAL_DETRACCION = Number(total_des) || 0;
            item.TXT_REFERENCIA = (comprobante_asiento && typeof comprobante_asiento === 'string') ? comprobante_asiento.split("-")[0] : (comprobante_asiento || '');
            item.TOTAL_BASE_IMPONIBLE = base_imponible;
            item.TOTAL_BASE_IMPONIBLE_10 = base_imponible_10;
            item.TOTAL_BASE_INAFECTA = base_inafecto;
            item.TOTAL_BASE_EXONERADA = base_exonerado;
            item.TOTAL_IGV = total_igv;
            item.TOTAL_AFECTO_IVAP = base_ivap;
            item.TOTAL_IVAP = total_ivap;

            // Validación de moneda y conversión
            if (moneda_id_editar === 'MON0000000000002') {
                item.COD_CATEGORIA_MONEDA = 'MON0000000000002';
                item.COD_CATEGORIA_MONEDA_CONVERSION = 'MON0000000000002';
                item.TXT_CATEGORIA_MONEDA = 'DOLARES AMERICANOS';
                item.TXT_CATEGORIA_MONEDA_CONVERSION = 'DOLARES';
            } else {
                item.COD_CATEGORIA_MONEDA = 'MON0000000000001';
                item.COD_CATEGORIA_MONEDA_CONVERSION = 'MON0000000000001';
                item.TXT_CATEGORIA_MONEDA = 'SOLES';
                item.TXT_CATEGORIA_MONEDA_CONVERSION = 'SOLES';
            }
        });

        $.confirm({
            title: '¿Confirma el Guardado del Asiento?',
            content: `
                <div style="font-family: inherit; font-size: 14px; line-height: 1.5;">
                    <p>¿Está seguro de que desea guardar este asiento contable con los siguientes datos?</p>
                    <table class="table table-bordered table-sm" style="margin-top: 10px;">
                        <tbody>
                            <tr>
                                <th style="width: 35%; background-color: #f8f9fa;">Año / Periodo</th>
                                <td>${anio_asiento} / ${periodo_asiento}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Fecha Asiento</th>
                                <td>${fecha_asiento}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Comprobante</th>
                                <td>${comprobante_asiento}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Tipo Asiento</th>
                                <td>${$("#tipo_asiento option:selected").text()}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Moneda / T.C.</th>
                                <td>${$("#moneda_asiento option:selected").text()} / ${tc_editar}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Proveedor / Empresa</th>
                                <td>${$("#empresa_asiento option:selected").text() || 'No seleccionado'}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Documento</th>
                                <td>${$("#tipo_documento_asiento option:selected").text()} ${serie_comprobante}-${numero_comprobante}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Glosa</th>
                                <td>${glosa_asiento}</td>
                            </tr>
                            <tr style="border-top: 2px solid #dee2e6;">
                                <th style="background-color: #f8f9fa;">Total MN</th>
                                <td>Debe: <strong>${totalDebeMN}</strong> | Haber: <strong>${totalHaberMN}</strong></td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Total ME</th>
                                <td>Debe: <strong>${totalDebeME}</strong> | Haber: <strong>${totalHaberME}</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            `,
            type: 'blue',
            buttons: {
                confirmar: {
                    text: 'Confirmar',
                    btnClass: 'btn-blue',
                    action: function () {
                        abrircargando("<div class='texto'>Guardando el asiento...<br>Espere por favor</div>");
                        $.ajax({
                            type: "POST",
                            url: carpeta + "/gestion-asiento",
                            data: {
                                _token: _token,
                                cabecera: JSON.stringify(arrayCabecera),
                                detalle: JSON.stringify(arrayDetalle),
                                operacion: operacion
                            },
                            success: function (res) {
                                cerrarcargando();
                                debugger;
                                crearNotificacion(res.mensaje, res.titulo, res.tipo, res.boton);

                                $('#listone').addClass('active');
                                $('#listtwo').removeClass('active');
                                $('#listtree').removeClass('active');
                                $('#astcabgeneral').addClass('active');
                                $('#astcabcomplementario').removeClass('active');
                                $('#astdetgeneral').removeClass('active');
                                $('.pnlasientos').hide();
                                $('#asientoslistanuevo').focus();
                                document.querySelector('.buscarregistrodiario').click();
                            },
                            error: function (res) {
                                cerrarcargando();
                                debugger;
                                crearNotificacion(res.mensaje);
                            }
                        });
                    }
                },
                cancelar: {
                    text: 'Cancelar',
                    btnClass: 'btn-red',
                    action: function () {
                        // Se canceló
                    }
                }
            }
        });
    });

    $('#tipo_igv_id').on('change', function () {
        let ssPorc = window.selects['porc_tipo_igv_id']; // tu instancia Slim
        switch ($(this).val()) {
            case "CTI0000000000002":
            case "CTI0000000000003":
                ssPorc.setSelected('0');
                ssPorc.disable();
                break;

            case "CTI0000000000001":
                ssPorc.setSelected('18');
                ssPorc.enable();
                break;

            default:
                ssPorc.setSelected('');
                ssPorc.disable();
                break;
        }
    });

    $('#tipo_ivap_id').on('change', function () {
        let ssPorc = window.selects['porc_tipo_ivap_id']; // tu instancia Slim
        switch ($(this).val()) {
            case "CTV0000000000002":
            case "CTV0000000000003":
                ssPorc.setSelected('0');
                ssPorc.disable();
                break;

            case "CTV0000000000001":
                ssPorc.setSelected('4');
                ssPorc.enable();
                break;

            default:
                ssPorc.setSelected('');
                ssPorc.disable();
                break;
        }
    });

    $(".btn-regresar-lista").on('click', function (e) {
        $('.tablageneral').toggle("slow");
        $('.editarcuentas').toggle("slow").promise().done(function () {
            $('#asientodetalle').DataTable().columns.adjust();
        });
    });

    $(".btn-registrar-movimiento").on('click', function (e) {

        let cuenta_contable_id = $('#cuenta_contable_id').val();
        let afecto_igv = $('#tipo_igv_id').val();
        let porc_afecto_igv = $('#porc_tipo_igv_id').val();
        let afecto_ivap = $('#tipo_ivap_id').val();
        let porc_afecto_ivap = $('#porc_tipo_ivap_id').val();
        let monto = $('#monto').val();
        monto = monto.replaceAll(/[\$,]/g, "");
        let partida_id = $('#partida_id').val();
        let activo = $('#activo').val();
        let texto = $("#cuenta_contable_id option:selected").text();
        debugger;
        let numero_cuenta = texto.split(" - ")[0];
        let glosa_cuenta = texto.split(" - ")[1];

        let cod_empr_cli_ref = $('#cliente_id_ref').val() || '';
        let txt_empr_cli_ref = '';
        let clienteRefEl = document.querySelector('#cliente_id_ref');
        if (clienteRefEl && clienteRefEl.tomselect && cod_empr_cli_ref) {
            let opt = clienteRefEl.tomselect.options[cod_empr_cli_ref];
            if (opt) {
                txt_empr_cli_ref = opt.nom_empr || opt.text || '';
            } else {
                txt_empr_cli_ref = $("#cliente_id_ref option:selected").text() || '';
            }
        }
        txt_empr_cli_ref = txt_empr_cli_ref.replace(/^\d+\s+/, '').trim();
        let documento_ref = $('#documento_ref').val() || '';

        let asiento_id_editar = $('#asiento_id_editar').val();
        //let form_id_editar = $('#form_id_editar').val();
        let moneda_id_editar = $("#moneda_asiento").val();
        let tc_editar = parseFloat($("#tipo_cambio_asiento").val().toString().replaceAll(/[\$,]/g, "")) || 1;

        let arrayDetalle = null;
        let arrayCabecera = null;
        let can_debe_mn = 0.0000;
        let can_haber_mn = 0.0000;
        let can_debe_me = 0.0000;
        let can_haber_me = 0.0000;
        let ind_producto = 0;

        /*
        if (monto === '' || monto === '0.0000') {
            alerterrorajax("Ingrese un monto");
            return false;
        }*/

        if (afecto_igv !== "" && afecto_ivap !== "") {
            crearNotificacion('La linea modificada no puede estar afecta a IGV y IVAP al mismo tiempo.');
            return false; // Detiene la ejecución
        }

        if (cuenta_contable_id === '') {
            crearNotificacion('Seleccione una cuenta contable.');
            return false; // Detiene la ejecución
        }

        if (partida_id === '') {
            crearNotificacion('Seleccione una partida.');
            return false; // Detiene la ejecución
        }

        switch (afecto_ivap) {
            case 'CTV0000000000001':
                afecto_ivap = 'AIVAP';
                break;
            case 'CTV0000000000002':
                afecto_ivap = 'IIVAP';
                break;
            case 'CTV0000000000003':
                afecto_ivap = 'EIVAP';
                break;
            default:
                afecto_ivap = '';
                break;
        }

        switch (afecto_igv) {
            case 'CTI0000000000001':
                afecto_igv = 'AIGV';
                break;
            case 'CTI0000000000002':
                afecto_igv = 'IIGV';
                break;
            case 'CTI0000000000003':
                afecto_igv = 'EIGV';
                break;
            default:
                afecto_igv = '';
                break;
        }

        switch (afecto_ivap) {
            case 'AIVAP':
                if (porc_afecto_ivap === '' || porc_afecto_ivap === '0') {
                    crearNotificacion("Selecciono Afecto IVAP debe tener porcentaje de IVAP.");
                    return false;
                }
                break;
            case 'IIVAP':
                if (porc_afecto_ivap === '4') {
                    crearNotificacion("Selecciono Inafecto IVAP no puede tener porcentaje de IVAP.");
                    return false;
                }
                break;
            case 'EIVAP':
                if (porc_afecto_ivap === '4') {
                    crearNotificacion("Selecciono Exonerado IVAP no puede tener porcentaje de IVAP.");
                    return false;
                }
                break;
            default:
                if (porc_afecto_ivap === '4') {
                    crearNotificacion("No se selecciono afecto IVAP no puede ingresar porcentaje de IVAP.");
                    return false;
                }
                break;
        }


        switch (afecto_igv) {
            case 'AIGV':
                if (porc_afecto_igv === '' || porc_afecto_igv === '0') {
                    crearNotificacion("Selecciono Afecto debe tener porcentaje de IGV.");
                    return false;
                }
                break;
            case 'IIGV':
                if (porc_afecto_igv === '10' || porc_afecto_igv === '10.5' || porc_afecto_igv === '18') {
                    crearNotificacion("Selecciono Inafecto no puede tener porcentaje de IGV.");
                    return false;
                }
                break;
            case 'EIGV':
                if (porc_afecto_igv === '10' || porc_afecto_igv === '10.5' || porc_afecto_igv === '18') {
                    crearNotificacion("Selecciono Exonerado no puede tener porcentaje de IGV.");
                    return false;
                }
                break;
            default:
                if (porc_afecto_igv === '10' || porc_afecto_igv === '10.5' || porc_afecto_igv === '18') {
                    crearNotificacion("No se selecciono afecto IGV no puede ingresar porcentaje de IGV.");
                    return false;
                }
                break;
        }

        $.confirm({
            title: '¿Confirma el Registro del Movimiento?',
            content: `
                <div style="font-family: inherit; font-size: 14px; line-height: 1.5;">
                    <p>¿Está seguro de que desea registrar este movimiento con los siguientes datos?</p>
                    <table class="table table-bordered table-sm" style="margin-top: 10px;">
                        <tbody>
                            <tr>
                                <th style="width: 35%; background-color: #f8f9fa;">Cuenta Contable</th>
                                <td>${$("#cuenta_contable_id option:selected").text()}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Partida</th>
                                <td>${$("#partida_id option:selected").text()}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Monto</th>
                                <td><strong>${number_format(parseFloat(monto || 0), 2)}</strong></td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Afecto IGV</th>
                                <td>${$('#tipo_igv_id').val() !== '' ? ($('#tipo_igv_id option:selected').text() + ' (' + $('#porc_tipo_igv_id').val() + '%)') : 'No Afecto'}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Afecto IVAP</th>
                                <td>${$('#tipo_ivap_id').val() !== '' ? ($('#tipo_ivap_id option:selected').text() + ' (' + $('#porc_tipo_ivap_id').val() + '%)') : 'No Afecto'}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Estado</th>
                                <td><span class="badge ${activo == '1' ? 'bg-success' : 'bg-danger'}">${$("#activo option:selected").text()}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            `,
            type: 'green',
            buttons: {
                confirmar: {
                    text: 'Confirmar',
                    btnClass: 'btn-green',
                    action: function () {
                        arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);

                        if (moneda_id_editar === 'MON0000000000001') {
                            if (partida_id === 'COP0000000000001') {
                                can_debe_mn = redondear4(parseFloat(monto));
                                can_haber_mn = 0.0000;
                                can_debe_me = redondear4(parseFloat(monto) / tc_editar);
                                can_haber_me = 0.0000;
                            } else {
                                can_debe_mn = 0.0000;
                                can_haber_mn = redondear4(parseFloat(monto));
                                can_debe_me = 0.0000;
                                can_haber_me = redondear4(parseFloat(monto) / tc_editar);
                            }
                        } else {
                            if (partida_id === 'COP0000000000001') {
                                can_debe_mn = redondear4(parseFloat(monto) * tc_editar);
                                can_haber_mn = 0.0000;
                                can_debe_me = redondear4(parseFloat(monto));
                                can_haber_me = 0.0000;
                            } else {
                                can_debe_mn = 0.0000;
                                can_haber_mn = redondear4(parseFloat(monto) * tc_editar);
                                can_debe_me = 0.0000;
                                can_haber_me = redondear4(parseFloat(monto));
                            }
                        }

                        if (afecto_igv !== '') {
                            ind_producto = 1;
                        }

                        let nuevoMovimiento = {
                            "COD_ASIENTO_MOVIMIENTO": asiento_id_editar,
                            "COD_EMPR": "IACHEM0000010394",
                            "COD_CENTRO": "CEN0000000000002",
                            "COD_ASIENTO": "IIBEAC0000000001",
                            "COD_CUENTA_CONTABLE": cuenta_contable_id,
                            "IND_PRODUCTO": ind_producto,
                            "TXT_CUENTA_CONTABLE": numero_cuenta,
                            "TXT_GLOSA": glosa_cuenta,
                            "CAN_DEBE_MN": can_debe_mn,
                            "CAN_HABER_MN": can_haber_mn,
                            "CAN_DEBE_ME": can_debe_me,
                            "CAN_HABER_ME": can_haber_me,
                            "NRO_LINEA": "4",
                            "COD_CUO": "",
                            "IND_EXTORNO": "0",
                            "TXT_TIPO_REFERENCIA": "",
                            "TXT_REFERENCIA": "",
                            "COD_USUARIO_CREA_AUD": "1CIX00000001",
                            "FEC_USUARIO_CREA_AUD": "2025-08-19 14:30:00",
                            "COD_USUARIO_MODIF_AUD": "",
                            "FEC_USUARIO_MODIF_AUD": "2025-08-19 14:30:00",
                            "COD_ESTADO": activo,
                            "COD_DOC_CTBLE_REF": afecto_igv,
                            "COD_ORDEN_REF": porc_afecto_igv,
                            "COD_PRODUCTO": "",
                            "TXT_NOMBRE_PRODUCTO": "",
                            "COD_LOTE": "",
                            "NRO_LINEA_PRODUCTO": "0",
                            "COD_EMPR_CLI_REF": cod_empr_cli_ref,
                            "TXT_EMPR_CLI_REF": txt_empr_cli_ref,
                            "DOCUMENTO_REF": documento_ref,
                            "CODIGO_CONTABLE": ""
                        };

                        arrayDetalle.push(nuevoMovimiento);

                        let base_imponible = 0.0000;
                        let base_imponible_10 = 0.0000;
                        let base_ivap = 0.0000;
                        let base_inafecto = 0.0000;
                        let base_exonerado = 0.0000;
                        let total_igv = 0.0000;
                        let total_ivap = 0.0000;
                        let total = 0.0000;

                        arrayDetalle.forEach(item => {
                            if (parseInt(item.COD_ESTADO) === 1) {
                                switch (item.COD_DOC_CTBLE_REF) {
                                    case 'AIGV':
                                        if (item.COD_ORDEN_REF === '18') {
                                            if (moneda_id_editar !== 'MON0000000000001') {
                                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                            } else {
                                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                            }
                                        } else if (item.COD_ORDEN_REF === '10' || item.COD_ORDEN_REF === '10.5') {
                                            if (moneda_id_editar !== 'MON0000000000001') {
                                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                            } else {
                                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                            }
                                        }
                                        break;
                                    case 'IIGV':
                                    case 'IIVAP':
                                        if (moneda_id_editar !== 'MON0000000000001') {
                                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                        } else {
                                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                        }
                                        break;
                                    case 'EIGV':
                                    case 'EIVAP':
                                        if (moneda_id_editar !== 'MON0000000000001') {
                                            base_exonerado = base_exonerado + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                        } else {
                                            base_exonerado = base_inafecto + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                        }
                                        break;
                                    case 'AIVAP':
                                        if (item.COD_ORDEN_REF === '4') {
                                            if (moneda_id_editar !== 'MON0000000000001') {
                                                base_ivap = base_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                            } else {
                                                base_ivap = base_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                            }
                                        }
                                        break;
                                }
                                if (/^4011/.test(item.TXT_CUENTA_CONTABLE)) {
                                    if (moneda_id_editar !== 'MON0000000000001') {
                                        total_igv = total_igv + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                    } else {
                                        total_igv = total_igv + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                    }
                                }
                                if (/^4018/.test(item.TXT_CUENTA_CONTABLE)) {
                                    if (moneda_id_editar !== 'MON0000000000001') {
                                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                    } else {
                                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                    }
                                }
                            }
                        });

                        total = base_imponible + base_imponible_10 + base_ivap + base_inafecto + base_exonerado + total_igv + total_ivap;

                        arrayCabecera = JSON.parse(document.getElementById("asiento_cabecera_compra").value);
                        arrayCabecera.forEach(item => {
                            item.TOTAL_BASE_IMPONIBLE = base_imponible;
                            item.TOTAL_BASE_IMPONIBLE_10 = base_imponible_10;
                            item.TOTAL_BASE_INAFECTA = base_inafecto;
                            item.TOTAL_BASE_EXONERADA = base_exonerado;
                            item.TOTAL_IGV = total_igv;
                            item.TOTAL_AFECTO_IVAP = base_ivap;
                            item.TOTAL_IVAP = total_ivap;
                        });
                        document.getElementById("asiento_cabecera_compra").value = JSON.stringify(arrayCabecera);
                        refrescarTablaDetalle(arrayDetalle);
                        $("#asientototales tbody tr").each(function () {
                            let fila = $(this);
                            fila.find(".col-base-imponible").text(number_format(base_imponible, 4));
                            fila.find(".col-base-imponible-10").text(number_format(base_imponible_10, 4));
                            fila.find(".col-base-ivap").text(number_format(base_ivap, 4));
                            fila.find(".col-base-inafecto").text(number_format(base_inafecto, 4));
                            fila.find(".col-base-exonerado").text(number_format(base_exonerado, 4));
                            fila.find(".col-igv").text(number_format(total_igv, 4));
                            fila.find(".col-ivap").text(number_format(total_ivap, 4));
                            fila.find(".col-total").text(number_format(total, 4));
                        });
                        $('.tablageneral').toggle("slow");
                        $('.editarcuentas').toggle("slow").promise().done(function () {
                            $('#asientodetalle').DataTable().columns.adjust();
                        });
                    }
                },
                cancelar: {
                    text: 'Cancelar',
                    btnClass: 'btn-red',
                    action: function () {
                        // Se canceló la acción
                    }
                }
            }
        });
    });

    $(".btn-editar-movimiento").on('click', function (e) {

        let cuenta_contable_id = $('#cuenta_contable_id').val();
        let afecto_igv = $('#tipo_igv_id').val();
        let porc_afecto_igv = $('#porc_tipo_igv_id').val();
        let afecto_ivap = $('#tipo_ivap_id').val();
        let porc_afecto_ivap = $('#porc_tipo_ivap_id').val();
        let monto = $('#monto').val();
        monto = monto.replaceAll(/[\$,]/g, "");
        let partida_id = $('#partida_id').val();
        let activo = $('#activo').val();
        let texto = $("#cuenta_contable_id option:selected").text();
        let numero_cuenta = texto.split(" - ")[0];
        let glosa_cuenta = texto.split(" - ")[1];

        let cod_empr_cli_ref = $('#cliente_id_ref').val() || '';
        let txt_empr_cli_ref = '';
        let clienteRefEl = document.querySelector('#cliente_id_ref');
        if (clienteRefEl && clienteRefEl.tomselect && cod_empr_cli_ref) {
            let opt = clienteRefEl.tomselect.options[cod_empr_cli_ref];
            if (opt) {
                txt_empr_cli_ref = opt.nom_empr || opt.text || '';
            } else {
                txt_empr_cli_ref = $("#cliente_id_ref option:selected").text() || '';
            }
        }
        txt_empr_cli_ref = txt_empr_cli_ref.replace(/^\d+\s+/, '').trim();
        let documento_ref = $('#documento_ref').val() || '';

        let asiento_id_editar = $('#asiento_id_editar').val();
        //let form_id_editar = $('#form_id_editar').val();
        let moneda_id_editar = $("#moneda_asiento").val();
        let tc_editar = parseFloat($("#tipo_cambio_asiento").val().toString().replaceAll(/[\$,]/g, "")) || 1;

        let arrayDetalle = null;
        let arrayCabecera = null;
        let can_debe_mn = 0.0000;
        let can_haber_mn = 0.0000;
        let can_debe_me = 0.0000;
        let can_haber_me = 0.0000;

        /*
        if (monto === '' || monto === '0.0000') {
            alerterrorajax("Ingrese un monto");
            return false;
        }*/

        if (afecto_igv !== "" && afecto_ivap !== "") {
            crearNotificacion('La linea modificada no puede estar afecta a IGV y IVAP al mismo tiempo.');
            return false; // Detiene la ejecución
        }

        if (cuenta_contable_id === '') {
            crearNotificacion('Seleccione una cuenta contable.');
            return false; // Detiene la ejecución
        }

        if (partida_id === '') {
            crearNotificacion('Seleccione una partida.');
            return false; // Detiene la ejecución
        }

        switch (afecto_ivap) {
            case 'CTV0000000000001':
                afecto_ivap = 'AIVAP';
                break;
            case 'CTV0000000000002':
                afecto_ivap = 'IIVAP';
                break;
            case 'CTV0000000000003':
                afecto_ivap = 'EIVAP';
                break;
            default:
                afecto_ivap = '';
                break;
        }

        switch (afecto_igv) {
            case 'CTI0000000000001':
                afecto_igv = 'AIGV';
                break;
            case 'CTI0000000000002':
                afecto_igv = 'IIGV';
                break;
            case 'CTI0000000000003':
                afecto_igv = 'EIGV';
                break;
            default:
                afecto_igv = '';
                break;
        }

        switch (afecto_ivap) {
            case 'AIVAP':
                if (porc_afecto_ivap === '' || porc_afecto_ivap === '0') {
                    crearNotificacion("Selecciono Afecto IVAP debe tener porcentaje de IVAP.");
                    return false;
                }
                break;
            case 'IIVAP':
                if (porc_afecto_ivap === '4') {
                    crearNotificacion("Selecciono Inafecto IVAP no puede tener porcentaje de IVAP.");
                    return false;
                }
                break;
            case 'EIVAP':
                if (porc_afecto_ivap === '4') {
                    crearNotificacion("Selecciono Exonerado IVAP no puede tener porcentaje de IVAP.");
                    return false;
                }
                break;
            default:
                if (porc_afecto_ivap === '4') {
                    crearNotificacion("No se selecciono afecto IVAP no puede ingresar porcentaje de IVAP.");
                    return false;
                }
                break;
        }


        switch (afecto_igv) {
            case 'AIGV':
                if (porc_afecto_igv === '' || porc_afecto_igv === '0') {
                    crearNotificacion("Selecciono Afecto debe tener porcentaje de IGV.");
                    return false;
                }
                break;
            case 'IIGV':
                if (porc_afecto_igv === '10' || porc_afecto_igv === '10.5' || porc_afecto_igv === '18') {
                    crearNotificacion("Selecciono Inafecto no puede tener porcentaje de IGV.");
                    return false;
                }
                break;
            case 'EIGV':
                if (porc_afecto_igv === '10' || porc_afecto_igv === '10.5' || porc_afecto_igv === '18') {
                    crearNotificacion("Selecciono Exonerado no puede tener porcentaje de IGV.");
                    return false;
                }
                break;
            default:
                if (porc_afecto_igv === '10' || porc_afecto_igv === '10.5' || porc_afecto_igv === '18') {
                    crearNotificacion("No se selecciono afecto IGV no puede ingresar porcentaje de IGV.");
                    return false;
                }
                break;
        }

        $.confirm({
            title: '¿Confirma la Edición del Movimiento?',
            content: `
                <div style="font-family: inherit; font-size: 14px; line-height: 1.5;">
                    <p>¿Está seguro de que desea guardar los cambios en este movimiento con los siguientes datos?</p>
                    <table class="table table-bordered table-sm" style="margin-top: 10px;">
                        <tbody>
                            <tr>
                                <th style="width: 35%; background-color: #f8f9fa;">Cuenta Contable</th>
                                <td>${$("#cuenta_contable_id option:selected").text()}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Partida</th>
                                <td>${$("#partida_id option:selected").text()}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Monto</th>
                                <td><strong>${number_format(parseFloat(monto || 0), 2)}</strong></td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Afecto IGV</th>
                                <td>${$('#tipo_igv_id').val() !== '' ? ($('#tipo_igv_id option:selected').text() + ' (' + $('#porc_tipo_igv_id').val() + '%)') : 'No Afecto'}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Afecto IVAP</th>
                                <td>${$('#tipo_ivap_id').val() !== '' ? ($('#tipo_ivap_id option:selected').text() + ' (' + $('#porc_tipo_ivap_id').val() + '%)') : 'No Afecto'}</td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f9fa;">Estado</th>
                                <td><span class="badge ${activo == '1' ? 'bg-success' : 'bg-danger'}">${$("#activo option:selected").text()}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            `,
            type: 'blue',
            buttons: {
                confirmar: {
                    text: 'Confirmar',
                    btnClass: 'btn-blue',
                    action: function () {
                        arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);

                        if (moneda_id_editar === 'MON0000000000001') {
                            if (partida_id === 'COP0000000000001') {
                                can_debe_mn = redondear4(parseFloat(monto));
                                can_haber_mn = 0.0000;
                                can_debe_me = redondear4(parseFloat(monto) / tc_editar);
                                can_haber_me = 0.0000;
                            } else {
                                can_debe_mn = 0.0000;
                                can_haber_mn = redondear4(parseFloat(monto));
                                can_debe_me = 0.0000;
                                can_haber_me = redondear4(parseFloat(monto) / tc_editar);
                            }
                        } else {
                            if (partida_id === 'COP0000000000001') {
                                can_debe_mn = redondear4(parseFloat(monto) * tc_editar);
                                can_haber_mn = 0.0000;
                                can_debe_me = redondear4(parseFloat(monto));
                                can_haber_me = 0.0000;
                            } else {
                                can_debe_mn = 0.0000;
                                can_haber_mn = redondear4(parseFloat(monto) * tc_editar);
                                can_debe_me = 0.0000;
                                can_haber_me = redondear4(parseFloat(monto));
                            }
                        }

                        let base_imponible = 0.0000;
                        let base_imponible_10 = 0.0000;
                        let base_ivap = 0.0000;
                        let base_inafecto = 0.0000;
                        let base_exonerado = 0.0000;
                        let total_igv = 0.0000;
                        let total_ivap = 0.0000;
                        let total = 0.0000;

                        arrayDetalle.forEach(item => {
                            if (parseInt(item.COD_ESTADO) === 1) {
                                if (String(item.COD_ASIENTO_MOVIMIENTO || '').trim() === String(asiento_id_editar || '').trim()) {
                                    item.COD_CUENTA_CONTABLE = cuenta_contable_id;
                                    item.TXT_CUENTA_CONTABLE = numero_cuenta;
                                    item.TXT_GLOSA = glosa_cuenta;
                                    item.COD_PRODUCTO = '';
                                    item.TXT_NOMBRE_PRODUCTO = '';
                                    item.COD_LOTE = '';
                                    item.NRO_LINEA_PRODUCTO = '0';
                                    item.CAN_DEBE_MN = can_debe_mn;
                                    item.CAN_HABER_MN = can_haber_mn;
                                    item.CAN_DEBE_ME = can_debe_me;
                                    item.CAN_HABER_ME = can_haber_me;
                                    item.COD_DOC_CTBLE_REF = afecto_igv !== '' ? afecto_igv : afecto_ivap;
                                    item.COD_ORDEN_REF = afecto_igv !== '' ? porc_afecto_igv : porc_afecto_ivap;
                                    item.COD_ESTADO = activo;
                                    item.COD_EMPR_CLI_REF = cod_empr_cli_ref;
                                    item.TXT_EMPR_CLI_REF = txt_empr_cli_ref;
                                    item.DOCUMENTO_REF = documento_ref;
                                }
                                switch (item.COD_DOC_CTBLE_REF) {
                                    case 'AIGV':
                                        if (item.COD_ORDEN_REF === '18') {
                                            if (moneda_id_editar !== 'MON0000000000001') {
                                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                            } else {
                                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                            }
                                        } else if (item.COD_ORDEN_REF === '10' || item.COD_ORDEN_REF === '10.5') {
                                            if (moneda_id_editar !== 'MON0000000000001') {
                                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                            } else {
                                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                            }
                                        }
                                        break;
                                    case 'IIGV':
                                    case 'IIVAP':
                                        if (moneda_id_editar !== 'MON0000000000001') {
                                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                        } else {
                                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                        }
                                        break;
                                    case 'EIGV':
                                    case 'EIVAP':
                                        if (moneda_id_editar !== 'MON0000000000001') {
                                            base_exonerado = base_exonerado + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                        } else {
                                            base_exonerado = base_inafecto + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                        }
                                        break;
                                    case 'AIVAP':
                                        if (item.COD_ORDEN_REF === '4') {
                                            if (moneda_id_editar !== 'MON0000000000001') {
                                                base_ivap = base_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                            } else {
                                                base_ivap = base_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                            }
                                        }
                                        break;
                                }
                                if (/^4011/.test(item.TXT_CUENTA_CONTABLE)) {
                                    if (moneda_id_editar !== 'MON0000000000001') {
                                        total_igv = total_igv + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                    } else {
                                        total_igv = total_igv + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                    }
                                }
                                if (/^4018/.test(item.TXT_CUENTA_CONTABLE)) {
                                    if (moneda_id_editar !== 'MON0000000000001') {
                                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                                    } else {
                                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                                    }
                                }
                            }
                        });

                        total = base_imponible + base_imponible_10 + base_ivap + base_inafecto + base_exonerado + total_igv + total_ivap;

                        arrayCabecera = JSON.parse(document.getElementById("asiento_cabecera_compra").value);
                        arrayCabecera.forEach(item => {
                            item.TOTAL_BASE_IMPONIBLE = base_imponible;
                            item.TOTAL_BASE_IMPONIBLE_10 = base_imponible_10;
                            item.TOTAL_BASE_INAFECTA = base_inafecto;
                            item.TOTAL_BASE_EXONERADA = base_exonerado;
                            item.TOTAL_IGV = total_igv;
                            item.TOTAL_AFECTO_IVAP = base_ivap;
                            item.TOTAL_IVAP = total_ivap;
                        });
                        document.getElementById("asiento_cabecera_compra").value = JSON.stringify(arrayCabecera);
                        refrescarTablaDetalle(arrayDetalle);

                        $("#asientototales tbody tr").each(function () {
                            let fila = $(this);

                            // Actualizar las celdas visibles de la tabla
                            fila.find(".col-base-imponible").text(number_format(base_imponible, 4));
                            fila.find(".col-base-imponible-10").text(number_format(base_imponible_10, 4));
                            fila.find(".col-base-ivap").text(number_format(base_ivap, 4));
                            fila.find(".col-base-inafecto").text(number_format(base_inafecto, 4));
                            fila.find(".col-base-exonerado").text(number_format(base_exonerado, 4));
                            fila.find(".col-igv").text(number_format(total_igv, 4));
                            fila.find(".col-ivap").text(number_format(total_ivap, 4));
                            fila.find(".col-total").text(number_format(total, 4));
                        });

                        $('.tablageneral').toggle("slow");
                        $('.editarcuentas').toggle("slow").promise().done(function () {
                            $('#asientodetalle').DataTable().columns.adjust();
                        });
                    }
                },
                cancelar: {
                    text: 'Cancelar',
                    btnClass: 'btn-red',
                    action: function () {
                        // Se canceló la acción
                    }
                }
            }
        });
    });

    $(".agregar-linea").on('click', function (e) {

        let data_codigo = 'ASTMOV';
        //let data_asiento = $(this).attr("data");
        let data_moneda = document.getElementById("moneda_asiento").value;
        let data_tc = document.getElementById("tipo_cambio_asiento").value;
        //let arrayDetalle = null;
        let data_cuenta_id = '';
        let data_porc_afecto = '';
        let afecto = '';
        let partida = '';
        let monto = 0.0000;

        if (data_moneda === null || data_moneda.trim() === "") {
            crearNotificacion('No hay moneda seleccionada');
            return false;
        }

        if (!data_tc || parseFloat(data_tc) === 0) {
            crearNotificacion('El tipo de cambio no puede ser 0');
            return false;
        }

        let totalFilas = $('#asientodetalle').DataTable().rows().count();

        data_codigo = data_codigo + totalFilas.toString();

        /*
        $('#cuenta_contable_id').val(data_cuenta_id.trim()).trigger('change');
        $('#partida_id').val(partida.trim()).trigger('change');
        $('#tipo_igv_id').val(afecto.trim()).trigger('change');
        $('#porc_tipo_igv_id').val(data_porc_afecto.trim()).trigger('change');
         */
        window.selects['cuenta_contable_id'].setSelected(data_cuenta_id.trim());
        window.selects['partida_id'].setSelected(partida.trim());
        window.selects['tipo_igv_id'].setSelected(afecto.trim());
        window.selects['porc_tipo_igv_id'].setSelected(data_porc_afecto.trim());
        window.selects['tipo_ivap_id'].setSelected(afecto.trim());
        window.selects['porc_tipo_ivap_id'].setSelected(data_porc_afecto.trim());
        $('#cuenta_contable_id').trigger('change');
        $('#partida_id').trigger('change');
        $('#tipo_igv_id').trigger('change');
        $('#porc_tipo_igv_id').trigger('change');
        $('#tipo_ivap_id').trigger('change');
        $('#porc_tipo_ivap_id').trigger('change');
        $('#monto').val(monto);

        $('#asiento_id_editar').val(data_codigo);
        //$('#form_id_editar').val(data_asiento);
        $('#moneda_id_editar').val(data_moneda);
        $('#tc_editar').val(data_tc);
        $('#titulodetalle').text('Registrar Detalle');
        $('.btn-editar-movimiento').hide();
        $('.btn-registrar-movimiento').show();
        $('.tablageneral').toggle("slow");
        $('.editarcuentas').toggle("slow");

    });

    $(document).on('click', ".eliminar-cuenta", function (e) {

        let data_codigo = $(this).parents('.fila').attr('data_codigo');
        //let data_asiento = $(this).parents('.fila').attr('data_asiento');
        let moneda_id_editar = $(this).parents('.fila').attr('data_moneda');
        let arrayDetalle = null;
        let arrayCabecera = null;

        //switch (data_asiento) {
        //    case 'C':
        arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        //        break;
        //}

        let base_imponible = 0.0000;
        let base_imponible_10 = 0.0000;
        let base_ivap = 0.0000;
        let base_inafecto = 0.0000;
        let base_exonerado = 0.0000;
        let total_igv = 0.0000;
        let total_ivap = 0.0000;
        let total = 0.0000;

        // Recorrerlo
        arrayDetalle.forEach(item => {
            if (String(item.COD_ASIENTO_MOVIMIENTO || '').trim() === String(data_codigo || '').trim()) {
                item.COD_ESTADO = '0';
            }
            if (parseInt(item.COD_ESTADO) === 1) {
                switch (item.COD_DOC_CTBLE_REF) {
                    case 'AIGV':
                        if (item.COD_ORDEN_REF === '18') {
                            if (moneda_id_editar !== 'MON0000000000001') {
                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                            } else {
                                base_imponible = base_imponible + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                            }
                        } else if (item.COD_ORDEN_REF === '10' || item.COD_ORDEN_REF === '10.5') {
                            if (moneda_id_editar !== 'MON0000000000001') {
                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                            } else {
                                base_imponible_10 = base_imponible_10 + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                            }
                        }
                        break;
                    case 'IIGV':
                    case 'IIVAP':
                        if (moneda_id_editar !== 'MON0000000000001') {
                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                        } else {
                            base_inafecto = base_inafecto + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                        }
                        break;
                    case 'EIGV':
                    case 'EIVAP':
                        if (moneda_id_editar !== 'MON0000000000001') {
                            base_exonerado = base_exonerado + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                        } else {
                            base_exonerado = base_exonerado + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                        }
                        break;
                    case 'AIVAP':
                        if (moneda_id_editar !== 'MON0000000000001') {
                            base_ivap = base_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                        } else {
                            base_ivap = base_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                        }
                        break;
                }
                if (/^4011/.test(item.TXT_CUENTA_CONTABLE)) {
                    if (moneda_id_editar !== 'MON0000000000001') {
                        total_igv = total_igv + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                    } else {
                        total_igv = total_igv + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                    }
                }
                if (/^4018/.test(item.TXT_CUENTA_CONTABLE)) {
                    if (moneda_id_editar !== 'MON0000000000001') {
                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_ME) + parseFloat(item.CAN_HABER_ME);
                    } else {
                        total_ivap = total_ivap + parseFloat(item.CAN_DEBE_MN) + parseFloat(item.CAN_HABER_MN);
                    }
                }
            }
        });

        total = base_imponible + base_imponible_10 + base_ivap + base_inafecto + base_exonerado + total_igv + total_ivap;

        //switch (data_asiento) {
        //    case 'C':
        arrayCabecera = JSON.parse(document.getElementById("asiento_cabecera_compra").value);
        // Recorrerlo
        arrayCabecera.forEach(item => {
            item.TOTAL_BASE_IMPONIBLE = base_imponible;
            item.TOTAL_BASE_IMPONIBLE_10 = base_imponible_10;
            item.TOTAL_BASE_INAFECTA = base_inafecto;
            item.TOTAL_BASE_EXONERADA = base_exonerado;
            item.TOTAL_IGV = total_igv;
            item.TOTAL_AFECTO_IVAP = base_ivap;
            item.TOTAL_IVAP = total_ivap;
        });
        console.log(arrayCabecera);
        document.getElementById("asiento_cabecera_compra").value = JSON.stringify(arrayCabecera);
        $("#asientototales tbody tr").each(function () {
            let fila = $(this);

            // Actualizar las celdas visibles de la tabla
            fila.find(".col-base-imponible").text(number_format(base_imponible, 4));
            fila.find(".col-base-imponible-10").text(number_format(base_imponible_10, 4));
            fila.find(".col-base-ivap").text(number_format(base_ivap, 4));
            fila.find(".col-base-inafecto").text(number_format(base_inafecto, 4));
            fila.find(".col-base-exonerado").text(number_format(base_exonerado, 4));
            fila.find(".col-igv").text(number_format(total_igv, 4));
            fila.find(".col-ivap").text(number_format(total_ivap, 4));
            fila.find(".col-total").text(number_format(total, 4));

        });
        //        break;
        //}

        refrescarTablaDetalle(arrayDetalle);

        //$(this).closest("tr").remove();

    });

    $(document).on('click', ".editar-cuenta", function (e) {

        let data_codigo = $(this).parents('.fila').attr('data_codigo');
        //let data_asiento = $(this).parents('.fila').attr('data_asiento');
        let data_moneda = $('#moneda_asiento').val() || $(this).parents('.fila').attr('data_moneda') || 'MON0000000000001';
        let tcValStr = $('#tipo_cambio_asiento').val() ? $('#tipo_cambio_asiento').val().toString().replace(/[\$,]/g, '') : '';
        let data_tc = parseFloat(tcValStr) || parseFloat($(this).parents('.fila').attr('data_tc')) || 1;
        let arrayDetalle = null;
        let data_cuenta_id = '';
        let data_debe_mn = 0.0000;
        let data_haber_mn = 0.0000;
        let data_debe_me = 0.0000;
        let data_haber_me = 0.0000;
        let data_afecto = '';
        let data_porc_afecto = '';
        let data_cod_empr_cli_ref = '';
        let data_txt_empr_cli_ref = '';
        let data_documento_ref = '';
        let afecto = '';
        let partida = 'COP0000000000001';
        let monto = 0.0000;

        if (!data_moneda || data_moneda.trim() === "") {
            data_moneda = 'MON0000000000001';
        }

        if (!data_tc || parseFloat(data_tc) === 0) {
            data_tc = 1;
        }

        //switch (data_asiento) {
        //    case 'C':
        arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        //        break;
        //}

        // Recorrerlo
        arrayDetalle.forEach(item => {
            if (String(item.COD_ASIENTO_MOVIMIENTO || '').trim() === String(data_codigo || '').trim()) {
                data_cuenta_id = item.COD_CUENTA_CONTABLE === null ? '' : item.COD_CUENTA_CONTABLE;
                data_debe_mn = item.CAN_DEBE_MN;
                data_haber_mn = item.CAN_HABER_MN;
                data_debe_me = item.CAN_DEBE_ME;
                data_haber_me = item.CAN_HABER_ME;
                data_afecto = item.COD_DOC_CTBLE_REF;
                data_porc_afecto = item.COD_ORDEN_REF;
                data_cod_empr_cli_ref = item.COD_EMPR_CLI_REF ? item.COD_EMPR_CLI_REF.toString().trim() : '';
                data_txt_empr_cli_ref = item.TXT_EMPR_CLI_REF ? item.TXT_EMPR_CLI_REF.toString().trim() : '';
                data_documento_ref = item.DOCUMENTO_REF ? item.DOCUMENTO_REF.toString().trim() : '';
                return; // saltar esta iteración
            }
        });

        switch (data_afecto) {
            case 'AIGV':
                afecto = 'CTI0000000000001';
                break;
            case 'IIGV':
                afecto = 'CTI0000000000002';
                break;
            case 'EIGV':
                afecto = 'CTI0000000000003';
                break;
            case 'AIVAP':
                afecto = 'CTV0000000000001';
                break;
            case 'IIVAP':
                afecto = 'CTV0000000000002';
                break;
            case 'EIVAP':
                afecto = 'CTV0000000000003';
                break;
            default:
                afecto = '';
                break;
        }

        if (parseFloat(data_haber_mn) > 0 || parseFloat(data_haber_me) > 0) {
            partida = 'COP0000000000002';
        }

        if (data_moneda === 'MON0000000000001') {
            monto = parseFloat(data_debe_mn) + parseFloat(data_haber_mn);
        } else {
            monto = parseFloat(data_debe_me) + parseFloat(data_haber_me);
            if (monto === 0 && (parseFloat(data_debe_mn) > 0 || parseFloat(data_haber_mn) > 0)) {
                let tcNum = parseFloat(data_tc) || 1;
                monto = redondear4((parseFloat(data_debe_mn) + parseFloat(data_haber_mn)) / tcNum);
            }
        }

        //$('#cuenta_contable_id').val(data_cuenta_id.trim()).trigger('change');
        //$('#partida_id').val(partida.trim()).trigger('change');
        //$('#tipo_igv_id').val(afecto.trim()).trigger('change');
        //$('#porc_tipo_igv_id').val(data_porc_afecto.trim()).trigger('change');

        let tipo_igv_val = '';
        let porc_igv_val = '';
        let tipo_ivap_val = '';
        let porc_ivap_val = '';

        if (data_afecto === 'AIGV' || data_afecto === 'IIGV' || data_afecto === 'EIGV') {
            tipo_igv_val = afecto;
            porc_igv_val = data_porc_afecto;
        } else if (data_afecto === 'AIVAP' || data_afecto === 'IIVAP' || data_afecto === 'EIVAP') {
            tipo_ivap_val = afecto;
            porc_ivap_val = data_porc_afecto;
        }

        window.selects['cuenta_contable_id'].setSelected(data_cuenta_id.trim());
        window.selects['partida_id'].setSelected(partida.trim());
        window.selects['tipo_igv_id'].setSelected(tipo_igv_val.trim());
        window.selects['tipo_ivap_id'].setSelected(tipo_ivap_val.trim());

        $('#cuenta_contable_id').trigger('change');
        $('#partida_id').trigger('change');
        $('#tipo_igv_id').trigger('change');
        $('#tipo_ivap_id').trigger('change');

        if (porc_igv_val !== '') {
            window.selects['porc_tipo_igv_id'].setSelected(porc_igv_val.trim());
        } else {
            window.selects['porc_tipo_igv_id'].setSelected('');
        }
        if (porc_ivap_val !== '') {
            window.selects['porc_tipo_ivap_id'].setSelected(porc_ivap_val.trim());
        } else {
            window.selects['porc_tipo_ivap_id'].setSelected('');
        }
        $('#porc_tipo_igv_id').trigger('change');
        $('#porc_tipo_ivap_id').trigger('change');

        $('#monto').val(monto);
        $('#documento_ref').val(data_documento_ref);

        let clienteRefEl = document.querySelector('#cliente_id_ref');
        if (clienteRefEl && clienteRefEl.tomselect) {
            if (data_cod_empr_cli_ref) {
                clienteRefEl.tomselect.addOption({
                    id: data_cod_empr_cli_ref,
                    text: data_txt_empr_cli_ref || data_cod_empr_cli_ref
                });
                clienteRefEl.tomselect.setValue(data_cod_empr_cli_ref);
            } else {
                clienteRefEl.tomselect.clear();
            }
        } else {
            $('#cliente_id_ref').val(data_cod_empr_cli_ref).trigger('change');
        }

        $('#asiento_id_editar').val(data_codigo);
        //$('#form_id_editar').val(data_asiento);
        $('#moneda_id_editar').val(data_moneda);
        $('#tc_editar').val(data_tc);
        $('#titulodetalle').text('Modificar Detalle');
        $('.btn-registrar-movimiento').hide();
        $('.btn-editar-movimiento').show();
        $('.tablageneral').toggle("slow");
        $('.editarcuentas').toggle("slow");

    });

    $("#anio_asiento").on('change', function (e) {

        if (e && e.preventDefault) e.preventDefault();
        let anio = $('#anio_asiento').val();
        let _token = $('#token').val();

        let lastAnio = $(this).data('last-loaded-anio') || '';
        if (anio === lastAnio) {
            return false;
        }
        $(this).data('last-loaded-anio', anio);

        //validacioones
        if (anio == '') {
            crearNotificacion("Seleccione un anio.");
            return false;
        }
        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa-asiento", "ajax_anio_asiento")

    });

    $('#tipo_asiento').on('change', function () {
        if ($(this).val() === "TAS0000000000003" || $(this).val() === "TAS0000000000004") {
            $('#asientototales').show();
        } else {
            $('#asientototales').hide();
        }
    });

    $("#porcentaje_detraccion").on('keypress keyup keydown change', function (e) {

        let total_documento = $('#total_xml').val().replace(',', '');
        let porc_descuento = $(this).val().replace(',', '');
        let total = parseFloat(total_documento) * parseFloat(porc_descuento) / 100;
        $('#total_detraccion_asiento').val(Math.round(total));

    });

    $("#tipo_descuento_asiento").on('change', function (e) {

        if (e && e.preventDefault) e.preventDefault();
        let tipo_descuento = $('#tipo_descuento_asiento').val();

        if (tipo_descuento === 'DCT0000000000002') {
            $('#porcentaje_detraccion').prop('disabled', false);
            $('#const_detraccion_asiento').prop('disabled', false);
            $('#fecha_detraccion_asiento').prop('disabled', false);
            $('#porcentaje_detraccion').val(1.00);
        } else {
            $('#porcentaje_detraccion').prop('disabled', true);
            $('#const_detraccion_asiento').prop('disabled', true);
            $('#fecha_detraccion_asiento').prop('disabled', true);
            $('#porcentaje_detraccion').val(0.00);
            $('#total_detraccion').val(0.00);
        }

    });
//nuevo


});

function verAsiento(data_asiento_cabecera, data_asiento_detalle) {
    const limpiar = (valor, tipo = 'texto') => {
        // Si es null o undefined
        if (valor === null || valor === undefined) {
            if (tipo === 'fecha') return new Date(); // Fecha actual
            if (tipo === 'numero') return 0;
            return '';
        }

        if (tipo === 'numero') {
            let n = parseFloat(valor);
            return isNaN(n) ? 0 : n;
        }

        if (tipo === 'fecha') {
            let d = new Date(valor);
            // Si la fecha es inválida (Invalid Date), devuelve fecha actual
            return isNaN(d.getTime()) ? new Date() : d;
        }

        return valor.toString().trim();
    };

    // Asegurar arrays válidos
    let arrayCabecera = Array.isArray(data_asiento_cabecera)
        ? data_asiento_cabecera
        : (data_asiento_cabecera ? [data_asiento_cabecera] : []);
    let arrayDetalle = Array.isArray(data_asiento_detalle)
        ? data_asiento_detalle
        : (data_asiento_detalle ? [data_asiento_detalle] : []);

    $('#asiento_cabecera_compra').val(JSON.stringify(arrayCabecera));
    $('#asiento_detalle_compra').val(JSON.stringify(arrayDetalle));

    // Mostrar panel de asiento y activar primera pestaña
    $('.pnlasientos').show();
    $('#listone').addClass('active');
    $('#listtwo').removeClass('active');
    $('#listtree').removeClass('active');
    $('#astcabgeneral').addClass('active in');
    $('#astcabcomplementario').removeClass('active in');
    $('#astdetgeneral').removeClass('active in');

    if ($('.editarcuentas').is(':visible')) {
        $('.tablageneral').toggle("slow");
        $('.editarcuentas').toggle("slow").promise().done(function () {
            if ($.fn.DataTable.isDataTable('#asientodetalle')) {
                $('#asientodetalle').DataTable().columns.adjust();
            }
        });
    } else {
        if ($.fn.DataTable.isDataTable('#asientodetalle')) {
            $('#asientodetalle').DataTable().columns.adjust();
        }
    }

    // Scroll suave hacia el panel de asiento
    if ($('.pnlasientos').length && $('.pnlasientos').offset()) {
        $('html, body').animate({
            scrollTop: $('.pnlasientos').offset().top - 20
        }, 300);
    }

    // Crear la fila con atributos y estilos
    let nuevaFila = ``;

    let asiento_id_editar = '';
    let fecha_asiento = new Date();
    let periodo_asiento = '';

    let moneda_id_editar = '';
    let tc_editar = 0.0000;
    let comprobante_asiento = '';
    let proveedor_asiento = '';
    let proveedor_asiento_txt = '';
    let tipo_asiento = '';

    let numero_cuenta = '';
    let glosa_cuenta = '';
    let can_debe_mn = 0.0000;
    let can_haber_mn = 0.0000;
    let can_debe_me = 0.0000;
    let can_haber_me = 0.0000;

    let base_imponible = 0.0000;
    let base_imponible_10 = 0.0000;
    let base_ivap = 0.0000;
    let base_inafecto = 0.0000;
    let base_exonerado = 0.0000;
    let total_igv = 0.0000;
    let total_ivap = 0.0000;
    let total = 0.0000;
    let tipo_comprobante = '';
    let serie_comprobante = '';
    let numero_comprobante = '';
    let tipo_comprobante_ref = '';
    let serie_comprobante_ref = '';
    let numero_comprobante_ref = '';
    let glosa_asiento = '';
    let tipo_descuento = '';
    let constancia_des = '';
    let fecha_des = '';
    let porcentaje_des = '';
    let total_des = '';

    arrayCabecera.forEach(item => {
        // --- TEXTOS / SELECTS ---
        let cod_moneda_orig = limpiar(item.COD_CATEGORIA_MONEDA);
        let cod_moneda_conv = limpiar(item.COD_CATEGORIA_MONEDA_CONVERSION);
        if (cod_moneda_orig === 'MON0000000000002' || cod_moneda_conv === 'MON0000000000002') {
            moneda_id_editar = 'MON0000000000002';
        } else {
            moneda_id_editar = 'MON0000000000001';
        }
        periodo_asiento       = limpiar(item.COD_PERIODO);
        proveedor_asiento     = limpiar(item.COD_EMPR_CLI);
        proveedor_asiento_txt = limpiar(item.TXT_EMPR_CLI);
        tipo_asiento          = limpiar(item.COD_CATEGORIA_TIPO_ASIENTO);
        tipo_comprobante      = limpiar(item.COD_CATEGORIA_TIPO_DOCUMENTO);
        serie_comprobante     = limpiar(item.NRO_SERIE);
        numero_comprobante    = limpiar(item.NRO_DOC);
        tipo_comprobante_ref  = limpiar(item.COD_CATEGORIA_TIPO_DOCUMENTO_REF);
        serie_comprobante_ref = limpiar(item.NRO_SERIE_REF);
        numero_comprobante_ref = limpiar(item.NRO_DOC_REF);
        glosa_asiento         = limpiar(item.TXT_GLOSA);
        tipo_descuento        = limpiar(item.COD_CATEGORIA_TIPO_DETRACCION);
        constancia_des        = limpiar(item.NRO_DETRACCION);
        comprobante_asiento   = limpiar(item.TXT_REFERENCIA);

        // --- FECHAS ---
        fecha_asiento         = limpiar(item.FEC_ASIENTO, 'fecha');
        fecha_des             = limpiar(item.FEC_DETRACCION, 'fecha'); // Detracción

        // --- NÚMEROS / CÁLCULOS ---
        tc_editar             = limpiar(item.CAN_TIPO_CAMBIO, 'numero');
        porcentaje_des        = limpiar(item.CAN_DESCUENTO_DETRACCION, 'numero');
        total_des             = limpiar(item.CAN_TOTAL_DETRACCION, 'numero');

        base_imponible        = limpiar(item.TOTAL_BASE_IMPONIBLE, 'numero');
        base_imponible_10     = limpiar(item.TOTAL_BASE_IMPONIBLE_10, 'numero');
        base_ivap             = limpiar(item.TOTAL_AFECTO_IVAP, 'numero');
        base_inafecto         = limpiar(item.TOTAL_BASE_INAFECTA, 'numero');
        base_exonerado        = limpiar(item.TOTAL_BASE_EXONERADA, 'numero');
        total_igv             = limpiar(item.TOTAL_IGV, 'numero');
        total_ivap            = limpiar(item.TOTAL_IVAP, 'numero');

        // Cálculo final (ahora es 100% seguro contra NaN)
        if(tipo_asiento === 'TAS0000000000004' || tipo_asiento === 'TAS0000000000003'){
            total = base_imponible + base_imponible_10 + base_ivap + base_inafecto + base_exonerado + total_igv + total_ivap;
        }else{
            total = limpiar(item.CAN_TOTAL_DEBE, 'numero');
        }
    });

    $("#asientototales tbody tr").each(function () {
        let fila = $(this);

        // Actualizar las celdas visibles de la tabla
        fila.find(".col-base-imponible").text(number_format(base_imponible, 4));
        fila.find(".col-base-imponible-10").text(number_format(base_imponible_10, 4));
        fila.find(".col-base-ivap").text(number_format(base_ivap, 4));
        fila.find(".col-base-inafecto").text(number_format(base_inafecto, 4));
        fila.find(".col-base-exonerado").text(number_format(base_exonerado, 4));
        fila.find(".col-igv").text(number_format(total_igv, 4));
        fila.find(".col-ivap").text(number_format(total_ivap, 4));
        fila.find(".col-total").text(number_format(total, 4));

    });

    $('#total_xml').val(total);

    let anio = $('#anio').val();
    let anioActual = new Date().getFullYear();

    function safeSetSelect(key, val) {
        if (window.selects && window.selects[key] && typeof window.selects[key].setSelected === 'function') {
            try {
                window.selects[key].setSelected(val);
            } catch (e) {
                console.warn("SlimSelect setSelected error on " + key, e);
            }
        } else {
            $('#' + key).val(val);
        }
    }

    window.periodoParaSeleccionar = periodo_asiento.trim();
    safeSetSelect('anio_asiento', (anio !== undefined && anio !== null && anio !== '') ? anio.toString() : anioActual.toString());
    safeSetSelect('moneda_asiento', moneda_id_editar.trim());

    let empresaEl = document.querySelector('#empresa_asiento');
    if (empresaEl && empresaEl.tomselect) {
        if (proveedor_asiento && proveedor_asiento.trim() !== '') {
            empresaEl.tomselect.addOption({
                id: proveedor_asiento.trim(),
                text: proveedor_asiento_txt ? proveedor_asiento_txt.trim() : proveedor_asiento.trim()
            });
            empresaEl.tomselect.setValue(proveedor_asiento.trim());
        } else {
            empresaEl.tomselect.clear();
        }
    } else {
        $('#empresa_asiento').val(proveedor_asiento.trim());
    }

    safeSetSelect('tipo_asiento', tipo_asiento.trim());
    safeSetSelect('tipo_documento_asiento', tipo_comprobante.trim());
    safeSetSelect('tipo_documento_ref', tipo_comprobante_ref.trim());
    safeSetSelect('tipo_descuento_asiento', tipo_descuento.trim());

    $('#anio_asiento').trigger('change');
    $('#moneda_asiento').trigger('change');
    $('#tipo_asiento').trigger('change');
    $('#tipo_documento_asiento').trigger('change');
    $('#tipo_documento_ref').trigger('change');
    $('#tipo_descuento_asiento').trigger('change');

    $('#comprobante_asiento').val(comprobante_asiento);
    $('#tipo_cambio_asiento').val(tc_editar);

    // Formatear a YYYY-MM-DD
    let fechaFormateada = (fecha_asiento && fecha_asiento instanceof Date && !isNaN(fecha_asiento.getTime()))
        ? fecha_asiento.toISOString().split('T')[0]
        : new Date().toISOString().split('T')[0];

    let fechaDesFormateada = (fecha_des && fecha_des instanceof Date && !isNaN(fecha_des.getTime()))
        ? fecha_des.toISOString().split('T')[0]
        : '';

    $('#fecha_asiento').val(fechaFormateada);
    $('#serie_asiento').val(serie_comprobante);
    $('#numero_asiento').val(numero_comprobante);
    $('#serie_ref_asiento').val(serie_comprobante_ref);
    $('#numero_ref_asiento').val(numero_comprobante_ref);
    $('#glosa_asiento').val(glosa_asiento);

    $('#const_detraccion_asiento').val(constancia_des);
    $('#fecha_detraccion_asiento').val(fechaDesFormateada);
    $('#porcentaje_detraccion').val(porcentaje_des);
    $('#total_detraccion_asiento').val(total_des);

    if (tipo_asiento !== 'TAS0000000000003' && tipo_asiento !== 'TAS0000000000004') {
        $('#asientototales').hide();
    } else {
        $('#asientototales').show();
    }

    refrescarTablaDetalle(arrayDetalle);

    if ($.fn.DataTable.isDataTable('#asientodetalle')) {
        $('#asientodetalle').DataTable().columns.adjust().draw();
    }

    setTimeout(function () {
        safeSetSelect('periodo_asiento', periodo_asiento.trim());
        setTimeout(function () {
            if ($.fn.DataTable.isDataTable('#asientodetalle')) {
                $('#asientodetalle').DataTable().columns.adjust();
            }
        }, 150);
    }, 300);

    cerrarcargando();

}

function redondear4(num) {
    return Math.round((num + Number.EPSILON) * 10000) / 10000;
}

function number_format(num, decimals = 0, decimal_separator = ".", thousands_separator = ",") {
    if (isNaN(num) || num === null) return "0";

    // Asegurar número flotante
    let n = parseFloat(num);

    // Redondear a la cantidad de decimales indicada
    let fixed = n.toFixed(decimals);

    // Separar parte entera y decimal
    let parts = fixed.split(".");

    // Insertar separador de miles en la parte entera
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousands_separator);

    // Unir con el separador de decimales
    return parts.join(decimals > 0 ? decimal_separator : "");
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

function reordenarYRenumerarDetalle(arrayDetalle) {
    // 1. Separamos los activos de los inactivos (eliminados)
    let activos = arrayDetalle.filter(item => parseInt(item.COD_ESTADO) === 1);
    let inactivos = arrayDetalle.filter(item => parseInt(item.COD_ESTADO) !== 1);

    // 2. Ordenamos los activos según las reglas:
    //    - Primero los de ind_producto !== 2
    //    - Segundo los de ind_producto === 2 (destino)
    //    - Dentro de esos, cantidad en Debe primero, luego Haber
    activos.sort(function (a, b) {
        let ind_a = parseInt(a.IND_PRODUCTO) || 0;
        let ind_b = parseInt(b.IND_PRODUCTO) || 0;

        let gp_a = (ind_a === 2) ? 1 : 0;
        let gp_b = (ind_b === 2) ? 1 : 0;

        if (gp_a !== gp_b) {
            return gp_a - gp_b;
        }

        let tieneDebe_a = (parseFloat(a.CAN_DEBE_MN) || 0) > 0 || (parseFloat(a.CAN_DEBE_ME) || 0) > 0;
        let tieneDebe_b = (parseFloat(b.CAN_DEBE_MN) || 0) > 0 || (parseFloat(b.CAN_DEBE_ME) || 0) > 0;

        let side_a = tieneDebe_a ? 0 : 1;
        let side_b = tieneDebe_b ? 0 : 1;

        if (side_a !== side_b) {
            return side_a - side_b;
        }

        // Si son del mismo tipo y grupo, ordenamos por su NRO_LINEA anterior
        return (parseInt(a.NRO_LINEA) || 0) - (parseInt(b.NRO_LINEA) || 0);
    });

    // 3. Reasignamos NRO_LINEA en orden consecutivo empezando de 1
    activos.forEach((item, index) => {
        item.NRO_LINEA = (index + 1).toString();
    });

    // 4. Los inactivos se quedan al final
    return activos.concat(inactivos);
}

function refrescarTablaDetalle(arrayDetalle) {
    const limpiar = (valor, tipo = 'texto') => {
        if (valor === null || valor === undefined) {
            if (tipo === 'fecha') return new Date();
            if (tipo === 'numero') return 0;
            return '';
        }
        if (tipo === 'numero') {
            let n = parseFloat(valor);
            return isNaN(n) ? 0 : n;
        }
        if (tipo === 'fecha') {
            let d = new Date(valor);
            return isNaN(d.getTime()) ? new Date() : d;
        }
        return valor.toString().trim();
    };

    let table = $('#asientodetalle').DataTable();
    table.clear().draw();

    // 1. Ordenar y renumerar el array
    arrayDetalle = reordenarYRenumerarDetalle(arrayDetalle);

    // 2. Guardar en el input oculto
    document.getElementById("asiento_detalle_compra").value = JSON.stringify(arrayDetalle);

    // 3. Renderizar las filas
    let moneda_id_editar = $("#moneda_asiento").val() || '';
    let tc_val = $("#tipo_cambio_asiento").val();
    let tc_editar = tc_val ? parseFloat(tc_val.toString().replace(/[\$,]/g, "")) : 1;

    // Fallback de lectura desde JSON de cabecera si los campos DOM aún están vacíos
    if (!moneda_id_editar || isNaN(tc_editar) || tc_editar === 0) {
        let cabeceraEl = document.getElementById("asiento_cabecera_compra");
        if (cabeceraEl && cabeceraEl.value) {
            try {
                let cab = JSON.parse(cabeceraEl.value);
                if (cab && cab[0]) {
                    if (!moneda_id_editar) {
                        let cod_moneda_orig = cab[0].COD_CATEGORIA_MONEDA || '';
                        let cod_moneda_conv = cab[0].COD_CATEGORIA_MONEDA_CONVERSION || '';
                        if (cod_moneda_orig === 'MON0000000000002' || cod_moneda_conv === 'MON0000000000002') {
                            moneda_id_editar = 'MON0000000000002';
                        } else {
                            moneda_id_editar = 'MON0000000000001';
                        }
                    }
                    if (isNaN(tc_editar) || tc_editar === 0) {
                        tc_editar = parseFloat(cab[0].CAN_TIPO_CAMBIO) || 1;
                    }
                }
            } catch(e) {}
        }
    }
    if (isNaN(tc_editar) || tc_editar === 0) {
        tc_editar = 1;
    }

    arrayDetalle.forEach(item => {
        if (parseInt(limpiar(item.COD_ESTADO, 'numero')) === 1) {
            let ind_producto = parseInt(limpiar(item.IND_PRODUCTO, 'numero'));
            let acciones = '';
            let claseFila = (ind_producto === 2) ? 'bg-destino' : '';

            if (ind_producto !== 2) {
                acciones = `
                    <span class="mdi mdi-edit cursor editar-cuenta text-primary" style="cursor: pointer;">Editar</span>
                    <span class="mdi mdi-delete cursor eliminar-cuenta text-danger ms-3" style="cursor: pointer; margin-left: 10px;">Eliminar</span>
                `;
            } else {
                acciones = `<span class="texto-blanco">Destino</span>`;
            }

            let asiento_id_editar = limpiar(item.COD_ASIENTO_MOVIMIENTO);
            let numero_cuenta     = limpiar(item.TXT_CUENTA_CONTABLE);
            let glosa_cuenta      = limpiar(item.TXT_GLOSA);

            let can_debe_mn  = limpiar(item.CAN_DEBE_MN, 'numero');
            let can_haber_mn = limpiar(item.CAN_HABER_MN, 'numero');
            let can_debe_me  = limpiar(item.CAN_DEBE_ME, 'numero');
            let can_haber_me = limpiar(item.CAN_HABER_ME, 'numero');

            let nuevaFila = `
                <tr class="fila ${claseFila}" data_codigo="${asiento_id_editar}"
                    data_moneda="${moneda_id_editar}" data_tc="${tc_editar}">
                    <td class="col-codigo">${asiento_id_editar}</td>
                    <td class="col-cuenta">${numero_cuenta}</td>
                    <td class="col-glosa">${glosa_cuenta}</td>
                    <td class="col-debe-mn" style="text-align: right">${number_format(can_debe_mn, 4)}</td>
                    <td class="col-haber-mn" style="text-align: right">${number_format(can_haber_mn, 4)}</td>
                    <td class="col-debe-me" style="text-align: right">${number_format(can_debe_me, 4)}</td>
                    <td class="col-haber-me" style="text-align: right">${number_format(can_haber_me, 4)}</td>
                    <td>${acciones}</td>
                </tr>
            `;

            table.row.add($(nuevaFila)).draw(false);
        }
    });

    table.columns.adjust().draw();
}

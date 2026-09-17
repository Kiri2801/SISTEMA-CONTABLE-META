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

    var carpeta = $("#carpeta").val();

    $(".comprasrecalculo").on('click', '.btn-upload', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_id = $('#periodo_id').val();
        let opcion = $('#opcion').val();

        if (opcion === 1) {
            if (anio === '') {
                alerterrorajax("Seleccione un año.");
                return false;
            }

            if (periodo_id === '') {
                alerterrorajax("Seleccione un periodo.");
                return false;
            }
        }

        abrircargando();

    });

    $(".comprasrecalculo").on('click', '.buscarcomprasmigracion', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_id = $('#periodo_id').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            periodo_id: periodo_id,
            idopcion: idopcion,
        };

        ajax_normal(data, "/ajax-listado-compras-migracion");

    });

    $(".compras").on('click', '.cargando', function () {
        abrircargando();
    });


    $(".compras").on('dblclick', '.dobleclickpc', function (e) {

        var _token = $('#token').val();
        var asiento_id = $(this).attr('data_asiento_id');
        var idopcion = $('#idopcion').val();

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
            "modal-detalle-asiento", "modal-detalle-asiento-container");

    });

    $(".compras").on('click', '.buscarreversion', function () {

        event.preventDefault();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            periodo_id: periodo_id,
            idopcion: idopcion,
        };
        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        ajax_normal(data, "/ajax-reversion-diario");

    });

    /*
        $(".compras").on('click', '.agregacuentacontable', function () {

            var _token = $('#token').val();
            var anio = $('#anio').val();
            var periodo_id = $('#periodo_id').val();
            var idopcion = $('#idopcion').val();
            if (anio == '') {
                alerterrorajax("Seleccione un anio.");
                return false;
            }
            if (periodo_id == '') {
                alerterrorajax("Seleccione un periodo.");
                return false;
            }

            data = {
                _token: _token,
                anio: anio,
                periodo_id: periodo_id,
                idopcion: idopcion
            };

            ajax_modal(data, "/ajax-modal-reversion-cuenta-contable",
                "modal-configuracion-reversion-cuenta-contable", "modal-configuracion-reversion-cuenta-contable-container");

        });


        $(".compras").on('click', '.btn-regresar-lista', function (e) {
            $('.tablageneral').toggle("slow");
            $('.editarcuentas').toggle("slow");
        });


        $(".compras").on('click', '.editar-cuenta', function (e) {

            var _token = $('#token').val();

            data_id = $(this).parents('.fila').attr('data_id');
            data_cuenta_id = $(this).parents('.fila').attr('data_cuenta_id');
            data_debe_mn = $(this).parents('.fila').attr('data_debe_mn');
            data_haber_mn = $(this).parents('.fila').attr('data_haber_mn');
            data_debe_me = $(this).parents('.fila').attr('data_debe_me');
            data_haber_me = $(this).parents('.fila').attr('data_haber_me');
            data_moneda = $(this).parents('.fila').attr('data_moneda');
            data_registro = $(this).parents('.fila').attr('data_registro');
            data_afecto = $(this).parents('.fila').attr('data_afecto');
            data_porc_afecto = $(this).parents('.fila').attr('data_porc_afecto');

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
                default:
                    afecto = '';
                    break;
            }

            if (data_registro === 'editar') {
                partida = 'COP0000000000001';
                if (parseFloat(data_haber_mn) > 0) {
                    partida = 'COP0000000000002';
                }
            } else {
                partida = '';
            }

            if (data_registro === 'editar') {
                monto = parseFloat(data_debe_me) + parseFloat(data_haber_me);
                if (data_moneda == 'MON0000000000001') {
                    monto = parseFloat(data_debe_mn) + parseFloat(data_haber_mn);
                }
            } else {
                monto = 0;
            }


            $('#cuenta_contable_id').val(data_cuenta_id.trim()).trigger('change');
            $('#partida_id').val(partida.trim()).trigger('change');
            $('#tipo_igv_id').val(afecto.trim()).trigger('change');
            $('#porc_tipo_igv_id').val(data_porc_afecto.trim()).trigger('change');
            $('#monto').val(monto);
            $('#asiento_movimiento_id').val(data_id);
            $('#partida_id').val(partida);
            $('#accion').val(data_registro);

            $('.tablageneral').toggle("slow");
            $('.editarcuentas').toggle("slow");


        });


        $(".compras").on('click', '.btn-editar-asiento', function (e) {

            let _token = $('#token').val();
            let cuenta_contable_id = $('#cuenta_contable_id').val();
            let afecto_igv = $('#tipo_igv_id').val();
            let porc_afecto_igv = $('#porc_tipo_igv_id').val();
            let monto = $('#monto').val();
            monto = monto.replace(",", "");
            let anio = $('#anio_configuracion').val();
            let asiento_movimiento_id = $('#asiento_movimiento_id').val();
            let asiento_id_editar = $('#asiento_id_editar').val();
            let partida_id = $('#partida_id').val();
            let activo = $('#activo').val();
            let ruta = $('#ruta').val();
            let accion = $('#accion').val();
            let idopcion = $('#opcion_configuracion').val();
            let periodo_id = $('#periodo_id_configuracion').val();
            let serie = $('#serie_configuracion').val();
            let documento = $('#documento_configuracion').val();


            $('#modal-detalle-asiento-confirmar').niftyModal('hide');

            if (monto == '' || monto == '0.0000') {
                alerterrorajax("Ingrese un monto");
                return false;
            }
            if (cuenta_contable_id == '') {
                alerterrorajax("Seleccione una cuenta contable.");
                return false;
            }

            data = {
                _token: _token,
                cuenta_contable_id: cuenta_contable_id,
                monto: monto,
                asiento_movimiento_id: asiento_movimiento_id,
                asiento_id: asiento_id_editar,
                partida_id: partida_id,
                activo: activo,
                anio: anio,
                idopcion: idopcion,
                accion: accion,
                periodo_id: periodo_id,
                serie: serie,
                documento: documento,
                ruta: ruta,
                afecto_igv: afecto_igv,
                porc_afecto_igv: porc_afecto_igv
            };


            link = "/ajax-editar-asiento-contable-movimiento";

            ajax_modal(data, link,
                "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");


            // $.ajax({
            //     type    :   "POST",
            //     url     :   carpeta+link,
            //     data    :   data,
            //     success: function (data) {

            //         //$('#modal-detalle-asiento-confirmar').niftyModal('hide');
            //         $('.modal-close').click();

            //         cerrarcargando();
            //         actualizarmodal(ruta,asiento_id_editar)

            //     },
            //     error: function (data) {
            //         cerrarcargando();
            //         error500(data);
            //     }
            // });


        });


        $(".compras").on('click', '.generarasiento', function () {

            let fechaemision = $('#fechaemision').val();
            let igv = $('#igv').val();

            if (igv == '' || igv == '0.0000') {
                alerterrorajax("Ingrese un igv");
                return false;
            }
            if (fechaemision == '') {
                alerterrorajax("Seleccione una fecha de emision.");
                return false;
            }

            let asiento_id = $('#asiento_id_configuracion').val();
            let idopcion = $('#opcion_configuracion').val();
            let anio = $('#anio_configuracion').val();
            let periodo_id = $('#periodo_id_configuracion').val();
            let serie = $('#serie_configuracion').val();
            let documento = $('#documento_configuracion').val();
            let _token = $('#token').val();

            let ruta = '/ajax-modal-detalle-asiento-confirmar';

            $('#modal-detalle-asiento-confirmar').niftyModal('hide');

            data = {
                _token: _token,
                asiento_id: asiento_id,
                idopcion: idopcion,
                fechaemision: fechaemision,
                anio: anio,
                periodo_id: periodo_id,
                serie: serie,
                documento: documento,
                igv: igv,
                ruta: ruta,
            };

            ajax_modal(data, "/ajax-modal-cambiar-asiento-fechaemision",
                "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");

        });


        $(".compras").on('click', '.guardarcuentadetraccion', function () {

            var empresa_id = $('#empresa_select').val();
            var sw_acccion = $('#sw_acccion').val();
            if (sw_acccion == '1') {
                if (empresa_id == '') {
                    alerterrorajax("Seleccione una empresa.");
                    return false;
                }
            }
            $('#DOCUMENTO').val(empresa_id);
            return true;

        });*/


    $(".compras").on('click', '.generararchivo', function () {

        event.preventDefault();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var data_archivo = $(this).attr('data_archivo');
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        $('#data_archivo').val(data_archivo);

        $('#formdescargar').submit();

    });

    $(".compras").on('click', '.buscarcompras', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_id = $('#periodo_id').val();
        let serie = $('#serie').val();
        let documento = $('#documento').val();
        let numero = 0;
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }

        if (serie != '') {
            let arrayDeCadenas = serie.split("-");
            console.log(arrayDeCadenas);
            if (arrayDeCadenas.length == 2) {
                if (arrayDeCadenas[0] == '') {
                    serie = "";
                    alerterrorajax("El formato para la serie de documento es F000");
                    return false;
                } else {
                    //serie = arrayDeCadenas[0];
                    numero = parseInt(arrayDeCadenas[0], 10);
                    if (numero == NaN) {
                        serie = "";
                        alerterrorajax("El numero de documento no es un numero valido");
                        return false;
                    } else {
                        serie = numero.toString();
                    }
                }
                if (arrayDeCadenas[1] == '') {
                    documento = "";
                    alerterrorajax("El formato para el correlativo de documento es 00000000");
                    return false;
                } else {
                    numero = parseInt(arrayDeCadenas[1], 10);
                    if (numero == NaN) {
                        documento = "";
                        alerterrorajax("El correlativo de documento no es un numero valido");
                        return false;
                    } else {
                        documento = numero.toString();
                    }
                }
            } else {
                alerterrorajax("El formato para el numero de documento es F000-00000000");
                return false;
            }
        }

        data = {
            _token: _token,
            anio: anio,
            periodo_id: periodo_id,
            serie: serie,
            documento: documento,
            idopcion: idopcion,
        };

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/ajax-listado-compras");

    });

    $(".compras").on('click', '.buscardetracciones', function () {

        event.preventDefault();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var idopcion = $('#idopcion').val();
        var _token = $('#token').val();

        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        data = {
            _token: _token,
            anio: anio,
            periodo_id: periodo_id,
            idopcion: idopcion,
        };
        ajax_normal(data, "/ajax-listado-deposito-masivo-detraccion");

    });


    $(".compras").on('click', '.clistacompras', function () {
        activaTab('listacompras');
    });


    $(".compras").on('change', '#anio', function () {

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

    /*
    $(".compras").on('change', '#anio_asiento', function () {

        event.preventDefault();
        var anio = $('#anio_asiento').val();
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

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa-gc", "ajax_anio_asiento")

    });

    $(".compras").on('change', '#tipo_descuento', function () {

        event.preventDefault();
        var tipo_descuento = $(this).val();

        if (tipo_descuento == '') {
            $('#porcentaje_detraccion').val("0.00");
            $('#total_detraccion').val("0.00");
        } else {
            $('#porcentaje_detraccion').val($('#porcentaje_detraccion').attr('data_valor'));
            $('#total_detraccion').val($('#total_detraccion').attr('data_valor'));
        }

    });


    $(".compras").on('keypress keyup keydown', '#porcentaje_detraccion', function (e) {

        var total_documento = $('#total_documento').val();
        var total = parseFloat(total_documento) * $(this).val() / 100;
        $('#total_detraccion').val(total);

    });*/

    $(".compras").on('click', '.btn-recalcular-asiento', function (e) {

        event.preventDefault();
        let ind_operacion = 'C'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            mostrar_opcion: mostrar_opcion
        };

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/registro-modificacion-asiento");

    });

    $(".compras").on('click', '.btn-modificar-asiento', function (e) {

        event.preventDefault();
        let fecha_emision = $('#fechaemisionperiodo').val();
        let periodo_asiento_id = $('#periodo_asiento_id').val();
        let tipo_descuento = $('#tipo_descuento').val();
        let porcentaje_detraccion = $('#porcentaje_detraccion').val();
        let total_detraccion = $('#total_detraccion').val();
        let ind_operacion = 'M'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        if (fecha_emision === '') {
            alerterrorajax("Seleccione una fecha de asiento.");
            return false;
        }
        if (anio_asiento === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_asiento_id === '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (tipo_descuento === 'DCT0000000000002') {
            if (parseFloat(porcentaje_detraccion) <= 0) {
                alerterrorajax("Porcentaje de la detracción debe ser mayor a 0.");
                return false;
            }
            if (parseFloat(total_detraccion) <= 0) {
                alerterrorajax("Total de la detracción debe ser mayor a 0.");
                return false;
            }
        }

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            fecha_emision_asiento: fecha_emision,
            periodo_asiento_id: periodo_asiento_id,
            tipo_descuento: tipo_descuento,
            porcentaje_detraccion: porcentaje_detraccion,
            total_detraccion: total_detraccion,
            mostrar_opcion: mostrar_opcion
        };

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/registro-modificacion-asiento");

    });

    $(".compras").on('click', '.terminarasiento', function (e) {

        event.preventDefault();
        let ind_operacion = 'T'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            mostrar_opcion: mostrar_opcion
        };

        //ajax_normal_guardar_lista(data, "/registro-modificacion-asiento", "")

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/registro-modificacion-asiento");
    });

    $(".compras").on('click', '.btn-quitar-ivap', function (e) {

        event.preventDefault();
        let ind_operacion = 'QIVAP'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            mostrar_opcion: mostrar_opcion
        };

        //ajax_normal_guardar_lista(data, "/registro-modificacion-asiento", "")

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/modificar-tributo-asiento");
    });

    $(".compras").on('click', '.btn-agregar-ivap', function (e) {

        event.preventDefault();
        let ind_operacion = 'AIVAP'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            mostrar_opcion: mostrar_opcion
        };

        //ajax_normal_guardar_lista(data, "/registro-modificacion-asiento", "")

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/modificar-tributo-asiento");
    });

    $(".compras").on('click', '.btn-quitar-igv', function (e) {

        event.preventDefault();
        let ind_operacion = 'QIGV'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            mostrar_opcion: mostrar_opcion
        };

        //ajax_normal_guardar_lista(data, "/registro-modificacion-asiento", "")

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/modificar-tributo-asiento");
    });

    $(".compras").on('click', '.btn-agregar-igv', function (e) {

        event.preventDefault();
        let ind_operacion = 'AIGV'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            mostrar_opcion: mostrar_opcion
        };

        //ajax_normal_guardar_lista(data, "/registro-modificacion-asiento", "")

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/modificar-tributo-asiento");
    });

    $(".compras").on('click', '.transitoasiento', function (e) {

        event.preventDefault();
        let ind_operacion = 'R'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            mostrar_opcion: mostrar_opcion
        };

        //ajax_normal_guardar_lista(data, "/registro-modificacion-asiento", "")

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/registro-modificacion-asiento");
    });

    $(".compras").on('click', '.anularasiento', function (e) {

        event.preventDefault();
        let ind_operacion = 'A'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let fec_anulacion = $('#fechaanulacion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            fec_anulacion: fec_anulacion,
            mostrar_opcion: mostrar_opcion
        };

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/registro-modificacion-asiento");

        //ajax_normal_combo(data, "/registro-modificacion-asiento", "listajax")

    });

    $(".compras").on('click', '.extornarasiento', function (e) {

        event.preventDefault();
        let ind_operacion = 'E'
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let asiento_id_configuracion = $('#asiento_id_configuracion').val();
        let fec_anulacion = $('#fechaanulacion').val();
        let mostrar_opcion = $('#mostrar_opcion').val();

        data = {
            _token: _token,
            ind_operacion: ind_operacion,
            id_opcion: id_opcion,
            id_asiento: asiento_id_configuracion,
            fec_anulacion: fec_anulacion,
            mostrar_opcion: mostrar_opcion
        };

        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        $('#modelfooter').remove();
        ajax_normal(data, "/registro-modificacion-asiento");

        //ajax_normal_combo(data, "/registro-modificacion-asiento", "listajax")

    });

    $(".compras").on('click', '.btn-guardar-configuracion-reversion', function (e) {

        var anio_asiento = $('#anio_asiento').val();
        var periodo_asiento_id = $('#periodo_asiento_id').val();

        if (anio_asiento == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_asiento_id == '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }

        abrircargando();

        return true;

    });


    $(".compras").on('click', '.clickasientodiariocompra', function (e) {

        var _token = $('#token').val();
        var asiento_id = $(this).attr('data_asiento_id');
        var idopcion = $('#idopcion').val();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var serie = $('#serie').val();
        var documento = $('#documento').val();


        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
            anio: anio,
            periodo_id: periodo_id,
            serie: serie,
            documento: documento,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-diario-compra",
            "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");

    });


    $(".compras").on('click', '.clickasientodiario', function (e) {

        var _token = $('#token').val();
        var asiento_id = $(this).attr('data_asiento_id');
        var idopcion = $('#idopcion').val();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var serie = $('#serie').val();
        var documento = $('#documento').val();
        var ruta = '/ajax-modal-crear-detalle-asiento-diario';

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
            anio: anio,
            periodo_id: periodo_id,
            serie: serie,
            documento: documento,
            ruta: ruta,
        };
        ajax_modal(data, "/ajax-modal-crear-detalle-asiento-diario",
            "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");

    });


    $(".compras").on('click', '.clickcrearasiento', function (e) {

        var _token = $('#token').val();
        var asiento_id = $(this).attr('data_asiento_id');
        var idopcion = $('#idopcion').val();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var serie = $('#serie').val();
        var documento = $('#documento').val();


        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
            anio: anio,
            periodo_id: periodo_id,
            serie: serie,
            documento: documento,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-diario-reversion",
            "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");

    });


    $(".compras").on('click', '.clickasientocompra', function (e) {

        var _token = $('#token').val();
        var asiento_id = $(this).attr('data_asiento_id');
        var idopcion = $('#idopcion').val();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var serie = $('#serie').val();
        var documento = $('#documento').val();
        var ruta = '/ajax-modal-detalle-asiento-confirmar';

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
            anio: anio,
            periodo_id: periodo_id,
            serie: serie,
            documento: documento,
            ruta: ruta,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-confirmar",
            "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");

    });


    $(".compras").on('dblclick', '.dobleclickpcreversion', function (e) {

        var _token = $('#token').val();
        var asiento_id = $(this).attr('data_asiento_id');
        var idopcion = $('#idopcion').val();
        var anio = $('#anio').val();
        var periodo_id = $('#periodo_id').val();
        var serie = $('#serie').val();
        var documento = $('#documento').val();

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
            anio: anio,
            periodo_id: periodo_id,
            serie: serie,
            documento: documento,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-transicion",
            "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");

    });


    $(".compras").on('click', '#confirmarasientos', function (e) {
        e.preventDefault();
        data = dataenviar();
        if (data.length <= 0) {
            alerterrorajax('Seleccione por lo menos un asiento');
            return false;
        }
        var datastring = JSON.stringify(data);
        $('#documentos').val(datastring);

        $('#anio_confirmar').val($('#anio').val());
        $('#periodo_id_confirmar').val($('#periodo_id').val());
        $('#nro_serie_confirmar').val($('#serie').val());
        $('#nro_doc_confirmar').val($('#documento').val());


        abrircargando();
        $("#formgenerarasiento").submit();
    });

    $(".compras").on('click', '.dobleclickpc', function (e) {

        let _token = $('#token').val();
        let asiento_id = $(this).attr('data_asiento_id');
        let ruta = "/modal-detalle-asiento";

        $.ajax({
            type: "POST",
            url: carpeta + ruta,
            data: {_token: _token, asiento_id: asiento_id},
            success: function (res) {
                verAsiento(res.asiento, res.asientomovimiento, res.formulario);
            },
            error: function (res) {
                error500(res);
            }
        });

    });

    $(".compras").on('click', '.dobleclickpcreversion', function (e) {

        let _token = $('#token').val();
        let asiento_id = $(this).attr('data_asiento_id');
        let idopcion = $('#idopcion').val();

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
        };

        //ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
        //    "modal-detalle-asiento", "modal-detalle-asiento-container");
        ajax_normal_combo(data, "/ajax-modal-detalle-asiento-fijo-reversion", "listadetalleajax")

    });

    $(".compras").on('click', '.clickgenerar', function (e) {

        let _token = $('#token').val();
        let asiento_id = $(this).attr('data_asiento_id');
        let data_periodod_id = $('#periodo_id').val();
        let idopcion = $('#idopcion').val();

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
            data_periodod_id: data_periodod_id,
        };

        //ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
        //    "modal-detalle-asiento", "modal-detalle-asiento-container");
        ajax_normal_guardar_lista(data, "/ajax-generar-reversion-igv", "")

    });

    $(".compras").on('click', '.clickquitar', function (e) {

        let _token = $('#token').val();
        let asiento_id = $(this).attr('data_asiento_id');
        let data_periodod_id = $('#periodo_id').val();
        let idopcion = $('#idopcion').val();

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
            data_periodod_id: data_periodod_id
        };

        //ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
        //    "modal-detalle-asiento", "modal-detalle-asiento-container");
        ajax_normal_guardar_lista(data, "/ajax-quitar-reversion-igv", "")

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

        event.preventDefault();

        function ejecutarEliminacion(opcion) {
            abrircargando('Eliminando el asiento...');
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
                    cerrarcargando();
                    debugger;
                    crearNotificacion(res.mensaje, 'SUCCESS', 'green', 'btn-green');

                },
                error: function (res) {
                    cerrarcargando();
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
        $('#compraster').focus();
        document.querySelector('.buscarcompras').click();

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
                    abrircargando('Anulando el asiento...');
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
                            crearNotificacion(res.mensaje, 'SUCCESS', 'green', 'btn-green');

                        },
                        error: function (res) {
                            cerrarcargando();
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
        $('#compraster').focus();
        document.querySelector('.buscarcompras').click();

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
        tc.replaceAll(/[\$,]/g, "");
        let arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        let table = $('#asientodetalle').DataTable();

        if (moneda === null || moneda.trim() === "") {
            crearNotificacion('No hay moneda seleccionada');
            return false;
        }

        if (!tc || parseFloat(tc) === 0) {
            crearNotificacion('El tipo de cambio no puede ser 0');
            return false;
        }

        // Recorrerlo
        arrayDetalle.forEach(item => {
            if (parseInt(item.COD_ESTADO) === 1) {
                if (moneda === 'MON0000000000001') {
                    item.CAN_DEBE_ME = redondear4(parseFloat(item.CAN_DEBE_MN) / parseFloat(tc));
                    item.CAN_HABER_ME = redondear4(parseFloat(item.CAN_HABER_MN) / parseFloat(tc));
                } else {
                    item.CAN_DEBE_MN = redondear4(parseFloat(item.CAN_DEBE_ME) / parseFloat(tc));
                    item.CAN_HABER_MN = redondear4(parseFloat(item.CAN_HABER_ME) / parseFloat(tc));
                }
            }
        });

        document.getElementById("asiento_detalle_compra").value = JSON.stringify(arrayDetalle);

        // Después de actualizar arrayDetalle

        $("#asientodetalle tbody tr").each(function () {
            let fila = $(this);
            let codAsiento = fila.attr('data_codigo');
            arrayDetalle.forEach(item => {
                let asiento_id_editar = item.COD_ASIENTO_MOVIMIENTO;

                if (codAsiento === asiento_id_editar) {
                    // obtenemos el índice de la fila
                    let rowIdx = table.row(fila).index();

                    // actualizamos celdas por columna
                    table.cell(rowIdx, 1).data(item.TXT_CUENTA_CONTABLE);                       // Cuenta
                    table.cell(rowIdx, 2).data(item.TXT_GLOSA);                        // Descripción
                    table.cell(rowIdx, 3).data(number_format(item.CAN_DEBE_MN, 4));       // Debe MN
                    table.cell(rowIdx, 4).data(number_format(item.CAN_HABER_MN, 4));      // Haber MN
                    table.cell(rowIdx, 5).data(number_format(item.CAN_DEBE_ME, 4));       // Debe ME
                    table.cell(rowIdx, 6).data(number_format(item.CAN_HABER_ME, 4));      // Haber ME
                }
            });
        });

        // redibujar la tabla → esto dispara footerCallback y recalcula totales
        table.columns.adjust().draw();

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

        let totalDebeMN = $(table.column(3).footer()).text().trim();
        let totalHaberMN = $(table.column(4).footer()).text().trim();
        let totalDebeME = $(table.column(5).footer()).text().trim();
        let totalHaberME = $(table.column(6).footer()).text().trim();

        //if (moneda_id_editar === 'MON0000000000001') {
        if (totalDebeMN !== totalHaberMN) {
            crearNotificacion('El asiento no cuadra verificar los totales de la moneda nacional en el debe y haber');
            return false; // Detiene la ejecución
        }
        //} else {
        if (totalDebeME !== totalHaberME) {
            crearNotificacion('El asiento no cuadra verificar los totales de la moneda extranjera en el debe y haber');
            return false; // Detiene la ejecución
        }
        //}

        // Array de todos los valores
        let campos = [
            {nombre: "Anio", valor: anio_asiento},
            {nombre: "Periodo", valor: periodo_asiento},
            {nombre: "Comprobante", valor: comprobante_asiento},
            {nombre: "Moneda", valor: moneda_id_editar},
            {nombre: "Tipo de Cambio", valor: tc_editar},
            {nombre: "Proveedor", valor: proveedor_asiento},
            {nombre: "Tipo Asiento", valor: tipo_asiento},
            {nombre: "Fecha", valor: fecha_asiento},
            {nombre: "Tipo Comprobante", valor: tipo_comprobante},
            {nombre: "Serie", valor: serie_comprobante},
            {nombre: "Número", valor: numero_comprobante},
        ];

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
                    item.COD_CUENTA_CONTABLE === null && item.COD_CUENTA_CONTABLE === '' &&
                    item.TXT_CUENTA_CONTABLE === null && item.TXT_CUENTA_CONTABLE === ''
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

        if (no_existe_cuenta_contable) {
            crearNotificacion('Revisa el detalle del asiento existe lineas sin cuenta contable');
            return false; // Detiene la ejecución
        }

        arrayCabecera.forEach(item => {
            item.COD_CATEGORIA_MONEDA = moneda_id_editar;
            item.CAN_TIPO_CAMBIO = Number(tc_editar.replaceAll(/[\$,]/g, "")) || 0;
            item.FEC_ASIENTO = new Date(fecha_asiento);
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
            item.FEC_DETRACCION = new Date(fecha_des);
            item.CAN_DESCUENTO_DETRACCION = Number(porcentaje_des) || 0;
            item.CAN_TOTAL_DETRACCION = Number(total_des) || 0;
            item.TXT_REFERENCIA = comprobante_asiento.split("-")[0];
            item.TOTAL_BASE_IMPONIBLE = base_imponible;
            item.TOTAL_BASE_IMPONIBLE_10 = base_imponible_10;
            item.TOTAL_BASE_INAFECTA = base_inafecto;
            item.TOTAL_BASE_EXONERADA = base_exonerado;
            item.TOTAL_IGV = total_igv;
            item.TOTAL_AFECTO_IVAP = base_ivap;
            item.TOTAL_IVAP = total_ivap;
        });

        let msg = "Guardando el asiento...";
        if (operacion === 'modificar') {
            msg = "Modificando el asiento...";
        } else if (operacion === 'insertar') {
            msg = "Insertando el asiento...";
        }
        abrircargando(msg);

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

            },
            error: function (res) {
                cerrarcargando();
                debugger;
                crearNotificacion(res.mensaje);
            }
        });

        $('#listone').addClass('active');
        $('#listtwo').removeClass('active');
        $('#listtree').removeClass('active');
        $('#astcabgeneral').addClass('active');
        $('#astcabcomplementario').removeClass('active');
        $('#astdetgeneral').removeClass('active');
        $('.pnlasientos').hide();
        $('#compraster').focus();
        document.querySelector('.buscarcompras').click();
    })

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
        $('.editarcuentas').toggle("slow");
        setTimeout(function () {
            $('#asientodetalle').DataTable().columns.adjust().draw();
        }, 3000); // espera medio segundo o el tiempo necesario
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

        let asiento_id_editar = $('#asiento_id_editar').val();
        //let form_id_editar = $('#form_id_editar').val();
        let moneda_id_editar = $('#moneda_id_editar').val();
        let tc_editar = $('#tc_editar').val();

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

        //switch (form_id_editar) {
        //    case 'C':
        arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        //        break;
        //}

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

        // Nuevo objeto con todos los campos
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
            "COD_EMPR_CLI_REF": "",
            "TXT_EMPR_CLI_REF": "",
            "DOCUMENTO_REF": "",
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

        // Recorrerlo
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

        // Crear la fila con atributos y estilos
        let nuevaFila = `
            <tr class="fila" data_codigo="${asiento_id_editar}"
                data_moneda="${moneda_id_editar}" data_tc="${tc_editar}">
                <td class="col-codigo">${asiento_id_editar}</td>
                <td class="col-cuenta">${numero_cuenta}</td>
                <td class="col-glosa">${glosa_cuenta}</td>
                <td class="col-debe-mn" style="text-align: right">${number_format(can_debe_mn, 4)}</td>
                <td class="col-haber-mn" style="text-align: right">${number_format(can_haber_mn, 4)}</td>
                <td class="col-debe-me" style="text-align: right">${number_format(can_debe_me, 4)}</td>
                <td class="col-haber-me" style="text-align: right">${number_format(can_haber_me, 4)}</td>
                <td>
                    <span class="mdi mdi-edit cursor editar-cuenta text-primary">Editar</span>
                    <span class="mdi mdi-delete cursor eliminar-cuenta text-danger ms-3">Eliminar</span>
                </td>
            </tr>
        `;

        let table = $('#asientodetalle').DataTable();

        //switch (form_id_editar) {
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
        document.getElementById("asiento_cabecera_compra").value = JSON.stringify(arrayCabecera);
        document.getElementById("asiento_detalle_compra").value = JSON.stringify(arrayDetalle);
        // Después de actualizar arrayDetalle
        table = $('#asientodetalle').DataTable();
        table.row.add($(nuevaFila)).draw(false);
        table.columns.adjust().draw();
        //$("#asientodetalle tbody").append(nuevaFila);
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
        $('.tablageneral').toggle("slow");
        $('.editarcuentas').toggle("slow");
        setTimeout(function () {
            $('#asientodetalle').DataTable().columns.adjust().draw();
        }, 3000); // espera medio segundo o el tiempo necesario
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
        let moneda_id_editar = $('#moneda_id_editar').val();
        let tc_editar = $('#tc_editar').val();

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

        //switch (form_id_editar) {
        //    case 'C':
        arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);
        //        break;
        //}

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

        // Recorrerlo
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

        let table = $('#asientodetalle').DataTable();

        //switch (form_id_editar) {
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
        document.getElementById("asiento_cabecera_compra").value = JSON.stringify(arrayCabecera);
        document.getElementById("asiento_detalle_compra").value = JSON.stringify(arrayDetalle);
        // Después de actualizar arrayDetalle
        table = $('#asientodetalle').DataTable();

        $("#asientodetalle tbody tr").each(function () {
            let fila = $(this);
            let codAsiento = fila.attr('data_codigo');

            if (codAsiento === asiento_id_editar) {
                // obtenemos el índice de la fila
                let rowIdx = table.row(fila).index();

                // actualizamos celdas por columna
                table.cell(rowIdx, 1).data(numero_cuenta);                       // Cuenta
                table.cell(rowIdx, 2).data(glosa_cuenta);                        // Descripción
                table.cell(rowIdx, 3).data(number_format(can_debe_mn, 4));       // Debe MN
                table.cell(rowIdx, 4).data(number_format(can_haber_mn, 4));      // Haber MN
                table.cell(rowIdx, 5).data(number_format(can_debe_me, 4));       // Debe ME
                table.cell(rowIdx, 6).data(number_format(can_haber_me, 4));      // Haber ME
            }
        });

        // redibujar la tabla → esto dispara footerCallback y recalcula totales
        table.columns.adjust().draw();
        /*
        $("#asientodetalle tbody tr").each(function () {
            let fila = $(this);

            // buscamos en la fila el hidden con el id del asiento
            let codAsiento = fila.attr('data_codigo');

            if (codAsiento === asiento_id_editar) {
                // Actualizar las celdas visibles de la tabla
                fila.find(".col-cuenta").text(numero_cuenta);
                fila.find(".col-glosa").text(glosa_cuenta);
                fila.find(".col-debe-mn").text(number_format(can_debe_mn, 4));
                fila.find(".col-haber-mn").text(number_format(can_haber_mn, 4));
                fila.find(".col-debe-me").text(number_format(can_debe_me, 4));
                fila.find(".col-haber-me").text(number_format(can_haber_me, 4));
            }
        });*/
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
        $('.tablageneral').toggle("slow");
        $('.editarcuentas').toggle("slow");
        setTimeout(function () {
            $('#asientodetalle').DataTable().columns.adjust().draw();
        }, 3000); // espera medio segundo o el tiempo necesario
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
        document.getElementById("asiento_detalle_compra").value = JSON.stringify(arrayDetalle);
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

        let table = $('#asientodetalle').DataTable();
        let row = $(this).closest('tr');
        table.row(row).remove().draw();

        //$(this).closest("tr").remove();

    });

    $(document).on('click', ".editar-cuenta", function (e) {

        let data_codigo = $(this).parents('.fila').attr('data_codigo');
        //let data_asiento = $(this).parents('.fila').attr('data_asiento');
        let data_moneda = $(this).parents('.fila').attr('data_moneda');
        let data_tc = $(this).parents('.fila').attr('data_tc');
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

        if (data_moneda === null || data_moneda.trim() === "") {
            $.alert({
                title: 'Error',
                content: 'No hay moneda seleccionada',
                type: 'red',
                buttons: {
                    ok: {
                        text: 'OK',
                        btnClass: 'btn-red',
                    }
                }
            });
            return false;
        }

        if (!data_tc || parseFloat(data_tc) === 0) {
            $.alert({
                title: 'Error',
                content: 'El tipo de cambio no puede ser 0',
                type: 'red',
                buttons: {
                    ok: {
                        text: 'OK',
                        btnClass: 'btn-red',
                    }
                }
            });
            return false;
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

        if (parseFloat(data_haber_mn) > 0) {
            partida = 'COP0000000000002';
        }

        monto = parseFloat(data_debe_me) + parseFloat(data_haber_me);

        if (data_moneda === 'MON0000000000001') {
            monto = parseFloat(data_debe_mn) + parseFloat(data_haber_mn);
        }

        //$('#cuenta_contable_id').val(data_cuenta_id.trim()).trigger('change');
        //$('#partida_id').val(partida.trim()).trigger('change');
        //$('#tipo_igv_id').val(afecto.trim()).trigger('change');
        //$('#porc_tipo_igv_id').val(data_porc_afecto.trim()).trigger('change');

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

    $("#anio_asiento").on('change', function () {

        event.preventDefault();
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

    $("#tipo_descuento_asiento").on('change', function () {

        event.preventDefault();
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

    if ($('.editarcuentas').is(':visible')) {
        $('.tablageneral').toggle("slow");
        $('.editarcuentas').toggle("slow");
    }
    setTimeout(function () {
        $('#asientodetalle').DataTable().columns.adjust().draw();
    }, 3000); // espera medio segundo o el tiempo necesario

    $('#asiento_cabecera_compra').val(JSON.stringify([data_asiento_cabecera]));
    $('#asiento_detalle_compra').val(JSON.stringify(data_asiento_detalle));

    debugger;

    let arrayCabecera = JSON.parse(document.getElementById("asiento_cabecera_compra").value);
    let arrayDetalle = JSON.parse(document.getElementById("asiento_detalle_compra").value);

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
        moneda_id_editar      = limpiar(item.COD_CATEGORIA_MONEDA);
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
        constancia_des       = limpiar(item.NRO_DETRACCION);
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

    let table = $('#asientodetalle').DataTable();

    table.clear().draw();

    arrayDetalle.forEach(item => {
        // Validamos el estado, si es null o undefined se asume 0 para no entrar al IF
        if (parseInt(limpiar(item.COD_ESTADO, 'numero')) === 1) {

            // --- TEXTOS ---
            asiento_id_editar = limpiar(item.COD_ASIENTO_MOVIMIENTO);
            numero_cuenta     = limpiar(item.TXT_CUENTA_CONTABLE);
            glosa_cuenta      = limpiar(item.TXT_GLOSA);

            // --- NÚMEROS (Importante para number_format) ---
            can_debe_mn  = limpiar(item.CAN_DEBE_MN, 'numero');
            can_haber_mn = limpiar(item.CAN_HABER_MN, 'numero');
            can_debe_me  = limpiar(item.CAN_DEBE_ME, 'numero');
            can_haber_me = limpiar(item.CAN_HABER_ME, 'numero');

            nuevaFila = `
            <tr class="fila" data_codigo="${asiento_id_editar}"
                data_moneda="${moneda_id_editar}" data_tc="${tc_editar}">
                <td class="col-codigo">${asiento_id_editar}</td>
                <td class="col-cuenta">${numero_cuenta}</td>
                <td class="col-glosa">${glosa_cuenta}</td>
                <td class="col-debe-mn" style="text-align: right">${number_format(can_debe_mn, 4)}</td>
                <td class="col-haber-mn" style="text-align: right">${number_format(can_haber_mn, 4)}</td>
                <td class="col-debe-me" style="text-align: right">${number_format(can_debe_me, 4)}</td>
                <td class="col-haber-me" style="text-align: right">${number_format(can_haber_me, 4)}</td>
                <td>
                    <span class="mdi mdi-edit cursor editar-cuenta text-primary">Editar</span>
                    <span class="mdi mdi-delete cursor eliminar-cuenta text-danger ms-3">Eliminar</span>
                </td>
            </tr>
        `;

            table.row.add($(nuevaFila)).draw(false);
        }
    });

    $('#total_xml').val(total);

    debugger;

    let anio = $('#anio').val();

    let anioActual = new Date().getFullYear();

    window.periodoParaSeleccionar = periodo_asiento.trim();
    window.selects['anio_asiento'].setSelected(anio !== undefined && anio !== null ? anio.toString() : anioActual.toString());
    window.selects['moneda_asiento'].setSelected(moneda_id_editar.trim());

    document.querySelector('#empresa_asiento').tomselect.addOption({
        id: proveedor_asiento,
        text: proveedor_asiento_txt
    });
    document.querySelector('#empresa_asiento').tomselect.setValue(proveedor_asiento.trim());

    window.selects['tipo_asiento'].setSelected(tipo_asiento.trim());
    window.selects['tipo_documento_asiento'].setSelected(tipo_comprobante.trim());
    window.selects['tipo_documento_ref'].setSelected(tipo_comprobante_ref.trim());
    window.selects['tipo_descuento_asiento'].setSelected(tipo_descuento.trim());
    $('#anio_asiento').trigger('change');
    $('#moneda_asiento').trigger('change');
    $('#tipo_asiento').trigger('change');
    $('#tipo_documento_asiento').trigger('change');
    $('#tipo_documento_ref').trigger('change');
    $('#tipo_descuento_asiento').trigger('change');

    //$('#anio_asiento').val(anio.toString()).trigger('change');
    $('#comprobante_asiento').val(comprobante_asiento);
    //$('#moneda_asiento').val(moneda_id_editar).trigger('change');
    $('#tipo_cambio_asiento').val(tc_editar);
    //$('#empresa_asiento').val(proveedor_asiento).trigger('change');
    //$('#tipo_asiento').val(tipo_asiento).trigger('change');

    // Formatear a YYYY-MM-DD
    let fechaFormateada = fecha_asiento.toISOString().split('T')[0];

    // Pasar valor al input con jQuery
    $('#fecha_asiento').val(fechaFormateada);
    //$('#tipo_documento_asiento').val(tipo_comprobante).trigger('change');
    $('#serie_asiento').val(serie_comprobante);
    $('#numero_asiento').val(numero_comprobante);
    //$('#tipo_documento_ref').val(tipo_comprobante_ref).trigger('change');
    $('#serie_ref_asiento').val(serie_comprobante_ref);
    $('#numero_ref_asiento').val(numero_comprobante_ref);
    $('#glosa_asiento').val(glosa_asiento);

    //$('#tipo_descuento_asiento').val(tipo_descuento).trigger('change');
    $('#const_detraccion_asiento').val(constancia_des);
    $('#fecha_detraccion_asiento').val(fecha_des);
    $('#porcentaje_detraccion').val(porcentaje_des);
    $('#total_detraccion_asiento').val(total_des);

    if (tipo_asiento !== 'TAS0000000000003' && tipo_asiento !== 'TAS0000000000004') {
        $('#asientototales').hide();
    } else {
        $('#asientototales').show();
    }

    $('.pnlasientos').show();
    $('.pnlasientos').focus();
    // redibujar la tabla → esto dispara footerCallback y recalcula totales
    $('#asientodetalle').DataTable().columns.adjust().draw();

    setTimeout(function () {
        //$('#periodo_asiento').val(periodo_asiento).trigger('change');
        window.selects['periodo_asiento'].setSelected(periodo_asiento.trim())
    }, 1000); // espera medio segundo o el tiempo necesario

    setTimeout(function () {
        $('#asientodetalle').DataTable().columns.adjust().draw();
    }, 3000); // espera medio segundo o el tiempo necesario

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

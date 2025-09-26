$(document).ready(function () {

    var carpeta = $("#carpeta").val();

    $(".comprasrecalculo").on('click', '.btn-upload', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_id = $('#periodo_id').val();
        let opcion = $('#opcion').val();

        if(opcion === 1) {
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

    });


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

    });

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
        let idopcion = $('#idopcion').val();
        let anio = $('#anio').val();
        let periodo_id = $('#periodo_id').val();
        let serie = $('#serie').val();
        let documento = $('#documento').val();
        let ruta = '/ajax-modal-detalle-asiento-confirmar';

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

        //ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
        //    "modal-detalle-asiento", "modal-detalle-asiento-container");
        ajax_normal_combo(data, "/ajax-modal-detalle-asiento-confirmar", "listadetalleajax")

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

    /*
    function activaTab(tab){
        $('.nav-tabs a[href="#' + tab + '"]').tab('show');
    }
    $(".compras").on('dblclick','.dobleclickac', function(e) {
        var _token                  =   $('#token').val();
        var documento_ctble_id      =   $(this).attr('data_documento_ctble_id');
        var idopcion                =   $('#idopcion').val();
        activaTab('asiento');
        data                        =   {
                                            _token                  : _token,
                                            documento_ctble_id      : documento_ctble_id,
                                            idopcion                : idopcion,
                                        };
        ajax_normal_seccion(data,"/ajax-buscar-compra-seleccionada","crearasientoajax");
    });*/

});

function dataenviar() {
    var data = [];
    $(".listatabla tr").each(function () {
        nombre = $(this).find('.input_asignar').attr('id');
        if (nombre != 'todo_asignar') {

            check = $(this).find('.input_asignar');
            asiento_id = $(this).attr('data_asiento_id');

            if ($(check).is(':checked')) {
                data.push({
                    asiento_id: asiento_id
                });
            }
        }
    });
    return data;
}

function actualizarmodal(ruta, asiento_id) {
    var _token = $('#token').val();
    var asiento_id = asiento_id;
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
    ajax_modal_actualizar(data, ruta,
        "modal-detalle-asiento-confirmar", "modal-detalle-asiento-confirmar-container");
}





$(document).ready(function () {

    let carpeta = $("#carpeta").val();
    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();

    $(".situacionfinanciera").on('click', '.descargararchivo', function () {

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

        $('#formdescargar').submit();

    });


    $(".situacionfinanciera").on('click', '.buscarsf', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let reporte = $('#reporte').val();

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
            reporte: reporte,
        };

        ajax_normal(data, "/ajax-buscar-situacion-financiera-operativo");

    });

    $(".situacionfinanciera").on('click', '.compararsf', function () {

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
        if (periodo_fin_id !== periodo_inicio_id) {
            alerterrorajax("La comparación solo se puede dar en un solo periodo");
            return false;
        }

        $('#formdescargar').submit();

    });


    $(".situacionfinanciera").on('change', '#anio', function () {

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


    $(".valerendirprincipal").on('click', '#aprobarvalerendir', function (e) {
        e.preventDefault();

        let _token = $('#token').val();
        let txt_serie = $('#cuenta_id').val();
        let txt_numero = $('#nrodoc').val();
        let fec_autorizacion = $('#fecha').val();
        let cod_contrato = $('#cuenta_id_contrato').val();
        //let sub_cuenta              =   $('#cuenta_id_subcuenta option:selected').text();
        let sub_cuenta = $('#cuenta_id_subcuenta').val();
        let txt_glosa_autorizado = $('#glosaRegistrada').val();
        let tipo_pago_raw = $('input[name="tipo_pago"]:checked').val();
        let tipo_pago = (tipo_pago_raw === 'caja') ? 1 : 0;
        let txt_categoria_banco = $('#nomBanco').val();
        let numero_cuenta = $('#numBanco').val();
        let txt_glosa_aprobado = $('#glosa').val();
        let vale_rendir_id = $('#vale_rendir_id').val();


        $.ajax({
            type: "POST",
            url: carpeta + "/aprobar_vale_rendir",
            data: {
                _token: _token,
                txt_serie: txt_serie,
                txt_numero: txt_numero,
                fec_autorizacion: fec_autorizacion,
                cod_contrato: cod_contrato,
                sub_cuenta: sub_cuenta,
                txt_glosa_autorizado: txt_glosa_autorizado,
                tipo_pago: tipo_pago,
                txt_categoria_banco: txt_categoria_banco,
                numero_cuenta: numero_cuenta,
                txt_glosa_aprobado: txt_glosa_aprobado,
                valerendir_id: vale_rendir_id,
            },

            success: function (data) {
                if (data.error) {
                    const mensaje = data.error.includes("Vale de rendir procesado correctamente")
                        ? "Error en aprobar el vale a rendir"
                        : data.error;

                    alerterrorajax(mensaje);
                    return;
                }

                alertajax("Vale aprobado correctamente.");

                // Envío del correo tras la aprobación
                $.ajax({
                    type: "GET",
                    url: carpeta + "/enviar_correo_aprueba",
                    data: {
                        valerendir_id: vale_rendir_id
                    },
                    success: function () {
                        console.log('Correo de aprobación enviado correctamente.');
                    },
                    error: function () {
                        console.warn('Error al enviar el correo de aprobación.');
                    }
                });

                location.reload();
            },
            error: function (data) {
                error500(data);
            }
        });
    });


});

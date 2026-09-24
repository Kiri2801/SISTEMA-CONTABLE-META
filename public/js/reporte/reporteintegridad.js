$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    $(".reporteintegridadventa").on('click', '.buscareporteintegridad', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        data = {
            _token: _token,
            idopcion: id_opcion,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
        };

        ajax_normal(data, "/ajax-lista-reporte-integridad-ventas");

    });

    $(".reporteintegridadventa").on('click','.descargararchivo', function() {

        event.preventDefault();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();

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

    $(".reporteintegridadliquidacion").on('click', '.buscareporteintegridadliquidacion', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        data = {
            _token: _token,
            idopcion: id_opcion,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
        };

        ajax_normal(data, "/ajax-lista-reporte-integridad-liquidacion");

    });

    $(".reporteintegridadliquidacion").on('click','.descargararchivoliquidacion', function() {

        event.preventDefault();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();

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

    $(".reporteintegridadliquidacion").on('click', '.generarasientosmasivoliquidacion', function (event) {
        event.preventDefault();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();
        let _token = $('#token').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        if (confirm("¿Está seguro de generar los asientos contables de todas las liquidaciones faltantes entre " + fecha_inicio + " y " + fecha_fin + "?\n\nSe procesarán automáticamente anticipos, deducciones y liquidaciones estándar.")) {
            abrircargando();
            $.ajax({
                type: 'POST',
                url: '/ajax-generar-asientos-masivo-liquidacion',
                data: {
                    _token: _token,
                    fecha_inicio: fecha_inicio,
                    fecha_fin: fecha_fin,
                    regenerar: 0
                },
                dataType: 'json',
                success: function (data) {
                    cerrarcargando();
                    if (data.status === 'SUCCESS') {
                        let msj = data.mensaje || 'Proceso completado.';
                        msj += "\n\nLiquidaciones Procesadas: " + (data.total_procesados || 0) +
                               "\n- Anticipos: " + (data.total_anticipos || 0) +
                               "\n- Deducciones: " + (data.total_deducciones || 0) +
                               "\n- Estándar: " + (data.total_estandar || 0) +
                               "\nTotal Asientos Creados: " + (data.total_asientos_creados || 0);
                        alert(msj);
                        $(".buscareporteintegridadliquidacion").trigger('click');
                    } else {
                        alerterrorajax(data.error_message || 'Error al procesar liquidaciones.');
                    }
                },
                error: function (xhr) {
                    cerrarcargando();
                    alerterrorajax('Ocurrió un error en el servidor al generar los asientos.');
                }
            });
        }
    });

    $(".reporteintegridadliquidacion").on('click', '.regenerarasientosmasivoliquidacion', function (event) {
        event.preventDefault();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();
        let _token = $('#token').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        if (confirm("¡ATENCIÓN! ¿Está seguro de REGENERAR TODOS los asientos de liquidaciones entre " + fecha_inicio + " y " + fecha_fin + "?\n\nEsta acción inactivará los asientos previos existentes en este rango y los volverá a crear con las nuevas reglas contables (anticipos, deducciones y estándar).")) {
            abrircargando();
            $.ajax({
                type: 'POST',
                url: '/ajax-generar-asientos-masivo-liquidacion',
                data: {
                    _token: _token,
                    fecha_inicio: fecha_inicio,
                    fecha_fin: fecha_fin,
                    regenerar: 1
                },
                dataType: 'json',
                success: function (data) {
                    cerrarcargando();
                    if (data.status === 'SUCCESS') {
                        let msj = data.mensaje || 'Regeneración completada exitosamente.';
                        msj += "\n\nLiquidaciones Procesadas: " + (data.total_procesados || 0) +
                               "\n- Anticipos: " + (data.total_anticipos || 0) +
                               "\n- Deducciones: " + (data.total_deducciones || 0) +
                               "\n- Estándar: " + (data.total_estandar || 0) +
                               "\nTotal Asientos Creados: " + (data.total_asientos_creados || 0);
                        alert(msj);
                        $(".buscareporteintegridadliquidacion").trigger('click');
                    } else {
                        alerterrorajax(data.error_message || 'Error al regenerar liquidaciones.');
                    }
                },
                error: function (xhr) {
                    cerrarcargando();
                    alerterrorajax('Ocurrió un error en el servidor al regenerar los asientos.');
                }
            });
        }
    });

});

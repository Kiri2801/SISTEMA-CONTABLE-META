$(document).ready(function(){

    // 1. Descarga de Excel
    $(".comparacion_hoja_validacion").on('click', '.btn-descargar-comparacion', function(e) {
        var fechaini    = $('#fechainicio').val();
        var fechafin    = $('#fechafin').val();
        var cod_centro  = $('#cod_centro').val();

        if (fechaini === '') {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha de inicio.");
            } else {
                alert("Seleccione una fecha de inicio.");
            }
            return false;
        }

        if (fechafin === '') {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha de fin.");
            } else {
                alert("Seleccione una fecha de fin.");
            }
            return false;
        }

        if (cod_centro === '') {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione un centro de costo.");
            } else {
                alert("Seleccione un centro de costo.");
            }
            return false;
        }

        // Estructura URL: /descargar-comparacion-hoja-validacion/{fec_ini}/{fec_fin}/{codCentro}
        var baseHref = $(this).attr('data-href');
        var fullHref = baseHref + '/' + fechaini + '/' + fechafin + '/' + cod_centro;
        $(this).prop('href', fullHref);
        
        return true;
    });

    // 2. Mostrar Tabla en Pantalla (AJAX)
    $(".comparacion_hoja_validacion").on('click', '.btn-mostrar-comparacion', function(e) {
        e.preventDefault();
        
        var fechaini    = $('#fechainicio').val();
        var fechafin    = $('#fechafin').val();
        var cod_centro  = $('#cod_centro').val();
        var token       = $('#token').val();
        var carpeta     = $('#carpeta').val();

        if (fechaini === '') {
            if (typeof alerterrorajax === 'function') { alerterrorajax("Seleccione una fecha de inicio."); } 
            else { alert("Seleccione una fecha de inicio."); }
            return false;
        }

        if (fechafin === '') {
            if (typeof alerterrorajax === 'function') { alerterrorajax("Seleccione una fecha de fin."); } 
            else { alert("Seleccione una fecha de fin."); }
            return false;
        }

        if (cod_centro === '') {
            if (typeof alerterrorajax === 'function') { alerterrorajax("Seleccione un centro de costo."); } 
            else { alert("Seleccione un centro de costo."); }
            return false;
        }

        // Mostrar cargando
        $('#contenedor-tabla-comparacion').html(
            '<div style="text-align:center; padding: 40px 0;">' +
            '<i class="icon mdi mdi-spinner mdi-spin" style="font-size: 32px; color: #1b5e20;"></i>' +
            '<p style="margin-top: 10px; font-weight: bold; color: #555;">Procesando comparación de costos (esto puede tomar unos segundos)...</p>' +
            '</div>'
        );

        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-comparacion-hoja-validacion',
            data: {
                _token: token,
                fechainicio: fechaini,
                fechafin: fechafin,
                cod_centro: cod_centro
            },
            success: function(response) {
                if (response.success) {
                    $('#contenedor-tabla-comparacion').html(response.data);
                } else {
                    $('#contenedor-tabla-comparacion').html(
                        '<div class="alert alert-danger" style="margin-top: 15px;">' +
                        '<strong>Error: </strong>' + response.message +
                        '</div>'
                    );
                    if (typeof alerterrorajax === 'function') {
                        alerterrorajax(response.message);
                    }
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = "Ocurrió un error al procesar la comparación. Por favor intente de nuevo.";
                $('#contenedor-tabla-comparacion').html(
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

    // 3. Ver detalle al hacer clic en celdas numéricas
    $("#contenedor-tabla-comparacion").on('click', '.celda-detalle-comparacion', function(e) {
        e.preventDefault();
        
        var proceso     = $(this).attr('data-proceso');
        var columna     = $(this).attr('data-columna');
        var fechaini    = $('#fechainicio').val();
        var fechafin    = $('#fechafin').val();
        var cod_centro  = $('#cod_centro').val();
        var token       = $('#token').val();
        var carpeta     = $('#carpeta').val();

        var nombreColumna = "";
        switch (columna) {
            case 'materia_prima': nombreColumna = "Materia Prima Consumida"; break;
            case 'mano_obra': nombreColumna = "Mano de Obra"; break;
            case 'energia': nombreColumna = "Servicio de Electricidad (CIF)"; break;
            case 'depreciacion': nombreColumna = "Depreciación"; break;
            case 'cif_vinculado': nombreColumna = "CIF Vinculados (Auxiliares/Envases/Servicios)"; break;
            case 'flete': nombreColumna = "Fletes y Estibas (PERMAI)"; break;
            case 'kardex_produccion': nombreColumna = "Kardex Producción Propia"; break;
            case 'transf_excluidas_soles': nombreColumna = "Transferencias Recibidas (Soles)"; break;
            case 'kg_hoja': nombreColumna = "Kilos Producidos (Hoja)"; break;
            case 'kg_kardex': nombreColumna = "Kilos Producidos (Kardex)"; break;
            case 'transf_excluidas_kilos': nombreColumna = "Transferencias Recibidas (Kg)"; break;
            case 'kardex_materia_prima': nombreColumna = "Kardex Materia Prima Consumida"; break;
            case 'kardex_mano_obra': nombreColumna = "Kardex Mano de Obra"; break;
            case 'kardex_energia': nombreColumna = "Kardex Energía (CIF)"; break;
            case 'kardex_depreciacion': nombreColumna = "Kardex Depreciación"; break;
            case 'kardex_cif_vinculado': nombreColumna = "Kardex CIF Vinculados"; break;
            case 'kardex_flete': nombreColumna = "Kardex Fletes y Estibas"; break;
            default: nombreColumna = "Detalle de Costo";
        }

        $('#modal-detalle-titulo').text("Detalle: " + nombreColumna + " - " + proceso);
        
        abrircargando();
        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-detalle-comparacion-hoja-validacion',
            data: {
                _token: token,
                fechainicio: fechaini,
                fechafin: fechafin,
                cod_centro: cod_centro,
                proceso: proceso,
                columna: columna
            },
            success: function(response) {
                cerrarcargando();
                if (response.success) {
                    $('.modal-detalle-comparacion-container').html(response.data);
                    $('#modal-detalle-comparacion').niftyModal("show");
                } else {
                    var errorMsg = response.message || "Ocurrió un error al obtener el detalle.";
                    if (typeof alerterrorajax === 'function') {
                        alerterrorajax(errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                }
            },
            error: function(xhr, status, error) {
                cerrarcargando();
                var errorMsg = "Ocurrió un error al procesar la petición.";
                if (typeof alerterrorajax === 'function') {
                    alerterrorajax(errorMsg);
                } else {
                    alert(errorMsg);
                }
            }
        });
    });

});

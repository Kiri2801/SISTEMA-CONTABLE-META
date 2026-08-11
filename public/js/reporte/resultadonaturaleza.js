$(document).ready(function(){

    var carpeta = $("#carpeta").val() || '';


    $(".resultadonaturaleza").on('click','.descargararchivo', function(event) {

        event.preventDefault();
        var anio                    =   $('#anio').val();
        var periodo_inicio_id       =   $('#periodo_inicio_id').val();
        var periodo_fin_id          =   $('#periodo_fin_id').val();
        var reporte                 =   $('#reporte').val();

        var idopcion                =   $('#idopcion').val();
        var _token                  =   $('#token').val() || $('input[name="_token"]').val();

        //validacioones
        if(anio ==''){ alerterrorajax("Seleccione un año."); return false;}
        if(periodo_inicio_id ==''){ alerterrorajax("Seleccione un periodo inicio."); return false;}
        if(periodo_fin_id ==''){ alerterrorajax("Seleccione un periodo fin."); return false;}


        $('#formdescargar').submit();

    });


    $(".resultadonaturaleza").on('click','.buscarrn', function(event) {

        event.preventDefault();
        var anio                    =   $('#anio').val();
        var periodo_inicio_id       =   $('#periodo_inicio_id').val();
        var periodo_fin_id          =   $('#periodo_fin_id').val();

        var idopcion                =   $('#idopcion').val();
        var _token                  =   $('#token').val() || $('input[name="_token"]').val();

        //validacioones
        if(anio ==''){ alerterrorajax("Seleccione un año."); return false;}
        if(periodo_inicio_id ==''){ alerterrorajax("Seleccione un periodo inicio."); return false;}
        if(periodo_fin_id ==''){ alerterrorajax("Seleccione un periodo fin."); return false;}

        data            =   {
                                _token                  : _token,
                                anio                    : anio,
                                periodo_inicio_id       : periodo_inicio_id,
                                periodo_fin_id          : periodo_fin_id,
                                idopcion                : idopcion,
                            };
        ajax_normal(data,"/ajax-buscar-resultado-naturaleza");

    });


    $(".resultadonaturaleza").on('click', '.generarestadoresultado', function(event) {
        event.preventDefault();
        var anio = $('#anio').val();
        var periodo_inicio_id = $('#periodo_inicio_id').val();
        var periodo_fin_id = $('#periodo_fin_id').val();
        var _token = $('#token').val() || $('input[name="_token"]').val();

        if (anio == '') { alerterrorajax("Seleccione un año."); return false; }
        if (periodo_inicio_id == '') { alerterrorajax("Seleccione un periodo inicio."); return false; }
        if (periodo_fin_id == '') { alerterrorajax("Seleccione un periodo fin."); return false; }

        var data = {
            _token: _token,
            anio: anio,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id
        };

        abrircargando();
        $.ajax({
            type: 'POST',
            url: carpeta + '/ajax-generar-estado-resultados',
            data: data,
            dataType: 'json',
            success: function(response) {
                cerrarcargando();
                if (response.error) {
                    alerterrorajax(response.mensaje);
                } else {
                    alertajax(response.mensaje);
                    $(".buscarrn").trigger('click');
                }
            },
            error: function(xhr, status, error) {
                cerrarcargando();
                alerterrorajax("Ocurrió un error al generar el Estado de Resultados.");
            }
        });
    });


    $(".resultadonaturaleza").on('change','#anio', function(event) {

        event.preventDefault();
        var anio        =   $('#anio').val();
        var _token      =   $('#token').val() || $('input[name="_token"]').val();
        //validacioones
        if(anio ==''){ alerterrorajax("Seleccione un anio."); return false;}
        data            =   {
                                _token      : _token,
                                anio        : anio
                            };

        ajax_normal_combo(data,"/ajax-combo-periodo-xanio-titulo","ajax_anio")                    

    });


});

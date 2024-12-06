$(document).ready(function(){

    var carpeta = $("#carpeta").val();


    $(".sectioncatalogo").on('click','.btnbuscar', function() {

        event.preventDefault();
        var anio                    =   $('#anio').val();
        var idopcion                =   $('#idopcion').val();
        var _token                  =   $('#token').val();

        //validacioones
        if(anio ==''){ alerterrorajax("Seleccione un año."); return false;}
        // if(periodo_id ==''){ alerterrorajax("Seleccione un periodo."); return false;}

        data            =   {
                                _token                  : _token,
                                anio                    : anio,
                                idopcion                : idopcion,
                            };
        ajax_normal(data,"/ajaxbuscarcatalogo");

    });

 

});


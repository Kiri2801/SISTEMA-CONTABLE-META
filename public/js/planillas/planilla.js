$(document).ready(function(){

    var carpeta = $("#carpeta").val();


    $(".containerplanilla").on('click','.crearcuentacontableplanilla', function() {

        var _token                  =   $('#token').val();
        var idopcion                =   $('#idopcion').val();
        var data_opcion             =   $(this).attr('data_opcion');
        var data_codperiodo         =   $(this).attr('data_codperiodo');

        data                        =   {
                                            _token                  : _token,
                                            data_opcion             : data_opcion,
                                            data_codperiodo         : data_codperiodo,
                                            idopcion                : idopcion
                                        };

        ajax_modal(data,"/ajax-modal-asiento-planilla-crear",
                  "modal-configuracion-planillla-cuenta-contable","modal-configuracion-planillla-cuenta-contable-container");

    });


});

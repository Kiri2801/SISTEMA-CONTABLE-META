$(document).ready(function(){

    var carpeta = $("#carpeta").val();




    $(".containerplanilla").on('click','.crearcuentacontableverificacion', function() {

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

        ajax_modal(data,"/ajax-modal-verificacion-planilla-crear",
                  "modal-asiento","modal-asiento-container");

    });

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

    $(".containerplanilla").on('click','.crearcuentacontableliquidacion', function() {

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

        ajax_modal(data,"/ajax-modal-asiento-liquidacion-crear",
                  "modal-configuracion-planillla-cuenta-contable","modal-configuracion-planillla-cuenta-contable-container");

    });

    $(".containerplanilla").on('click','.crearcuentacontablegratificacion', function() {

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

        ajax_modal(data,"/ajax-modal-asiento-gratificacion-crear",
                  "modal-configuracion-planillla-cuenta-contable","modal-configuracion-planillla-cuenta-contable-container");

    });


    $(".containerplanilla").on('click','.crearcuentacontablects', function() {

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

        ajax_modal(data,"/ajax-modal-asiento-cts-crear",
                  "modal-configuracion-planillla-cuenta-contable","modal-configuracion-planillla-cuenta-contable-container");

    });


    $(".containerplanilla").on('click','.crearcuentacontablevacaciones', function() {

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

        ajax_modal(data,"/ajax-modal-asiento-vacaciones-crear",
                  "modal-configuracion-planillla-cuenta-contable","modal-configuracion-planillla-cuenta-contable-container");

    });






});

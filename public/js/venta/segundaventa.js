$(document).ready(function(){

    var carpeta = $("#carpeta").val();




    $(".segundaventa").on('click','.selectcheck', function() {

        var data_cantidad       =   $(this).attr('data_cantidad');
        var check               =   $(this).val();
        var contitem            =   $('.contitem').html();

        var total               =   contadortotal();

        $('.contitem').html(total);

    });


    $(".segundaventa").on('click','.buscarinventario', function() {

        event.preventDefault();
        var anio        =   $('#anio').val();
        var idopcion    =   $('#idopcion').val();
        var _token      =   $('#token').val();

        //validacioones
        if(anio ==''){ alerterrorajax("Seleccione un año."); return false;}

        data            =   {
                                _token      : _token,
                                anio        : anio,
                                idopcion    : idopcion,
                            };
        ajax_normal(data,"/ajax-segunda-ventas");

    });


    $(".segundaventa").on('dblclick','.dobleclickpc', function(e) {

        var _token                  =   $('#token').val();
        var data_producto      		=   $(this).attr('data_producto');
        var data_periodo      		=   $(this).attr('data_periodo');
        var data_filtro      		=   $(this).attr('data_filtro');
        var data_anio      			=   $(this).attr('data_anio');
        var data_monto      		=   $(this).attr('data_monto');
        var data_asociada      		=   $(this).attr('data_asociada');

        var idopcion                =   $('#idopcion').val();
        var anio                    =   $('#anio').val();

        data                        =   {
                                            _token                  : _token,
                                            data_producto      : data_producto,
                                            data_periodo      : data_periodo,
                                            data_filtro      : data_filtro,
                                            data_anio      : data_anio,
                                            data_monto      : data_monto,
                                            data_asociada      : data_asociada,
                                            idopcion                : idopcion,
                                            anio                    : anio,
                                        };
        ajax_modal(data,"/ajax-modal-configuracion-segunda-venta",
                  "modal-configuracion-segunda-venta","modal-configuracion-segunda-venta-container");

    });


    $(".segundaventa").on('click','.guardarasociar', function() {

        event.preventDefault();
        var cantidad_descuento 	=   $('#cantidad_descuento').val();
        var suma_seleccionado 	=   0;
        var suma_seleccionado   =   suma_seleccionado_asi();
        $('#cantidad_documento').val(suma_seleccionado);

        if(cantidad_descuento != 0){
            if(cantidad_descuento <= suma_seleccionado){alerterrorajax('Las filas seleccionadas superan la cantidad asociar'); return false;}
        }
        var array_item      =   dataenviar();
        datastring = JSON.stringify(array_item);
        $('#data_archivo').val(datastring);
        $('#formguardar').submit();

    });

    $(".ventarecalculo").on('click', '.btn-upload', function () {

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

        abrircargando();
        $('#formsubir').submit();

    });

    $(".ventarecalculo").on('click', '.buscarventasmigracion', function () {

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

        ajax_normal(data, "/ajax-listado-ventas-migracion");

    });

    $(".ventas").on('click', '.buscarventas', function () {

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
        ajax_normal(data, "/ajax-listado-ventas");

    });

    $(".ventas").on('click', '.dobleclickpc', function (e) {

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

});

function dataenviar(){
    var data = [];
    $(".listatabla tr").each(function(){

        	asiento_id          = $(this).find('.input_asignar').attr('id');
        	cantidad          	= parseFloat($(this).find('.input_asignar').attr('data_cantidad'));
            check            	= $(this).find('.input_asignar');

            if($(check).is(':checked')){
                data.push({
                    asiento_id  : asiento_id,
                    cantidad  	: cantidad,
                });
            }


    });
    return data;
}

function contadortotal(){
    var total = 0;
    $(".listatabla tr").each(function(){
            cantidad            = parseFloat($(this).find('.input_asignar').attr('data_cantidad'));
            check               = $(this).find('.input_asignar');
            if($(check).is(':checked')){
                total = total + cantidad;
            }
    });
    return total;
}


function suma_seleccionado_asi(){
    var suma = 0;
        		        debugger;
    $(".listatabla tr").each(function(){

        	cantidad          	= parseFloat($(this).find('.input_asignar').attr('data_cantidad'));

            check            	= $(this).find('.input_asignar');
            if($(check).is(':checked')){
            	suma = suma + cantidad;
            }


    });
    return suma;
}

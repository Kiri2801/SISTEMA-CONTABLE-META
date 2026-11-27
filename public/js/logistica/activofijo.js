$(document).ready(function(){

	var carpeta = $("#carpeta").val();
	let canproducto = $('#canproducto').val();

    function convertDateToYMD(dateStr) {
        if (!dateStr) return null;
        if (dateStr.indexOf('-') !== -1 && dateStr.split('-')[0].length === 4) {
            return dateStr;
        }
        var parts = dateStr.split('/');
        if (parts.length === 3) {
            return parts[2] + '-' + parts[1] + '-' + parts[0];
        }
        return null;
    }

    // Filtro de rango de fechas para DataTables
    if ($.fn.dataTable) {
        $.fn.dataTable.ext.search.push(
            function(settings, data, dataIndex) {
                var minDate = convertDateToYMD($('#filtro_fecha_inicio').val());
                var maxDate = convertDateToYMD($('#filtro_fecha_fin').val());

                if (!minDate && !maxDate) {
                    return true;
                }

                var dateFound = null;
                for (var i = 0; i < data.length; i++) {
                    var cellData = data[i];
                    if(cellData !== null && cellData !== undefined) {
                       var cellStr = cellData.toString().trim();
                       var match = cellStr.match(/(\d{2})[\/\-](\d{2})[\/\-](\d{4})/);
                       if (match) {
                           dateFound = match[3] + '-' + match[2] + '-' + match[1];
                           break;
                       }
                    }
                }

                if (!dateFound) return true;

                if (minDate && dateFound < minDate) {
                    return false;
                }
                if (maxDate && dateFound > maxDate) {
                    return false;
                }

                return true;
            }
        );
    }

    var searchTimeout = null;
    $('#custom_search_box').on('keyup', function() {
        var searchTerm = this.value;
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            $('.listatabla').each(function() {
                if ($.fn.DataTable.isDataTable(this)) {
                    $(this).DataTable().search(searchTerm).draw();
                }
            });
        }, 300);
    });

    $('.filtro-fecha-rango').inputmask("dd/mm/yyyy", {
        placeholder: "dd/mm/yyyy",
        clearIncomplete: true
    });

    if ($.fn.datetimepicker) {
        $('.filtro-fecha-rango').datetimepicker({
            autoclose: true,
            minView: 2,
            format: 'dd/mm/yyyy'
        }).on('changeDate', function(ev) {
            var minDateRaw = $('#filtro_fecha_inicio').val();
            var maxDateRaw = $('#filtro_fecha_fin').val();
            var minDate = convertDateToYMD(minDateRaw);
            var maxDate = convertDateToYMD(maxDateRaw);

            if (minDate && maxDate && maxDate < minDate) {
                alerterrorajax("La fecha 'Hasta' no puede ser menor a la fecha 'Desde'.");
                $('#filtro_fecha_fin').val('');
                return;
            }

            $('.listatabla').each(function() {
                if ($.fn.DataTable.isDataTable(this)) {
                    $(this).DataTable().draw();
                }
            });
        });
    }

    $('.filtro-fecha-rango').on('change keyup', function() {
        var minDate = convertDateToYMD($('#filtro_fecha_inicio').val());
        var maxDate = convertDateToYMD($('#filtro_fecha_fin').val());

        if (minDate && maxDate && maxDate < minDate) {
            alerterrorajax("La fecha 'Hasta' no puede ser menor a la fecha 'Desde'.");
            $('#filtro_fecha_fin').val('');
            return;
        }

        $('.listatabla').each(function() {
            if ($.fn.DataTable.isDataTable(this)) {
                $(this).DataTable().draw();
            }
        });
    });

    if ($("#table-obras").length > 0 && !$.fn.DataTable.isDataTable("#table-obras")) {
        $("#table-obras").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv',
                {
                    extend: 'excelHtml5',
                    title: null,
                    customize: function (xlsx) {
                        var sheet = xlsx.xl.worksheets['sheet1.xml'];
                        var styles = xlsx.xl['styles.xml'];
                        
                        // 1. Remove title/message rows above the header row
                        var headerRow = $('row:has(t:contains("ITEM PLE"))', sheet);
                        headerRow.prevAll('row').remove();
                        
                        // 2. Remove mergeCells section since there are no more merged title rows
                        $('mergeCells', sheet).remove();

                        // 3. Re-index rows and cells to start at 1
                        $('row', sheet).each(function (rIndex) {
                            var rowNum = rIndex + 1;
                            $(this).attr('r', rowNum);
                            $('c', this).each(function () {
                                var cellRef = $(this).attr('r');
                                if (cellRef) {
                                    var colLetter = cellRef.replace(/[0-9]/g, '');
                                    $(this).attr('r', colLetter + rowNum);
                                }
                            });
                        });

                        // 4. Apply thin border (borderId="1") to all existing styles except style index 0 (which is default grid background)
                        $('cellXfs xf', styles).each(function(index) {
                            if (index > 0) {
                                $(this).attr('borderId', '1');
                                $(this).attr('applyBorder', '1');
                            }
                        });

                        // 5. Apply style 25 (default text with borders) to any table data cell that has no custom style or defaults to style 0
                        $('row:not(:first) c', sheet).each(function() {
                            var s = $(this).attr('s');
                            if (!s || s === '0') {
                                $(this).attr('s', '25');
                            }
                        });

                        // 6. Add custom font (bold + white text)
                        var fonts = styles.getElementsByTagName('fonts')[0];
                        $(fonts).append('<font><sz val="11"/><name val="Calibri"/><b/><color rgb="FFFFFFFF"/></font>');
                        var newFontIndex = parseInt($(fonts).attr('count'));
                        $(fonts).attr('count', newFontIndex + 1);

                        // 7. Add custom fill (corporate dark blue #1a3a5c)
                        var fills = styles.getElementsByTagName('fills')[0];
                        $(fills).append('<fill><patternFill patternType="solid"><fgColor rgb="FF1A3A5C"/><bgColor indexed="64"/></patternFill></fill>');
                        var newFillIndex = parseInt($(fills).attr('count'));
                        $(fills).attr('count', newFillIndex + 1);

                        // 8. Add custom style (xf) for headers
                        var cellXfs = styles.getElementsByTagName('cellXfs')[0];
                        var customHeaderStyle = '<xf numFmtId="0" fontId="' + newFontIndex + '" fillId="' + newFillIndex + '" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
                        $(cellXfs).append(customHeaderStyle);
                        var headerStyleIndex = parseInt($(cellXfs).attr('count'));
                        $(cellXfs).attr('count', headerStyleIndex + 1);

                        // 9. Apply custom header style to row 1 (headers)
                        $('row:first c', sheet).attr('s', headerStyleIndex);
                    }
                },
                'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });
    }

    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
    });

	$("#acompra").click(function() {
	  $("#tab-compra").click();
	});
	
	$("#adepreciacion").click(function() {
	  $("#tab-depreciacion").click();
	});
	
	// $("#activoprincipal").prop('disabled', true);
	if($("#tipoactivo option:selected").text()=='COMPUESTO'){
		$("#activoprincipal").prop('disabled', false);
	} else {
		$("#activoprincipal").prop('disabled', true);
	}
		
	$('#trab_asigna_bien').change(function(){
		var trabajador       = $("#trab_asigna_bien option:selected").text();
		$('#cad_trab_asigna_bien').val(trabajador);
	});


	$("#categoria").change(function() {
		debugger;
		// var validValues = $('#idtiposactivosdatoscompra').val().split(',');
		// var depaut	=$('#idtiposactivosdepaut').val().split(',');
		// // Obtener el valor seleccionado del select
		// if(canproducto>0){
		// 	alerterrorajax('cantidad mayor a cero : '+ canproducto);
		// }

		var selectedValue = $(this).val();
		ValidarCategoriaProdAF(selectedValue);

		// if(canproducto==1)
		// {

		// 	if (validValues.includes(selectedValue)) {
		// 		$('#marca').attr("required", true);
		// 		$('#modelo').attr("required", true);
		// 		$('#numero_serie').attr("required", true);
		// 		$('#descripcion').attr("required", true);

		// 		$('#marca').show(300);
		// 		$('#modelo').show(300);
		// 		$('#numero_serie').show(300);
		// 		$('#descripcion').show(300);

		// 	}
		// 	else
		// 	{
		// 		$('#marca').attr("required", false);
		// 		$('#modelo').attr("required", false);
		// 		$('#numero_serie').attr("required", false);
		// 		$('#descripcion').attr("required", false);
				
		// 		$('#marca').hide(300);
		// 		$('#modelo').hide(300);
		// 		$('#numero_serie').hide(300);
		// 		$('#descripcion').hide(300);

		// 	}
		// }
		// else{

		// }

		// if (depaut.includes(selectedValue)) {
		// 	$('#fechainiciodepreciacion').attr("required", true);
		// 	$('.sectiondepreciacion').css('display', 'block');
		// }
		// else
		// {
		// 	$('#fechainiciodepreciacion').attr("required", false);
		// 	$('.sectiondepreciacion').css('display', 'none');
		// }
		
	});

	$("#tipoactivo").change(function() {
		debugger;
		if($("#tipoactivo option:selected").text()=='COMPUESTO')
		{
			debugger;
			//CARGAR EL TRABAJADOR ASIGNADO EN BASE AL TRABAJADOR
			$("#activoprincipal").prop('disabled', false);
			$("#activoprincipal").attr("required", true);
			$("#base-calculo-compuesto").css('display', 'block');
			$("#base-calculo").css("display", "none");
			if($("#canproducto").val() > 1){
			  $("#itemple").prop('disabled', false);
			  $(".datos-series").css('display', 'none');
			}
		}
		else
		{
			debugger;
			$("#activoprincipal").prop('disabled', true);
			$("#activoprincipal").attr("required", false);
			$("#base-calculo-compuesto").css('display', 'none');
			$("#base-calculo").css('display', 'block');
			if($("#canproducto").val() > 1)
			{
				$("#itemple").prop('disabled', true);
				$(".datos-series").css('display', 'block');
			}
		}
	});

	$("#activoprincipal").change(function(event){
		debugger;
		var _token                  =   $('#token').val();
		var idopcion                =   $('#idopcion').val();
		var variable                =   $(this).val();
		if(variable!=='')
		{
			var datos = '';
			var link = '/ajax-consultar-recibe-obra-activo';
			data = {
				_token: _token,
				idopcion: idopcion,
				variable: variable,
			};
			
			$("#trab_asigna_bien").val('');

			abrircargando();
			debugger;
			$.ajax({
				type    :   "POST",
				url     :   carpeta+link,
				data    :   data,
				success: function (data) {
					debugger;
					cerrarcargando();
					// $(".listajax").html(data);
					$("#trab_asigna_bien").val(data);
					$("#trab_asigna_bien").change();
					// alert(data);
					console.log(data);
				},
				error: function (data) {
					debugger;
					cerrarcargando();
					error500(data);
				}
			});
		}
	});

	
	$(document).on('click', '.arefregistraractivo', function(e) {
		e.preventDefault();

		var _token                  =   $('#token').val();
		var idopcion                =   $('#idopcion').val();
		var $inputCantidad 			= 	$(this).closest('tr').find('input[name="can_producto"]');
		var maxCantidad 			= 	parseInt($inputCantidad.attr('max')) || 0;
		var cantidadProducto 		= 	parseInt($inputCantidad.val());

		if (isNaN(cantidadProducto) || cantidadProducto <= 0) {
			alerterrorajax('Ingrese una cantidad válida mayor a 0');
			return false;
		}

		if (maxCantidad > 0 && cantidadProducto > maxCantidad) {
			alerterrorajax('La cantidad ingresada (' + cantidadProducto + ') no puede ser mayor a la cantidad disponible (' + maxCantidad + ').');
			return false;
		}

		var baseHref 				= 	$(this).attr('attr_href') || $(this).attr('href');
		var href_aux              	=   baseHref + '/' + cantidadProducto;
		var nombre 					= 	$(this).attr('data_producto');
		
		$.confirm({
			title: '¿Confirma Transferencia?',
			content: 'Cantidad: #' + cantidadProducto + ' / Activo: ' + nombre,
			buttons: {
				confirmar: function () {
					abrircargando('TRANSFERIENDO : ' + nombre);
					window.location.href = href_aux;
				},
				cancelar: function () {
					$.alert('Se canceló la transferencia');
				}
			}
		});
		return false;
	});

	$('#btnsincactivofijo').on('click',function(event){
		 $('form').parsley();

		var $form = $('form');
		$form.parsley().validate()
		var valor = true;
		$(".tab-content .tab-pane").each(function(index){
			debugger;
			var error = $(this).find('.filled').html();
			var menu  = $(this).attr('id');
			if (error === undefined || error === null || error === '') {
				$(".tab"+menu+' .errortab').css("display", "none");
				$(".tab"+menu+' .bientab').css("display", "block");
			}else{
				$(".tab"+menu+' .errortab').css("display", "block");
				$(".tab"+menu+' .bientab').css("display", "none");
				valor= false;
			}
		});

		// if(valor==true){
		// 	$('#registraractivofijo').submit();
		// }
		// else{
			return valor;
		// }
	});

	// $('#registraractivofijo').submit()
	$('#registraractivofijo').submit(function(event) {
		debugger;
		event.preventDefault();

		var baseCalculo = parseFloat($('#basedecalculo').val()) || 0;
		if ($('#tipoactivo option:selected').text() == 'COMPUESTO') {
			baseCalculo = parseFloat($('#basedecalculocompuesto').val()) || 0;
		}
		var saldoInicial = parseFloat($('#saldoiniciodepreciacionacumulada').val()) || 0;

		if (saldoInicial > 0 && saldoInicial >= baseCalculo) {
			alerterrorajax('El Saldo Inicial de Depreciación Acumulada (' + saldoInicial.toFixed(2) + ') no puede ser mayor o igual a la Base de Cálculo (' + baseCalculo.toFixed(2) + ').');
			return false;
		}

		$.confirm({
			title: '¿Confirma Asignacion de Activo?',
			content: 'Guardar Registro',
			buttons: {
				confirmar: function () {
					abrircargando('Transferiendo Activo',1);
					$('#registraractivofijo').off('submit').submit();
				},
				cancelar: function () {
					$.alert('Se cancelo Asignacion');
				}
			}
		});
		return false;
	});

	// $(".movilidad").on('change','#anio', function() {

	// 	event.preventDefault();
	// 	var anio        =   $('#anio').val();
	// 	var _token      =   $('#token').val();
	// 	//validacioones
	// 	if(anio ==''){ alerterrorajax("Seleccione un anio."); return false;}
	// 	data            =   {
	// 							_token      : _token,
	// 							anio        : anio
	// 						};

	// 	ajax_normal_combo(data,"/ajax-combo-periodo-xanio-xempresa","ajax_anio")                    

	// });


	// $(".movilidad").on('click','.enviardata', function() {

	// 	event.preventDefault();
	// 	var anio                    =   $('#anio').val();
	// 	var periodo_id              =   $('#periodo_id').val();
	// 	var enviardata              =   $(this).attr('data_archivo');
	// 	var idopcion                =   $('#idopcion').val();
	// 	var _token                  =   $('#token').val();

	// 	$('input[type=search]').val('').change();
	// 	$("#nso").DataTable().search("").draw();
	// 	var array_item              =   dataenviar();
	// 	if(array_item.length<=0){alerterrorajax('Seleccione por lo menos una fila'); return false;}
	// 	datastring = JSON.stringify(array_item);
	// 	//console.log(array_item);
	// 	//validacioones
	// 	if(anio ==''){ alerterrorajax("Seleccione un año."); return false;}
	// 	if(periodo_id ==''){ alerterrorajax("Seleccione un periodo."); return false;}
	// 	$('#opcion_val').val(enviardata);
	// 	$('#data_archivo').val(datastring);
	// 	$('#formguardar').submit();

	// });






 

});


function  ValidarCategoriaProdAF(selectedValue)
	{
		debugger;
		var validValues = $('#idtiposactivosdatoscompra').val().split(',');
		var depaut	=$('#idtiposactivosdepaut').val().split(',');
		// Obtener el valor seleccionado del select
		var canproducto = $('#canproducto').val() || 0;
		if(canproducto>0){
			//alerterrorajax('cantidad mayor a cero : '+ canproducto);
		}

		// var selectedValue = $(this).val();

		if(canproducto==1)
		{

			if (validValues.includes(selectedValue)) {
				$('#marca').attr("required", true);
				$('#modelo').attr("required", true);
				$('#numero_serie').attr("required", true);
				$('#descripcion').attr("required", true);

				$('#marca').closest('.form-group').show(300);
				$('#modelo').closest('.form-group').show(300);
				$('#numero_serie').closest('.form-group').show(300);
				$('#descripcion').closest('.form-group').show(300);

			}
			else
			{
				$('#marca').attr("required", false);
				$('#modelo').attr("required", false);
				$('#numero_serie').attr("required", false);
				$('#descripcion').attr("required", false);
				
				$('#marca').closest('.form-group').hide(300);
				$('#modelo').closest('.form-group').hide(300);
				$('#numero_serie').closest('.form-group').hide(300);
				$('#descripcion').closest('.form-group').hide(300);

			}
		}
		else{
			if(validValues.includes(selectedValue)) {
				$(".datos-series").css('display', 'block');
			}
			else{
				$(".datos-series").css('display', 'none');
			}
		}

		$('.sectiondepreciacion').css('display', 'block');
		if (depaut.includes(selectedValue)) {
			$('#fechainiciodepreciacion').attr("required", true);
			$('#ayuda_depreciacion_auto').show();
			$('#ayuda_depreciacion_no_auto').hide();
		}
		else
		{
			$('#fechainiciodepreciacion').attr("required", false);
			$('#ayuda_depreciacion_auto').hide();
			$('#ayuda_depreciacion_no_auto').show();
		}
	}
	
function dataenviargeneral(data_tabla){
	var data = [];
	$(".listatabla"+data_tabla+" tr").each(function(){
		nombre          = $(this).find('.input_asignar').attr('id');
		if(nombre != 'todo_asignar'){

			check            = $(this).find('.input_asignar');
			cod_pagare     = $(this).attr('data_cod_pagare');
			cod_detalle_pagare     = $(this).attr('data_cod_detalle_pagare');
			periodo_id       = $(this).attr('data_periodo_id');
			cuenta_bancaria  = $(this).attr('data_cuenta_bancaria');
			nombre_banco  = $(this).attr('data_nombre_banco');
			cod_banco  = $(this).attr('data_cod_banco');

			if($(check).is(':checked')){
				data.push({
					cod_pagare     : cod_pagare,
					cod_detalle_pagare     : cod_detalle_pagare,
					periodo_id       : periodo_id,
					cuenta_bancaria  : cuenta_bancaria,
					nombre_banco  : nombre_banco,
					cod_banco  : cod_banco
				});
			}               
		}
	});
	return data;
}

function dataenviargeneralsincheck(data_tabla){
	var data = [];
	$(".listatabla"+data_tabla+" tr").each(function(){
		nombre          = $(this).find('.input_asignar').attr('id');
		if(nombre != 'todo_asignar'){
			check            = $(this).find('.input_asignar');
			cod_pagare     = $(this).attr('data_cod_pagare');
			cod_detalle_pagare     = $(this).attr('data_cod_detalle_pagare');
			periodo_id       = $(this).attr('data_periodo_id');
			cuenta_bancaria  = $(this).attr('data_cuenta_bancaria');
			nombre_banco  = $(this).attr('data_nombre_banco');
			cod_banco  = $(this).attr('data_cod_banco');

			data.push({
				cod_pagare     : cod_pagare,
				cod_detalle_pagare     : cod_detalle_pagare,
				periodo_id       : periodo_id,
				cuenta_bancaria  : cuenta_bancaria,
				nombre_banco  : nombre_banco,
				cod_banco  : cod_banco
			});              
		}
	});
	return data;
}




function dataenviar(){
	var data = [];
	$(".listatabla tr").each(function(){
		nombre          = $(this).find('.input_asignar').attr('id');
		if(nombre != 'todo_asignar'){

			check            = $(this).find('.input_asignar');
			cod_pagare     = $(this).attr('data_cod_pagare');
			cod_detalle_pagare     = $(this).attr('data_cod_detalle_pagare');
			periodo_id       = $(this).attr('data_periodo_id');
			cuenta_bancaria  = $(this).attr('data_cuenta_bancaria');
			nombre_banco  = $(this).attr('data_nombre_banco');
			cod_banco  = $(this).attr('data_cod_banco');


			if($(check).is(':checked')){
				data.push({
					cod_pagare     : cod_pagare,
					cod_detalle_pagare     : cod_detalle_pagare,
					periodo_id       : periodo_id,
					cuenta_bancaria  : cuenta_bancaria,
					nombre_banco : nombre_banco,
					cod_banco : cod_banco

				});
			}               
		}
	});
	return data;
}
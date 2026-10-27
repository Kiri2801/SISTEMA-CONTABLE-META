$(document).ready(function(){

	var carpeta = $("#carpeta").val();

	$("#acompra").click(function() {
		$("#tab-compra").click();
	});
	
	$("#adepreciacion").click(function() {
		$("#tab-depreciacion").click();
	});
	
	var modalid =   $("#modalid").val();
	var mostrarModal = $('#mostrarmodal').val(); // Convierte la variable PHP a JS
	debugger;
	// alerterrorajax(mostrarModal);
	// alert(modalid);
	if (mostrarModal==1) {
		
		$('#'+modalid).niftyModal();
		debugger;
		// $(modalid).modal('show'); // Abre el modal
		// $('#miModal').modal('show'); // Abre el modal
	}	

	// $("#" + modalid).on('hidden.bs.modal', function () {
	// 	location.reload(); // Recargar la página
	// });
	
	// $('#btncerrarmodaldepreciacion').on('click',function(event){
	// 	event.preventDefault();
	// 	location.reload();
	// });
	// $('#procesado').on('click', function () {
	// 	debugger;
	//     const valor = $(this).prop('checked');
	// 	debugger;
	// 	if(valor==true){
	// 		$('#periodo_id').attr('disabled',true)
	// 	}
	// });
	// $('#procesado').on('click', function () {
	// 	debugger;
	//     const valor = $(this).prop('checked');
	// 	debugger;
	// 	if(valor==true){
	// 		selecionarElemento('periodo_id',2);
	// 		$('#periodo_id').attr('disabled',true)
	// 	}
	// });
	function marcarTodosActivos(){
		debugger;
		if ($.fn.DataTable.isDataTable('#table1')) {
			var table = $('#table1').DataTable();
			var rows = table.rows().nodes();
			$(rows).find('.input_asignar').prop('checked', true);
		} else {
			$(".listatabla tr").each(function(){
				check = $(this).find('.input_asignar');
				if(!$(check).is(':checked')){
					$(check).prop('checked', true);
				}
			});
		}
	}

	function selecionarElemento(idselectcombo,posicion){
		debugger;
		var $select2 = $('#'+idselectcombo); // Reemplaza con el ID o clase de tu select2
		var secondValue = $select2.find('option:nth-child('+posicion+')').val(); // Obtiene el valor del segundo <option>
		if (secondValue) {
			$select2.val(secondValue).trigger('change'); // Actualiza el componente select2
		} else {
			console.log('No hay un segundo elemento en el select.');
		}
	}
	// $('input[name="condicion"]').change(function () {
	// 	debugger;
	//     const valor = $(this).prop('checked');
	// 	debugger;
	//     alert(valor ? "Encendido" : "Apagado");
	// });


	// $("#todos").change(function() {
	// 	if($("#todos").prop('checked')){
	// 		$("#activofijo").prop('disabled', true);
	// 	} else {
	// 		$("#activofijo").prop('disabled', false);
	// 	}
	// });
	$('#periodo_id').on('change',function(event){
		debugger;
		var codperiodo = $(this).val();
		$('#hperiodo_id').val(codperiodo);
	});

	$("#asientos").change(function() {

		if($("#asientos").prop('checked')){
			$("#todos").prop('checked', true);
			$("#unico").prop('checked', true);
			$("#procesado").prop('checked', true);
			$("#activofijo").prop('disabled', true);
			//$("#todos").prop('disabled', true);
			$("#ultimo").prop('disabled', true);
			$("#simulado").prop('disabled', true);
			var fecha = new Date();
			var mes = fecha.getMonth() + 1;
			$('#mes').val(mes);
			$('#mes').trigger('change');
			$('#periodo_id').attr('disabled',true);
			marcarTodosActivos();
			debugger;
			selecionarElemento('periodo_id',2);
			$('.listatabla').prop('disabled',true);
			//$('#mes').prop('disabled', true);
		} else {
			//$("#todos").prop('checked', false);
			$("#activofijo").prop('disabled', false);
			$("#todos").prop('disabled', false);
			$("#ultimo").prop('disabled', false);
			$("#simulado").prop('disabled', false);
			$('#periodo_id').attr('disabled',false);
			$('.listatabla').prop('disabled',false);
			//$('#mes').prop('disabled', false);
		}
	});

	
	function dataenviaractivos(){
		var data = [];
		if ($.fn.DataTable.isDataTable('#table1')) {
			var table = $('#table1').DataTable();
			var rows = table.rows().nodes();
			$(rows).each(function(){
				var nombre = $(this).find('.input_asignar').attr('id');
				if(nombre != 'todo_asignar'){
					var check = $(this).find('.input_asignar');
					var data_cod_activo = $(this).attr('data_cod_activo');
					if(data_cod_activo){
						data_cod_activo = data_cod_activo.trim();
					}
					if($(check).is(':checked') && data_cod_activo){
						data.push({
							data_cod_activo : data_cod_activo
						});
					}               
				}
			});
		} else {
			$(".listatabla tr").each(function(){
				var nombre = $(this).find('.input_asignar').attr('id');
				if(nombre != 'todo_asignar'){
					var check = $(this).find('.input_asignar');
					var data_cod_activo = $(this).attr('data_cod_activo');
					if(data_cod_activo){
						data_cod_activo = data_cod_activo.trim();
					}
					if($(check).is(':checked') && data_cod_activo){
						data.push({
							data_cod_activo : data_cod_activo
						});
					}               
				}
			});
		}
		return data;
	}

	function dataenviaractivosasientos(){
		var data = [];
		if ($.fn.DataTable.isDataTable('#table1')) {
			var table = $('#table1').DataTable();
			var rows = table.rows().nodes();
			$(rows).each(function(){
				var nombre = $(this).find('.input_asignar').attr('id');
				if(nombre != 'todo_asignar'){
					var data_cod_activo = $(this).attr('data_cod_activo');
					if(data_cod_activo){
						data.push({
							data_cod_activo : data_cod_activo.trim()
						});
					}
				}
			});
		} else {
			$(".listatabla tr").each(function(){
				var nombre = $(this).find('.input_asignar').attr('id');
				if(nombre != 'todo_asignar'){
					var data_cod_activo = $(this).attr('data_cod_activo');
					if(data_cod_activo){
						data.push({
							data_cod_activo : data_cod_activo.trim()
						});
					}
				}
			});
		}
		return data;
	}



	// function actualizar_producto_masivas(datastring){

	//     /**** ACTUALIZAMOS LAS REGLAS *****/
	//     var _token              = $('#token').val();
	//     abrircargando();
	//     precio_total            = $("#precio_total").val();
	//     $.ajax({
	//         type    :   "POST",
	//         async   :   false,
	//         url     :   carpeta+"/ajax-actualizar-precio-producto-masivas",
	//         data    :   {
	//                         _token          : _token,
	//                         datastring      : datastring,
	//                         precio_total    : precio_total                    
	//                     },
	//         success: function (data) {

	//             JSONdata     = JSON.parse(data);
	//             error        = JSONdata[0].error;
	//             mensaje      = JSONdata[0].mensaje;
	//             if(error==false){
	//                 alertajax(mensaje);
	//             }else{
	//                 alerterrorajax(mensaje); 
	//             }
	//             cerrarcargando();

	//         },
	//         error: function (data) {
	//             cerrarcargando();
	//             error500(data);
	//         }
	//     });

	//     /**********************************/

	// }

	// $('#registraractivofijo').submit()
	$('#formdepreciaractivofijo').submit(function(event) {
		debugger;
		event.preventDefault();
		var data = dataenviaractivos();
		
		if($("#asientos").prop('checked')){
			marcarTodosActivos();
			var data = dataenviaractivosasientos();
		}
		else{
			var data = dataenviaractivos();
		}

		if(data.length<=0){alerterrorajax('Seleccione por lo menos una fila'); return false;}
	   
		var datastring = JSON.stringify(data);
		$('#hactivosfijos').val(datastring);
		// alert(activosfijos);
		$.confirm({
			title: '¿Confirma Depreciacion de Activos?',
			content: 'Procesar Depreciacion',
			buttons: {
				confirmar: function () {
					abrircargando('Depreciando Activos',1);
					$('#formdepreciaractivofijo').off('submit').submit();
				},
				cancelar: function () {
					$.alert('Se cancelo Depreciacion');
				}
			}
		});
		return false;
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
		var validValues = $('#idtiposactivosdatoscompra').val().split(',');
		var depaut	=$('#idtiposactivosdepaut').val().split(',');
		// Obtener el valor seleccionado del select
		var selectedValue = $(this).val();
		if (validValues.includes(selectedValue)) {
			$('#marca').attr("required", true);
			$('#modelo').attr("required", true);
			$('#numero_serie').attr("required", true);
			$('#descripcion').attr("required", true);
		}
		else
		{
			$('#marca').attr("required", false);
			$('#modelo').attr("required", false);
			$('#numero_serie').attr("required", false);
			$('#descripcion').attr("required", false);
		}

		if (depaut.includes(selectedValue)) {
			$('#fechainiciodepreciacion').attr("required", true);
			$('.sectiondepreciacion').css('display', 'block');
		}
		else
		{
			$('#fechainiciodepreciacion').attr("required", false);
			$('.sectiondepreciacion').css('display', 'none');
		}
		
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
	});

	
	$(".arefregistraractivo").on('click', function(e) {
		e.preventDefault();

		var _token                  =   $('#token').val();
		var idopcion                =   $('#idopcion').val();
		var cantidadProducto 		= 	parseInt($(this).closest('tr').find('input[name="can_producto"]').val());
		var href_aux              	=   $(this).attr('href')+'/'+cantidadProducto; // general
		
		// alertajax('hola como estas ' + cantidadProducto);
		
		debugger;
			e.preventDefault(); // Evita la navegación automática del enlace
			
			var href = $(this).attr('href'); // Obtiene la URL del enlace
			var nombre = $(this).attr('data_producto'); // Obtiene el código de la orden de venta
			
			$.confirm({
				title: '¿Confirma Transferencia?',
				content: 'Cantidad : #' + cantidadProducto +' / Activo: ' + nombre,
				buttons: {
					confirmar: function () {
						abrircargando('TRANSFERIENDO : ' + nombre); // Muestra el cargando
						window.location.href = href_aux; // Redirige a la URL original
					},
					cancelar: function () {
						$.alert('Se canceló la aprobación'); // Muestra un mensaje de cancelación
					}
				}
			});
			return false; // Evita la navegación inmediata del enlace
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
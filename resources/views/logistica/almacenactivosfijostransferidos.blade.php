@extends('template_lateral')
@section('style')
		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css?v='.time()) }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
		<style>
			/* === PREMIUM BLUE OVERRIDES === */

			/* Tabs activos */
			.nav-tabs-success > li.active > a, 
			.nav-tabs-success > li.active > a:focus, 
			.nav-tabs-success > li.active > a:hover {
				background-color: #3498db !important;
				color: #fff !important;
				border-color: #2980b9 !important;
			}
			.nav-tabs-success > li > a { color: #3498db !important; }

			/* Paginación - botón activo con texto blanco */
			.pagination > .active > a,
			.pagination > .active > span,
			.pagination > .active > a:hover,
			.pagination > .active > span:hover,
			.pagination > .active > a:focus,
			.pagination > .active > span:focus {
				background-color: #3498db !important;
				border-color: #2980b9 !important;
				color: #ffffff !important;
			}
			/* Paginación - botones inactivos (Anterior, Siguiente, números) */
			.paginate_button a,
			.pagination > li > a {
				color: #3498db !important;
			}
			.paginate_button.disabled a,
			.pagination > .disabled > a {
				color: #a0c4e8 !important;
			}

			/* El botón CSV se moverá con JS al título principal */
			.dt-buttons {
				display: inline-block;
			}
			/* Botones CSV/Excel/PDF */
			.dt-button {
				background: linear-gradient(135deg, #3498db, #2980b9) !important;
				color: white !important;
				border: none !important;
				border-radius: 5px !important;
				font-weight: 600 !important;
				letter-spacing: 0.5px !important;
				padding: 6px 15px !important;
				box-shadow: 0 2px 5px rgba(52,152,219,0.3) !important;
			}
			.dt-button:hover {
				background: linear-gradient(135deg, #2980b9, #1f6fa3) !important;
				box-shadow: 0 4px 12px rgba(52,152,219,0.5) !important;
			}

			/* Un solo contenedor maneja ambos scrolls */
			.tabla-scroll-container {
				max-height: 500px;
				overflow-x: auto;
				overflow-y: auto;
				border-radius: 6px;
				box-shadow: 0 2px 12px rgba(52,152,219,0.08);
				border: 1px solid #d0e8f7;
				margin-top: 15px;
			}
			.listatabla {
				margin-bottom: 0 !important;
			}
			/* Encabezados: fijos arriba y se mueven con scroll horizontal */
			.listatabla thead th {
				position: sticky !important;
				top: 0 !important;
				z-index: 50 !important;
				white-space: nowrap;
				vertical-align: middle !important;
				background-color: #1a3a5c !important;
				color: #ffffff !important;
				font-weight: 700 !important;
				border-bottom: 2px solid #3498db !important;
				border-top: none !important;
				padding: 10px 14px !important;
			}
			/* Ocultar la fila extra que DataTables agrega debajo del encabezado */
			.listatabla thead tr:not(:first-child) { display: none !important; }
			.listatabla tbody td {
				vertical-align: middle !important;
				white-space: nowrap;
				padding: 8px 14px !important;
			}
			.listatabla tbody tr:hover td {
				background-color: #ebf5fb !important;
			}
			/* Paginación: info a la izquierda, botones a la derecha */
			.paginacion-externa {
				margin-top: 10px;
				display: flex;
				justify-content: space-between;
				align-items: center;
			}
		</style>
@stop

@section('section')

<div class="be-content precioproducto">
		<div class="main-content container-fluid">
			<div class="row">
				<div class="col-sm-12">
					<!--Dropdowns-->
					<div class="panel panel-default">
						<div class="panel-heading panel-heading-divider">Almacén de Activos Fijos Transferidos<span class="panel-subtitle">Listado de productos transferidos al módulo.</span></div>


						<!--Tabs-->
						<div class="row">
							<!--Success Tabs-->
							<div class="col-sm-12">
								<div class="panel panel-default">
									<div class="panel-heading">Lista de Productos del Almacén de Activos Fijos Transferidos</div>
                  <style>
                      .dataTables_filter { display: none !important; }
                      .premium-filter-bar { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; background: #ffffff; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 15px rgba(0,0,0,0.04); border: 1px solid #edf2f9; flex-wrap: wrap; gap: 15px; }
                      .date-filter-group { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
                      .date-filter-title { font-weight: 600; color: #2c3e50; display: flex; align-items: center; gap: 6px; font-size: 14px; }
                      .date-picker-wrapper { display: flex; align-items: center; background: #f8f9fa; border-radius: 6px; padding: 6px 12px; border: 1px solid #e2e7ec; transition: all 0.2s; }
                      .date-picker-wrapper:focus-within { border-color: #3498db; box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.1); }
                      .date-picker-wrapper span { color: #7f8c8d; font-size: 13px; margin-right: 8px; font-weight: 500; }
                      .date-picker-wrapper input { border: none; background: transparent; padding: 0; height: auto; outline: none; box-shadow: none; width: 125px; color: #2c3e50; font-weight: 500; font-size: 13px; }
                      .premium-search { position: relative; }
                      .premium-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #95a5a6; font-size: 18px; }
                      .premium-search input { padding-left: 40px; padding-right: 15px; height: 38px; border-radius: 20px; border: 1px solid #dce4ec; width: 280px; transition: all 0.3s ease; box-shadow: inset 0 1px 3px rgba(0,0,0,0.03); font-size: 13px; }
                      .premium-search input:focus { width: 320px; border-color: #3498db; box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.15); outline: none; }
                  </style>
                  <div class="panel-body" style="padding: 15px 20px 0px 20px; background: transparent;">
                    <div class="premium-filter-bar">
                        <div class="date-filter-group">
                            <div class="date-filter-title">
                                <i class="mdi mdi-calendar-clock" style="font-size: 20px; color: #3498db;"></i> Filtrar Fechas:
                            </div>
                            <div class="date-picker-wrapper">
                                <span>Desde</span>
                                <input type="text" id="filtro_fecha_inicio" class="filtro-fecha-rango" placeholder="dd/mm/yyyy" data-mask="date">
                                <i class="mdi mdi-calendar" style="color: #3498db; font-size: 16px; cursor: pointer;" onclick="$('#filtro_fecha_inicio').datetimepicker('show');"></i>
                            </div>
                            <div class="date-picker-wrapper">
                                <span>Hasta</span>
                                <input type="text" id="filtro_fecha_fin" class="filtro-fecha-rango" placeholder="dd/mm/yyyy" data-mask="date">
                                <i class="mdi mdi-calendar" style="color: #3498db; font-size: 16px; cursor: pointer;" onclick="$('#filtro_fecha_fin').datetimepicker('show');"></i>
                            </div>
                        </div>
                        <div class="premium-search">
                            <i class="mdi mdi-magnify"></i>
                            <input type="text" id="custom_search_box" placeholder="Buscar en cualquier columna...">
                        </div>
                    </div>
                  </div>
									<div id="activos-fijos" class="tab-container">
										<ul class="nav nav-tabs nav-tabs-success">
											<li class="active"><a href="#activos" data-toggle="tab">Activo Fijos</a></li>
											<li><a href="#obras" data-toggle="tab">Obras</a></li>
										</ul>
										<div class="tab-content">
											<div id="activos" class="tab-pane active cont">

												@if (session()->has('mensaje')) 
													<div class="alert alert-success">                          
														{{ session('mensaje') }}
													</div>
												@endif
												{!! session()->forget('mensaje') !!}

												<div class="tabla-scroll-container">
												<table id="tableactivo" class="tablaprecio table table-striped table-hover nowrap listatabla" style='width: 100%;'>

													<thead>
														<tr>
															<th>ITEM PLE</th>
															<th>PRODUCTO</th>
															<th>RECIBE</th>
															<th>CANTIDAD</th>
															<th>FEC. DOCUMENTO</th>
															<th>DOCUMENTO</th>
															<th>PROVEEDOR</th>
															<th>DEPRECIACI&Oacute;N</th>
															<th>ESTADO</th>
															<th class='columna-success-titulo'>COSTO</th>
															<th class='col-accion' style="text-align: center;">ACCI&Oacute;N</th>
														</tr>
													</thead>
													<tbody>

														@foreach($productos as $item)
															<tr data-id ="{{Hashids::encode(substr($item->COD_PRODUCTO, -13))}}"
																	data-pref ="{{substr($item->COD_PRODUCTO,0,3)}}">
																<td>{{$item->item_ple}}</td>
																<td>{{strlen($item->nombre)>60 ? substr($item->nombre,0,60).'...' : $item->nombre}} </td>
																<td>{{strlen($item->CAD_RECIBE)>60 ? substr($item->CAD_RECIBE,0,60).'...' : $item->CAD_RECIBE}} </td>
																<td>{{$item->cantidad}}</td>
																{{-- <td></td> --}}
																<td>{{ date("d/m/Y",strtotime($item->fecha_emision))}}</td>
																<td>{{$item->factura}}</td>
																{{-- <td></td> --}}
																<td>{{strlen($item->proveedor)>60 ? substr($item->proveedor, 0, 60).'...' : $item->proveedor}}</td>
																<td>{{ $item->estado_depreciacion }}</td>
																<td class="@if($item->estado == 'BAJA')  columna-warning-table @else columna-default @endif">{{$item->estado}}</td>                                
																<td class='columna-precio @if(is_null($item->base_de_calculo)) columna-default @else columna-success @endif'>
																	@if(is_null($item->base_de_calculo))
																			0.00
																	@else 
																			<i class="mdi mdi-check-circle"></i>
																			{{$item->base_de_calculo}}
																	@endif
																</td>
																<!-- <td class='columna-warning'>
																	<input type="text"  
																				 id="precio" 
																				 name="precio"
																				 class="form-control input-sm dinero updateprice"
																				 >
																</td> -->
																<td class="col-accion" style="text-align: center;">
																	@if(trim($item->estado_depreciacion) == 'SIN DEPRECIAR')
																		<a class="action-row btn btn-xs btn-primary" href="{{ url('/modificar-activo-fijo/'.$idopcion.'/'.$item->id) }}" style="color: #ffffff !important; font-weight: 600; padding: 4px 10px; border-radius: 4px;"><i class="icon mdi mdi-edit"></i> Editar</a>
																	@else
																		<a class="action-row btn btn-xs btn-info" href="{{ url('/modificar-activo-fijo/'.$idopcion.'/'.$item->id) }}" style="color: #ffffff !important; font-weight: 600; padding: 4px 10px; border-radius: 4px;"><i class="icon mdi mdi-eye"></i> Ver</a>
																	@endif
																</td>
															</tr>                    
														@endforeach

													</tbody>
												</table>
												</div>


											</div>
											
											<div id="obras" class="tab-pane cont">

												@if (session()->has('mensaje')) 
													<div class="alert alert-success">                          
														{{ session('mensaje') }}
													</div>
												@endif
												{!! session()->forget('mensaje') !!}

												<div class="tabla-scroll-container">
												<table id="table-obras" class="tablaprecio table table-striped table-hover nowrap listatabla" style='width: 100%;'>

													<thead>
														<tr>
															<th>ITEM PLE</th>                              
															<th>PRODUCTO</th>
															<th>TRAB RECIBIO</th>                              
															<th>FEC. INICIO DEPRECIACI&Oacute;N</th>
															<th>DEPRECIACI&Oacute;N</th>
															<th class='columna-success-titulo'>COSTO</th>
															<th class='col-accion' style="text-align: center;">ACCI&Oacute;N</th>
														</tr>
													</thead>
													<tbody>

														@foreach($obras as $item)
															<tr data-id ="{{Hashids::encode(substr($item->id, -13))}}"
																	data-pref ="{{substr($item->id,0,3)}}">
																<td>{{$item->item_ple}} </td>
																<td>{{strlen($item->nombre)>60 ? substr($item->nombre,0,60).'...' : $item->nombre}} </td>
																<td>{{strlen($item->CAD_RECIBE)>60 ? substr($item->CAD_RECIBE,0,60).'...' : $item->CAD_RECIBE}} </td>
																<td>{{ date("d/m/Y",strtotime($item->fecha_inicio_depreciacion))}}</td>
																<td>{{ $item->estado_depreciacion }}</td>
																<td class='columna-precio @if(is_null($item->base_de_calculo)) columna-default @else columna-success @endif'>
																	@if(is_null($item->base_de_calculo))
																			0.00
																	@else 
																			<i class="mdi mdi-check-circle"></i>
																			{{$item->base_de_calculo}}
																	@endif
																</td>
																<td class="col-accion" style="text-align: center;">
																	@if(trim($item->estado_depreciacion) == 'SIN DEPRECIAR')
																		<a class="action-row btn btn-xs btn-primary" href="{{ url('/modificar-obra/'.$idopcion.'/'.$item->id) }}" style="color: #ffffff !important; font-weight: 600; padding: 4px 10px; border-radius: 4px;"><i class="icon mdi mdi-edit"></i> Editar</a>
																	@else
																		<a class="action-row btn btn-xs btn-info" href="{{ url('/modificar-obra/'.$idopcion.'/'.$item->id) }}" style="color: #ffffff !important; font-weight: 600; padding: 4px 10px; border-radius: 4px;"><i class="icon mdi mdi-eye"></i> Ver</a>
																	@endif
																</td>
															</tr>                    
														@endforeach

													</tbody>
												</table>
												</div>


											</div>
											<!-- -->

										</div>
									</div>
								</div>
							</div>
						</div>




					</div>
				</div>
			</div>
		</div>
	</div>

@stop

@section('script')

<script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script> 
		<script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script> 
		<script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}" type="text/javascript"></script> 
		<script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}" type="text/javascript"></script> 
		<script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>

		<script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
	<script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>

	<script>
		$(document).ready(function() {
			// Preparar contenedor en el título principal
			$('.panel-heading-divider').first().css('position', 'relative').append('<div id="export-buttons-container" style="position: absolute; right: 20px; top: 10px; z-index: 100;"></div>');

			// Esperar a que DataTables genere los botones y la paginación
			var checkExist = setInterval(function() {
				if ($('#activos .dt-buttons').length && $('#obras .dt-buttons').length) {
					// Mover botones CSV al título
					$('#activos .dt-buttons').wrap('<div id="btns-activos"></div>').parent().appendTo('#export-buttons-container');
					$('#obras .dt-buttons').wrap('<div id="btns-obras" style="display:none;"></div>').parent().appendTo('#export-buttons-container');

					// Mover paginación e info FUERA del scroll container
					$('.tabla-scroll-container').each(function() {
						var $cont = $(this);
						var $pagina = $cont.find('.dataTables_paginate, .dataTables_info');
						if ($pagina.length) {
							var $extDiv = $('<div class="paginacion-externa"></div>');
							$cont.after($extDiv);
							$pagina.appendTo($extDiv);
						}
					});

					// Eliminar filas extra que DataTables agrega al thead
					$('.listatabla thead tr:not(:first-child)').remove();

					clearInterval(checkExist);
				}
			}, 200);

			// Alternar visibilidad de botones al cambiar de pestaña
			$('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
				var target = $(e.target).attr("href");
				if(target == '#activos') {
					$('#btns-activos').show();
					$('#btns-obras').hide();
				} else if(target == '#obras') {
					$('#btns-activos').hide();
					$('#btns-obras').show();
				}
			});
		});
	</script>

	<script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>



		<script type="text/javascript">
			$(document).ready(function(){
				//initialize the javascript
				App.init();
				App.dataTables();
				$('[data-toggle="tooltip"]').tooltip(); 

				$('.dinero').inputmask({ 'alias': 'numeric', 
				'groupSeparator': ',', 'autoGroup': true, 'digits': 2, 
				'digitsOptional': false, 
				'prefix': '', 
				'placeholder': '0'});

			});
		</script>


		<script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/js/logistica/activofijo.js?v='.time()) }}" type="text/javascript"></script> 
		<script src="{{ asset('public/js/catalogo/producto.js?v='.$version) }}" type="text/javascript"></script> 
		
@stop
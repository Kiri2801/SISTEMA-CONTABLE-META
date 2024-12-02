<!-- Configuracion-->
<div id="modal-depreciacion-activos-fijos"
	class="modal-container modal-dialog colored-header colored-header-primary modal-effect-7">
	<div class="modal-content ">
		<div class='modal-depreciacion-activos-fijos-container'>


			@if(Session::has('mostrarmodal'))
				@php
					$datosmodal = Session::get('datosmodal');
					$resultado_depreciacion	=	(isset($datosmodal))?$datosmodal['resultado_depreciacion']:NULL;
					$resultado_asientos		=	(isset($datosmodal))?$datosmodal['resultado_asientos']:NULL;
				@endphp
				<div class="modal-header">
					<button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button>
					<h3 class="modal-title">
						Datos Depreciacion
					</h3>
				</div>
				<div class="modal-body">


					<div  class="row regla-modal">
						<div class="col-sm-12">
							<div class="rowaux">
								<div class='listainventarios'>
									<div class="row justify-content-center panel panel-danger" style="padding-top: 40px;">
									@if(isset($resultado_depreciacion) && $resultado_depreciacion!='')
										<div class="col-sm-12 panel-body" style="margin: auto;">
										<table class="table table-responsive" style="background-color: #EEEEEE;overflow: hidden;border-radius: 8px;border: solid 1px #333333;">
											<tbody>
												<tr>
													<th><span class="title">Activo Fijo</span></th>
													<td><span class="description">{{$resultado_depreciacion["nombre"]}}</span></td>
												</tr>
												<tr>
													<th><span class="title">Cuenta Contable Activo</span></th>
													<td><span class="description">{{$resultado_depreciacion["cuenta_activo"]}}</span></td>
												</tr>
												<tr>
													<th><span class="title">Tasa de Depreciación</span></th>
													<td><span class="description">{{$resultado_depreciacion["tasa_depreciacion"]}} {{ isset($resultado_depreciacion["tasa_depreciacion"]) ? '%' : ''}}</span></td>
												</tr>
												<tr>
													<th><span class="title">Fecha de Inicio de Depreciación del Activo</span></th>
													<td><span class="description">{{(isset($resultado_depreciacion["fecha_inicio_depreciacion"]) && $resultado_depreciacion["fecha_inicio_depreciacion"] != '') ? date("d/m/Y", strtotime($resultado_depreciacion["fecha_inicio_depreciacion"])) : '--'}}</span></td>
												</tr>
												<tr>
													<th><span class="title">Periodo</span></th>
													<td><span class="description">{{$resultado_depreciacion["mes"]}}</span></td>
												</tr>
												<tr>
													<th><span class="title">Valor de Depreciación</span></th>
													<td><span class="description">S/. {{number_format((float)$resultado_depreciacion["monto_depreciar"],2)}}</span></td>
												</tr>
												<tr>
													<th><span class="title">Depreciación acumulada hasta la fecha</span></th>
													<td><span class="description">S/. {{(isset($resultado_depreciacion["depreciacion_acumulada_actualizada"]) && $resultado_depreciacion["depreciacion_acumulada_actualizada"] != '') ? number_format((float)$resultado_depreciacion["depreciacion_acumulada_actualizada"],2) : '--'}}</span></td>
												</tr>
												</tr>
											</tbody>
										</table>
										</div>
									@endif
									@if (isset($resultado_asientos))
										<div class="col-sm-8 panel-body" style="margin: auto;">
											@foreach ($resultado_asientos as $clave => $asiento)
												@if (isset($asiento[0]))
													<div class="container asientos-depreciacion">
														<table class="cabecera table table-responsive">
																<thead>
																	<tr>
																		<th scope="row" class="col-md-2">Fecha</td>
																		<th class="col-md-4">Glosa</td>
																		<th class="col-md-2">Debe</td>
																		<th class="col-md-2">Haber</td>
																		<th class="col-md-2"></td>
																	</tr>
																</thead>
																<tbody>
																	<tr>
																		<td scope="row">{{$asiento[0]['fecha']}}</td>
																		<td>{{$asiento[0]['glosa']}}</td>
																		<td>{{$asiento[0]['debe']}}</td>
																		<td>{{$asiento[0]['haber']}}</td>
																		<td><button type="button" class="btn btn-info" data-toggle="collapse" data-target="#detalle{{$clave}}">Ver detalle</button></td>
																	</tr>
																</tbody>
														</table>
														<div id="detalle{{$clave}}" class="collapse">
															<table class="table table-striped table-responsive">      
																<thead>
																	<tr>
																		<th scope="row" class="col-md-2">Cuenta</td>
																		<th class="col-md-4">Glosa</td>
																		<th class="col-md-2">Debe</td>
																		<th class="col-md-2">Haber</td>
																		<th class="col-md-2"></td>
																	</tr>
																</thead>
																<tbody>
																	@foreach ($asiento[0]['detalle'] as $detalle)
																		<tr>
																			<td scope="row">{{$detalle['cuenta']}}</td>
																			<td>{{$detalle['glosa']}}</td>
																			<td>{{$detalle['debe']}}</td>
																			<td>{{$detalle['haber']}}</td>
																			<td></td>
																		</tr>
																	@endforeach
																</tbody>
															</table>
														</div>
													</div>
												@endif
											@endforeach
										</div>
									@endif
							</div>
								</div>
							</div>
						</div>
					</div>



					<div class="separadordiv"></div>
					
				</div>

				<div class="modal-footer">
					<button type="button" data-dismiss="modal"  id='btncerrarmodaldepreciacion' name='btncerrarmodaldepreciacion' class="btncerrarmodaldepreciacion btn btn-danger modal-close">Cerrar</button>
				</div>
			@endif
			@if(isset($ajax))
				<script type="text/javascript">
					$(document).ready(function(){
						App.init();
						App.dataTables();
					});
				</script>
			@endif


			
		</div>
	</div>
</div>
<div class="modal-overlay"></div>


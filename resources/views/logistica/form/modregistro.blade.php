<div class="container">
	<div class="row">
		<ul class="nav nav-tabs" id="myTab" role="tablist">
			<li class="nav-item active tabgeneral">
				<a id="tab-general"  data-toggle="tab" href="#general">
					Informaci&oacute;n General
				</a>
				<div class='errortab'>
					<i class="fa fa-exclamation" aria-hidden="true"></i>
				</div>
				<div class='bientab'>
					 <i class="fa fa-check" aria-hidden="true"></i> 
				</div>
			</li>
			@if (isset($producto) || (isset($activofijo) && $activofijo->modalidad_adquisicion != 'OBRA'))
				<li class="nav-item tabcompra">
					<a id="tab-compra" data-toggle="tab" href="#compra">Informaci&oacute;n de Compra</a>
					<div class='errortab'>
						<i class="fa fa-exclamation" aria-hidden="true"></i>
					</div>
					<div class='bientab'>
						 <i class="fa fa-check" aria-hidden="true"></i> 
					</div>
				</li>
			@endif
			<li class="nav-item tabdepreciacion">
				<a id="tab-depreciacion" data-toggle="tab" href="#depreciacion">Informaci&oacute;n de Depreciaci&oacute;n</a>
				<div class='errortab'>
					<i class="fa fa-exclamation" aria-hidden="true"></i>
				</div>
				<div class='bientab'>
					 <i class="fa fa-check" aria-hidden="true"></i> 
				</div>
			</li>
			@if (isset($activofijo))
				<li class="nav-item tabbaja {{ ($activofijo->estado == 'BAJA') ? 'info-baja' : 'info-depreciacion' }}"><a>{{ ($activofijo->estado != 'BAJA') ? $activofijo->estado_depreciacion : 'BAJA' }}</a>
				</li>
			@endif
		</ul>
		<div class="tab-content">
			<div class="tab-pane fade active in" id="general">
				<div class="row" style="margin-top: 20px; margin-bottom: 32px;">
					@if (isset($producto) || (isset($activofijo) && $activofijo->modalidad_adquisicion != 'OBRA'))
						<div class="col-xs-12 col-sm-4 col-md-3 col-lg-3">
								<div class="card border-primary mb-3">
										<div class="card-icon"><i class="icon mdi mdi-key info-card"></i></div>
										<div class="card-body">
												<h5 class="card-title">C&oacute;digo de Producto</h5>
												<p class="card-text">{{ isset($producto) ? $producto->COD_PRODUCTO : $activofijo->cod_producto }}</p>
												<input type="hidden" name="codproducto" value="{{ isset($producto) ? $producto->COD_PRODUCTO : $activofijo->cod_producto }}" />
												@if (isset($producto))
														<input type="hidden" id="canproducto"  name="canproducto" value="{{ $cantidad_productos }}" />
												@endif 
										</div>
								</div>
						</div>
						<div class="col-xs-12 col-sm-8 col-md-9 col-lg-9">
								<div class="card border-primary mb-3">
										<div class="card-icon"><i class="icon mdi mdi-info info-card"></i></div>
										<div class="card-body">
												<h5 class="card-title">Nombre de Producto</h5>
												<p class="card-text">{{ isset($producto) ? $producto->NOM_PRODUCTO : $activofijo->nombre }}</p>
												<input type="hidden" name="nomproducto" value="{{ isset($producto) ? $producto->NOM_PRODUCTO : $activofijo->nombre }}" />
										</div>
								</div>
						</div>
					@else
						<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
								<div class="form-group">
										<label class="control-label">
												<div class="tooltipcss">Nombre <span class='requerido'>*</span>
														<span class="tooltiptext">Nombre</span>
												</div>
										</label>
										<input type="text" id="nomproducto" name='nomproducto' value="{{ isset($activofijo) ? old('nomproducto', $activofijo->nombre) : old('nomproducto') }}" placeholder="Nombre del Activo Fijo" required="" maxlength="120" autocomplete="off" class="form-control input-sm" data-aw="1" />
										@include('error.erroresvalidate', [ 'id' => $errors->has('nomproducto') ,
										'error' => $errors->first('nomproducto', ':message') ,
										'data' => '1'])
								</div>
						</div>
					@endif
				</div>

				<div class="row" style="margin-bottom: 20px;">
					<div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
						<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-present-to-all info-card"></i></div>
								<div class="card-body">
										<h5 class="card-title">Origen</h5>
										<p class="card-text">{{ isset($activofijo) ? $activofijo->origen : "MANUAL" }}</p>
								</div>
						</div>
					</div>

					<div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
						<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
										<h5 class="card-title">Creado</h5>
										<p class="card-text">{{ isset($activofijo) ? date("d/m/Y H:i", strtotime($activofijo->fecha_registro)) : date("d-m-Y") }}</p>
								</div>
						</div>
					</div>

					<div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
						<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
										<h5 class="card-title">Modificado</h5>
										<p class="card-text">{{ isset($activofijo) ? date("d/m/Y H:i", strtotime($activofijo->fecha_modificacion)) :  date("d-m-Y") }}</p>
								</div>
						</div>
					</div>

					<div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
						<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
										<h5 class="card-title">Inicio Depreciacion</h5>
										<p class="card-text">{{ isset($activofijo) ? date("d/m/Y H:i", strtotime($activofijo->fecha_)) :  date("d-m-Y") }}</p>
								</div>
						</div>
					</div>
				</div>

				<div class="row">
					<input type="hidden" name="idtiposactivosdatoscompra" id='idtiposactivosdatoscompra' value={{ $idcategoriasdatoscompra }}>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
							<div class="form-group">
									<label class="control-label">
											<div class="tooltipcss">Item PLE <span class='requerido'>*</span>
												<span class="tooltiptext">Item PLE</span>
											</div>
									</label>
									<input type="text" id="itemple" name='itemple' disabled 
										value="{{ isset($activofijo) ? old('itemple', $activofijo->item_ple) : $item_ple[0] }}"
										placeholder="Item PLE"
										@if(isset($producto) && $cantidad_productos > 1) disabled @else required="" @endif
										maxlength="10"
										autocomplete="off"
										style="height: 34px !important;" 
										class="input form-control input-md" data-aw="1" 
										/>
									@include('error.erroresvalidate', 
										[ 'id' => $errors->has('itemple') ,
										'error' => $errors->first('itemple', ':message') ,
										'data' => '1'])
							</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="form-group" style="padding-top:0px;">
							<label class="control-label">
								<div class="tooltipcss">Asignado A :
									<span class="tooltiptext">Asignado A :</span>
								</div>
							</label>
							{!! Form::select( 'trab_asigna_bien', $combo_trabajadores_asignar, $select_combo_trabajadores_asignar,
							[
							'class' => 'form-control control select2' ,
							'id' => 'trab_asigna_bien',
							'disabled'=>'',
							'required'=>'true',
							'data-aw' => '1',
							]) !!}
							<input type="hidden" id='cad_trab_asigna_bien' name="cad_trab_asigna_bien" value="@if(isset($activofijo)){{ $activofijo->CAD_RECIBE }}@else {{ '' }}@endif">
						</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Categor&iacute;a
									<span class="tooltiptext">Categor&iacute;a.</span>
								</div>
							</label>
							{!! Form::select( 'categoria', $combo_categoria_activo_fijo, array(),
							[
							'class' => 'form-control control select2' ,
							'id' => 'categoria',
							'disabled'=>'',
							'data-aw' => '1',
							]) !!}
						</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Tipo de Activo
									<span class="tooltiptext">Tipo de Activo</span>
								</div>
							</label>
							{!! Form::select( 'tipoactivo', $combo_tipo_activo_fijo, array(),
							[
							'class' => 'form-control control select2' ,
							'id' => 'tipoactivo',
							'disabled'=>'',
							'data-aw' => '1',
							]) !!}
						</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
							<div class="form-group">
									<label class="control-label">
											<div class="tooltipcss">Activo Principal
													<span class="tooltiptext">Activo Principal</span>
											</div>
									</label>

									{!! Form::select( 'activoprincipal', $combo_obra, array(),
									[
									'class' => 'form-control control select2' ,
									'disabled'=>'',
									'id' => 'activoprincipal',
									'data-aw' => '1',
									]) !!}
							</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="form-group">
								<label class="control-label">
										<div class="tooltipcss">Estado
												<span class="tooltiptext">Estado del Activo</span>
										</div>
								</label>
								{!! Form::select( 'estado', $combo_estado_activo_fijo, array(),
								[
								'class' => 'form-control control select2' ,
								'id' => 'estado',
								'data-aw' => '1',
								]) !!}
						</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
							<div class="form-group">
									<label class="control-label">
											<div class="tooltipcss">Estado de Conservaci&oacute;n
													<span class="tooltiptext">Estado de Conservaci&oacute;n</span>
											</div>
									</label>
									{!! Form::select( 'estadoconservacion', $combo_estado_conservacion_activo_fijo, $select_estado_conervacion_activo_fijo,
									[
									'class' => 'form-control control select2' ,
									'id' => 'estadoconservacion',
									'data-aw' => '1',
									]) !!}
							</div>
					</div>
				</div>

				<div class="row">
					<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
							<div class="form-group">
									<label class="control-label">
											<div class="tooltipcss">Observaci&oacute;n
													<span class="tooltiptext">Observaci&oacute;n</span>
											</div>
									</label>
									<input type="textarea" disabled id="observacion" name='observacion' value="{{ isset($activofijo->observacion) ?  old('observacion', $activofijo->observacion) : old('observacion') }}" placeholder="Observacion" maxlength="200" autocomplete="off" class="form-control input-sm" data-aw="1" />
									@include('error.erroresvalidate', [ 'id' => $errors->has('observacion') ,
									'error' => $errors->first('observacion', ':message') ,
									'data' => '1'])
							</div>
					</div>
				</div>

				<div class="row" style="margin-top: 25px;">
					@if (isset($activofijo) && $activofijo->estado == 'BAJA')
						<div class="col-xs-12 col-sm-6 col-md-3 col-lg-4">
								<div class="form-group">
									<label class="control-label">
											<div class="tooltipcss">
													Fecha de Baja
											</div>
									</label>
								<input type="text" id="fechabaja" name='fechabaja' value="{{ date("d/m/Y H:i", strtotime($activofijo->fecha_baja)) }}" autocomplete="off" class="form-control input-sm" data-aw="1" disabled/>
							</div>
						</div> 
					@endif
				</div>
				<div class="row" style="margin-top: 20px;">
						<div class="col-sm-12" style="display:flex; justify-content:end;">
							@if (isset($producto) || (isset($activofijo) && $activofijo->modalidad_adquisicion != 'OBRA'))
								<a id="acompra" class="btn btn-primary btn-lg" style="width: 80px;" title="Siguiente"><i class="icon mdi mdi-chevron-right"></i></a>
							@else
								<a id="adepreciacion_directo" class="btn btn-primary btn-lg" style="width: 80px;" onclick="$('#tab-depreciacion').click();" title="Siguiente"><i class="icon mdi mdi-chevron-right"></i></a>
							@endif
						</div>
				</div>
			</div>
			@if (isset($producto) || (isset($activofijo) && $activofijo->modalidad_adquisicion != 'OBRA'))
				<div class="tab-pane fade" id="compra">
					<div class="row"  style="margin-top: 20px; margin-bottom: 32px;">
							<div class="col-xs-12 col-sm-4 col-md-4 col-lg-3">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-key info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">RUC Proveedor</h5>
									<p class="card-text">{{ isset($activofijo) ? (!empty($activofijo->ruc_empresa) ? $activofijo->ruc_empresa : (isset($activofijo->empresa) ? $activofijo->empresa->NRO_DOCUMENTO : '')) : (isset($producto) ? $producto->NRO_DOCUMENTO : '') }}</p>
									<input type="hidden" name="coddocumentoctble" value="{{ isset($activofijo) ? $activofijo->cod_documento_ctble  : (isset($producto) ? $producto->COD_DOCUMENTO_CTBLE : '') }}" />
									<input type="hidden" name="codtabla" value="{{ isset($activofijo) ? $activofijo->cod_tabla  : (isset($producto) ? $producto->COD_TABLA : '') }}" />
									<input type="hidden" name="codtablaasoc" value="{{ isset($activofijo) ? $activofijo->cod_tabla_asoc  : (isset($producto) ? $producto->COD_TABLA_ASOC : '') }}" />
								</div>
							</div>
						</div>
						<div class="col-xs-12 col-sm-8 col-md-8 col-lg-6">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-info info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Razón Social</h5>
									<p class="card-text">{{ isset($activofijo) ? (!empty($activofijo->proveedor) ? $activofijo->proveedor : (isset($activofijo->empresa) ? $activofijo->empresa->NOM_EMPR : '')) : (isset($producto) ? $producto->NOM_EMPR : '') }}</p>
								</div>
							</div>
						</div>
							<div class="col-xs-12 col-sm-4 col-md-3 col-lg-3">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-present-to-all info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Factura</h5>
									<p class="card-text">{{ isset($activofijo) ? (!empty($activofijo->factura) ? $activofijo->factura : (isset($activofijo->documento) ? $activofijo->documento->NRO_SERIE.'-'.$activofijo->documento->NRO_DOC : '-')) : (isset($producto) ? $producto->NRO_SERIE.'-'.$producto->NRO_DOC : '-') }}</p>
								</div>
							</div>
						</div>
							<div class="col-xs-12 col-sm-4 col-md-4 col-lg-3">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Fecha Adquisici&oacute;n</h5>
									<p class="card-text">{{ isset($activofijo) ? (!empty($activofijo->fecha_emision) ? date("d/m/Y", strtotime($activofijo->fecha_emision)) : (isset($activofijo->documento) ? date("d/m/Y", strtotime($activofijo->documento->FEC_EMISION)) : '-')) : (isset($producto) ? date("d/m/Y", strtotime($producto->FEC_EMISION)) : '-') }}</p>
								</div>
							</div>
						</div>
							<div class="col-xs-12 col-sm-4 col-md-4 col-lg-3">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Precio (No Inc. IGV)</h5>
									<p class="card-text">{{ isset($activofijo) ? (!empty($activofijo->base_de_calculo) ? number_format($activofijo->base_de_calculo, 4) : (isset($activofijo->detalle) ? $activofijo->detalle->CAN_PRECIO_UNIT : '0.00')) : (isset($producto) ? $producto->CAN_PRECIO_UNIT : '0.00') }}</p>
								</div>
							</div>
						</div>
					</div>

					
						<div class="row datos-serie">
							<div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
								<div class="form-group">
									<label class="control-label">
										<div class="tooltipcss">Marca
											<span class="tooltiptext">Marca</span>
										</div>
									</label>
									<input type="text" disabled id="marca" name='marca' value="{{ isset($activofijo) ? old('marca', $activofijo->marca) : old('marca') }}" placeholder="Marca" maxlength="100" autocomplete="off" class="form-control input-sm" data-aw="1" />
									@include('error.erroresvalidate', [ 'id' => $errors->has('marca') ,
									'error' => $errors->first('marca', ':message') ,
									'data' => '1'])
								</div>
							</div>
							<div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
								<div class="form-group">
									<label class="control-label">
										<div class="tooltipcss">Modelo
											<span class="tooltiptext">Modelo</span>
										</div>
									</label>
									<input type="text" disabled id="modelo" name='modelo' value="{{ isset($activofijo) ? old('modelo', $activofijo->modelo) : old('modelo') }}" placeholder="Modelo" maxlength="100" autocomplete="off" class="form-control input-sm" data-aw="1" />
									@include('error.erroresvalidate', [ 'id' => $errors->has('modelo') ,
									'error' => $errors->first('modelo', ':message') ,
									'data' => '1'])
								</div>
							</div>
							<div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
								<div class="form-group">
									<label class="control-label">
										<div class="tooltipcss">Serie
											<span class="tooltiptext">Serie</span>
										</div>
									</label>
									<input type="text" disabled id="numero_serie" name='numero_serie' value="{{ isset($activofijo) ? old('numero_serie', $activofijo->numero_serie) : old('numero_serie') }}" placeholder="Número de Serie" maxlength="60" autocomplete="off" class="form-control input-sm" data-aw="1" />
									@include('error.erroresvalidate', [ 'id' => $errors->has('numero_serie') ,
									'error' => $errors->first('numero_serie', ':message') ,
									'data' => '1'])
								</div>
							</div>
							<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
									<div class="form-group">
										<label class="control-label">
												<div class="tooltipcss">Decripcion
														<span class="tooltiptext">Descripcion</span>
												</div>
										</label>
										<input type="text" disabled id="descripcion" name='descripcion'  value="{{ isset($activofijo->descripcion) ?  old('descripcion', $activofijo->descripcion) : old('descripcion') }}" placeholder="Descripcion" maxlength="100" autocomplete="off" class="form-control input-sm" data-aw="1" />
										@include('error.erroresvalidate', [ 'id' => $errors->has('descripcion') ,
										'error' => $errors->first('descripcion', ':message') ,
										'data' => '1'])
									</div>
								</div>
						</div>

					<div class="row">
						<div class="col-sm-12" style="display:flex; justify-content:end;">
							<a id="adepreciacion" class="btn btn-primary btn-lg" style="width: 80px;"><i class="icon mdi mdi-chevron-right"></i></a>
						</div>
					</div>
				</div>
			@endif
			<div class="tab-pane fade" id="depreciacion">
				<div class="row">
					<div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Fecha de Inicio <span class='requerido'>*</span>
									<span class="tooltiptext">Fecha de Inicio de Depreciaci&oacute;n</span>
								</div>
							</label>
							<input type="date" 
								{{-- value="@if(isset($activofijo)){{old('fechainiciodepreciacion',$activofijo->fecha_inicio_depreciacion)}}@elseif(isset($producto)){{old('fechainiciodepreciacion',date_format(date_create($producto->FEC_EMISION), 'd/m/Y'))}}@else{{old('fechainiciodepreciacion',date('d/m/Y'))}}@endif" --}}
								value="@if(isset($activofijo)){{ \Carbon\Carbon::parse($activofijo->fecha_inicio_depreciacion)->format('Y-m-d') }}@else {{ \Carbon\Carbon::now()->format('Y-m-d') }} @endif" 
								id='fechainiciodepreciacion' name='fechainiciodepreciacion' required = ""
								placeholder="Fecha Inicio" class="form-control input-sm" {{ (isset($activofijo) && ($activofijo->estado_depreciacion != "SIN DEPRECIAR")) ? 'disabled' : '' }}>
							</div>
						</div>
					</div>

					<div class="col-xs-12 col-sm-6 col-md-8 col-lg-3" id="base-calculo">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Base de C&aacute;lculo <span class='requerido'>*</span>
									<span class="tooltiptext">Base de C&aacute;lculo</span>
								</div>
							</label>
							<input type="text" id="basedecalculo" 
							name='basedecalculo' 
							value="@if(isset($activofijo) || isset($producto)){{ isset($activofijo) ? old('basedecalculo', $activofijo->base_de_calculo) : old('basedecalculo', $producto->CAN_PRECIO_UNIT) }}@endif" 
							placeholder="Saldo Inicial de Depreciación" 
							required="" maxlength="14" autocomplete="off" 
							class="form-control input-sm importe" 
							data-aw="1" {{ (isset($activofijo) && ($activofijo->estado_depreciacion != "SIN DEPRECIAR")) ? 'disabled' : '' }}/>
							@include('error.erroresvalidate', [ 'id' => $errors->has('basedecalculo') ,
							'error' => $errors->first('basedecalculo', ':message') ,
							'data' => '1'])
						</div>
					</div>
					<div class="col-xs-12 col-sm-6 col-md-8 col-lg-3" id="base-calculo-compuesto" style="display: none;">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Base de C&aacute;lculo Compuesto<span class='requerido'>*</span>
									<span class="tooltiptext">Base de C&aacute;lculo Activo Fijo Compuesto</span>
								</div>
							</label>
							<input type="text" id="basedecalculocompuesto" 
							name='basedecalculocompuesto' 
							value="@if(isset($activofijo) || isset($producto)){{ isset($activofijo) ? old('basedecalculo', $activofijo->base_de_calculo) : old('basedecalculo', $producto->CAN_VALOR_VTA) }}@endif" 
							placeholder="Saldo Inicial de Depreciación" 
							maxlength="14" autocomplete="off" 
							class="form-control input-sm importe" 
							data-aw="1" {{ (isset($activofijo) && ($activofijo->estado_depreciacion != "SIN DEPRECIAR")) ? 'disabled' : '' }}
							/>
							@include('error.erroresvalidate', [ 'id' => $errors->has('basedecalculocompuesto') ,
							'error' => $errors->first('basedecalculocompuesto', ':message') ,
							'data' => '1'])
						</div>
					</div>
					<div class="col-xs-12 col-sm-9 col-md-8 col-lg-3">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">{{ (isset($activofijo) && ($activofijo->estado_depreciacion != "SIN DEPRECIAR")) ? 'Depreciación Acumulada' : 'Saldo Inicial D. Acumulada'}}  <span class='requerido'>*</span>
									<span class="tooltiptext">Saldo Inicial de Depreciaci&oacute;n Acumulada</span>
								</div>
							</label>
							<input type="text" id="saldoiniciodepreciacionacumulada" 
							name='saldoiniciodepreciacionacumulada' 
							value="{{ isset($activofijo) ? old('saldoiniciodepreciacionacumulada', $activofijo->depreciacion_acumulada) : old('saldoiniciodepreciacionacumulada', 0) }}" 
							placeholder="Saldo Inicial Dep. Acumulada" 
							required="" 
							maxlength="14" 
							autocomplete="off" 
							class="form-control input-sm importe" 
							data-aw="1" {{ (isset($activofijo) && ($activofijo->estado_depreciacion != "SIN DEPRECIAR")) ? 'disabled' : '' }}/>
							@include('error.erroresvalidate', [ 'id' => $errors->has('saldoiniciodepreciacionacumulada') ,
							'error' => $errors->first('saldoiniciodepreciacionacumulada', ':message') ,
							'data' => '1'])
						</div>
					</div>

				</div> 
				<div class="row" style="margin-top: 30px; margin-bottom: 20px;">
					<div class="col-sm-12" style="display:flex; justify-content:end; align-items:center; gap: 15px;">
						<a href="{{ url('gestion-almacen-activos-transferidos/'.$idopcion) }}" class="btn btn-default btn-lg" style="min-width: 110px; margin-right: 10px;">
							<i class="icon mdi mdi-chevron-left"></i> Atras
						</a>
						@if(isset($activofijo) && $activofijo->estado_depreciacion == 'SIN DEPRECIAR')
							<button type="submit" id='btnsincactivofijo' class="btnsincactivofijo btn btn-primary btn-lg" style="min-width: 120px;">
								Modificar <i class="icon mdi mdi-check"></i>
							</button>
						@endif
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

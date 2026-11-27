<div class="container">
	<div class="row">
		{{-- <ul class="nav nav-tabs"> --}}
		<ul class="nav nav-tabs" id="myTab" role="tablist">
			{{-- <li class="active"> --}}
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

						@if (isset($producto))
							<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12" style="margin-top: 15px;">
								<div class="panel panel-default" style="border: 1px solid #bce8f1; background: linear-gradient(135deg, #eef7fc 0%, #ffffff 100%); border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.04); padding: 12px 18px; margin-bottom: 5px;">
									<div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
										<div class="col-xs-12 col-sm-4 col-md-4" style="border-right: 1px solid #d9edf7; padding: 6px 15px;">
											<div style="font-size: 11px; text-transform: uppercase; color: #5c768d; font-weight: 600; letter-spacing: 0.5px;">
												<i class="mdi mdi-receipt" style="color: #3498db; font-size: 15px; vertical-align: middle;"></i> Total Factura:
											</div>
											<div style="font-size: 20px; font-weight: 700; color: #2c3e50; margin-top: 2px;">
												{{ number_format($producto->STOCK, 0) }} <span style="font-size: 12px; font-weight: 500; color: #7f8c8d;">unidades</span>
											</div>
										</div>
										<div class="col-xs-12 col-sm-4 col-md-4" style="border-right: 1px solid #d9edf7; padding: 6px 15px;">
											<div style="font-size: 11px; text-transform: uppercase; color: #27ae60; font-weight: 600; letter-spacing: 0.5px;">
												<i class="mdi mdi-check-circle" style="color: #27ae60; font-size: 15px; vertical-align: middle;"></i> Cantidad a Registrar Ahora:
											</div>
											<div style="font-size: 20px; font-weight: 700; color: #27ae60; margin-top: 2px;">
												{{ number_format($cantidad_productos, 0) }} <span style="font-size: 12px; font-weight: 500; color: #27ae60;">unidades</span>
											</div>
										</div>
										<div class="col-xs-12 col-sm-4 col-md-4" style="padding: 6px 15px;">
											<div style="font-size: 11px; text-transform: uppercase; color: #e67e22; font-weight: 600; letter-spacing: 0.5px;">
												<i class="mdi mdi-clock-alert" style="color: #e67e22; font-size: 15px; vertical-align: middle;"></i> Saldo Pendiente en Almacén:
											</div>
											<div style="font-size: 20px; font-weight: 700; color: #d35400; margin-top: 2px;">
												{{ number_format(max(0, $producto->CAN_PRODUCTO - $cantidad_productos), 0) }} <span style="font-size: 12px; font-weight: 500; color: #e67e22;">unidades</span>
											</div>
										</div>
									</div>
								</div>
							</div>
						@endif
						@if(isset($producto) && isset($cuarto_uit))
							@php
								$precio_unit_comp = (float)$producto->CAN_PRECIO_UNIT;
								$supera_uit_ind = $precio_unit_comp >= (float)$cuarto_uit;
							@endphp
							<div class="col-xs-12 col-sm-12" style="margin-top: 10px;">
								@if($supera_uit_ind)
									<div class="alert alert-success" style="padding: 8px 15px; margin-bottom: 12px; border-radius: 6px; font-size: 13px; background-color: #d4edda; border-color: #c3e6cb; color: #155724;">
										<i class="mdi mdi-check-circle" style="font-size: 16px; vertical-align: middle; margin-right: 5px;"></i>
										<b>Control 1/4 UIT:</b> El precio unitario (S/ {{ number_format($precio_unit_comp, 2) }}) supera el 1/4 de UIT vigente (S/ {{ number_format($cuarto_uit, 2) }}). Califica formalmente como <b>Activo Fijo Individual</b>.
									</div>
								@else
									<div class="alert alert-warning" style="padding: 8px 15px; margin-bottom: 12px; border-radius: 6px; font-size: 13px; background-color: #fff3cd; border-color: #ffeeba; color: #856404;">
										<i class="mdi mdi-alert" style="font-size: 16px; vertical-align: middle; margin-right: 5px;"></i>
										<b>Control 1/4 UIT:</b> El precio unitario (S/ {{ number_format($precio_unit_comp, 2) }}) es <b>menor a 1/4 de UIT</b> (S/ {{ number_format($cuarto_uit, 2) }}). Según SUNAT califica como <b>Gasto</b>, salvo que forme parte de un activo <b>COMPUESTO</b> o de una <b>OBRA</b>.
									</div>
								@endif
							</div>
						@endif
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
					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-present-to-all info-card"></i></div>
								<div class="card-body">
										<h5 class="card-title">Origen</h5>
										<p class="card-text">{{ isset($activofijo) ? $activofijo->origen : "MANUAL" }}</p>
								</div>
						</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
										<h5 class="card-title">Creado</h5>
										<p class="card-text">{{ isset($activofijo) ? date("d/m/Y H:i", strtotime($activofijo->fecha_registro)) : date("d-m-Y") }}</p>
								</div>
						</div>
					</div>

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
										<h5 class="card-title">Modificado</h5>
										<p class="card-text">{{ isset($activofijo) ? date("d/m/Y H:i", strtotime($activofijo->fecha_modificacion)) :  date("d-m-Y") }}</p>
								</div>
						</div>
					</div>
				</div>

				<div class="row">
					<input type="hidden" name="idtiposactivosdatoscompra" id='idtiposactivosdatoscompra' value={{ $idcategoriasdatoscompra }}>
					<input type="hidden" name="idtiposactivosdepaut" id='idtiposactivosdepaut' value={{ $idcategoriasdepaut }}>
					<input type="hidden" name="producto_cat" id='producto_cat' value={{ $producto_cat }}>

					@if($cantidad_productos==1)
					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
							<div class="form-group">
									<label class="control-label">
											<div class="tooltipcss">Item PLE <span class='requerido'>*</span>
												<span class="tooltiptext">Item PLE</span>
											</div>
									</label>
									<input type="text" id="itemple" name='itemple' 
										value="{{ isset($activofijo) ? old('itemple', $activofijo->item_ple) : $item_ple }}"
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
					@endif

					<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
						<div class="form-group" style="padding-top:0px;">
							<label class="control-label">
								<div class="tooltipcss">Asignado A :
									<span class="tooltiptext">Asignado A</span>
								</div>
							</label>
							{!! Form::select( 'trab_asigna_bien', $combo_trabajadores_asignar, $select_combo_trabajadores_asignar,
							[
							'class' => 'form-control control select2' ,
							'id' => 'trab_asigna_bien',
							'required'=>'true',
							'data-aw' => '1',
							]) !!}
							<input type="hidden" id='cad_trab_asigna_bien' name="cad_trab_asigna_bien" value="@if(isset($activofijo)){{ $activofijo->CAD_RECIBE }}@elseif(isset($nombre_responsable_oc) && !empty($nombre_responsable_oc)){{ $nombre_responsable_oc }}@else {{ '' }}@endif">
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
							'required'=>'',
							'disabled'=>'true',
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
							<input type="text" class="form-control input-sm" value="INDIVIDUAL" readonly style="font-weight: 700; background: #eef2f7; color: #1a3a5c;">
							<input type="hidden" name="tipoactivo" id="tipoactivo" value="INDIVIDUAL">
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
									<input type="textarea" id="observacion" name='observacion' 
									value="{{ isset($activofijo->observacion) ?  old('observacion', $activofijo->observacion) : old('observacion') }}" 
									placeholder="Observacion" maxlength="200" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
									@include('error.erroresvalidate', [ 'id' => $errors->has('observacion') ,
									'error' => $errors->first('observacion', ':message') ,
									'data' => '1'])
							</div>
					</div>
				</div>

				<div class="row">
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
				<div class="row">
						<div class="col-sm-12" style="display:flex; justify-content:end;">
								<a id="acompra" class="btn btn-primary btn-lg" style="width: 80px;"><i class="icon mdi mdi-chevron-right"></i></a>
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
									<p class="card-text">{{ isset($activofijo) ? $activofijo->empresa->NRO_DOCUMENTO : $producto->NRO_DOCUMENTO }}</p>
									<input type="hidden" name="hruc_empresa" id='hruc_empresa' value="{{ $producto->NRO_DOCUMENTO }}" />
									<input type="hidden" name="coddocumentoctble" value="{{ isset($activofijo) ? $activofijo->cod_documento_ctble  : $producto->COD_DOCUMENTO_CTBLE }}" />
									<input type="hidden" name="codtabla" value="{{ isset($activofijo) ? $activofijo->cod_tabla  : $producto->COD_TABLA_AF }}" />
									<input type="hidden" name="codtablaasoc" value="{{ isset($activofijo) ? $activofijo->cod_tabla_asoc  : $producto->COD_TABLA_ASOC }}" />
								</div>
							</div>
						</div>
						<div class="col-xs-12 col-sm-8 col-md-8 col-lg-6">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-info info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Razón Social</h5>
									<p class="card-text">{{ isset($activofijo) ? $activofijo->empresa->NOM_EMPR : $producto->NOM_EMPR }}</p>
									<input type="hidden" name="hproveedor" id='hproveedor' value="{{ $producto->NOM_EMPR }}">
								</div>
							</div>
						</div>
							<div class="col-xs-12 col-sm-4 col-md-3 col-lg-3">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-present-to-all info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Factura</h5>
									<p class="card-text">{{ isset($activofijo) ? $activofijo->documento->NRO_SERIE : $producto->NRO_SERIE }}-{{ isset($activofijo) ? $activofijo->documento->NRO_DOC : $producto->NRO_DOC }}</p>
									<input type="hidden" value="{{ $producto->NRO_SERIE }}-{{ $producto->NRO_DOC }}" id='hfactura' name="hfactura">
									{{-- <p ">{{ isset($activofijo) ? $activofijo->documento->NRO_SERIE : $producto->NRO_SERIE }}-{{ isset($activofijo) ? $activofijo->documento->NRO_DOC : $producto->NRO_DOC }}</p> --}}
								</div>
							</div>
						</div>
							<div class="col-xs-12 col-sm-4 col-md-4 col-lg-3">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Fecha Adquisici&oacute;n</h5>
									<p class="card-text">{{ isset($activofijo) ? date("d/m/Y", strtotime($activofijo->documento->FEC_EMISION)) : date("d-m-Y", strtotime($producto->FEC_EMISION)) }}</p>
									<input type="hidden" id='hfechaemision' name='hfechaemision' value="{{$producto->FEC_EMISION}}">
								</div>
							</div>
						</div>
							<div class="col-xs-12 col-sm-4 col-md-4 col-lg-3">
							<div class="card border-primary mb-3">
								<div class="card-icon"><i class="icon mdi mdi-calendar-alt info-card"></i></div>
								<div class="card-body">
									<h5 class="card-title">Precio (No Inc. IGV)</h5>
									<p class="card-text">{{ isset($activofijo) ? $activofijo->detalle->CAN_PRECIO_UNIT : $producto->CAN_PRECIO_UNIT }}</p>
								</div>
							</div>
						</div>
					</div>

					@if(isset($producto) && $cantidad_productos > 1)
						@for ($i = 0; $i < $cantidad_productos; $i++)
							<div class="row datos-series">
								<div class="col-xs-12 col-sm-6 col-md-3 col-lg-3">
									<div class="form-group">
										<label class="control-label">
												<div class="tooltipcss">Item PLE <span class='requerido'>*</span>
														<span class="tooltiptext">Item PLE</span>
												</div>
										</label>
										<input type="text" id="itemple_{{ $i }}" name='itemples[]' value="{{ old('itemples.'.$i, isset($item_ple[$i]) ? $item_ple[$i] : '') }}" placeholder="Item PLE" maxlength="10" autocomplete="off" class="form-control input-sm" data-aw="1" />
											@include('error.erroresvalidate', [ 'id' => $errors->has('itemple') ,
											'error' => $errors->first('itemple', ':message') ,
											'data' => '1'])
									</div>
								</div>
								<div class="col-xs-12 col-sm-6 col-md-3 col-lg-3">
									<div class="form-group">
										<label class="control-label">
												<div class="tooltipcss">Marca
														<span class="tooltiptext">Marca</span>
												</div>
										</label>
										<input type="text" id="marca_{{ $i }}" name='marca[]' value="{{ old('marca.'.$i, '') }}" placeholder="Marca" maxlength="100" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
										@include('error.erroresvalidate', [ 'id' => $errors->has('marca') ,
										'error' => $errors->first('marca', ':message') ,
										'data' => '1'])
									</div>
								</div>
								<div class="col-xs-12 col-sm-6 col-md-3 col-lg-3">
									<div class="form-group">
										<label class="control-label">
											<div class="tooltipcss">Modelo
												<span class="tooltiptext">Modelo</span>
											</div>
										</label>
										<input type="text" id="modelo_{{ $i }}" name='modelo[]' value="{{ old('modelo.'.$i, '') }}" placeholder="Modelo" maxlength="100" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
										@include('error.erroresvalidate', [ 'id' => $errors->has('modelo') ,
										'error' => $errors->first('modelo', ':message') ,
										'data' => '1'])
									</div>
								</div>
								<div class="col-xs-12 col-sm-6 col-md-3 col-lg-3">
									<div class="form-group">
										<label class="control-label">
											<div class="tooltipcss">Serie
												<span class="tooltiptext">Serie</span>
											</div>
										</label>
										<input type="text" id="numero_serie_{{ $i }}" name='numero_serie[]' value="{{ old('numero_serie.'.$i, '') }}" placeholder="Número de Serie" maxlength="60" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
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
										<input type="text" id="descripcion_{{ $i }}" name='descripcion[]'  value="{{ old('descripcion.'.$i, isset($activofijo->descripcion) ? $activofijo->descripcion : '') }}" placeholder="Descripcion" maxlength="100" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
										@include('error.erroresvalidate', [ 'id' => $errors->has('descripcion') ,
										'error' => $errors->first('descripcion', ':message') ,
										'data' => '1'])
									</div>
								</div>
							</div>
						@endfor
					@else
						<div class="row datos-serie">
							<div class="col-xs-12 col-sm-6 col-md-4 col-lg-4">
								<div class="form-group">
									<label class="control-label">
										<div class="tooltipcss">Marca
											<span class="tooltiptext">Marca</span>
										</div>
									</label>
									<input type="text" id="marca" name='marca' value="{{ isset($activofijo) ? old('marca', $activofijo->marca) : old('marca') }}" placeholder="Marca" maxlength="100" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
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
									<input type="text" id="modelo" name='modelo' value="{{ isset($activofijo) ? old('modelo', $activofijo->modelo) : old('modelo') }}" placeholder="Modelo" maxlength="100" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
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
									<input type="text" id="numero_serie" name='numero_serie' value="{{ isset($activofijo) ? old('numero_serie', $activofijo->numero_serie) : old('numero_serie') }}" placeholder="Número de Serie" maxlength="60" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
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
										<input type="text" id="descripcion" name='descripcion' value="" placeholder="Descripcion" maxlength="100" autocomplete="off" class="form-control input-sm validarmayusculas" data-aw="1" />
										@include('error.erroresvalidate', [ 'id' => $errors->has('descripcion') ,
										'error' => $errors->first('descripcion', ':message') ,
										'data' => '1'])
									</div>
								</div>
						</div>
					@endif
					<div class="row">
						<div class="col-sm-12" style="display:flex; justify-content:end;">
							<a id="adepreciacion" class="btn btn-primary btn-lg" style="width: 80px;"><i class="icon mdi mdi-chevron-right"></i></a>
						</div>
					</div>
				</div>
			@endif
			<div class="tab-pane fade" id="depreciacion">
				<div class="row">
					<div class="col-xs-12 col-sm-6 col-md-4 col-lg-3 sectiondepreciacion">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Fecha de Inicio de Depreciaci&oacute;n <span class='requerido'>*</span>
									<span class="tooltiptext">Fecha en que inicia el c&aacute;lculo de la depreciaci&oacute;n</span>
								</div>
							</label>
							<div data-min-view="2" 
								data-date-format="dd-mm-yyyy"  
								class="input-group date datetimepicker">
								<input size="16" type="text" 
								value="{{ isset($fecha_inicio_deprec_defecto) ? $fecha_inicio_deprec_defecto : date_format(date_create(date('d-m-Y')), 'd-m-Y') }}"
								id='fechainiciodepreciacion' name='fechainiciodepreciacion' required = ""
								placeholder="Fecha Inicio" class="form-control input-sm" {{ (isset($activofijo) && ($activofijo->estado_depreciacion != "SIN DEPRECIAR")) ? 'disabled' : '' }}>
								<span class="input-group-addon btn btn-primary">
									<i class="icon-th mdi mdi-calendar"></i>
								</span>
							</div>
							<span id="ayuda_depreciacion_auto" class="help-block" style="font-size: 11px; color: #27ae60; margin-top: 4px; display: block;">
								<i class="mdi mdi-check-circle" style="color: #27ae60;"></i> <b>Depreciación directa:</b> Indicar la fecha en que el bien fue entregado/puesto a disposición del área usuaria.
							</span>
							<span id="ayuda_depreciacion_no_auto" class="help-block" style="font-size: 11px; color: #7f8c8d; margin-top: 4px; display: none;">
								<i class="mdi mdi-information-outline" style="color: #3498db;"></i> <b>Activo en proceso / edificación:</b> Si aún no está en funcionamiento, puede dejar vacía la fecha. Se activará luego al editar el activo en <i>Activos Transferidos</i>.
							</span>
							
						</div>
					</div>

					<div class="col-xs-12 col-sm-6 col-md-8 col-lg-3" id="base-calculo">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Base de C&aacute;lculo <span class='requerido'>*</span>
									<span class="tooltiptext">Base de C&aacute;lculo</span>
								</div>
							</label>
							<input type="number" id="basedecalculo" 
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
							<input type="number" id="basedecalculocompuesto" 
							name='basedecalculocompuesto' 
							value="@if(isset($activofijo) || isset($producto)){{ isset($activofijo) ? old('basedecalculocompuesto', $activofijo->base_de_calculo) : old('basedecalculocompuesto', round($producto->CAN_PRECIO_UNIT * $cantidad_productos, 4)) }}@endif" 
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
							<input type="number" id="saldoiniciodepreciacionacumulada" 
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
				<div class="row">
					<div class="col-sm-12" style="display:flex; justify-content:end;">
						<a href="{{ url('gestion-almacen-activos/'.$idopcion) }}"><button type="button" id='btnatras' class="btncancelar btn btn-danger btn-lg" style="width: 110px;">Atras <i class="icon mdi mdi-chevron-left"></i></button></a>
						<span> &nbsp;&nbsp;&nbsp;</span>
						<button type="submit" id='btnsincactivofijo' class="btnsincactivofijo btn btn-primary btn-lg" style="width: 110px;">{{ isset($activofijo) ? 'Modificar': 'Transferir'}} <i class="icon mdi mdi-chevron-right"></i></button>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

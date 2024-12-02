<div class="container">
	<div class="row">
		{{-- <ul class="nav nav-tabs">
			<li class="active"><a id="tab-general" data-toggle="tab" href="#general">Depreciar Activos</a></li>
		</ul> --}}
		<div class="tab-content">
			<div class="tab-pane fade active in" id="general">
				<div class="row">

					<div class="col-xs-12 col-sm-12 col-md-8 col-lg-4 borderedondo20px">
						<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 cajareporte ajax_anio">
							@include('general.combo.cperiodo', ['sel_periodo' => ''])
							<input type="hidden" name="hperiodo_id" id='hperiodo_id' class="hperiodo_id" value="">
						</div>

						<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
							<div class="form-group" style="display: none;">
								<label class="control-label">
									<div class="tooltipcss">Fecha
										<span class="tooltiptext">Fecha</span>
									</div>
								</label>
								
								<input size="16" type="date" 
									{{-- value="{{ date("d/m/Y") }}" --}}
									 value="{{ \Carbon\Carbon::now()->format('Y-m-d') }}"
									id='fecha' name='fecha' required = ""
									placeholder="Fecha Depreciación" class="form-control input-sm">	
							</div>
							<input type="hidden" name="hactivosfijos" id='hactivosfijos' value="">
							{{-- <div class="form-group altura50">

								<div class="be-checkbox">
									<input class='documentorb'  type="checkbox" name="todos" id="todos"><label for="todos">Todos los activos</label>
								</div>
							</div> --}}
							
							<div class="form-group">
								<div class="be-checkbox">
									<input class='documentorb'  type="checkbox" name="asientos" id="asientos"><label for="asientos">Generar Asientos</label>
								</div>
							</div>
						</div>
						{{-- <div class="col-sm-4">
							<div class="form-group">
								<label class="control-label">
									<div class="tooltipcss">Depreciar
										<span class="tooltiptext">Elegir objeto de depreciaci&oacute;n</span>
									</div>
								</label>

								{!! Form::select( 'activofijo', $combo_activo_fijo, array(),
								[
								'class' => 'form-control control select2' ,
								'id' => 'activofijo',
								'data-aw' => '1',
								]) !!}
							</div>
						</div> --}}

					</div>

					{{-- <div class="col-sm-4">
						<div class="form-group">
							<label class="control-label">
								<div class="tooltipcss">Mes
									<span class="tooltiptext">Mes</span>
								</div>
							</label>
							{!! Form::select( 'mes', $combo_mes, array(),
							[
							'class' => 'form-control control select2' ,
							'id' => 'mes',
							'data-aw' => '1',
							]) !!}
						</div>
					</div> --}}
					<div class="col-xs-12 col-sm-12 col-md-4 col-lg-8 borderedondo20px" >

						<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
							<div class="form-group">
								<label class="control-label col-sm-12 leftcontrol">
									<div class="tooltipcss">Cálculo de Depreciaci&oacute;n
										<span class="tooltiptext">Cálculo de Depreciaci&oacute;n</span>
									</div>
								</label>
								<div class="be-radio inline">
									<input type="radio" 
									class='documentorb' 
									name="calculo" id="unico"  value='unico'>
									<label for="unico">Del periodo elegido</label>

									<input type="radio" 
									class='documentorb'
									name="calculo" id="ultimo"  value='ultimo' checked="checked">
									<label for="ultimo">Desde la &uacute;ltima depreciaci&oacute;n</label>
								  </div>
							</div>
						</div>
						<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 sinmargintop" >
							<div class="form-group">
								<label class="control-label col-sm-12 leftcontrol">
									<div class="tooltipcss">Condici&oacute;n del Proceso
										<span class="tooltiptext">Condici&oacute;n del Proceso</span>
									</div>
								</label>
							   
								<div class="be-radio inline">
									<input type="radio" 
									class='documentorb' 
									name="condicion" id="simulado"  value='simulado' checked="checked">
									<label for="simulado">Simular depreciaci&oacute;n</label>

									<input type="radio" 
									class='documentorb'
									name="condicion" id="procesado"  value='procesado'>
									<label for="procesado">Procesar depreciaci&oacute;n</label>
								  </div>

							</div>
						</div>


					</div>

				{{-- </div> --}}
				{{-- <div class="row col-xs-12 col-sm-12 col-md-12 col-lg-12 borderedondo20px"> --}}

				{{-- <div class="row "> --}}
					

					<div class="row">
						<div class="col-sm-12" style="display:flex; justify-content:end;margin-top: 13px;">
							<button type="submit" class="btn btn-primary btn-lg" style="width: 110px;">Procesar <i
									class="icon mdi mdi-chevron-right"></i></button>
						</div>
					</div>
				{{-- </div> --}}
				</div>
				

				{{-- @include('logistica.modal.modal') --}}
			</div>
		</div>
	</div>
</div>

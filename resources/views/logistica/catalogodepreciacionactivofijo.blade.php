@extends('template_lateral')
@section('style')
		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css?v='.$version) }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css') }} "/>
@stop

@section('section')

<div class="be-content sectioncatalogo">
		<div class="main-content container-fluid">
			<div class="row">
				<div class="col-sm-12">
					<!--Dropdowns-->
					<div class="panel panel-default">
						<div class="panel-heading panel-heading-divider">Catálogo Depreciación Activos Fijos<span class="panel-subtitle">Catálogo Depreciación Activos Fijos</span></div>
						<input type="hidden" name="idopcion" id='idopcion' value="{{ $idopcion }}">
						{{-- {!! Session::get('empresas')->COD_EMPR !!}
						{!! Session::get('centros')->COD_CENTRO !!} --}}

						<!--Tabs-->
						<div class="row">
							<!--Success Tabs-->
							<div class="col-sm-12">
								<div class="panel panel-default">
									{{-- <div class="panel-heading">Catálogo Depreciación Activos Fijos</div> --}}


									<div class="panel-body selectfiltro">

										<div class='filtrotabla row'>
											<div class="col-xs-12">
	
												{{-- <form method="POST"  action="{{ url('/catalogo-activos-fijos/'.$idopcion.'/') }}" style="border-radius: 0px;" class="form-horizontal group-border-dashed"> --}}
													{{ csrf_field() }}
												
													<div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
	
															<div class="form-group">
																	<label class="col-sm-12 control-label labelleft" style="text-align: left !important;"><b>Año :</b></label>
																	<div class="col-sm-12 abajocaja" >
																	{!! Form::select( 'anio', $combo_anios, array(),
																											[
																											'class'       => 'select2 form-control control input-sm' ,
																											'id'          => 'anio',
																											'required'    => '',
																											'data-aw'     => '1',
																											]) !!}
																	</div>
															</div>
													</div>
	
													<div class="col-xs-6 col-sm-3 col-md-2 col-lg-1 cajareporte" style="padding-top: 28px;">
	
															<div class="form-group">
																	<button type="button"
																	class="form-control button btnbuscar" 
																	id="btnbuscar" 
																	title="Cargar Datos Año"
																	style="padding: 4px; max-height: 40px;margin-top:3px">
																	Cargar
																	</button>
															</div>
													</div> 
												
												{{-- </form> --}}
		
												
											</div>
										</div>
									</div>

									<div class="tab-container">
										<ul class="nav nav-tabs nav-tabs-success">
											<li class="active"><a href="#activos-fijos" data-toggle="tab">Activos Fijos</a></li>
										</ul>
										<div class="tab-content">
											<div id="activos-fijos" class="tab-pane active cont">

												@if (session()->has('mensaje')) 
													<div class="alert alert-success">                          
														{{ session('mensaje') }}
													</div>
												@endif
												{!! session()->forget('mensaje') !!}
												<div class="listajax">
													@include('logistica.ajax.ajaxlistacatalogo')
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


		<script src="{{ asset('public/js/catalogo/producto.js?v='.$version) }}" type="text/javascript"></script> 
		
@stop
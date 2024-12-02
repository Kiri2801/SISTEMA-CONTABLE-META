@extends('template_lateral')
@section('style')

		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>

		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/css/bootsnipp.css') }} "/>
		<link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css?v='.$version) }} "/>


@stop
@section('section')


<div class="be-content crearcupon">
	<div class="main-content container-fluid">

		<!--Basic forms-->
		<div class="row">
			<div class="col-md-12">
				<div class="panel panel-default panel-border-color panel-border-color-default">

					<div class="panel-heading panel-heading-divider">Panel de Depreciación de Activos Fijos
						<span class="panel-subtitle">Panel para la ejecución del proceso de Depreciación de Activos Fijos</span>
					</div>

					<div  id="activos-fijos" class="panel-body">
						
						@if (isset($mensaje)) 
						<div class="alert {{ isset($alerta) ? $alerta : '' }} alert-dismissible">
							{{ $mensaje }}
							<button type="button" class="close" data-dismiss="alert" aria-label="Close">
								<span aria-hidden="true">&times;</span>
							</button>
						</div>
						@endif

						{{-- <form method="POST" name='formdepreciaractivofijo' id='formdepreciaractivofijo'  action="{{ url('/depreciacion-activo-fijo/success') }}" style="border-radius: 0px;" class="form-horizontal group-border-dashed"> --}}
						<form method="POST" name='formdepreciaractivofijo' id='formdepreciaractivofijo'  action="{{ url('/depreciacion-activo-fijo/'.$idopcion) }}" style="border-radius: 0px;" class="form-horizontal group-border-dashed">
							{{ csrf_field() }}
							@include('logistica.form.depreciacion')
						</form>
					
						<div class="panel panel-default panel-table">
							<div class="col-sm-12">
								<div class="panel panel-default">
									<div class='listatablasolicitudes listajax'>
										@include('logistica.ajax.ajaxlistadepreciacion')
									</div>
								</div>
							</div>
						</div>
						
						<input type="hidden" name="modalid" id='modalid' value="modal-depreciacion-activos-fijos">
						
						

						@if (Session::has('mostrarmodal')) 
            				<input type="hidden" name="mostrarmodal" id='mostrarmodal' value="{{ Session::get('mostrarmodal')}}">
        				@else 
            				<input type="hidden" name="mostrarmodal" id='mostrarmodal' value="0">
        				@endif


						@include('logistica.modal.modal')


						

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
		<script src="{{ asset('public/lib/datatables/js/dataTables.responsive.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/datatables/js/responsive.bootstrap.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

		<script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>        
		<script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
		<script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>

		<script type="text/javascript">
			$.fn.niftyModal('setDefaults',{
				overlaySelector: '.modal-overlay',
				closeSelector: '.modal-close',
				classAddAfterOpen: 'modal-show',
			});

			$(document).ready(function(){
				//initialize the javascript
				App.init();
				// App.dataTables();
				App.formElements();
				$('form').parsley();

				$('.importe').inputmask({ 'alias': 'numeric', 
				'groupSeparator': ',', 'autoGroup': true, 'digits': 4, 
				'digitsOptional': false, 
				'prefix': '', 
				'placeholder': '0'});
				

			});
		</script> 

		{{-- <script src="{{ asset('public/js/catalogo/producto.js?v='.$version) }}" type="text/javascript"></script> --}}
		{{-- <script src="{{ asset('public/js/logistica/activofijo.js?v='.$version) }}" type="text/javascript"></script> --}}
		<script src="{{ asset('public/js/logistica/depreciacion.js?v='.$version) }}" type="text/javascript"></script>

@stop
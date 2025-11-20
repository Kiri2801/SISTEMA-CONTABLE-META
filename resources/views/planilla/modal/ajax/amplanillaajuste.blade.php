<div class="modal-header" style="padding: 12px 20px;">
	<button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button>
	<div class="col-xs-12">
		<h5 class="modal-title" style="font-size: 1.2em;">
			GENERACION DE AJUSTES
		</h5>
		<h5 class="modal-title" style="font-size: 1.2em;">
			{{$periodoactual->TXT_CODIGO}}
		</h5>		
	</div>
</div>
<div class="modal-body">
	<a href="{{ url('/decargar-veificacion-ajuste/'.$periodoactual->COD_ANIO) }}" target="_blank" class="btn btn-rounded btn-space btn-success"><i class="icon icon-left mdi mdi-check"></i> DESCARGAR AJUSTE DEL PERIDO {{$periodoactual->COD_ANIO}}</a>
</div>



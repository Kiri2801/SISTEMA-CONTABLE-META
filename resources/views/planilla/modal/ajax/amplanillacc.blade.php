<div class="modal-header" style="padding: 12px 20px;">
	<button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button>
	<div class="col-xs-12">
		<h5 class="modal-title" style="font-size: 1.2em;">
			{{$glosa}}
		</h5>
		<h5 class="modal-title" style="font-size: 1.2em;">
			{{$periodo->TXT_NOMBRE}}
		</h5>		
	</div>
</div>
<div class="modal-body">
	<div class="scroll_text scroll_text_heigth_aler" style = "padding: 0px !important;"> 

		@if(count($listacc)<=0)

			@if(count($array_cabecera)>0)
				<table  class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
				    <thead>
				      <tr>
		                  <th>Periodo</th>
		                  <th>Fecha</th>
		                  <th>Glosa</th>
		                  <th>Moneda</th>
		                  <th>T.C.</th>
		                  <th>Total Debe</th>
		                  <th>Total Haber</th>
				      </tr>
				    </thead>
				    <tbody>
				    @foreach($array_cabecera as $index => $item)
				      	<tr>
					       <td>{{$item['nombre_periodo']}}</td>
					       <td>{{date_format(date_create($item['fecha']), 'd-m-Y')}}</td>
					       <td>{{$item['glosa']}}</td>
					       <td>{{$item['moneda']}}</td>
					       <td>{{$item['tipo_cambio']}}</td>
					       <td>{{number_format($item['total_debe'], 2, '.', ',')}}</td>
					       <td>{{number_format($item['total_haber'], 2, '.', ',')}}</td>
				      	</tr>                  
				    @endforeach
				    </tbody>
				</table>

				<table id="nso_d" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
				    <thead>
				      <tr>
			              <th>Linea</th>
			              <th>Cuenta</th>
			              <th>Glosa</th>
			              <th>Debe MN</th>
			              <th>Haber MN</th>
			              <th>Debe ME</th>
			              <th>Haber ME</th>
				      </tr>
				    </thead>
				    <tbody>
				    @foreach($array_detalle as $index => $item)
				      	<tr>
		                  <td>{{$item['NRO_LINEA']}}</td>
		                  <td>{{$item['TXT_CUENTA_CONTABLE']}}</td>
		                  <td>{{$item['TXT_GLOSA']}}</td>
		                  <td>{{number_format($item['CAN_DEBE_MN'], $redondeo, '.', ',')}}</td>
		                  <td>{{number_format($item['CAN_HABER_MN'], $redondeo, '.', ',')}}</td>
		                  <td>{{number_format($item['CAN_DEBE_ME'], $redondeo, '.', ',')}}</td>
		                  <td>{{number_format($item['CAN_HABER_ME'], $redondeo, '.', ',')}}</td>
				      	</tr>                  
				    @endforeach
				    </tbody>

			        <tfoot>
			            <tr>
			              <th colspan="3">Totales</th>
			              <th>{{number_format(array_sum(array_column($array_detalle,'CAN_DEBE_MN')), $redondeo, '.', ',')}}</th>
			              <th>{{number_format(array_sum(array_column($array_detalle,'CAN_HABER_MN')), $redondeo, '.', ',')}}</th>
			              <th>{{number_format(array_sum(array_column($array_detalle,'CAN_DEBE_ME')), $redondeo, '.', ',')}}</th>
			              <th>{{number_format(array_sum(array_column($array_detalle,'CAN_HABER_ME')), $redondeo, '.', ',')}}</th>
			            </tr>
			        </tfoot>
				</table>

			@else
				<div role="alert" class="alert alert-danger alert-dismissible">
	                   No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.
	            </div>
			@endif
		@else
			<div role="alert" class="alert alert-danger alert-dismissible">
                  Cargos sin Centro de Costo <br>
									@foreach($listacc as $index => $cargo)
									    {{ $cargo }}<br>
									@endforeach
            </div>
		@endif




	</div>
</div>

<form method="POST"
id="formguardar"
action="{{ url('/planilla-guardar-data/'.$idopcion) }}" 
style="border-radius: 0px;" 
>

	{{ csrf_field() }}
	<input type="hidden" name="array_cabecera" id='array_cabecera' value='{{json_encode($array_cabecera)}}'>
	<input type="hidden" name="array_detalle" id='array_detalle' value='{{json_encode($array_detalle)}}'>
	<input type="hidden" name="periodog_id" id='periodog_id' value='{{$periodo->COD_PERIODO}}'>
	<div class="modal-footer">
			<button type="button" data-dismiss="modal" class="btn btn-default btn-space modal-close">Cerrar</button>
			<button type="submit" data-dismiss="modal" class="btn btn-success btn-guardar-configuracion">Guardar X</button>
	</div>

</form>

@if(isset($ajax))
  <script type="text/javascript">
    $(document).ready(function(){
	    $("#nso_c").dataTable({
	        dom: 'Bfrtip',
	        buttons: [
	            'csv', 'excel', 'pdf'
	        ],
	        "lengthMenu": [[500, 1000, -1], [500, 1000, "All"]],
	        columnDefs:[{
	            targets: "_all",
	            sortable: false
	        }]
	    });


	    $("#nso_d").dataTable({
	        dom: 'Bfrtip',
	        buttons: [
	            'csv', 'excel', 'pdf'
	        ],
	        "lengthMenu": [[500, 1000, -1], [500, 1000, "All"]],
	        columnDefs:[{
	            targets: "_all",
	            sortable: false
	        }]
	    });

    });
  </script> 
@endif

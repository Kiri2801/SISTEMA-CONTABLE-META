<div class="modal-header">
	<button type="button" class="btn btn-default pull-right btn_regresar_listado" style="margin-top: -5px;">
        <i class="mdi mdi-arrow-back"></i> Regresar al Listado
    </button>
	<h3 class="modal-title">Detalle Asiento: {{ $asiento->COD_ASIENTO }}</h3>
    <p><b>Referencia:</b> {{ $asiento->TXT_REFERENCIA }} | <b>Empresa:</b> {{ $asiento->TXT_EMPR_CLI }}</p>
</div>

<script type="text/javascript">
    $(".btn_regresar_listado").on('click', function(e) {
        $('.nav-tabs a[href="#fusion"]').tab('show');
    });

    $(".btn_guardar_cambio_cuenta").on('click', function(e) {
        let cod_movimiento = $(this).attr('data-id');
        let cuenta_id = $("#cuenta_mod_id_" + cod_movimiento).val();
        let _token = $("#token").val();

        if (cuenta_id === "") {
            alert("Seleccione una cuenta.");
            return false;
        }

        $.ajax({
            type: 'POST',
            url: '{{ url("/ajax-guardar-cambio-cuenta-cuadre") }}',
            data: {
                _token: _token,
                cod_movimiento: cod_movimiento,
                cuenta_id: cuenta_id
            },
            success: function (data) {
                alert(data);
                // Regresar a la lista
                $('.nav-tabs a[href="#fusion"]').tab('show');
                // Buscar de nuevo automáticamente para actualizar
                $(".buscarcuadrecajebanco").click();
            },
            error: function (data) {
                console.log('Error:', data);
            }
        });
    });
</script>
<div class="modal-body">
	<div class="row">
		<div class="col-md-12">
			<table class="table table-condensed table-striped table-hover table-bordered" style="color: black !important;">
				<thead style="background-color: #222; color: white;">
					<tr>
						<th>#</th>
						<th>Cuenta Contable</th>
						<th>Glosa</th>
						<th class="text-right">Debe</th>
						<th class="text-right">Haber</th>
						<th class="text-center">Modificar</th>
					</tr>
				</thead>
				<tbody style="color: black !important;">
					@foreach($lista_movimientos as $index => $item)
						<tr @if(substr($item->NRO_CUENTA_ORIGINAL, 0, 2) == '10' || $item->NRO_CUENTA_ORIGINAL == '000000') style="background-color: #fff9c4 !important; font-weight: bold; color: black !important;" @endif>
							<td style="color: black !important;">{{ $index + 1 }}</td>
							<td style="color: black !important;">{{ $item->TXT_CUENTA_CONTABLE }}</td>
							<td style="color: black !important;">{{ $item->TXT_GLOSA }}</td>
							<td style="color: black !important;" class="text-right">{{ number_format($item->CAN_DEBE_MN, 2) }}</td>
							<td style="color: black !important;" class="text-right">{{ number_format($item->CAN_HABER_MN, 2) }}</td>
							<td class="text-center">
								@if(substr($item->NRO_CUENTA_ORIGINAL, 0, 2) == '10' || $item->NRO_CUENTA_ORIGINAL == '000000')
									<div class="input-group input-group-sm">
										{!! Form::select( 'cuenta_mod_id_'.$item->COD_ASIENTO_MOVIMIENTO, $combo_cuentas, "",
														  [
															'class'       => 'form-control input-sm select_cuenta_mod' ,
															'id'          => 'cuenta_mod_id_'.$item->COD_ASIENTO_MOVIMIENTO,
														  ]) !!}
										<span class="input-group-btn">
											<button type="button" class="btn btn-primary btn_guardar_cambio_cuenta" 
													data-id="{{ $item->COD_ASIENTO_MOVIMIENTO }}">
												<i class="mdi mdi-save"></i>
											</button>
										</span>
									</div>
								@endif
							</td>
						</tr>
					@endforeach
				</tbody>
                <tfoot>
                    <tr class="success">
                        <th colspan="3" class="text-right">TOTALES:</th>
                        <th class="text-right">{{ number_format($lista_movimientos->sum('CAN_DEBE_MN'), 2) }}</th>
                        <th class="text-right">{{ number_format($lista_movimientos->sum('CAN_HABER_MN'), 2) }}</th>
                    </tr>
                </tfoot>
			</table>
		</div>
	</div>
</div>
<div class="modal-footer">
	<button type="button" data-dismiss="modal" class="btn btn-default">Cerrar</button>
</div>

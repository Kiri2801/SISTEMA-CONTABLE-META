{{-- <table id="nso_check" class="table table-striped table-borderless table-hover td-color-borde td-padding-7 listatabla dataTable no-footer" role="grid" aria-describedby="nso_check_info"> --}}
												<table id="table1" class="table table-striped table-borderless table-hover td-color-borde td-padding-7 listatabla dataTable no-footer" role="grid" aria-describedby="nso_check_info">
													<thead>
														<tr role="row">
															<th class="sorting_asc" rowspan="1" colspan="1" aria-label="ITEM" style="width: 35px;">#</th>
															<th rowspan="1" colspan="1" aria-label="DOCUMENTO" style="width: 381px;">ACTIVO</th>
															<th rowspan="1" colspan="1" aria-label="ADICIONAL" style="width: 212px;">ASIGNADO</th>
															<th rowspan="1" colspan="1" aria-label="FECHA_DEPRECIACION" style="width: 161px;">FECHA_DEPRECIACION</th>
															<th rowspan="1" colspan="1" aria-label="BASE_CALCULO" style="width: 115px;">BASE_CALCULO</th>
															<th rowspan="1" colspan="1" aria-label="DEPRECIACION" style="width: 161px;">DEPRECIACION</th>
															<th class="sorting_disabled" rowspan="1" colspan="1" aria-label="" style="width: 24px;">
																<div class="text-center be-checkbox be-checkbox-sm has-primary">
																	<input type="checkbox" class="todo_asignar input_asignar" id="todo_asignar">
																	<label for="todo_asignar" data-atr="todas_asignar" class="checkbox_asignar" name="todo_asignar"></label>
																</div>
															</th>
														</tr>
													</thead>
													<tbody>

														@foreach($listaactivos as $index  => $activofijo)
														<tr data_cod_activo="{{ $activofijo->id }}" role="row" class="odd">
															<td class="">{{ $index+1 }}</td>

															<td class="cell-detail " style="position: relative;">
																<span><b>NOMBRE : </b> {{ $activofijo->nombre }}  </span>
																@if(isset($activofijo->marca))
																<span><b>MARCA : </b> {{ $activofijo->marca }}  </span>
																@endif
																@if(isset($activofijo->modelo))
																<span><b>MODELO : </b> {{ $activofijo->modelo }}  </span>
																@endif
																@if(isset($activofijo->numero_serie))
																<span><b>SERIE : </b> {{ $activofijo->numero_serie }}  </span>
																@endif
															</td>

															<td class="cell-detail " style="position: relative;">
																<span><b>NOMBRE: </b> {{ $activofijo->CAD_RECIBE }}  </span>
																<span><b>DOI  :</b>{{ $activofijo->COD_RECIBE }}</span>
															</td>

															<td style="position: relative;">
																<span><b>  {{date_format(date_create($activofijo->fecha_inicio_depreciacion), 'Y-m-d')}}</b></span>
															</td>

															<td class="tdimporte" >
																<span><b>{{ number_format($activofijo->base_de_calculo, 2, '.', ',') }}</b></span>
															</td>

															<td class="tdimporte" >
																<span><b>{{ number_format($activofijo->depreciacion_acumulada, 2, '.', ',') }}</b></span>
															</td>


															<td>

																	<div class="text-center be-checkbox be-checkbox-sm has-primary">
																		<input type="checkbox" class="{{ $activofijo->id }} input_asignar" id="{{ $activofijo->id }}">

																		<label for="{{ $activofijo->id }}" data-atr="ver" class="checkbox checkbox_asignar" name="{{ $activofijo->id }}"></label>
																	</div>

															</td>


														</tr>
														
														@endforeach
													</tbody>
												</table>
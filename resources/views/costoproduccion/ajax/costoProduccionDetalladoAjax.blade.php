<!-- ==================== FILTRO DE PRODUCTOS / CONCEPTOS ==================== -->
<div class="row" style="margin-top: 10px; margin-bottom: 20px; display: flex; justify-content: center;">
    <div class="col-sm-8 col-md-6 col-xs-12">
        <div class="input-group" style="box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <span class="input-group-addon" style="background-color: #f1f5f9; border-color: #cbd5e1; color: #64748b;">
                <i class="icon mdi mdi-search" style="font-size: 16px;"></i>
            </span>
            <input type="text" id="filtrar-producto-det" class="form-control" placeholder="Escribe el nombre del concepto/producto para filtrar..." style="border-color: #cbd5e1; height: 38px; font-weight: 500; color: #1e293b;">
        </div>
        <p style="font-size: 11px; color: #64748b; margin-top: 5px; margin-left: 2px;">
            * El filtro ocultará dinámicamente las filas del detalle que no coincidan con la búsqueda.
        </p>
    </div>
</div>

<div class="row">
    <div class="col-xs-12 text-center" style="margin-bottom: 15px;">
        <h4 style="font-weight: 700; color: #1e293b; text-transform: uppercase; letter-spacing: 1px; margin: 0; font-size: 16px;">
            Determinación Costo Producción Detallado
        </h4>
    </div>
</div>

<!-- ==================== TABLA DETALLADA ==================== -->
<div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
        <i class="mdi mdi-view-list"></i> Detalle de Producción por Operación
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%; min-width: 800px; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #1e293b; color: #ffffff;">
                    <th rowspan="2" class="col-det-label-header" style="text-align: left; vertical-align: middle; padding: 10px 12px; font-weight: 600; border: 1px solid #cbd5e1; width: 300px;">Detalle</th>
                    @foreach($columnas as $col)    
                        @php
                            $fecFormatted = !empty($col['fecha']) ? date('d-m-Y', strtotime($col['fecha'])) : '-';
                        @endphp
                        <th class="col-det-header" data-col-idx="{{ $loop->index }}" style="text-align: center; padding: 6px 10px; font-weight: 600; border: 1px solid #475569; min-width: 110px;">
                            {{ $fecFormatted }}
                        </th>
                    @endforeach    
                    <th rowspan="2" class="col-det-total-header" style="text-align: right; vertical-align: middle; padding: 10px 12px; font-weight: bold; border: 1px solid #cbd5e1; width: 120px; background-color: #0f172a; color: #ffffff;">TOTAL</th>
                </tr> 
                <tr style="background-color: #334155; color: #ffffff;">
<style>
    .columna-op-clicable:hover {
        background-color: #1e3a8a !important;
        color: #fef08a !important;
        text-decoration: underline !important;
    }
</style>
                    @foreach($columnas as $col)    
                        <th class="col-det-subheader columna-op-clicable" data-col-idx="{{ $loop->index }}" data-nro-prdc="{{ strtolower($col['nro_produccion'] ?? '') }}" data-op="{{ $col['nro_produccion'] }}" data-toggle="tooltip" title="Ver desglose matemático de costos" style="text-align: center; padding: 4px 10px; font-weight: 500; font-size: 10px; border: 1px solid #475569; min-width: 110px; cursor: pointer; text-decoration: underline;">
                            {{ $col['nro_produccion'] }}
                        </th>
                    @endforeach    
                </tr> 
            </thead>
            <tbody>
                @php
                    $grupos = [
                        'MPR' => ['MPR'],
                        'MNO' => ['MNO', 'MANO_OBRA'],
                        'OTROS' => ['ENE', 'EST']
                    ];
                    
                    $tiposProcesados = ['MPR', 'MNO', 'MANO_OBRA', 'ENE', 'EST'];
                    foreach($filas as $t => $detalles) {
                        if(!in_array($t, $tiposProcesados)) {
                            $grupos['OTROS'][] = $t;
                        }
                    }

                    $totales_columnas = [];
                    $total_general = 0;
                    foreach($columnas as $col_key => $col) {
                        $totales_columnas[$col_key] = 0;
                    }
                @endphp

                @foreach($grupos as $nombreGrupo => $tiposDelGrupo)
                    @php
                        $mostrarSubtotal = false;
                        $subtotales_columna = [];
                        $subtotal_fila_general = 0;
                        foreach($columnas as $col_key => $col) {
                            $subtotales_columna[$col_key] = 0;
                        }
                    @endphp

                    @foreach($tiposDelGrupo as $tipoFila)
                        @if(isset($filas[$tipoFila]))
                            @php $mostrarSubtotal = true; @endphp
                            @foreach($filas[$tipoFila] as $detalle => $valores)
                                @php
                                    $total_fila = 0;
                                    $detalle_lower = strtolower($detalle ?? '');
                                @endphp
                                <tr class="row-producto-det" data-producto="{{ $detalle_lower }}">
                                    <td class="col-det-label-cell" style="padding: 8px 12px; font-weight: 500; border: 1px solid #e2e8f0; white-space: normal;">
                                        {{ $detalle }}
                                    </td>
                                    @foreach($columnas as $col_key => $col)    
                                        @php
                                            $val = isset($valores[$col_key]) ? floatval($valores[$col_key]) : 0;
                                            $total_fila += $val;
                                            $subtotales_columna[$col_key] += $val;
                                            $subtotal_fila_general += $val;
                                            $totales_columnas[$col_key] += $val;
                                            $total_general += $val;
                                        @endphp
                                        <td class="col-det-cell" data-col-idx="{{ $loop->index }}" data-val="{{ $val }}" style="text-align: right; padding: 8px 10px; border: 1px solid #e2e8f0; font-family: monospace;">
                                            {{ number_format($val, 2) }}
                                        </td>
                                    @endforeach   
                                    <td class="col-det-total-cell" style="text-align: right; font-weight: 700; background-color: #f1f5f9; color: #1e293b; padding: 8px 12px; border: 1px solid #cbd5e1; font-family: monospace;">
                                        {{ number_format($total_fila, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach

                    @if($mostrarSubtotal)
                        <tr class="grupo-subtotal-det" style="background-color: #fef9c3; font-weight: 700; color: #854d0e;">
                            <td class="col-det-label-cell" style="padding: 8px 12px; border: 1px solid #e2e8f0; text-align: right; font-weight: bold; text-transform: uppercase;">
                                SUB TOTAL {{ $nombreGrupo === 'MPR' ? 'MATERIA PRIMA' : ($nombreGrupo === 'MNO' ? 'MANO DE OBRA' : 'OTROS COSTOS') }}
                            </td>
                            @foreach($columnas as $col_key => $col)
                                <td class="col-det-cell" data-col-idx="{{ $loop->index }}" data-val="{{ $subtotales_columna[$col_key] }}" style="text-align: right; padding: 8px 10px; border: 1px solid #e2e8f0; font-family: monospace;">
                                    {{ number_format($subtotales_columna[$col_key], 2) }}
                                </td>
                            @endforeach
                            <td class="col-det-total-cell" style="text-align: right; font-weight: bold; background-color: #fef08a; padding: 8px 12px; border: 1px solid #e2e8f0; font-family: monospace;">
                                {{ number_format($subtotal_fila_general, 2) }}
                            </td>
                        </tr>
                    @endif
                @endforeach

                <tr class="row-total-det" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                    <td class="col-det-label-cell" style="padding: 10px 12px; border: 1px solid #94a3b8; font-weight: bold; text-transform: uppercase;">TOTALES</td>
                    @foreach($columnas as $col_key => $col)
                        <td class="col-det-cell" data-col-idx="{{ $loop->index }}" data-val="{{ $totales_columnas[$col_key] }}" style="text-align: right; padding: 10px 10px; border: 1px solid #94a3b8; font-family: monospace; font-weight: bold;">
                            {{ number_format($totales_columnas[$col_key], 2) }}
                        </td>
                    @endforeach
                    <td class="col-det-total-cell" style="text-align: right; font-weight: bold; background-color: #1e293b; color: #ffffff; padding: 10px 12px; border: 1px solid #1e293b; font-family: monospace;">
                        {{ number_format($total_general, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>          
    </div>
</div>

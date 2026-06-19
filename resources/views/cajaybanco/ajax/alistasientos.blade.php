<div class="panel panel-default panel-contrast" style="margin: 15px;">
    <div class="panel-heading" style="background: #3b82f6; color: #fff; font-weight: bold; padding: 10px 20px;">
        <div class="row">
            <div class="col-md-4">
                LISTADO DE ASIENTOS: {{ $nom_empresa }}
            </div>
            <div class="col-md-8 text-right" style="font-size: 0.9em;">
                <span style="margin-right: 20px;">
                    <i class="mdi mdi-book"></i> TOTAL CONTABLE: <b>{{ number_format($v_contable, 2) }}</b>
                </span>
                <span style="margin-right: 20px;">
                    <i class="mdi mdi-settings"></i> TOTAL GESTIÓN: <b>{{ number_format($v_gestion, 2) }}</b>
                </span>
                <span>
                    <i class="mdi mdi-alert-circle"></i> DIF. ORIGEN: <b style="color: #ffeb3b;">{{ number_format($v_contable - $v_gestion, 2) }}</b>
                </span>
            </div>
        </div>
    </div>
    <div class="panel-body">
        <style>
            #table-asientos-tab td, 
            #table-asientos-tab th, 
            #table-asientos-tab small, 
            #table-asientos-tab span {
                color: #000 !important;
            }
            .filter-btn-group {
                margin-bottom: 15px;
            }
        </style>

        <div class="filter-btn-group">
            <button class="btn btn-default btn-xs btn-filter-asientos active" data-filter="all">
                <i class="mdi mdi-format-list-bulleted"></i> VER TODOS
            </button>
            <button class="btn btn-danger btn-xs btn-filter-asientos" data-filter="diff">
                <i class="mdi mdi-alert"></i> SOLO CON DIFERENCIA
            </button>
            <button class="btn btn-warning btn-xs btn-filter-asientos" data-filter="missing">
                <i class="mdi mdi-link-off"></i> PENDIENTES DE MATCH
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-fw-widget" id="table-asientos-tab" style="font-size: 0.85em; color: #000;">
                <thead>
                    <tr>
                        <th colspan="8" class="text-center" style="background: #1e40af; color: #fff; border-right: 2px solid #334155;">LADO CONTABLE (Asientos)</th>
                        <th colspan="6" class="text-center" style="background: #334155; color: #fff; border-right: 2px solid #334155;">LADO GESTIÓN (Procedimiento)</th>
                        <th class="text-center" style="background: #0f172a; color: #fff;">INFO</th>
                    </tr>
                    <tr style="background: #f8fafc;">
                        <!-- Contable -->
                        <th style="background: #eff6ff;">Referencia</th>
                        <th style="background: #eff6ff;">Empresa/Cliente</th>
                        <th style="background: #eff6ff;">Tipo Doc</th>
                        <th style="background: #eff6ff;">Serie</th>
                        <th style="background: #eff6ff;">Número</th>
                        <th style="background: #eff6ff;">Fec Asiento</th>
                        <th style="background: #eff6ff;">Tipo Asiento</th>
                        <th class="text-right" style="border-right: 2px solid #334155; background: #dbeafe;">Monto (Debe)</th>
                        <!-- Gestión -->
                        <th style="background: #f1f5f9;">Cod. Op.</th>
                        <th style="background: #f1f5f9;">Serie Asoc.</th>
                        <th style="background: #f1f5f9;">Doc Asoc.</th>
                        <th style="background: #f1f5f9;">Fec Movimiento</th>
                        <th style="background: #f1f5f9;">Flujo Caja</th>
                        <th class="text-right" style="border-right: 2px solid #334155; background: #e2e8f0;">Saldo</th>
                        <!-- Diferencia -->
                        <th class="text-right" style="background: #f1f5f9;">DIF.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($conciliacion as $data)
                        @php 
                            $c = $data['contable']; 
                            $g = $data['gestion'];
                            
                            // Lógico de Monto Contable (Negativo si es EGRESO)
                            $monto_c = 0;
                            if($c) {
                                $monto_c = (float)$c->CAN_TOTAL_DEBE;
                                if(strpos(strtoupper($c->TXT_CATEGORIA_TIPO_DOCUMENTO), 'EGRESO') !== false) {
                                    $monto_c = $monto_c * -1;
                                }
                            }

                            $monto_g = $g ? (float)$g->CAN_SALDO : 0;
                            $diff = $monto_c - $monto_g;
                            $is_match = ($c && $g && abs($diff) < 0.01);
                            $row_class = $is_match ? 'success' : '';
                            $color_diff = abs($diff) > 0.01 ? 'text-danger font-bold' : 'text-success';
                        @endphp
                        <tr class="{{ $row_class }}">
                            <!-- CONTABLE -->
                            @if($c)
                                <td style="background: #f0f7ff;" class="ver-detalle-asiento-dbl cursor-pointer" data-id="{{ $c->COD_ASIENTO }}"><small>{{ $c->TXT_REFERENCIA }}</small></td>
                                <td style="background: #f0f7ff;" class="ver-detalle-asiento-dbl cursor-pointer" data-id="{{ $c->COD_ASIENTO }}"><small>{{ \Illuminate\Support\Str::limit($c->TXT_EMPR_CLI, 20) }}</small></td>
                                <td style="background: #f0f7ff;" class="ver-detalle-asiento-dbl cursor-pointer" data-id="{{ $c->COD_ASIENTO }}"><small>{{ $c->TXT_CATEGORIA_TIPO_DOCUMENTO }}</small></td>
                                <td style="background: #f0f7ff;" class="ver-detalle-asiento-dbl cursor-pointer" data-id="{{ $c->COD_ASIENTO }}">{{ $c->NRO_SERIE_REF }}</td>
                                <td style="background: #f0f7ff;" class="ver-detalle-asiento-dbl cursor-pointer" data-id="{{ $c->COD_ASIENTO }}">{{ $c->NRO_DOC_REF }}</td>
                                <td style="background: #f0f7ff;" class="ver-detalle-asiento-dbl cursor-pointer" data-id="{{ $c->COD_ASIENTO }}">{{ date('d/m/Y', strtotime($c->FEC_ASIENTO)) }}</td>
                                <td style="background: #f0f7ff;" class="ver-detalle-asiento-dbl cursor-pointer" data-id="{{ $c->COD_ASIENTO }}"><small>{{ $c->TXT_CATEGORIA_TIPO_ASIENTO }}</small></td>
                                <td class="text-right ver-detalle-asiento-dbl cursor-pointer" style="border-right: 2px solid #334155; background: #dbeafe; font-weight: bold;" data-id="{{ $c->COD_ASIENTO }}">
                                    {{ number_format($monto_c, 2) }}
                                </td>
                            @else
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td class="text-right" style="border-right: 2px solid #334155; background: #f8fafc;">0.00</td>
                            @endif

                            <!-- GESTIÓN -->
                            @if($g)
                                <td style="background: #f8fafc;"><small>{{ $g->COD_OPERACION }}</small></td>
                                <td style="background: #f8fafc;">{{ $g->SERIE_ASOC }}</td>
                                <td style="background: #f8fafc;">{{ $g->DOC_ASOC }}</td>
                                <td style="background: #f8fafc;">{{ date('d/m/Y', strtotime($g->FEC_MOVIMIENTO_CAJABANCO)) }}</td>
                                <td style="background: #f8fafc;"><small>{{ $g->FLUJO_CAJA }}</small></td>
                                <td class="text-right" style="font-weight: bold; background: #e2e8f0; border-right: 2px solid #334155;">
                                    {{ number_format($monto_g, 2) }}
                                </td>
                            @else
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td style="background: #f8fafc;">---</td>
                                <td class="text-right" style="border-right: 2px solid #334155; background: #f8fafc;">0.00</td>
                            @endif

                            <!-- DIFERENCIA -->
                            <td class="text-right {{ $color_diff }}" style="font-weight: bold;">
                                {{ number_format($diff, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @php 
                        // Sumar montos contables considerando el cambio de signo que ya calculamos
                        $total_c = 0;
                        $total_g = 0;
                        foreach($conciliacion as $d) {
                            $mc = ($d['contable'] ? (float)$d['contable']->CAN_TOTAL_DEBE : 0);
                            if($d['contable'] && strpos(strtoupper($d['contable']->TXT_CATEGORIA_TIPO_DOCUMENTO), 'EGRESO') !== false) {
                                $mc = $mc * -1;
                            }
                            $total_c += $mc;
                            $total_g += ($d['gestion'] ? (float)$d['gestion']->CAN_SALDO : 0);
                        }
                        $total_d = $total_c - $total_g;
                        $color_total = abs($total_d) > 0.01 ? 'text-danger' : 'text-success';
                    @endphp
                    <tr style="background: #f1f5f9; font-weight: bold; border-top: 2px solid #334155;">
                        <td colspan="7" class="text-right">TOTALES:</td>
                        <td class="text-right" style="background: #dbeafe; border-right: 2px solid #334155;">{{ number_format($total_c, 2) }}</td>
                        <td colspan="5" class="text-right" style="background: #f8fafc;">TOTALES:</td>
                        <td class="text-right" style="background: #e2e8f0; border-right: 2px solid #334155;">{{ number_format($total_g, 2) }}</td>
                        <td class="text-right {{ $color_total }}" style="font-size: 1.1em;">{{ number_format($total_d, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        
        var table = $('#table-asientos-tab').DataTable({
            "language": lenguajeSpanish,
            "order": [[ 14, "desc" ]], // Ordenar por diferencia por defecto
            "pageLength": 1000,
            "dom": 'lrtip' // Ocultar buscador global para usar los filtros rápidos
        });

        // Lógica de Filtros Rápidos
        $('.btn-filter-asientos').on('click', function () {
            
            $('.btn-filter-asientos').removeClass('active btn-primary').addClass('btn-default');
            $(this).addClass('active btn-primary').removeClass('btn-default');

            var filter = $(this).attr('data-filter');

            // Limpiar filtros previos
            $.fn.dataTable.ext.search.length = 0;

            if (filter === 'diff') {
                $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                    var diff = parseFloat(data[14].replace(/,/g, '')) || 0;
                    return Math.abs(diff) > 0.01;
                });
            } else if (filter === 'missing') {
                $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                    var contable = data[0].trim();
                    var gestion = data[7].trim();
                    return (contable === '---' || gestion === '---');
                });
            }

            table.draw();
        });

    });
</script>

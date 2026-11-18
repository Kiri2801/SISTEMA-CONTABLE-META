<div class="card-table-modern">
    <div class="table-responsive" style="padding: 10px;">
        <table id="table-pedidos-ventas" class="table table-striped table-bordered table-hover td-color-borde table-modern-report display nowrap" cellspacing="0" width="100%">
            <thead>
                <tr class="group-header">
                    <th colspan="5" class="th-grp-pedido">PEDIDO</th>
                    <th colspan="5" class="th-grp-ov">OV</th>
                    <th colspan="5" class="th-grp-os">OS</th>
                </tr>
                <tr class="column-header">
                    {{-- PEDIDO (5) --}}
                    <th>Vendedor</th>
                    <th>Nro. Pedido</th>
                    <th>Fecha Pedido</th>
                    <th>Cliente</th>
                    <th>Cantidad</th>

                    {{-- OV (5) --}}
                    <th>Nro. de OV</th>
                    <th>Fecha de OV</th>
                    <th>Usuario</th>
                    <th>Cantidad</th>
                    <th>Producto</th>

                    {{-- OS (5) --}}
                    <th>Nro. Salida</th>
                    <th>Fecha Despacho</th>
                    <th>Usuario</th>
                    <th>Cantidad Entregada</th>
                    <th>GRR o Factura / Boleta</th>
                </tr>
            </thead>
            <tbody>
            @foreach($lista_pedidos as $item)
                @php
                    $row = (array)$item;
                @endphp
                <tr>
                    {{-- PEDIDO --}}
                    <td style="font-weight: 500;">{{ $row['vendedor'] ?? '' }}</td>
                    <td class="text-center"><span class="badge-pedido">{{ $row['nro_pedido'] ?? '' }}</span></td>
                    <td class="text-center">{{ !empty($row['fecha_pedido']) ? date('d-m-Y', strtotime($row['fecha_pedido'])) : '' }}</td>
                    <td style="font-weight: 600; color: #1e293b;">{{ $row['cliente'] ?? '' }}</td>
                    <td class="text-num-bold" style="color: #1d4ed8;">{{ !empty($row['cantidad']) ? number_format((float)$row['cantidad'], 4, '.', ',') : '0.0000' }}</td>

                    {{-- OV --}}
                    <td class="text-center"><span class="badge-ov">{{ $row['nro_orden_venta'] ?? '' }}</span></td>
                    <td class="text-center">{{ !empty($row['fec_orden']) ? date('d-m-Y', strtotime($row['fec_orden'])) : '' }}</td>
                    <td>{{ $row['usuario_crea_orden'] ?? '' }}</td>
                    <td class="text-num-bold" style="color: #15803d;">{{ !empty($row['cantidad_ov']) ? number_format((float)$row['cantidad_ov'], 4, '.', ',') : '0.0000' }}</td>
                    <td style="max-width: 280px; white-space: normal; line-height: 1.3;">{{ $row['producto'] ?? '' }}</td>

                    {{-- OS --}}
                    <td class="text-center"><span class="badge-os">{{ $row['nro_salida'] ?? '' }}</span></td>
                    <td class="text-center">{{ !empty($row['fec_salida']) ? date('d-m-Y', strtotime($row['fec_salida'])) : '' }}</td>
                    <td>{{ $row['usuario_crea_salida'] ?? '' }}</td>
                    <td class="text-num-bold" style="color: #c2410c;">{{ !empty($row['cantidad_salida']) ? number_format((float)$row['cantidad_salida'], 4, '.', ',') : '0.0000' }}</td>
                    <td class="text-left" style="white-space: normal; min-width: 250px;">
                        @if(!empty($row['documentos_venta']))
                            @php
                                $docs = array_filter(array_map('trim', explode('/', $row['documentos_venta'])));
                                $chunks = array_chunk($docs, 4);
                            @endphp
                            @foreach($chunks as $chunk)
                                <div style="margin-bottom: 4px; white-space: nowrap;">
                                    @foreach($chunk as $d)
                                        <span class="badge-doc" style="margin-right: 4px; display: inline-block;">{{ $d }}</span>
                                    @endforeach
                                </div>
                            @endforeach
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $('#table-pedidos-ventas').DataTable({
            responsive: false,
            scrollX: true,
            scrollCollapse: true,
            order: [],
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            language: {
                "sProcessing":     "Procesando...",
                "sLengthMenu":     "Mostrar _MENU_ registros",
                "sZeroRecords":    "No se encontraron resultados",
                "sEmptyTable":     "Ningún dato disponible en esta tabla",
                "sInfo":           "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                "sInfoEmpty":      "Mostrando registros del 0 al 0 de un total de 0 registros",
                "sInfoFiltered":   "(filtrado de un total de _MAX_ registros)",
                "sInfoPostFix":    "",
                "sSearch":         "Buscar:",
                "sUrl":            "",
                "sInfoThousands":  ",",
                "sLoadingRecords": "Cargando...",
                "oPaginate": {
                    "sFirst":    "Primero",
                    "sLast":     "Último",
                    "sNext":     "Siguiente",
                    "sPrevious": "Anterior"
                },
                "oAria": {
                    "sSortAscending":  ": Activar para ordenar la columna de manera ascendente",
                    "sSortDescending": ": Activar para ordenar la columna de manera descendente"
                }
            }
        });
    });
</script>

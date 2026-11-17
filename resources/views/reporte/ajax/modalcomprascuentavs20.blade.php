<div class="modal-header bg-primary text-white" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white;">
    <button type="button" class="close text-white" data-dismiss="modal" aria-hidden="true" style="opacity: 0.9; color: white;">&times;</button>
    <h4 class="modal-title" id="modalComprasHeader" style="font-weight: 600; font-size: 16px;">
        <i class="fa fa-list-alt" aria-hidden="true"></i> Conciliación Comparativa de Compras - Cuenta {{ $nro_cuenta }} ({{ $nombre_cuenta }})
    </h4>
    <small style="font-size: 12px; opacity: 0.85; display: block; margin-top: 3px;">
        Empresa: <strong>{{ $nombre_empresa }}</strong> | Periodo: <strong>{{ date('d/m/Y', strtotime($fechainicio)) }}</strong> al <strong>{{ date('d/m/Y', strtotime($fechafin)) }}</strong>
    </small>
</div>

<div class="modal-body" style="padding: 15px; background-color: #f8f9fa;">
    <!-- Tarjetas de Resumen KPI -->
    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #3498db; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Total Operativo (Kardex)</div>
                <div style="font-size: 17px; font-weight: bold; color: #2c3e50;">S/ {{ number_format($total_kardex, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">{{ $cant_kardex }} comprobante(s)</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #9b59b6; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Total Contable (Debe)</div>
                <div style="font-size: 17px; font-weight: bold; color: #2c3e50;">S/ {{ number_format($total_contable, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">{{ $cant_contable }} asiento(s)</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid {{ abs($diferencia_total) < 1 ? '#2ecc71' : '#e74c3c' }}; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Diferencia Neta</div>
                <div style="font-size: 17px; font-weight: bold; color: {{ abs($diferencia_total) < 1 ? '#27ae60' : '#c0392b' }};">
                    S/ {{ number_format($diferencia_total, 2) }}
                </div>
                <small style="font-size: 10px; color: #95a5a6;">(Kardex - Contabilidad)</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #f1c40f; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Conciliación</div>
                <div style="font-size: 12px; font-weight: bold; color: #34495e; margin-top: 4px;">
                    <span class="label label-success" style="padding: 3px 6px; font-size: 10px;">{{ $cant_coinciden }} Coinciden</span>
                    <span class="label label-warning" style="padding: 3px 6px; font-size: 10px;">{{ $cant_solo_kardex }} Solo Kardex</span>
                    <span class="label label-danger" style="padding: 3px 6px; font-size: 10px;">{{ $cant_solo_contable }} Solo Contable</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Botones de Filtro por Estado -->
    <div style="margin-bottom: 12px; display: flex; gap: 5px; flex-wrap: wrap;">
        <button type="button" class="btn btn-default btn-xs btn-filter-compras active" data-filter="all" onclick="filtrarTablaCompras(this, 'all')">
            <i class="fa fa-list"></i> Todos ({{ count($lista_conciliada) }})
        </button>
        <button type="button" class="btn btn-success btn-xs btn-filter-compras" data-filter="coincide" onclick="filtrarTablaCompras(this, 'coincide')">
            <i class="fa fa-check-circle"></i> Coinciden ({{ $cant_coinciden }})
        </button>
        <button type="button" class="btn btn-warning btn-xs btn-filter-compras" data-filter="solo_kardex" onclick="filtrarTablaCompras(this, 'solo_kardex')">
            <i class="fa fa-exclamation-triangle"></i> Solo en Kardex ({{ $cant_solo_kardex }})
        </button>
        <button type="button" class="btn btn-danger btn-xs btn-filter-compras" data-filter="solo_contable" onclick="filtrarTablaCompras(this, 'solo_contable')">
            <i class="fa fa-times-circle"></i> Solo en Contabilidad ({{ $cant_solo_contable }})
        </button>
    </div>

    <!-- Tabla Comparativa -->
    <div class="table-responsive" style="max-height: 480px; overflow-y: auto; border: 1px solid #e0e0e0; border-radius: 6px; background: white;">
        <table class="table table-bordered table-striped table-hover" id="tablaComprasModal" style="margin-bottom: 0; font-size: 11px;">
            <thead style="background: #2c3e50; color: white; position: sticky; top: 0; z-index: 10;">
                <tr>
                    <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                    <th class="text-center" style="width: 100px; vertical-align: middle;">Estado</th>
                    <th class="text-center" style="width: 110px; vertical-align: middle;">Factura / Doc.</th>
                    <th class="text-center" style="background: #1f3a60; vertical-align: middle;" colspan="4">DATOS OPERATIVOS (KARDEX)</th>
                    <th class="text-center" style="background: #4a235a; vertical-align: middle;" colspan="4">DATOS CONTABLES (ASIENTOS)</th>
                    <th class="text-center" style="width: 90px; vertical-align: middle;">Dif. (S/)</th>
                </tr>
                <tr style="background: #34495e; color: #ecf0f1; font-size: 10px;">
                    <th></th>
                    <th></th>
                    <th></th>
                    <!-- Operativo -->
                    <th style="background: #244978;">Centro</th>
                    <th style="background: #244978;">Fecha</th>
                    <th style="background: #244978;">{{ $nro_cuenta == '211111' ? 'Proceso' : 'Proveedor / RUC' }}</th>
                    <th class="text-right" style="background: #244978;">Total Soles</th>
                    <!-- Contable -->
                    <th style="background: #5b2c6f;">Asiento / Libro</th>
                    <th style="background: #5b2c6f;">Fecha</th>
                    <th style="background: #5b2c6f;">Proveedor / Glosa</th>
                    <th class="text-right" style="background: #5b2c6f;">Debe Soles</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($lista_conciliada as $index => $item)
                <tr class="row-compras row-type-{{ $item['estado_key'] }}" style="vertical-align: middle;">
                    <td class="text-center" style="font-weight: bold; color: #7f8c8d;">{{ $index + 1 }}</td>
                    <td class="text-center">
                        @if($item['estado_key'] == 'coincide')
                            <span class="label label-success" style="display: block; padding: 4px; font-size: 9px;"><i class="fa fa-check"></i> COINCIDE</span>
                        @elseif($item['estado_key'] == 'solo_kardex')
                            <span class="label label-warning" style="display: block; padding: 4px; font-size: 9px; background-color: #f39c12;"><i class="fa fa-cubes"></i> SOLO KARDEX</span>
                        @else
                            <span class="label label-danger" style="display: block; padding: 4px; font-size: 9px;"><i class="fa fa-book"></i> SOLO CONTABLE</span>
                        @endif
                    </td>
                    <td class="text-center" style="font-weight: bold; color: #16a085;">
                        {{ $item['comprobante'] }}
                        @if(isset($item['contable']['ITEMS_AGRUPADOS']) && $item['contable']['ITEMS_AGRUPADOS'] > 1)
                            <div style="margin-top: 3px;">
                                <span class="badge" style="background: #8e44ad; color: #ffffff; font-size: 9px; padding: 2px 6px;" title="Agrupa {{ $item['contable']['ITEMS_AGRUPADOS'] }} comprobantes contables: {{ $item['contable']['COMPROBANTE'] }}">
                                    <i class="fa fa-clone"></i> {{ $item['contable']['ITEMS_AGRUPADOS'] }} docs contables
                                </span>
                            </div>
                        @endif
                    </td>

                    <!-- DATOS KARDEX -->
                    <td style="background-color: rgba(52, 152, 219, 0.03);">
                        @if($item['kardex'])
                            <span style="font-size: 10px; font-weight: 600;">{{ $item['kardex']['NOM_CENTRO'] ?? '' }}</span>
                        @else
                            <span class="text-muted" style="font-style: italic;">-</span>
                        @endif
                    </td>
                    <td style="background-color: rgba(52, 152, 219, 0.03);">
                        @if($item['kardex'])
                            {{ $item['kardex']['FECHA_EMISION'] ?? '' }}
                        @else
                            <span class="text-muted" style="font-style: italic;">-</span>
                        @endif
                    </td>
                    <td style="background-color: rgba(52, 152, 219, 0.03); max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item['kardex']['PROVEEDOR'] ?? '' }}">
                        @if($item['kardex'])
                            @if(!empty(trim($item['kardex']['RUC'] ?? '')))
                                <strong>{{ $item['kardex']['RUC'] }}</strong> - {{ $item['kardex']['PROVEEDOR'] ?? '' }}
                            @else
                                <span style="font-weight: 600; color: #1f3a60;">{{ $item['kardex']['PROVEEDOR'] ?? '' }}</span>
                            @endif
                        @else
                            <span class="text-muted" style="font-style: italic;">-</span>
                        @endif
                    </td>
                    <td class="text-right" style="background-color: rgba(52, 152, 219, 0.05); font-weight: bold; color: #2980b9;">
                        @if($item['kardex'])
                            S/ {{ number_format($item['kardex']['TOTAL_SOLES'], 2) }}
                        @else
                            S/ 0.00
                        @endif
                    </td>

                    <!-- DATOS CONTABILIDAD -->
                    <td style="background-color: rgba(155, 89, 182, 0.03);">
                        @if($item['contable'])
                            <span style="font-size: 10px; font-weight: 600; color: #8e44ad;">{{ $item['contable']['NUMERO_ASIENTO'] ?? '' }}</span>
                            <br><small style="font-size: 9px; color: #7f8c8d;">{{ $item['contable']['NRO_LIBRO'] ?? '' }}</small>
                            @if(isset($item['contable']['ITEMS_AGRUPADOS']) && $item['contable']['ITEMS_AGRUPADOS'] > 1)
                                <small style="display:block; color: #6d28d9; font-weight: 600; margin-top: 2px;" title="{{ $item['contable']['COMPROBANTE'] }}">
                                    <i class="fa fa-files-o"></i> {{ $item['contable']['COMPROBANTE'] }}
                                </small>
                            @endif
                        @else
                            <span class="text-muted" style="font-style: italic;">-</span>
                        @endif
                    </td>
                    <td style="background-color: rgba(155, 89, 182, 0.03);">
                        @if($item['contable'])
                            {{ $item['contable']['FECHA_EMISION'] ?? '' }}
                        @else
                            <span class="text-muted" style="font-style: italic;">-</span>
                        @endif
                    </td>
                    <td style="background-color: rgba(155, 89, 182, 0.03); max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item['contable']['PROVEEDOR'] ?? '' }} - {{ $item['contable']['GLOSA'] ?? '' }}">
                        @if($item['contable'])
                            <strong>{{ $item['contable']['RUC'] ?? '' }}</strong> - {{ $item['contable']['PROVEEDOR'] ?? '' }}
                            <br><small style="color: #7f8c8d;">{{ $item['contable']['GLOSA'] ?? '' }}</small>
                        @else
                            <span class="text-muted" style="font-style: italic;">-</span>
                        @endif
                    </td>
                    <td class="text-right" style="background-color: rgba(155, 89, 182, 0.05); font-weight: bold; color: #8e44ad;">
                        @if($item['contable'])
                            S/ {{ number_format($item['contable']['DEBE_SOLES'], 2) }}
                        @else
                            S/ 0.00
                        @endif
                    </td>

                    <!-- DIFERENCIA -->
                    <td class="text-right" style="font-weight: bold; color: {{ abs($item['diferencia']) < 0.05 ? '#27ae60' : '#c0392b' }};">
                        S/ {{ number_format($item['diferencia'], 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" class="text-center text-muted" style="padding: 20px;">
                        <i class="fa fa-info-circle fa-2x"></i><br>
                        No se encontraron registros de compras en Kardex ni en asientos contables para este periodo.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal-footer" style="background-color: #f1f2f6; border-top: 1px solid #e0e0e0;">
    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
        <i class="fa fa-times"></i> Cerrar
    </button>
</div>

<script style="display: none;">
    function filtrarTablaCompras(btn, tipo) {
        $('.btn-filter-compras').removeClass('active btn-primary').addClass('btn-default');
        $(btn).removeClass('btn-default').addClass('btn-primary active');

        if (tipo === 'all') {
            $('#tablaComprasModal tbody tr.row-compras').show();
        } else {
            $('#tablaComprasModal tbody tr.row-compras').hide();
            $('#tablaComprasModal tbody tr.row-type-' + tipo).show();
        }
    }
</script>

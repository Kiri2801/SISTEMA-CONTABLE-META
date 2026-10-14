<style type="text/css">
    .formatonumero {
        text-align: right;
    }
    .subtitulos {
        font-weight: bold;
        font-style: italic;
    }
    .titulotabla {
        background: #1f3a60 !important;
        color: #fff !important;
        font-weight: bold;
        vertical-align: middle !important;
        text-align: center !important;
    }
    .background-th-azul {
        background: #1f3a60 !important;
        color: #fff !important;
        font-weight: bold;
        vertical-align: middle !important;
        text-align: center !important;
    }
    .negrita {
        font-weight: bold;
    }
    .center {
        text-align: center;
    }
    .text-left {
        text-align: left !important;
    }
    .text-right {
        text-align: right !important;
    }
    .fila-total {
        background-color: #e9ecef !important;
        font-weight: bold;
    }
    .col-total {
        background-color: #f1f3f5 !important;
        font-weight: bold;
    }
    .gran-total {
        background-color: #d4edda !important;
        color: #155724 !important;
        font-weight: bold;
    }
    #tabla-distribucion tbody tr:hover {
        background-color: #f8f9fa;
    }
</style>

@if(empty($servicios))
    <div class="alert alert-warning" style="margin-top: 15px;">
        <i class="icon mdi mdi-alert-triangle"></i> No se encontraron registros de servicios distribuidos para el rango de fechas y centro seleccionados.
    </div>
@else
    <div class="table-responsive" style="margin-top: 15px;">
        <table id="tabla-distribucion" class="table table-striped table-bordered table-hover td-color-borde td-padding-7">
            <thead>
                <tr>
                    <th class="background-th-azul" style="min-width: 250px;">Servicio Prorrateado</th>
                    @foreach($procesos as $proc)
                        <th class="background-th-azul" style="min-width: 130px;">{{ $proc }}</th>
                    @endforeach
                    <th class="background-th-azul" style="min-width: 140px;">Total Servicio</th>
                </tr>
            </thead>
            <tbody>
                @foreach($servicios as $item)
                    <tr>
                        <td class="text-left negrita" style="color: #2c3e50;">{{ $item['servicio'] }}</td>
                        @foreach($procesos as $proc)
                            @php
                                $val = $item['valores'][$proc] ?? 0.00;
                            @endphp
                            <td class="text-right @if($val > 0) text-primary @else text-muted @endif">
                                {{ number_format($val, 2) }}
                            </td>
                        @endforeach
                        <td class="text-right col-total">
                            {{ number_format($item['total'], 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="fila-total">
                    <th class="text-left" style="font-size: 1.05em;">TOTAL DISTRIBUIDO</th>
                    @foreach($procesos as $proc)
                        @php
                            $totProc = $totales_procesos[$proc] ?? 0.00;
                        @endphp
                        <th class="text-right" style="font-size: 1.05em;">
                            {{ number_format($totProc, 2) }}
                        </th>
                    @endforeach
                    <th class="text-right gran-total" style="font-size: 1.1em;">
                        S/ {{ number_format($gran_total, 2) }}
                    </th>
                </tr>
            </tfoot>
        </table>
    </div>
@endif

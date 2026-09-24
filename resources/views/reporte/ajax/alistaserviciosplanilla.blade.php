@php
    $total = count($listaservicios);
    $con_cuenta = 0;
    $sin_cuenta = 0;
    foreach ($listaservicios as $item) {
        if (!empty(trim($item['NRO_CUENTA']))) {
            $con_cuenta++;
        } else {
            $sin_cuenta++;
        }
    }
@endphp

<div class="row" style="margin-bottom: 15px;">
    <div class="col-xs-12">
        <span class="label label-primary" style="font-size: 12px; padding: 6px 12px; margin-right: 5px;">
            Total Registros: <strong>{{ $total }}</strong>
        </span>
        <span class="label label-success" style="font-size: 12px; padding: 6px 12px; margin-right: 5px;">
            Con Cuenta: <strong>{{ $con_cuenta }}</strong>
        </span>
        @if($sin_cuenta > 0)
            <span class="label label-danger" style="font-size: 12px; padding: 6px 12px;">
                Sin Cuenta (Pendientes): <strong>{{ $sin_cuenta }}</strong>
            </span>
        @else
            <span class="label label-default" style="font-size: 12px; padding: 6px 12px;">
                Sin Cuenta: <strong>0</strong>
            </span>
        @endif
    </div>
</div>

<table id="tbl_servicios_planilla" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap" cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th class="text-center" style="width: 35px;">#</th>
            <th>EMPRESA</th>
            <th class="text-center">CÓDIGO PRODUCTO</th>
            <th>SERVICIO</th>
            <th>CATEGORÍA SERVICIO</th>
            <th class="text-center">NRO CUENTA GASTO</th>
            <th class="text-center">ESTADO</th>
            <th class="text-center" style="width: 100px;">ACCIÓN</th>
        </tr>
    </thead>
    <tbody>
        @forelse($listaservicios as $index => $item)
            @php
                $tieneCuenta = !empty(trim($item['NRO_CUENTA']));
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $item['EMPRESA'] }}</td>
                <td class="text-center">
                    <span class="badge badge-default" style="font-weight: bold; background-color: #f0f0f0; color: #333;">
                        {{ $item['COD_PRODUCTO'] }}
                    </span>
                </td>
                <td class="negrita">{{ $item['SERVICIO'] }}</td>
                <td>{{ $item['CATEGORIA_SERVICIO'] }}</td>
                <td class="text-center">
                    @if($tieneCuenta)
                        <span class="negrita" style="color: #1e508c; font-size: 13px;">
                            {{ $item['NRO_CUENTA'] }}
                        </span>
                    @else
                        <span class="text-muted" style="font-style: italic;">
                            -- Sin Cuenta --
                        </span>
                    @endif
                </td>
                <td class="text-center">
                    @if($tieneCuenta)
                        <span class="badge badge-success-custom">
                            <i class="mdi mdi-check"></i> CONFIGURADO
                        </span>
                    @else
                        <span class="badge badge-danger-custom">
                            <i class="mdi mdi-alert"></i> SIN CUENTA
                        </span>
                    @endif
                </td>
                <td class="text-center">
                    <button type="button" 
                            class="btn btn-xs btn-primary btn-cambiar-cuenta" 
                            data-producto="{{ $item['COD_PRODUCTO'] }}" 
                            data-servicio="{{ $item['SERVICIO'] }}" 
                            data-cod-empr="{{ $item['COD_EMPR'] }}"
                            data-empresa="{{ $item['EMPRESA'] }}" 
                            data-cuenta="{{ $item['NRO_CUENTA'] }}"
                            title="Asignar o Cambiar Cuenta de Gasto">
                        <i class="mdi mdi-edit"></i> Cambiar
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center text-muted" style="padding: 25px;">
                    <i class="mdi mdi-alert-circle-outline" style="font-size: 24px; vertical-align: middle;"></i>
                    No se encontraron servicios de planilla para los filtros seleccionados.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

@if(isset($ajax) && $ajax)
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif

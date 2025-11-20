<table id="tablereporte5" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <caption style="text-align:center; font-weight:bold">
        {{ $titulo_secundario_05 }}
    </caption>
    <thead class="background-th-azul">
    <tr>
        <th rowspan="2" style="text-align:center; font-weight:bold">Materia Prima</th>
        @for ($i = 1; $i <= 12; $i++)
            <th style="text-align:center; font-weight:bold">
                {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
            </th>
        @endfor
        <th rowspan="2" style="text-align:center; font-weight:bold">Total</th>
    </tr>
    <tr>
        @for ($i = 1; $i <= 12; $i++)
            <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;">S/.</th>
        @endfor
    </tr>
    </thead>
    <tbody>
    @php
        $fmt = new IntlDateFormatter(
            'es_ES',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            null,
            null,
            'MMMM'
        );
    @endphp
    @foreach($sumaProductoMes as $index => $item)
        <tr>
            <td>{{$index}}</td>
            @for ($i = 1; $i <= 12; $i++)
                <td style="text-align:right;">{{ isset($item[$i]) ? number_format($item[$i], 2, ',', '.') : '-' }}</td>
            @endfor
            <td style="text-align:right; background-color: #A6A6A6;">
                @php
                    $indexTablet = array_search($index, array_column($sumaTotalPorProducto, 'producto'));
                    if ($indexTablet !== false)
                        { echo number_format($sumaTotalPorProducto[$indexTablet]['total'], 2, ',', '.');
                        } else { echo "-"; }
                @endphp
            </td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <td>Totales</td>
        @for ($i = 1; $i <= 12; $i++)
            <td style="text-align:right; background-color: #A6A6A6;">{{ isset($sumaTotalPorMes[$i]) ? number_format($sumaTotalPorMes[$i], 2, ',', '.') : '-' }}</td>
        @endfor
        <td style="text-align:right; background-color: #A6A6A6;">
            @php
                echo number_format(array_sum(array_column($sumaTotalPorProducto, 'total')), 2, ',', '.');
            @endphp
        </td>
    </tr>
    </tfoot>
</table>
<table id="tablereporte7" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <caption style="text-align:center; font-weight:bold">
        {{ $titulo_secundario_05 }}
    </caption>
    <thead class="background-th-azul">
    <tr>
        <th rowspan="2" style="text-align:center; font-weight:bold">Mano Obra</th>
        @for ($i = 1; $i <= 12; $i++)
            <th style="text-align:center; font-weight:bold">
                {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
            </th>
        @endfor
        <th rowspan="2" style="text-align:center; font-weight:bold">Total</th>
    </tr>
    <tr>
        @for ($i = 1; $i <= 12; $i++)
            <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;">S/.</th>
        @endfor
    </tr>
    </thead>
    <tbody>
    <tr>
        <td style="background-color: #F2F2F2;">MANO OBRA</td>
        @for ($i = 1; $i <= 12; $i++)
            <td style="text-align:right;">{{ isset($manobra_mes[$i]) ? number_format($manobra_mes[$i], 2, ',', '.') : '-' }}</td>
        @endfor
        <td style="text-align:right; background-color: #A6A6A6;">0.0000</td>
    </tr>
    </tbody>
</table>
<table id="tablereporte6" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <caption style="text-align:center; font-weight:bold">
        {{ $titulo_secundario_05 }}
    </caption>
    <thead class="background-th-azul">
    <tr>
        <th rowspan="2" style="text-align:center; font-weight:bold">Costos Vinculados</th>
        @for ($i = 1; $i <= 12; $i++)
            <th style="text-align:center; font-weight:bold">
                {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
            </th>
        @endfor
        <th rowspan="2" style="text-align:center; font-weight:bold">Total</th>
    </tr>
    <tr>
        @for ($i = 1; $i <= 12; $i++)
            <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;">S/.</th>
        @endfor
    </tr>
    </thead>

    <tbody>

    @foreach($sumaProductoMesCV as $index => $item)
        <tr>
            <td>{{$index}}</td>
            @for ($i = 1; $i <= 12; $i++)
                <td style="text-align:right;">{{ isset($item[$i]) ? number_format($item[$i], 2, ',', '.') : '-' }}</td>
            @endfor
            <td style="text-align:right; background-color: #A6A6A6;">
                @php
                    $indexTablet = array_search($index, array_column($sumaTotalPorProductoCV, 'producto'));
                    if ($indexTablet !== false)
                        { echo number_format($sumaTotalPorProductoCV[$indexTablet]['total'], 2, ',', '.');
                        } else { echo "-"; }
                @endphp
            </td>
        </tr>
    @endforeach

    </tbody>

    <tfoot>
    <tr>
        <td>Totales</td>
        @for ($i = 1; $i <= 12; $i++)
            <td style="text-align:right; background-color: #A6A6A6;">{{ isset($sumaTotalPorMesCV[$i]) ? number_format($sumaTotalPorMesCV[$i], 2, ',', '.') : '-' }}</td>
        @endfor
        <td style="text-align:right; background-color: #A6A6A6;">
            @php
                echo number_format(array_sum(array_column($sumaTotalPorProductoCV, 'total')), 2, ',', '.');
            @endphp
        </td>
    </tr>
    <tr>
        <td>Total General</td>
        @for ($i = 1; $i <= 12; $i++)
            <td class="background-th-azul"
                style="text-align:right;">
                {{ isset($sumaTotalPorMesGeneral[$i]) ? number_format($sumaTotalPorMesGeneral[$i], 2, ',', '.') : '-' }}
            </td>
        @endfor
        <td class="background-th-azul"
            style="text-align:right;"></td>
    </tr>
    </tfoot>
</table>
@if(!empty($flatten_01))
    <table id="tablereporte1" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
           cellspacing="0" width="100%">
        <caption style="text-align:center; font-weight:bold">
            {{ $titulo_secundario_01 }}
        </caption>
        <thead class="background-th-azul">
        <tr>
            @foreach($encabezados_01 as $encabezado)
                <th style="text-align:center; font-weight:bold">{{ $encabezado }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($flatten_01 as $registro)
            <tr>
                @foreach(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY) as $valor)
                    <td>{{ !empty($valor) ? $valor : '' }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@if(!empty($flatten_02))
    <table id="tablereporte2" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
           cellspacing="0" width="100%">
        <caption style="text-align:center; font-weight:bold">
            {{ $titulo_secundario_02 }}
        </caption>
        <thead class="background-th-azul">
        <tr>
            @foreach($encabezados_02 as $encabezado)
                <th style="text-align:center; font-weight:bold">{{ $encabezado }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($flatten_02 as $registro)
            <tr>
                @foreach(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY) as $valor)
                    <td>{{ !empty($valor) ? $valor : '' }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@if(!empty($flatten_03))
    <table id="tablereporte3" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
           cellspacing="0" width="100%">
        <caption style="text-align:center; font-weight:bold">
            {{ $titulo_secundario_03 }}
        </caption>
        <thead class="background-th-azul">
        <tr>
            @foreach($encabezados_03 as $encabezado)
                <th style="text-align:center; font-weight:bold">{{ $encabezado }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($flatten_03 as $registro)
            <tr>
                @foreach(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY) as $valor)
                    <td>{{ !empty($valor) ? $valor : '' }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@if(!empty($flatten_04))
    <table id="tablereporte4" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
           cellspacing="0" width="100%">
        <caption style="text-align:center; font-weight:bold">
            {{ $titulo_secundario_04 }}
        </caption>
        <thead class="background-th-azul">
        <tr>
            @foreach($encabezados_04 as $encabezado)
                <th style="text-align:center; font-weight:bold">{{ $encabezado }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($flatten_04 as $registro)
            <tr>
                @foreach(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY) as $valor)
                    <td>{{ !empty($valor) ? $valor : '' }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
<script type="text/javascript">
    $(document).ready(function () {
        App.dataTables();
    });
</script>

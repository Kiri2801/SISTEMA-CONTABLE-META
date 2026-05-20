<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style type="text/css">

    h1 {
        text-align: center;
    }

    .total td{
        border-top: 2px solid #000;
        background-color: #D9D9D9;
        font-weight: bold;
    }

    .cabecera-trabajador td{
        background-color: #D9D9D9;
        font-weight: bold;
    }

    .cabecera-detalle th{
        background-color: #D9D9D9;
        font-weight: bold;
    }

</style>

<table>

    <thead>

    <tr>
        <td>{{$titulo}}</td>
    </tr>

    <tr>
        <td>Análisis de Cuenta - Vale Rendir</td>
    </tr>

    <tr>
        <td>{{$subtitulo}}</td>
    </tr>

    <tr>
        <td>{{$cuenta}}</td>
    </tr>

    <tr>
        <td>(Expresado en Soles)</td>
    </tr>

    <tr>
        <td></td>
    </tr>

    </thead>

    <tbody>

    @php
        $codigoAnterior = null;
        $trabajadorAnterior = null;

        $totalDebe = 0;
        $totalHaber = 0;
        $totalSaldo = 0;
    @endphp

    @foreach($listageneral as $index => $item)

        {{-- ===================================== --}}
        {{-- CAMBIO DE TRABAJADOR --}}
        {{-- ===================================== --}}
        @if($trabajadorAnterior !== $item['NOM_TRABAJADOR'])

            {{-- TOTAL DEL GRUPO ANTERIOR --}}
            @if($codigoAnterior !== null)

                <tr class="total">

                    <td colspan="8" align="right">
                        TOTAL
                    </td>

                    <td>
                        {{ number_format($totalDebe,2,'.','') }}
                    </td>

                    <td>
                        {{ number_format($totalHaber,2,'.','') }}
                    </td>

                    <td>
                        {{ number_format($totalSaldo,2,'.','') }}
                    </td>

                </tr>

                <tr>
                    <td colspan="11"></td>
                </tr>

            @endif

            {{-- ESPACIO ENTRE TRABAJADORES --}}
            @if($trabajadorAnterior !== null)

                <tr>
                    <td colspan="11"></td>
                </tr>

            @endif

            {{-- RESETEAR TOTALES --}}
            @php
                $totalDebe = 0;
                $totalHaber = 0;
                $totalSaldo = 0;
            @endphp

            {{-- CABECERA --}}
            <tr class="cabecera-trabajador">

                <td>
                    <strong>Nombre del Personal</strong>
                </td>

                <td colspan="10">
                    <strong>{{ $item['NOM_TRABAJADOR'] }}</strong>
                </td>

            </tr>

            {{-- DETALLE CABECERA --}}
            <tr class="cabecera-detalle">
                <th>Tipo de CPE/Nro de Doc</th>
                <th>Código Asiento</th>
                <th>Libro</th>
                <th>Fecha</th>
                <th>Tipo de Op/Nro Op</th>
                <th>Código Liquidación</th>
                <th>Nro de Liquidación</th>
                <th>Glosa</th>
                <th>Debe</th>
                <th>Haber</th>
                <th>Saldo</th>
            </tr>

            @php
                $trabajadorAnterior = $item['NOM_TRABAJADOR'];
                $codigoAnterior = null;
            @endphp

        @endif

        {{-- ===================================== --}}
        {{-- CAMBIO DE CODIGO --}}
        {{-- ===================================== --}}
        @if($codigoAnterior !== null && $codigoAnterior != $item['CODIGO'])

            {{-- TOTAL --}}
            <tr class="total cabecera-detalle">

                <td colspan="8" align="right">
                    TOTAL
                </td>

                <td>
                    {{ number_format($totalDebe,2,'.','') }}
                </td>

                <td>
                    {{ number_format($totalHaber,2,'.','') }}
                </td>

                <td>
                    {{ number_format($totalSaldo,2,'.','') }}
                </td>

            </tr>

            {{-- FILA VACIA --}}
            <tr>
                <td colspan="11"></td>
            </tr>

            {{-- RESET --}}
            @php

                $totalDebe = 0;
                $totalHaber = 0;
                $totalSaldo = 0;

            @endphp

        @endif

        @php

            $codigoAnterior = $item['CODIGO'];

            $totalDebe += (float)$item['DEBE'];
            $totalHaber += (float)$item['HABER'];
            $totalSaldo = (float)$item['SALDO'];

            $esUltimoRegistro = ($index == count($listageneral) - 1);

        @endphp

        {{-- ===================================== --}}
        {{-- DETALLE --}}
        {{-- ===================================== --}}
        <tr>

            <td>{{ $item['NRO_DOC'] }}</td>

            <td>{{ $item['COD_ASIENTO'] }}</td>

            <td>{{ $item['LIBRO'] }}</td>

            <td data-type="n">
                {{
                    !empty($item['FECHA'])
                    ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(
                        \Carbon\Carbon::createFromFormat('d/m/Y', $item['FECHA'])
                    )
                    : ''
                }}
            </td>

            <td>{{ $item['NRO_OP'] }}</td>

            <td>{{ $item['CODIGO'] }}</td>

            <td>{{ $item['NRO_REF'] }}</td>

            <td>{{ $item['GLOSA'] }}</td>

            <td>{{ number_format((float)$item['DEBE'],2,'.','') }}</td>

            <td>{{ number_format((float)$item['HABER'],2,'.','') }}</td>

            <td>{{ number_format((float)$item['SALDO'],2,'.','') }}</td>

        </tr>

        {{-- ===================================== --}}
        {{-- TOTAL ULTIMO GRUPO --}}
        {{-- ===================================== --}}
        @if($esUltimoRegistro)

            <tr class="total cabecera-detalle">

                <td colspan="8" align="right">
                    TOTAL
                </td>

                <td>
                    {{ number_format($totalDebe,2,'.','') }}
                </td>

                <td>
                    {{ number_format($totalHaber,2,'.','') }}
                </td>

                <td>
                    {{ number_format($totalSaldo,2,'.','') }}
                </td>

            </tr>

        @endif

    @endforeach

    </tbody>

</table>

</html>

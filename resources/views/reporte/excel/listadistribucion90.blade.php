<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style type="text/css">
    h1 {
        text-align: center;
    }
    .formatonumero {
        text-align: right;
    }
    .subtitulos {
        font-weight: bold;
        font-style: italic;
    }
    .titulotabla {
        background: #1f3a60;
        color: #fff;
        font-weight: bold;
        text-align: center;
    }
    .negrita {
        font-weight: bold;
    }
    .center {
        text-align: center;
    }
    .text-left {
        text-align: left;
    }
    .text-right {
        text-align: right;
    }
    .fila-total {
        background-color: #e9ecef;
        font-weight: bold;
    }
    .col-total {
        background-color: #f1f3f5;
        font-weight: bold;
    }
    .gran-total {
        background-color: #d4edda;
        font-weight: bold;
    }
</style>

<body>
    <table>
        <tr>
            <td colspan="{{ count($procesos) + 2 }}" class="titulotabla" style="font-size: 14pt; height: 30px;">
                DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS
            </td>
        </tr>
        <tr>
            <td colspan="{{ count($procesos) + 2 }}" class="subtitulos">
                <b>EMPRESA:</b> {{ $empresa }} &nbsp;&nbsp;|&nbsp;&nbsp; <b>SEDE/CENTRO:</b> {{ $centro }}
            </td>
        </tr>
        <tr>
            <td colspan="{{ count($procesos) + 2 }}" class="subtitulos">
                <b>PERIODO:</b> {{ date('d/m/Y', strtotime($fechainicio)) }} al {{ date('d/m/Y', strtotime($fechafin)) }}
            </td>
        </tr>
        <tr></tr>

        <thead>
            <tr>
                <th class="titulotabla" style="text-align: left; width: 45;">Servicio Prorrateado</th>
                @foreach($procesos as $proc)
                    <th class="titulotabla" style="text-align: right; width: 20;">{{ $proc }}</th>
                @endforeach
                <th class="titulotabla" style="text-align: right; width: 22;">Total Servicio</th>
            </tr>
        </thead>

        <tbody>
            @foreach($servicios as $item)
                <tr>
                    <td class="text-left negrita">{{ $item['servicio'] }}</td>
                    @foreach($procesos as $proc)
                        @php
                            $val = $item['valores'][$proc] ?? 0.00;
                        @endphp
                        <td class="text-right" style="mso-number-format:'\#\,\#\#0\.00';">
                            {{ $val }}
                        </td>
                    @endforeach
                    <td class="text-right col-total" style="mso-number-format:'\#\,\#\#0\.00';">
                        {{ $item['total'] }}
                    </td>
                </tr>
            @endforeach
        </tbody>

        <tfoot>
            <tr class="fila-total">
                <th class="text-left negrita">TOTAL DISTRIBUIDO</th>
                @foreach($procesos as $proc)
                    @php
                        $totProc = $totales_procesos[$proc] ?? 0.00;
                    @endphp
                    <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">
                        {{ $totProc }}
                    </th>
                @endforeach
                <th class="text-right gran-total" style="mso-number-format:'\#\,\#\#0\.00';">
                    {{ $gran_total }}
                </th>
            </tr>
        </tfoot>
    </table>
</body>
</html>

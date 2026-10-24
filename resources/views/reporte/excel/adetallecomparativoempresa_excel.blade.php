<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr>
                <th colspan="12" style="text-align: center; background-color: #1e3a8a; color: #ffffff; font-weight: bold; font-size: 14px;">DATOS DE LA VISTA (CONTABILIDAD)</th>
                <th style="width: 5; background-color: #ffffff;"></th>
                <th colspan="11" style="text-align: center; background-color: #065f46; color: #ffffff; font-weight: bold; font-size: 14px;">DATOS DEL REPORTE DIV SALDOS (GESTIÓN)</th>
            </tr>
            <tr>
                {{-- HEADERS CONTABILIDAD --}}
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15;">NIVEL 1</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15;">NIVEL 2</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15;">NIVEL 3</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 30;">NOM. EMPRESA</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15;">FECHA AS.</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15;">COD. ASIENTO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 20;">TIPO ASIENTO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 25;">COD. AS. MOV.</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 25;">DOCUMENTO (KEY)</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15; text-align: right;">DEBE</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15; text-align: right;">HABER</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15; text-align: right;">SALDO CONT.</th>
                
                <th style="background-color: #ffffff;"></th>

                {{-- HEADERS GESTION (DIV SALDOS) --}}
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 30;">TITULAR DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 18;">NRO. CONTRATO</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 18;">NRO. DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15;">FECHA DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 20;">TIPO DOC</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15;">SERIE-DOC</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15;">FECHA DOC</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15; text-align: right;">IMPORTE DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15; text-align: right;">COBRADO</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15; text-align: right;">AMORTIZADO</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15; text-align: right;">POR COBRAR</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cruce as $row)
                @php
                    $v = $row['view'];
                    $p = $row['pa'];
                    $monto_v = $v ? ($v->CAN_DEBE_MN - $v->CAN_HABER_MN) : null;
                    $monto_p = $p ? $p->POR_COBRAR : null;
                    $doc_p = $p ? (trim($p->NRO_SERIE) . '-' . trim($p->NRO_DOC)) : '';
                @endphp
                <tr>
                    {{-- CONTABILIDAD BODY --}}
                    <td style="@if($v) background-color: #eff6ff; @endif">{{ $v ? $v->nivel1 : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif">{{ $v ? $v->nivel2 : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif">{{ $v ? $v->nivel3 : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif">{{ $v ? $v->nom_empresa : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif">{{ $v ? date('d/m/Y', strtotime($v->FEC_ASIENTO)) : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: center;">{{ $v ? $v->COD_ASIENTO : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: center;">{{ $v ? $v->TXT_CATEGORIA_TIPO_ASIENTO : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif">{{ $v ? $v->COD_ASIENTO_MOVIMIENTO : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif font-weight: bold;">{{ $v ? $row['key'] : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: right;">{{ $v ? number_format($v->CAN_DEBE_MN, 2, '.', '') : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: right;">{{ $v ? number_format($v->CAN_HABER_MN, 2, '.', '') : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: right; font-weight: bold; @if($monto_v < 0) color: #ef4444; @endif">
                        {{ $v ? number_format($monto_v, 2, '.', '') : '' }}
                    </td>

                    <td style="background-color: #ffffff;"></td>

                    {{-- GESTION BODY (DIV SALDOS) --}}
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->TITULAR_DIV : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->NRO_CONTRATO : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->NRO_DIV : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->FECHA_DIV : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->TXT_CATEGORIA_TIPO_DOC : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif font-weight: bold;">{{ $doc_p }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->FECHA_DOC : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif text-align: right;">{{ $p ? number_format($p->IMPORTE_DIV, 2, '.', '') : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif text-align: right;">{{ $p ? number_format($p->COBRADO, 2, '.', '') : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif text-align: right;">{{ $p ? number_format($p->CAN_AMORTIZADO, 2, '.', '') : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif text-align: right; font-weight: bold; @if($monto_p < 0) color: #ef4444; @endif">
                        {{ $p ? number_format($monto_p, 2, '.', '') : '' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr>
                <th colspan="12" style="text-align: center; background-color: #1e3a8a; color: #ffffff; font-weight: bold; font-size: 14px;">DATOS DE LA VISTA (CONTABILIDAD)</th>
                <th style="width: 5; background-color: #ffffff;"></th>
                <th colspan="6" style="text-align: center; background-color: #065f46; color: #ffffff; font-weight: bold; font-size: 14px;">DATOS DEL PROCEDIMIENTO (GESTIÓN)</th>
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

                {{-- HEADERS GESTION --}}
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 30;">NOM. CLIENTE</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 10;">IND CP</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15;">FECHA DOC.</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15;">TIPO DOC.</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 25;">NRO. DOCUMENTO</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 15; text-align: right;">SALDO GEST.</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cruce as $row)
                @php
                    $v = $row['view'];
                    $p = $row['pa'];
                    $monto_v = $v ? ($v->CAN_DEBE_MN - $v->CAN_HABER_MN) : 0;
                    $monto_p = $p ? $p->CAN_SALDO : 0;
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
                    <td style="@if($v) background-color: #eff6ff; @endif font-weight: bold;">{{ $row['key'] }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: right;">{{ $v ? $v->CAN_DEBE_MN : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: right;">{{ $v ? $v->CAN_HABER_MN : '' }}</td>
                    <td style="@if($v) background-color: #eff6ff; @endif text-align: right; font-weight: bold; @if($monto_v < 0) color: #ef4444; @endif">
                        {{ $v ? $monto_v : '' }}
                    </td>

                    <td style="background-color: #ffffff;"></td>

                    {{-- GESTION BODY --}}
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->NOM_CLIENTE : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif text-align: center;">{{ $p ? $p->IND_CP : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? date('d/m/Y', strtotime($p->FecDocumento)) : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->TipoDocumento : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif">{{ $p ? $p->NroDocumento : '' }}</td>
                    <td style="@if($p) background-color: #f0fdf4; @endif text-align: right; font-weight: bold; @if($monto_p < 0) color: #ef4444; @endif">
                        {{ $p ? $monto_p : '' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<table>
    <thead>
    <tr>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">#</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">EMPRESA</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">PERIODO</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">COD. DOCUMENTO</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">SERIE - NUMERO</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">FECHA EMISION</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">CLIENTE / RAZON SOCIAL</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">MONEDA</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">TOTAL</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">ASIENTO MODELO</th>
        <th style="background-color: #1B365D; color: #FFFFFF; font-weight: bold;">ERROR (HISTORIAL MIGRAR)</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_historial as $index => $item)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>
                @if(!empty($item->NOM_EMPR))
                    {{ $item->NOM_EMPR }}
                @elseif(!is_null($item->empresa))
                    {{ $item->empresa->NOM_EMPR }}
                @else
                    {{ $item->COD_EMPR }}
                @endif
            </td>
            <td>
                @if(!empty($item->NOM_PERIODO))
                    {{ $item->NOM_PERIODO }}
                @elseif(!is_null($item->periodo))
                    {{ $item->periodo->TXT_NOMBRE }}
                @else
                    {{ $item->COD_PERIODO }}
                @endif
            </td>
            <td>{{ $item->COD_REFERENCIA }}</td>
            <td>
                @if(!empty($item->NRO_SERIE) || !empty($item->NRO_DOC))
                    {{ $item->NRO_SERIE }} - {{ $item->NRO_DOC }}
                @else
                    -
                @endif
            </td>
            <td>
                @if(!empty($item->FEC_EMISION))
                    {{ date_format(date_create($item->FEC_EMISION), 'd/m/Y') }}
                @else
                    -
                @endif
            </td>
            <td>{{ !empty($item->TXT_EMPR_RECEPTOR) ? $item->TXT_EMPR_RECEPTOR : (!empty($item->TXT_EMPR_EMISOR) ? $item->TXT_EMPR_EMISOR : '-') }}</td>
            <td>{{ !empty($item->TXT_CATEGORIA_MONEDA) ? $item->TXT_CATEGORIA_MONEDA : 'SOLES' }}</td>
            <td>{{ number_format($item->CAN_TOTAL ?? 0, 2, '.', '') }}</td>
            <td>{{ !empty($item->COD_ASIENTO_MODELO) ? $item->COD_ASIENTO_MODELO : '-' }}</td>
            <td style="color: #C0392B; font-weight: bold;">{{ $item->TXT_ERROR }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</html>

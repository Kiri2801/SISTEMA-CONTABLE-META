<table id="tablereporte" border="1" class="table table-striped table-hover table-fw-widget">         
    <tbody>
    {{-- Fila 1: Encabezados de grupo --}}
    <tr>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000;"></th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="3">Ingresos</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">ENERO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">FEBRERO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">MARZO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">ABRIL</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">MAYO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">JUNIO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">JULIO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">AGOSTO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">SEPTIEMBRE</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">OCTUBRE</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">NOVIEMBRE</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white" colspan="2">DICIEMBRE</th>
    </tr>
    {{-- Fila 2: Sub-encabezados --}}
    <tr>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">OBSERVACIÓN</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">CENTRO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">FECHA</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">GLOSA</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">NRO DOCUMENTO</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">NOMBRE REF</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">RUC</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">DESCRIPCIÓN</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">Cantidad</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">Costo</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99; color: white">Entrada</th>
        @for($i = 1; $i <= 12; $i++)
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99">Cantidad</th>
        <th style="border: 1px solid #000000; text-align: center; background-color: #66FF99">Costo</th>
        @endfor
    </tr>

    @foreach($mat_auxiliares as $item)
    <tr>
        @php
            $cantidad = $item['CAN_PRODUCTO'] ?? $item['CAN_PRODUCTO'] ?? 0;
            $costo = $item['CAN_COSTO'] ?? $item['CAN_COSTO'] ?? 0;
            $costo_total = $cantidad * $costo;
        @endphp

        <td style="border: 1px solid #000000;">{{ $item['PERIODO'] ?? '' }}</td>
        <td style="border: 1px solid #000000;">{{ $item['NOM_CENTRO'] ?? '' }}</td>
        <td style="border: 1px solid #000000;">{{ isset($item['FEC_EMISION']) && $item['FEC_EMISION'] ? date('d/m/Y', strtotime($item['FEC_EMISION'])) : '' }}</td>
        <td style="border: 1px solid #000000;">{{ $item['TIP_DOC'] ?? '' }}</td>
        <td style="border: 1px solid #000000;">{{ $item['DOCUMENTO'] ?? '' }}</td>
        <td style="border: 1px solid #000000;">{{ $item['NOM_PRODUCTO'] ?? '' }}</td>
        <td style="border: 1px solid #000000;">{{ $item['NRO_DOCUMENTO'] ?? '' }}</td>
        <td style="border: 1px solid #000000;">{{ $item['NOM_EMPR'] ?? $item['TXT_EMPR_EMISOR'] ?? '' }}</td>
        <td style="border: 1px solid #000000;">{{ $cantidad }}</td>
        <td style="border: 1px solid #000000;">{{ $costo }}</td>
        <td style="border: 1px solid #000000;">{{ $costo_total }}</td>
        @for($i = 1; $i <= 12; $i++)
            @php
                $mes = "NRO_MES_CONSUMO_".$i;
                $can_mes = $item[$mes] ?? 0;
                if($can_mes==0){
                    $cos_mes = 0;
                }else{                                
                    $cos_mes = $costo * $can_mes;
                }
            @endphp
            <td style="border: 1px solid #000000;">{{ $can_mes == 0 ? '' : $can_mes }}</td>
            <td style="border: 1px solid #000000;">{{ $cos_mes == 0 ? '' : $cos_mes }}</td>
        @endfor
    </tr>
    @endforeach

    </tbody>
</table>

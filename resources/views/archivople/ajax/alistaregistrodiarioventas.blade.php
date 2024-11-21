<table id="ple" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th>PERIODO</th>
        <th>CÓDIGO ÚNICO DE LA OPERACIÓN</th>
        <th>CORRELATIVO</th>
        <th>FECHA DE EMISIÓN</th>
        <th>FECHA DE VENCIMIENTO</th>
        <th>TIPO DE COMPROBANTE</th>
        <th>NRO SERIE</th>
        <th>NRO COMPROBANTE</th>
        <th>REGISTRO DE TICKETS</th>
        <th>TIPO DE DOCUMENTO IDENTIDAD</th>
        <th>DOCUMENTO IDENTIDAD</th>
        <th>NOMBRE DEL CLIENTE</th>
        <th>VALOR FACTURADO DE LA EXPORTACIÓN</th>
        <th>BASE IMPONIBLE DE LA OPERACIÓN GRAVADA</th>
        <th>DESCUENTO DE LA BASE GRAVADA</th>
        <th>IMPUESTO GENERAL A LA VENTAS</th>
        <th>DESCUENTO DEL IMPUESTO GENERAL A LA VENTAS</th>
        <th>IMPORTE TOTAL DE LA OPERACIÓN EXONERADA</th>
        <th>IMPORTE TOTAL DE LA OPERACIÓN INAFECTA</th>
        <th>IMPUESTO SELECTIVO AL CONSUMO</th>
        <th>BASE IMPONIBLE DE LA OPERACIÓN GRAVADA CON EL IMPUESTO</th>
        <th>IMPUESTO DE LA VENTA DE ARROZ PILADO</th>
        <th>IMPUESTO AL CONSUMO DE BOLSA PLÁSTICO</th>
        <th>OTROS CONCEPTOS</th>
        <th>IMPORTE TOTAL DEL COMPROBANTE DE PAGO</th>
        <th>CÓDIGO MONEDA</th>
        <th>TIPO DE CAMBIO</th>
        <th>FECHA EMISIÓN DEL COMPROBANTE DE PAGO MODIFICA</th>
        <th>TIPO DEL COMPROBANTE DE PAGO MODIFICA</th>
        <th>NRO SERIE MODIFICA</th>
        <th>NRO COMPROBANTE MODIFICA</th>
        <th>IDENTIFICACIÓN DEL CONTRATO</th>
        <th>INCONSISTENCIA TIPO DE CAMBIO</th>
        <th>INDICADOR DEL COMPROBANTE DE PAGO</th>
        <th>ESTADO QUE INDICA LA OPORTUNIDAD DE ANOTACIÓN</th>
        <th>CAMPO LIBRE UTILIZACIÓN</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $index => $item)
        <tr>
            <td>{{$item['periodo']}}</td>
            <td>{{$item['codigo_unico_operacion']}}</td>
            <td>{{$item['correlativo_asiento']}}</td>
            <td>{{$item['fecha_emision']}}</td>
            <td>{{$item['fecha_vencimiento']}}</td>
            <td>{{$item['tipo_comprobante']}}</td>
            <td>{{$item['nro_serie']}}</td>
            <td>{{$item['nro_documento']}}</td>
            <td>{{$item['registro_tickets']}}</td>
            <td>{{$item['tipo_documento_identidad']}}</td>
            <td>{{$item['documento_identidad']}}</td>
            <td>{{$item['nombre_cliente']}}</td>
            <td>{{number_format($item['valor_facturado_exportacion'], 2, '.', '') }}</td>
            <td>{{number_format($item['base_imponible_gravada'], 2, '.', '') }}</td>
            <td>{{number_format($item['descuento_base_imponible'], 2, '.', '') }}</td>
            <td>{{number_format($item['impuesto_generl_ventas'], 2, '.', '') }}</td>
            <td>{{number_format($item['descuento_impuesto_generl_ventas'], 2, '.', '') }}</td>
            <td>{{number_format($item['importe_total_operacion_exonerada'], 2, '.', '') }}</td>
            <td>{{number_format($item['importe_total_operacion_inafecta'], 2, '.', '') }}</td>
            <td>{{number_format($item['impuesto_selectivo_consumo'], 2, '.', '') }}</td>
            <td>{{number_format($item['base_imponible_operacion_gravada_impuesto_operacion_gravada'], 2, '.', '') }}</td>
            <td>{{number_format($item['impuesto_venta_arroz_pilado'], 2, '.', '') }}</td>
            <td>{{number_format($item['impuesto_consumo_bolsa_plastico'], 2, '.', '') }}</td>
            <td>{{number_format($item['otros_conceptos'], 2, '.', '') }}</td>
            <td>{{number_format($item['importe_total_comprobnte_pago'], 2, '.', '') }}</td>
            <td>{{$item['codigo_moneda']}}</td>
            <td>{{number_format($item['tipo_cambio'], 3, '.', '') }}</td>
            <td>{{$item['fecha_emision_comprobante_pago_modifica']}}</td>
            <td>{{$item['tipo_comprobante_pago_modifica']}}</td>
            <td>{{$item['nro_serie_modifica']}}</td>
            <td>{{$item['nro_documento_modifica']}}</td>
            <td>{{$item['identificacion_contrato']}}</td>
            <td>{{$item['inconsistencia_tipo_cambio']}}</td>
            <td>{{$item['indicador_comprobante_pago']}}</td>
            <td>{{$item['estado_indica_oportunidad_anotacion']}}</td>
            <td>{{$item['campo_libre_utilizacion']}}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif

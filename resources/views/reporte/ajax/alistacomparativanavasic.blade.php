<div class="tab-container">
    <ul class="nav nav-tabs">
        <li class="active"><a href="#tab_comparativa" data-toggle="tab">Comparativa Nava vs SIC</a></li>
        <li><a href="#tab_detalle" data-toggle="tab">Detalle de Saldos</a></li>
    </ul>
    <div class="tab-content" style="padding: 15px 0;">
        <div id="tab_comparativa" class="tab-pane active cont">
            <div class="table-responsive" style="width: 100%; overflow-x: auto;">
                <table id="comparativa_nava_sic" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap" cellspacing="0" width="100%">
                    <thead class="background-th-azul">
                    <tr>
                        <th>Cliente / Proveedor</th>
                        <th>RUC / DNI</th>
                        <th>Lote</th>
                        <th>Cta Contable</th>
                        <th>Glosa</th>
                        <th>Debe MN</th>
                        <th>Haber MN</th>
                        <th>Debe ME</th>
                        <th>Haber ME</th>
                        <th>Doc SIC</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($tabla1 as $item)
                        <tr>
                            <td>{{ $item['NOM_EMPR'] }}</td>
                            <td>{{ $item['NRO_DOCUMENTO'] }}</td>
                            <td>{{ $item['COD_LOTE'] }}</td>
                            <td>{{ $item['TXT_CUENTA_CONTABLE'] }}</td>
                            <td>{{ $item['TXT_GLOSA'] }}</td>
                            <td class="text-right">{{ number_format($item['CAN_DEBE_MN'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_HABER_MN'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_DEBE_ME'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_HABER_ME'], 4, '.', ',') }}</td>
                            <td>{{ $item['DOC_SIC'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        
        <div id="tab_detalle" class="tab-pane cont">
            <div class="table-responsive" style="width: 100%; overflow-x: auto;">
                <table id="detalle_saldos" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap" cellspacing="0" width="100%">
                    <thead class="background-th-azul">
                    <tr>
                        <th>Días Transc.</th>
                        <th>Nro. Documento</th>
                        <th>Tipo Documento</th>
                        <th>Fecha Doc.</th>
                        <th>ID Documento</th>
                        <th>Centro</th>
                        <th>T. Cambio</th>
                        <th>Nro. Contrato</th>
                        <th>Tipo Contrato</th>
                        <th>Cliente / Proveedor</th>
                        <th>Moneda</th>
                        <th>Capital</th>
                        <th>Capital Saldo</th>
                        <th>Capital Saldo ME</th>
                        <th>Interés Saldo</th>
                        <th>Saldo Total</th>
                        <th>TEA</th>
                        <th>Tot. Doc</th>
                        <th>Cod. Asiento Movimiento</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($tabla2 as $item)
                        <tr>
                            <td>{{ $item['diasTranscurridos'] }}</td>
                            <td>{{ $item['NroDocumento'] }}</td>
                            <td>{{ $item['TipoDocumento'] }}</td>
                            <td>{{ !empty($item['FecDocumento']) ? date('d-m-Y', strtotime($item['FecDocumento'])) : '' }}</td>
                            <td>{{ $item['idDocumento'] }}</td>
                            <td>{{ $item['Centro'] }}</td>
                            <td class="text-right">{{ number_format($item['Tcambio'], 4, '.', ',') }}</td>
                            <td>{{ $item['NRO_CONTRATO'] }}</td>
                            <td>{{ $item['TIPO_CONTRATO'] }}</td>
                            <td>{{ $item['NOM_CLIENTE'] }}</td>
                            <td>{{ $item['SIM_MONEDA'] }}</td>
                            <td class="text-right">{{ number_format($item['CAN_CAPITAL'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_CAPITAL_SALDO'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_CAPITAL_SALDO_ME'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_INTERES_SALDO'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_SALDO'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['CAN_TEA'], 4, '.', ',') }}</td>
                            <td class="text-right">{{ number_format($item['TOT_DOC'], 4, '.', ',') }}</td>
                            <td>{{ $item['COD_ASIENTO_MOVIMIENTO'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif

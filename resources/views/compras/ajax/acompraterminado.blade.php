{{--<table id="activoterminado" class="table table-striped table-borderless table-hover td-color-borde td-padding-7" style="width: 100% !important;">
    <thead>
    <tr>
        <th>ITEM</th>
        <th>TIPO DOCUMENTO</th>
        <th>NRO SERIE</th>
        <th>NRO DOCUMENTO</th>
        <th>FECHA EMISIÓN</th>
        <th>MONEDA</th>
        <th>PROVEEDOR</th>
        <th>TOTAL DEBE</th>
        <th>TOTAL HABER</th>
        <th>ESTADO</th>
        <th>ORIGEN</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listacomprasterminado as $index => $item)
        <tr data_asiento_id="{{$item->COD_ASIENTO}}" class='dobleclickpcreversion seleccionar' style="cursor: pointer;">
            <td>{{$index + 1}}</td>
            <td>{{$item->TXT_CATEGORIA_TIPO_DOCUMENTO}}</td>
            <td>{{$item->NRO_SERIE}}</td>
            <td>{{$item->NRO_DOC}}</td>
            <td>{{date_format(date_create($item->FEC_ASIENTO), 'd-m-Y')}}</td>
            <td>{{$item->TXT_CATEGORIA_MONEDA}}</td>
            <td class="cell-detail">
                <span>{{$item->TXT_EMPR_CLI}}</span>
                <span class="cell-detail-description"><b>TIPO ASIENTO : </b> {{$item->TXT_CATEGORIA_TIPO_ASIENTO}}</span>
            </td>
            <td>{{number_format($item->CAN_TOTAL_DEBE, $redondeo, '.', ',')}}</td>
            <td>{{number_format($item->CAN_TOTAL_HABER, $redondeo, '.', ',')}}</td>
            <td>
                @if($item->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000025')
                    <span class="badge badge-success">{{$item->TXT_CATEGORIA_ESTADO_ASIENTO}}</span>
                @else
                    <span class="badge badge-warning">{{$item->TXT_CATEGORIA_ESTADO_ASIENTO}}</span>
                @endif
            </td>
            <td>
                @if($item->IND_MERGE == 1)
                    <span class="badge badge-primary">MERGE</span>
                @else
                    <span class="badge badge-success">OSIRIS</span>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>--}}
<table id="compraster" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap " cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>TIPO OPERACIÓN</th>
        <th>FECHA</th>
        <th>N° REGISTRO</th>
        <th>DOCUMENTO</th>
        <th>ID REFERENCIA</th>
        <th>RAZÓN SOCIAL</th>
        <th>N° REFERENCIA</th>
        <th>NC / ND (REF. FACT.)</th>
        <th>N° DUA</th>
        <th>FECHA PAGO</th>
    </tr>
    </thead>
    <tbody>
    {{--
    @foreach($listacompras as $index => $item)
        <tr>
            <td>{{$item->TXT_CATEGORIA_TIPO_DOCUMENTO}}</td>
            <td>{{$item->NRO_SERIE}}-{{$item->NRO_DOC}}</td>
            <td>{{$item->NRO_DOC}}</td>
            <td>{{date_format(date_create($item->FEC_ASIENTO), 'd-m-Y')}}</td>
            <td>{{$item->TXT_CATEGORIA_MONEDA}}</td>
            <td class="cell-detail">
                <span>{{$item->TXT_EMPR_CLI}}</span>
                @if($item->COD_CATEGORIA_MONEDA_CONVERSION == 'MON0000000000002')
                    <span class="cell-detail-description">
              <b>MONEDA CONVERSION : </b> {{$item->TXT_CATEGORIA_MONEDA_CONVERSION}}
            </span>
                    <span class="cell-detail-description">
              <b>TIPO CAMBIO : </b> {{$item->CAN_TIPO_CAMBIO}}
            </span>
                @endif
            </td>
            <td>{{number_format($item->CAN_TOTAL_DEBE, $redondeo, '.', ',')}}</td>
            <td>{{number_format($item->CAN_TOTAL_HABER, $redondeo, '.', ',')}}</td>
            <td>
                @if($item->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000025')
                    <span class="badge badge-success">{{$item->TXT_CATEGORIA_ESTADO_ASIENTO}}</span>
                @else
                    <span class="badge badge-warning">{{$item->TXT_CATEGORIA_ESTADO_ASIENTO}}</span>
                @endif
            </td>
            <td>
                @if($item->IND_MERGE == 1)
                    <span class="badge badge-primary">MERGE</span>
                @else
                    <span class="badge badge-success">OSIRIS</span>
                @endif
            </td>
            <td class="rigth">
                <div class="btn-group btn-hspace">
                    <button type="button" data-toggle="dropdown" class="btn btn-default dropdown-toggle">
                        Acción <span class="icon-dropdown mdi mdi-chevron-down"></span>
                    </button>
                    <ul role="menu" class="dropdown-menu pull-right">
                        <li>
                            <a href="#" class="clickasientocompra" data_asiento_id="{{$item->COD_ASIENTO}}">
                                Asiento compra
                            </a>
                        </li>--}}
    <!--li>
                            <a href="#" class="clickasientodiariocompra" data_asiento_id="{{--$item->COD_ASIENTO--}}">
                                    Asiento diario compra
                                </a>
                            </li-->
    <!--li>
                                <a href="#" class="clickasientodiario" data_asiento_id="{{--$item->COD_ASIENTO--}}">
                                    Asiento diario
                                </a>
                            </li-->
    {{-- </ul>
 </div>
</td>
</tr>
@endforeach
--}}
    </tbody>
</table>
{{--
@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            //App.dataTables();
            let anio = $('#anio').val();
            let tipo_asiento_id = $('#tipo_asiento_id').val();
            let periodo_id = $('#periodo_id').val();
            let idopcion = $('#idopcion').val();
            let _token = $('#token').val();
            let carpeta = $("#carpeta").val();
            data = {
                _token: _token,
                tipo_asiento_id: tipo_asiento_id,
                anio: anio,
                periodo_id: periodo_id,
                idopcion: idopcion,
            };
            console.log(data);
            let table = $("#compraster").DataTable({
                responsive: true,
                select: {
                    style: 'os',
                    className: 'focusedRow',
                    selector: 'td:last-child a'
                },
                autoWidth: true,
                lengthMenu: [[5000, 8000, 10000], [5000, 8000, 10000]],
                scrollX: true,
                scrollY: "180px",
                ordering: false,
                ajax: {
                    type: "POST",
                    data: data,
                    url: carpeta + '/ajax-listado-compras-terminado'
                },
                dataType: 'json',
                columns: [
                    {
                        data: 'TXT_CATEGORIA_TIPO_ASIENTO',
                        name: 'TXT_CATEGORIA_TIPO_ASIENTO'
                    },
                    {
                        data: 'FEC_ASIENTO',
                        name: 'FEC_ASIENTO'
                    },
                    {
                        data: 'NRO_ASIENTO',
                        name: 'NRO_ASIENTO'
                    },
                    {
                        data: 'DOCUMENTO',
                        name: 'DOCUMENTO'
                    },
                    {
                        data: 'COD_ASIENTO',
                        name: 'COD_ASIENTO'
                    },

                    {
                        data: 'TXT_EMPR_CLI',
                        name: 'TXT_EMPR_CLI'
                    },
                    {
                        data: 'NRO_REFERENCIA',
                        name: 'NRO_REFERENCIA'
                    },
                    {
                        data: 'REF_FACTURA',
                        name: 'REF_FACTURA'
                    },
                    {
                        data: 'NRO_DUA',
                        name: 'NRO_DUA'
                    },
                    {
                        data: 'FEC_PAGO',
                        name: 'FEC_PAGO'
                    }
                ]
            });
            $("#compraster").on('click', 'tbody tr', (e) => {
                let classList = e.currentTarget.classList;

                if (classList.contains('selected')) {
                    classList.remove('selected');
                }
                else {
                    table.rows('.selected').nodes().each((row) => row.classList.remove('selected'));
                    classList.add('selected');
                }
            });
        });
    </script>
@endif
--}}

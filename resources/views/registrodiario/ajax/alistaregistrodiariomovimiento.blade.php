<table id="asientoslistanuevo"
       class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>FECHA</th>
        <th>ORIGEN</th>
        <th>COMPROBANTE</th>
        <th>CUENTA</th>
        <th>DOCUMENTO</th>
        <th>GLOSA</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>REFERENCIA</th>
        <th>NOMBRE REFERENCIA</th>
        <th>CUENTA DEBE</th>
        <th>CUENTA DEBE 02</th>
        <th>CUENTA HABER</th>
        <th>TIPO CAMBIO</th>
    </tr>
    </thead>
    <tbody>
    {{--
      @foreach($listaasiento as $index => $item)
        <tr data_asiento_id = "{{$item->COD_ASIENTO}}"
          class='dobleclickpc seleccionar {{$funcion->gn_background_fila_ind_extorno($item->IND_EXTORNO)}} {{$funcion->gn_background_fila_ind_extorno($item->IND_ANULADO)}}'
          style="cursor: pointer;">
          <td>{{$item->TXT_CATEGORIA_TIPO_ASIENTO}}</td>
          <td>{{date_format(date_create($item->FEC_ASIENTO), 'd-m-Y')}}</td>
          <td>{{$item->NRO_ASIENTO}}</td>
          <td>{{$item->TXT_GLOSA}}</td>
          <td>{{$item->COD_ASIENTO}}</td>
          <td>{{$item->TXT_EMPR_CLI}}</td>
          <td>{{$item->TXT_GLOSA}}</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
        </tr>
      @endforeach
      --}}
    </tbody>
    <tfoot>
    <tr>
        <th colspan="6" style="text-align:right">TOTALES:</th>
        <th></th> <!-- CAN_DEBE -->
        <th></th> <!-- CAN_HABER -->
        <th colspan="6"></th>
    </tr>
    </tfoot>
</table>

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
            let dia = $('#dia').val();
            let tipo_documento = $('#tipo_documento').val();
            let numero_comprobante = $('#serie_numero').val();
            let codigo_documento = $('#codigo_documento').val();
            let cuenta = $('#nro_cuenta').val();
            let periodo_fin_id = $('#periodo_fin_id').val();

            if(periodo_id === undefined || periodo_id === null){
                periodo_id = $('#periodo_inicio_id').val();
            }

            if(cuenta === undefined || cuenta === null){
                periodo_id = $('#periodo_inicio_id').val();
            }

            data = {
                _token: _token,
                tipo_asiento_id: tipo_asiento_id,
                anio: anio,
                periodo_id: periodo_id,
                idopcion: idopcion,
                dia: dia,
                tipo_documento: tipo_documento,
                numero_comprobante: numero_comprobante,
                codigo_documento: codigo_documento,
                cuenta: cuenta,
                periodo_fin_id: periodo_fin_id
            };
            console.log(data);
            let table = $("#asientoslistanuevo").DataTable({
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
                    url: carpeta + '/ajax-registro-diario'
                },
                dataType: 'json',
                columns: [
                    {
                        data: 'FEC_ASIENTO',
                        name: 'FEC_ASIENTO'
                    },
                    {
                        data: 'TIPO_ASIENTO',
                        name: 'TIPO_ASIENTO'
                    },
                    {
                        data: 'COD_ASIENTO',
                        name: 'COD_ASIENTO'
                    },
                    {
                        data: 'NRO_CUENTA',
                        name: 'NRO_CUENTA'
                    },
                    {
                        data: 'DOCUMENTO',
                        name: 'DOCUMENTO'
                    },

                    {
                        data: 'GLOSA',
                        name: 'GLOSA'
                    },
                    {
                        data: 'CAN_DEBE',
                        name: 'CAN_DEBE',
                        render: function (data) {
                            if (data === null || data === undefined || data === '') {
                                return '0.0000';
                            }
                            return Number(data).toFixed(4);
                        },
                        createdCell: function (td) {
                            $(td).css('text-align', 'right');
                        }
                    },
                    {
                        data: 'CAN_HABER',
                        name: 'CAN_HABER',
                        render: function (data) {
                            if (data === null || data === undefined || data === '') {
                                return '0.0000';
                            }
                            return Number(data).toFixed(4);
                        },
                        createdCell: function (td) {
                            $(td).css('text-align', 'right');
                        }
                    },
                    {
                        data: 'REF_FACTURA',
                        name: 'REF_FACTURA'
                    },
                    {
                        data: 'CLIENTE',
                        name: 'CLIENTE'
                    },
                    {
                        data: 'DEBE',
                        name: 'DEBE'
                    },
                    {
                        data: 'DEBE02',
                        name: 'DEBE02'
                    },
                    {
                        data: 'HABER',
                        name: 'HABER'
                    },
                    {
                        data: 'CAN_TIPO_CAMBIO',
                        name: 'CAN_TIPO_CAMBIO',
                        render: function (data) {
                            if (data === null || data === undefined || data === '') {
                                return '0.0000';
                            }
                            return Number(data).toFixed(4);
                        },
                        createdCell: function (td) {
                            $(td).css('text-align', 'right');
                        }
                    }
                ],

                footerCallback: function (row, data, start, end, display) {
                    let api = this.api();

                    const parseNumber = function (value) {
                        return value ? parseFloat(value.toString().replace(/,/g, '')) : 0;
                    };

                    let totalDebe = api
                        .column(6, { page: 'current' }) // CAN_DEBE
                        .data()
                        .reduce((a, b) => parseNumber(a) + parseNumber(b), 0);

                    let totalHaber = api
                        .column(7, { page: 'current' }) // CAN_HABER
                        .data()
                        .reduce((a, b) => parseNumber(a) + parseNumber(b), 0);

                    $(api.column(6).footer()).html(totalDebe.toFixed(4));
                    $(api.column(7).footer()).html(totalHaber.toFixed(4));
                }
            });
            $("#asientoslistanuevo").on('click', 'tbody tr', (e) => {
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

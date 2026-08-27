<table id="asientoslistanuevo"
       class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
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
            let codigo_asiento = $('#codigo_asiento').val();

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
                periodo_fin_id: periodo_fin_id,
                codigo_asiento: codigo_asiento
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

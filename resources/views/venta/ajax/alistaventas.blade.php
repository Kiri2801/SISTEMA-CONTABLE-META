<div class="panel panel-default">
    {{--
    <div class="tab-container">
        <ul class="nav nav-tabs">
            <li class="active negrita"><a href="#ctransicion" data-toggle="tab">TRANSICIÓN</a></li>
            <li class="negrita"><a href="#cterminado" data-toggle="tab">TERMINADO</a></li>
        </ul>

        <div class="tab-content">
            <div id="ctransicion" class="tab-pane active cont">
                @include('venta.ajax.aventatransision')
            </div>

            <div id="cterminado" class="tab-pane cont">--}}
                @include('venta.ajax.aventaterminado')
    {{--
            </div>
        </div>
    </div>--}}
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            //App.dataTables();
            let anio = $('#anio').val();
            //let tipo_asiento_id = $('#tipo_asiento_id').val();
            let periodo_id = $('#periodo_id').val();
            let serie = $('#serie').val();
            let documento = $('#documento').val();
            let numero = 0;
            let idopcion = $('#idopcion').val();
            let _token = $('#token').val();
            let carpeta = $("#carpeta").val();

            if (anio == '') {
                alerterrorajax("Seleccione un año.");
                return false;
            }

            if (periodo_id == '') {
                alerterrorajax("Seleccione un periodo.");
                return false;
            }

            if (serie != '') {
                let arrayDeCadenas = serie.split("-");
                if (arrayDeCadenas.length == 2) {
                    if (arrayDeCadenas[0] == '') {
                        serie = "";
                        alerterrorajax("El formato para la serie de documento es F000");
                        return false;
                    } else {
                        //serie = arrayDeCadenas[0];
                        numero = parseInt(arrayDeCadenas[0], 10);
                        if (numero == NaN) {
                            serie = "";
                            alerterrorajax("El numero de documento no es un numero valido");
                            return false;
                        } else {
                            serie = numero.toString();
                        }
                    }
                    if (arrayDeCadenas[1] == '') {
                        documento = "";
                        alerterrorajax("El formato para el correlativo de documento es 00000000");
                        return false;
                    } else {
                        numero = parseInt(arrayDeCadenas[1], 10);
                        if (numero == NaN) {
                            documento = "";
                            alerterrorajax("El correlativo de documento no es un numero valido");
                            return false;
                        } else {
                            documento = numero.toString();
                        }
                    }
                } else {
                    alerterrorajax("El formato para el numero de documento es F000-00000000");
                    return false;
                }
            }

            data = {
                _token: _token,
                //tipo_asiento_id: tipo_asiento_id,
                anio: anio,
                periodo_id: periodo_id,
                idopcion: idopcion,
            };

            console.log(data);
            let table = $("#ventaster").DataTable({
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
                    url: carpeta + '/ajax-listado-ventas-terminado'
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
            $("#ventaster").on('click', 'tbody tr', (e) => {
                let classList = e.currentTarget.classList;

                if (classList.contains('selected')) {
                    classList.remove('selected');
                } else {
                    table.rows('.selected').nodes().each((row) => row.classList.remove('selected'));
                    classList.add('selected');
                }
            });
            /*
            let tableter = $("#ventastrans").DataTable({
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
                    url: carpeta + '/ajax-listado-ventas-transicion'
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
            $("#ventastrans").on('click', 'tbody tr', (e) => {
                let classList = e.currentTarget.classList;

                if (classList.contains('selected')) {
                    classList.remove('selected');
                }
                else {
                    tableter.rows('.selected').nodes().each((row) => row.classList.remove('selected'));
                    classList.add('selected');
                }
            });*/
        });
    </script>
@endif

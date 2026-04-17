@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <style>
        .panel-heading {
             display: flex;
             justify-content: space-between;
             align-items: center;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .uppercase { text-transform: uppercase; }
    </style>
@stop
@section('section')
    <div class="be-content contenido">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-info">
                        <div class="panel-heading uppercase">
                            LISTADO DE ASIENTOS - {{ $nom_empresa }}
                            <div>
                                <button onclick="window.close();" class="btn btn-default btn-sm">
                                    <i class="mdi mdi-close"></i> CERRAR PESTAÑA
                                </button>
                            </div>
                        </div>
                        <div class="panel-body">
                            <table class="table table-striped table-hover table-fw-widget" id="table-asientos-full">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Fec. Asiento</th>
                                        <th>Documento</th>
                                        <th>Glosa</th>
                                        <th class="text-right">Debe</th>
                                        <th class="text-right">Haber</th>
                                        <th class="text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lista_asientos as $item)
                                        <tr>
                                            <td>{{ $item->COD_ASIENTO }}</td>
                                            <td>{{ date('d-m-Y', strtotime($item->FEC_ASIENTO)) }}</td>
                                            <td>{{ $item->TXT_CATEGORIA_TIPO_DOCUMENTO }} {{ $item->NRO_SERIE }}-{{ $item->NRO_DOC }}</td>
                                            <td><small>{{ $item->TXT_GLOSA }}</small></td>
                                            <td class="text-right">{{ number_format($item->CAN_TOTAL_DEBE, 2) }}</td>
                                            <td class="text-right">{{ number_format($item->CAN_TOTAL_HABER, 2) }}</td>
                                            <td class="text-center">
                                                <button class="btn btn-primary btn-sm ver-detalle-asiento" data-id="{{ $item->COD_ASIENTO }}">
                                                    <i class="mdi mdi-eye"></i> VER DETALLE
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>
    
    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            $('#table-asientos-full').DataTable();
        });

        $('body').on('click', '.ver-detalle-asiento', function (event) {

            event.preventDefault();
            let cod_asiento = $(this).attr('data-id');
            let _token = '{{ csrf_token() }}';

            data = {
                _token: _token,
                cod_asiento: cod_asiento,
            };

            ajax_modal(data, "/ajax-modal-detalle-asiento-bancos-cajas", "modal-detalle-asiento");
        });
    </script>
@stop
